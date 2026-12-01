<?php

namespace App\Policies;

use App\Models\DatSan;
use App\Models\NguoiDung;

class DatSanPolicy
{
    public function view(NguoiDung $user, DatSan $datSan): bool
    {
        return $user->laNhanVienHoacQuanTri() || (int) $datSan->nguoi_dung_id === (int) $user->id;
    }

    public function cancel(NguoiDung $user, DatSan $datSan): bool
    {
        return $user->laQuanTri() || (int) $datSan->nguoi_dung_id === (int) $user->id;
    }

    public function review(NguoiDung $user, DatSan $datSan): bool
    {
        return (int) $datSan->nguoi_dung_id === (int) $user->id
            && $datSan->trang_thai === DatSan::TRANG_THAI_HOAN_THANH
            && $datSan->danhGia === null;
    }

    public function staffOperate(NguoiDung $user): bool
    {
        return $user->laNhanVienHoacQuanTri();
    }
}
