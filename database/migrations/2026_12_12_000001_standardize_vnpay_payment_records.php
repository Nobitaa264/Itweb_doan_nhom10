<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        if (!$isSqlite) {
            foreach ([
                ['thanh_toan', 'chk_thanh_toan_cong'],
                ['hoan_coc', 'chk_hoan_coc_phuong_thuc'],
            ] as [$table, $constraint]) {
                try {
                    DB::statement("ALTER TABLE {$table} DROP CHECK {$constraint}");
                } catch (\Throwable) {
                    try {
                        DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$constraint}");
                    } catch (\Throwable) {
                        // Bỏ qua nếu ràng buộc chưa tồn tại
                    }
                }
            }
        }

        $legacyPayments = DB::table('thanh_toan')
            ->whereNotIn('cong_thanh_toan', ['vnpay', 'tien_mat_tai_san'])
            ->get(['id', 'ma_giao_dich']);

        foreach ($legacyPayments as $row) {
            $newCode = preg_replace('/^[A-Z]+_/', 'VNP_', (string) $row->ma_giao_dich) ?: ('VNP_' . $row->id);
            if (DB::table('thanh_toan')->where('ma_giao_dich', $newCode)->where('id', '!=', $row->id)->exists()) {
                $newCode .= '_' . $row->id;
            }

            DB::table('thanh_toan')
                ->where('id', $row->id)
                ->update([
                    'cong_thanh_toan' => 'vnpay',
                    'ma_giao_dich' => $newCode,
                ]);
        }

        DB::table('hoan_coc')
            ->whereNotIn('phuong_thuc', ['vnpay_sandbox', 'chuyen_khoan_thu_cong', 'khong_hoan'])
            ->update(['phuong_thuc' => 'chuyen_khoan_thu_cong']);

        if (!$isSqlite) {
            DB::statement("ALTER TABLE thanh_toan MODIFY COLUMN cong_thanh_toan VARCHAR(30) NOT NULL DEFAULT 'vnpay'");
            DB::statement("ALTER TABLE hoan_coc MODIFY COLUMN phuong_thuc VARCHAR(30) NOT NULL DEFAULT 'chuyen_khoan_thu_cong'");
            DB::statement("ALTER TABLE thanh_toan ADD CONSTRAINT chk_thanh_toan_cong CHECK (cong_thanh_toan IN ('vnpay', 'tien_mat_tai_san'))");
            DB::statement("ALTER TABLE hoan_coc ADD CONSTRAINT chk_hoan_coc_phuong_thuc CHECK (phuong_thuc IN ('vnpay_sandbox', 'chuyen_khoan_thu_cong', 'khong_hoan'))");
        }
    }

    public function down(): void
    {
        // Giữ nguyên dữ liệu chuẩn hóa theo cổng thanh toán VNPay
    }
};
