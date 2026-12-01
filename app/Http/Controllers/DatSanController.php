<?php

namespace App\Http\Controllers;

use App\Models\ChiTietDatSan;
use App\Models\DanhGia;
use App\Models\DatSan;
use App\Models\NguoiDung;
use App\Services\DatSanService;
use App\Services\MoMoService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DatSanController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $trangThai = is_string($request->query('trang_thai')) ? $request->query('trang_thai') : '';

        $query = DatSan::query()
            ->with(['san.loaiSan', 'chiTiets.khungGio'])
            ->where('nguoi_dung_id', $user->id)
            ->orderByDesc('id');

        if ($trangThai !== '' && array_key_exists($trangThai, DatSan::nhanTrangThai())) {
            $query->where('trang_thai', $trangThai);
        }

        return view('booking.index', [
            'datSans' => $query->paginate(10)->withQueryString(),
            'trangThai' => $trangThai,
            'nhanTrangThai' => DatSan::nhanTrangThai(),
            'soLanVang' => $user->soLanVangHieuLuc(),
        ]);
    }

    public function show(Request $request, DatSan $datSan, MoMoService $moMoService): View
    {
        Gate::authorize('view', $datSan);

        $datSan->load([
            'san.loaiSan',
            'nguoiDung',
            'chiTiets.khungGio',
            'thanhToans',
            'hoanCoc',
            'lichSuTrangThais.nguoiThucHien',
            'danhGia',
        ]);

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $chiTietSomNhat = $datSan->chiTiets->sortBy(fn (ChiTietDatSan $c) => $c->khungGio->thu_tu)->first();
        $duocHoanCocNeuHuy = false;
        if ($chiTietSomNhat !== null) {
            $gioChoi = Carbon::parse(
                $datSan->ngay_dat_san->toDateString() . ' ' . $chiTietSomNhat->khungGio->gio_bat_dau,
                'Asia/Ho_Chi_Minh'
            );
            $duocHoanCocNeuHuy = $now->diffInSeconds($gioChoi, false) >= ((int) config('sportzone.cancel_free_hours', 24) * 3600);
        }

        $momoGiaoDich = $datSan->thanhToans
            ->where('cong_thanh_toan', 'momo')
            ->where('trang_thai', 'khoi_tao')
            ->sortByDesc('id')
            ->first();

        $momoPayUrl = $momoGiaoDich?->du_lieu_phan_hoi['payUrl'] ?? null;
        $momoQrTarget = $momoGiaoDich?->du_lieu_phan_hoi['qrCodeUrl'] ?? $momoPayUrl;
        $momoQrDataUri = is_string($momoQrTarget) && $momoQrTarget !== ''
            ? $moMoService->taoQrDataUri($momoQrTarget)
            : null;

        return view('booking.show', [
            'datSan' => $datSan,
            'nhanTrangThai' => DatSan::nhanTrangThai(),
            'nhanHoanCoc' => DatSan::nhanHoanCoc(),
            'duocHoanCocNeuHuy' => $duocHoanCocNeuHuy,
            'momoDaCauHinh' => $moMoService->daCauHinh(),
            'momoGiaoDich' => $momoGiaoDich,
            'momoPayUrl' => $momoPayUrl,
            'momoQrDataUri' => $momoQrDataUri,
        ]);
    }

    public function store(Request $request, DatSanService $datSanService, MoMoService $moMoService): RedirectResponse
    {
        $validated = $request->validate([
            'san_id' => ['required', 'integer', 'exists:san,id'],
            'ngay_dat_san' => ['required', 'date_format:Y-m-d'],
            'khung_gio_ids' => ['required', 'array', 'min:1'],
            'khung_gio_ids.*' => ['integer', 'exists:khung_gio,id'],
            'ghi_chu' => ['nullable', 'string', 'max:1000'],
            'phuong_thuc_coc' => ['nullable', 'in:momo,tai_quay'],
        ], [
            'khung_gio_ids.required' => 'Vui lòng chọn ít nhất một khung giờ muốn đặt.',
            'ngay_dat_san.required' => 'Vui lòng chọn ngày đặt sân.',
        ]);

        $phuongThuc = $validated['phuong_thuc_coc'] ?? 'tai_quay';

        if ($phuongThuc === 'momo' && !$moMoService->daCauHinh()) {
            return back()->withInput()->withErrors([
                'phuong_thuc_coc' => 'Cổng MoMo Sandbox chưa được cấu hình khóa trong .env. Vui lòng chọn đặt giữ chỗ xác nhận tại quầy hoặc cấu hình khóa MoMo Sandbox.',
            ]);
        }

        try {
            $datSan = $datSanService->taoDonDatSan(
                $request->user(),
                (int) $validated['san_id'],
                (string) $validated['ngay_dat_san'],
                $validated['khung_gio_ids'],
                $validated['ghi_chu'] ?? null,
                $phuongThuc
            );

            if ($phuongThuc === 'momo') {
                $moMoService->taoGiaoDichCoc($datSan);

                return redirect()->route('bookings.show', $datSan)
                    ->with('flash_success', 'Đã khởi tạo giao dịch MoMo Sandbox cho đơn ' . $datSan->ma_don . '. Vui lòng quét mã QR hoặc mở cổng MoMo để hoàn tất đặt cọc.');
            }

            return redirect()->route('bookings.show', $datSan)
                ->with('flash_success', 'Đặt sân thành công! Mã đơn: ' . $datSan->ma_don);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['dat_san' => $e->getMessage()]);
        }
    }

    public function cancel(Request $request, DatSan $datSan, DatSanService $datSanService): RedirectResponse
    {
        Gate::authorize('cancel', $datSan);

        $validated = $request->validate([
            'ly_do_huy' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'ly_do_huy.required' => 'Vui lòng nhập lý do hủy sân.',
            'ly_do_huy.min' => 'Lý do hủy phải có ít nhất 5 ký tự.',
        ]);

        try {
            $don = $datSanService->huyDonDatSan($datSan, $request->user(), $validated['ly_do_huy']);

            $thongBao = 'Đã hủy đơn đặt sân ' . $don->ma_don . '.';
            if ($don->trang_thai_hoan_coc === DatSan::HOAN_COC_CHO_HOAN) {
                $thongBao .= ' Bạn hủy trước 24 giờ nên đủ điều kiện hoàn cọc.';
            } elseif ($don->trang_thai_hoan_coc === DatSan::HOAN_COC_MAT_COC) {
                $thongBao .= ' Do hủy dưới 24 giờ trước giờ chơi, tiền cọc không được hoàn lại theo quy định.';
            }

            return redirect()->route('bookings.show', $don)->with('flash_success', $thongBao);
        } catch (DomainException $e) {
            return back()->withErrors(['huy_don' => $e->getMessage()]);
        }
    }

    public function review(Request $request, DatSan $datSan): RedirectResponse
    {
        Gate::authorize('review', $datSan);

        $validated = $request->validate([
            'so_sao' => ['required', 'integer', 'min:1', 'max:5'],
            'noi_dung' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'so_sao.required' => 'Vui lòng chọn số sao đánh giá.',
            'noi_dung.required' => 'Vui lòng nhập nội dung nhận xét.',
        ]);

        DanhGia::create([
            'dat_san_id' => $datSan->id,
            'nguoi_dung_id' => $request->user()->id,
            'san_id' => $datSan->san_id,
            'so_sao' => (int) $validated['so_sao'],
            'noi_dung' => trim($validated['noi_dung']),
            'hien_thi' => true,
        ]);

        return redirect()->route('bookings.show', $datSan)
            ->with('flash_success', 'Cảm ơn bạn đã gửi đánh giá sân!');
    }
}
