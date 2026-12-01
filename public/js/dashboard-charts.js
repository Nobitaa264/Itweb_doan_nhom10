document.addEventListener('DOMContentLoaded', () => {
    const holder = document.getElementById('dashboard-charts-data');
    if (!holder || typeof window.Chart === 'undefined') return;

    let payload = null;
    try {
        payload = JSON.parse(holder.getAttribute('data-charts') || '{}');
    } catch (e) {
        return;
    }

    const dailyCanvas = document.getElementById('chart-daily-revenue');
    if (dailyCanvas && Array.isArray(payload.daily)) {
        new window.Chart(dailyCanvas, {
            type: 'bar',
            data: {
                labels: payload.daily.map((d) => d.ngay),
                datasets: [
                    {
                        label: 'Doanh thu thực nhận (VNĐ)',
                        data: payload.daily.map((d) => d.doanh_thu),
                        backgroundColor: '#065f46',
                        borderRadius: 4,
                    },
                    {
                        label: 'Số đơn đặt',
                        data: payload.daily.map((d) => d.so_don),
                        type: 'line',
                        yAxisID: 'y1',
                        borderColor: '#d97706',
                        backgroundColor: '#d97706',
                        tension: 0.25,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } },
                },
            },
        });
    }

    const slotCanvas = document.getElementById('chart-slot-utilization');
    if (slotCanvas && Array.isArray(payload.slots)) {
        new window.Chart(slotCanvas, {
            type: 'bar',
            data: {
                labels: payload.slots.map((s) => s.ten),
                datasets: [
                    {
                        label: 'Tỷ lệ lấp đầy theo khung giờ (%)',
                        data: payload.slots.map((s) => s.ty_le),
                        backgroundColor: payload.slots.map((s) => (s.la_gio_vang ? '#d97706' : '#0ea5e9')),
                        borderRadius: 4,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100 },
                },
            },
        });
    }
});
