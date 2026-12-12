document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('booking-calendar-app');
    if (!container) return;

    const sanId = container.getAttribute('data-san-id');
    const loaiSanId = container.getAttribute('data-loai-san-id');
    const dateInput = document.getElementById('ngay_chon_lich');
    const hiddenDateInput = document.getElementById('ngay_dat_san_hidden');
    const slotGrid = document.getElementById('slot-grid');
    const summaryEl = document.getElementById('booking-summary-text');
    const errorEl = document.getElementById('booking-client-error');
    const submitBtn = document.getElementById('btn-submit-booking');
    const bookingForm = document.getElementById('form-dat-san');

    const formatVnd = (n) => new Intl.NumberFormat('vi-VN').format(Number(n || 0)) + ' ₫';

    const showError = (msg) => {
        if (!errorEl) return;
        if (!msg) {
            errorEl.textContent = '';
            errorEl.classList.add('sz-hidden');
        } else {
            errorEl.textContent = msg;
            errorEl.classList.remove('sz-hidden');
        }
    };

    const getCheckedBoxes = () => {
        if (!slotGrid) return [];
        return Array.from(slotGrid.querySelectorAll('input[name="khung_gio_ids[]"]:checked'));
    };

    const areConsecutive = (orders) => {
        if (orders.length === 0) return false;
        const sorted = [...orders].sort((a, b) => a - b);
        for (let i = 1; i < sorted.length; i++) {
            if (sorted[i] !== sorted[i - 1] + 1) return false;
        }
        return true;
    };

    // Fetch API #2: Preview server-side calculated price whenever selected slots change
    const updateSummary = async () => {
        if (!slotGrid) return;
        slotGrid.querySelectorAll('.sz-slot-item').forEach((card) => {
            const cb = card.querySelector('input[type="checkbox"]');
            card.classList.toggle('is-selected', Boolean(cb && cb.checked));
        });

        const checked = getCheckedBoxes();
        if (checked.length === 0) {
            showError('');
            if (summaryEl) {
                summaryEl.textContent = 'Chưa chọn khung giờ nào. Chọn 1 hoặc nhiều khung giờ liên tiếp để xem tổng tiền.';
            }
            if (submitBtn) submitBtn.disabled = false;
            return;
        }

        const orders = checked.map((cb) => Number(cb.getAttribute('data-thu-tu') || 0));
        if (!areConsecutive(orders)) {
            showError('Vui lòng chỉ chọn các khung giờ liên tiếp nhau.');
            if (submitBtn) submitBtn.disabled = true;
            return;
        }

        showError('');
        if (submitBtn) submitBtn.disabled = false;

        const ngay = hiddenDateInput ? hiddenDateInput.value : '';
        const params = new URLSearchParams();
        params.append('loai_san_id', loaiSanId || '');
        params.append('ngay', ngay);
        checked.forEach((cb) => params.append('khung_gio_ids[]', cb.value));

        try {
            const res = await fetch(`/api/tinh-gia?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (!res.ok || !data.thanh_cong) {
                showError(data.loi || 'Không tính được giá khung giờ.');
                return;
            }
            if (summaryEl) {
                const loaiNgay = data.nhom_ngay === 'cuoi_tuan' ? 'Cuối tuần' : 'Ngày thường';
                summaryEl.textContent = `Đã chọn ${checked.length} khung giờ (${loaiNgay}) — Tổng tiền: ${formatVnd(data.tong_tien)} — Tiền cọc (${data.ty_le_coc}%): ${formatVnd(data.tien_coc)}`;
            }
        } catch (err) {
            showError('Lỗi kết nối máy chủ khi tính giá.');
        }
    };

    const bindSlotListeners = () => {
        if (!slotGrid) return;
        slotGrid.querySelectorAll('input[name="khung_gio_ids[]"]').forEach((cb) => {
            cb.addEventListener('change', updateSummary);
        });
    };

    // Fetch API #1: Load slot grid when user changes date without full page reload
    if (dateInput && slotGrid && sanId) {
        dateInput.addEventListener('change', async () => {
            const ngay = dateInput.value;
            if (!ngay) return;
            if (hiddenDateInput) hiddenDateInput.value = ngay;
            showError('');

            try {
                const res = await fetch(`/api/san/${encodeURIComponent(sanId)}/lich?ngay=${encodeURIComponent(ngay)}`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.thanh_cong || !Array.isArray(data.khung_gio)) {
                    showError(data.loi || 'Không tải được lịch sân.');
                    return;
                }

                slotGrid.replaceChildren();
                data.khung_gio.forEach((slot) => {
                    const card = document.createElement(slot.co_the_dat ? 'label' : 'div');
                    card.className = `sz-slot-item is-${slot.trang_thai}`;

                    const head = document.createElement('span');
                    head.className = 'sz-slot-head';

                    if (slot.co_the_dat) {
                        const cb = document.createElement('input');
                        cb.type = 'checkbox';
                        cb.name = 'khung_gio_ids[]';
                        cb.value = String(slot.khung_gio_id);
                        cb.setAttribute('data-thu-tu', String(slot.thu_tu));
                        head.appendChild(cb);
                    }

                    const title = document.createElement('span');
                    title.textContent = slot.ten;
                    head.appendChild(title);

                    const price = document.createElement('span');
                    price.className = 'sz-slot-price';
                    price.textContent = formatVnd(slot.don_gia) + (slot.la_gio_vang ? ' (Giờ vàng)' : '');

                    const state = document.createElement('span');
                    state.className = 'sz-slot-state';
                    const stateMap = {
                        trong: 'Trống',
                        da_dat: 'Đã đặt',
                        bao_tri: slot.ly_do_khoa ? `Bảo trì: ${slot.ly_do_khoa}` : 'Đang khóa bảo trì',
                        qua_gio: 'Đã qua giờ',
                    };
                    state.textContent = stateMap[slot.trang_thai] || slot.trang_thai;

                    card.appendChild(head);
                    card.appendChild(price);
                    card.appendChild(state);
                    slotGrid.appendChild(card);
                });

                bindSlotListeners();
                updateSummary();
            } catch (err) {
                showError('Không thể tải lịch trống lúc này. Vui lòng thử lại.');
            }
        });
    }

    if (bookingForm) {
        bookingForm.addEventListener('submit', (event) => {
            const checked = getCheckedBoxes();
            if (checked.length === 0) {
                event.preventDefault();
                showError('Vui lòng chọn ít nhất 1 khung giờ trống trước khi đặt sân.');
                return;
            }
            const orders = checked.map((cb) => Number(cb.getAttribute('data-thu-tu') || 0));
            if (!areConsecutive(orders)) {
                event.preventDefault();
                showError('Các khung giờ đặt trong một đơn phải liên tiếp nhau.');
            }
        });
    }

    bindSlotListeners();
    updateSummary();
});
