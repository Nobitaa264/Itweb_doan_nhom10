<?php

/**
 * Kiem thu dong thoi (Concurrency Test) tren MariaDB that (ltweb_nhom10).
 *
 * Cach chay:
 *   php scripts/kiem-thu-dong-thoi.php
 *
 * Kich ban:
 *   Khoi tao 2 tien trinh PHP song song (khach1 va khach2) cung dat mot san,
 *   cung ngay, cung khung gio tai cung thoi diem.
 *   Ky vong:
 *   - Chi dung 1 giao dich thanh cong.
 *   - Giao dich con lai bi chan boi UNIQUE(san_id, ngay, khung_gio_id) / rollback an toan.
 *   - Khong co ban ghi trung lap trong lich_chiem_cho, khong co don dat do dang.
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DatSan;
use App\Models\LichChiemCho;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSanService;
use Carbon\Carbon;

if (in_array('--worker', $argv, true)) {
    $username = $argv[2] ?? 'khach1';
    $sanId = (int) ($argv[3] ?? 1);
    $ngay = $argv[4] ?? '';
    $khungGioId = (int) ($argv[5] ?? 1);
    $startAtMicro = (float) ($argv[6] ?? 0);

    // Dong bo thoi diem ban request de hai tien trinh va cham truc tiep
    while (microtime(true) < $startAtMicro) {
        usleep(1000);
    }

    $user = NguoiDung::where('ten_dang_nhap', $username)->firstOrFail();
    $service = app(DatSanService::class);

    try {
        $don = $service->taoDonDatSan($user, $sanId, $ngay, [$khungGioId], 'Kiem thu dong thoi ' . $username, 'tai_quay');
        echo json_encode(['user' => $username, 'status' => 'SUCCESS', 'ma_don' => $don->ma_don]) . PHP_EOL;
    } catch (Throwable $e) {
        echo json_encode(['user' => $username, 'status' => 'REJECTED', 'error' => $e->getMessage()]) . PHP_EOL;
    }
    exit(0);
}

$san = San::where('trang_thai', San::TRANG_THAI_HOAT_DONG)->firstOrFail();
$ngayThu = Carbon::now('Asia/Ho_Chi_Minh')->addDays(15)->toDateString();
$khungGioId = 10; // 15:00 - 16:00

// Don sach du lieu thu nghiem cu neu co tren o lich nay
$oldDonIds = LichChiemCho::where('san_id', $san->id)
    ->whereDate('ngay', $ngayThu)
    ->where('khung_gio_id', $khungGioId)
    ->pluck('dat_san_id');
if ($oldDonIds->isNotEmpty()) {
    LichChiemCho::whereIn('dat_san_id', $oldDonIds)->delete();
    DatSan::whereIn('id', $oldDonIds)->delete();
}

$soDonTruoc = DatSan::whereDate('ngay_dat_san', $ngayThu)->where('san_id', $san->id)->count();
$startAt = microtime(true) + 0.8;

$cmd1 = sprintf('php %s --worker khach1 %d %s %d %.6f', escapeshellarg(__FILE__), $san->id, escapeshellarg($ngayThu), $khungGioId, $startAt);
$cmd2 = sprintf('php %s --worker khach2 %d %s %d %.6f', escapeshellarg(__FILE__), $san->id, escapeshellarg($ngayThu), $khungGioId, $startAt);

$p1 = proc_open($cmd1, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes1);
$p2 = proc_open($cmd2, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);

$out1 = trim((string) stream_get_contents($pipes1[1]));
$out2 = trim((string) stream_get_contents($pipes2[1]));
fclose($pipes1[1]);
fclose($pipes1[2]);
fclose($pipes2[1]);
fclose($pipes2[2]);
proc_close($p1);
proc_close($p2);

$soDonSau = DatSan::whereDate('ngay_dat_san', $ngayThu)->where('san_id', $san->id)->count();
$soChiemCho = LichChiemCho::where('san_id', $san->id)->whereDate('ngay', $ngayThu)->where('khung_gio_id', $khungGioId)->count();

echo "=== KET QUA KIEM THU DONG THOI MARIADB ===" . PHP_EOL;
echo "San ID: {$san->id} ({$san->ma_san}) | Ngay: {$ngayThu} | Khung gio ID: {$khungGioId}" . PHP_EOL;
echo "Tien trinh 1 (khach1): {$out1}" . PHP_EOL;
echo "Tien trinh 2 (khach2): {$out2}" . PHP_EOL;
echo "So don truoc: {$soDonTruoc} | So don sau: {$soDonSau} | Ban ghi lich_chiem_cho: {$soChiemCho}" . PHP_EOL;

$r1 = json_decode($out1, true);
$r2 = json_decode($out2, true);
$successCount = (($r1['status'] ?? '') === 'SUCCESS' ? 1 : 0) + (($r2['status'] ?? '') === 'SUCCESS' ? 1 : 0);
$rejectCount = (($r1['status'] ?? '') === 'REJECTED' ? 1 : 0) + (($r2['status'] ?? '') === 'REJECTED' ? 1 : 0);

if ($successCount === 1 && $rejectCount === 1 && ($soDonSau - $soDonTruoc) === 1 && $soChiemCho === 1) {
    echo "KET LUAN: DAT (Chi 1 don thanh cong, 1 don bi rollback an toan, khong du lieu trung/do dang)" . PHP_EOL;
    exit(0);
}

echo "KET LUAN: THAT BAI" . PHP_EOL;
exit(1);
