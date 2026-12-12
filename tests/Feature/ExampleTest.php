<?php

namespace Tests\Feature;

use App\Models\DatSan;
use App\Models\LichSuVangMat;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSanService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_main_pages_render_and_comply_with_w3c_and_lighthouse_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $nv = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $san = San::where('ma_san', 'CL02')->firstOrFail();

        // Tạo thêm 1 đơn chờ cọc (để render đủ khối VNPay + form hủy) và 1 bản ghi vắng mặt (để render bảng miễn trừ)
        $donChoCoc = app(DatSanService::class)->taoDonDatSan(
            $khach,
            $san->id,
            Carbon::now('Asia/Ho_Chi_Minh')->addDays(5)->toDateString(),
            [10],
            'Kiểm thử W3C & Lighthouse',
            'vnpay'
        );

        $donHoanThanh = DatSan::where('nguoi_dung_id', $khach->id)
            ->where('trang_thai', DatSan::TRANG_THAI_HOAN_THANH)
            ->first();

        LichSuVangMat::create([
            'nguoi_dung_id' => $khach->id,
            'dat_san_id' => $donChoCoc->id,
            'nhan_vien_ghi_nhan_id' => $nv->id,
            'ghi_chu' => 'Kiểm thử hiển thị bảng vắng mặt',
            'duoc_mien' => false,
        ]);

        // 1. Các trang công khai (Khách chưa đăng nhập)
        foreach (['/', '/san', '/san/1', '/dang-nhap', '/dang-ky'] as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $this->assertValidW3cAndAccessibleHtml($res->getContent(), "Guest {$url}");
        }

        // Trang lỗi 404 & 403
        $res404 = $this->get('/duong-dan-khong-ton-tai-404');
        $res404->assertStatus(404);
        $this->assertValidW3cAndAccessibleHtml($res404->getContent(), 'Error 404');

        $res403 = $this->actingAs($khach)->get('/quan-tri');
        $res403->assertStatus(403);
        $this->assertValidW3cAndAccessibleHtml($res403->getContent(), 'Error 403');

        // 2. Các trang Khách hàng đã đăng nhập
        $customerUrls = [
            '/san/1',
            '/dat-san-cua-toi',
            "/dat-san/{$donChoCoc->id}",
            '/tai-khoan/doi-mat-khau',
        ];
        if ($donHoanThanh !== null) {
            $customerUrls[] = "/dat-san/{$donHoanThanh->id}";
        }

        foreach ($customerUrls as $url) {
            $res = $this->actingAs($khach)->get($url);
            $res->assertStatus(200);
            $this->assertValidW3cAndAccessibleHtml($res->getContent(), "Customer {$url}");
        }

        // 3. Trang Nhân viên sân
        $staffNgay = $donChoCoc->ngay_dat_san->toDateString();
        foreach (['/nhan-vien/dat-san', "/nhan-vien/dat-san?ngay={$staffNgay}"] as $url) {
            $res = $this->actingAs($nv)->get($url);
            $res->assertStatus(200);
            $this->assertValidW3cAndAccessibleHtml($res->getContent(), "Staff {$url}");
        }

        // 4. Toàn bộ các trang Quản trị viên
        foreach ([
            '/quan-tri',
            '/quan-tri/loai-san',
            '/quan-tri/san',
            '/quan-tri/san/tao-moi',
            '/quan-tri/san/1/sua',
            '/quan-tri/khung-gio',
            '/quan-tri/bang-gia',
            '/quan-tri/khoa-san',
            '/quan-tri/nguoi-dung',
            '/quan-tri/dat-san',
            '/quan-tri/danh-gia',
        ] as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertStatus(200);
            $this->assertValidW3cAndAccessibleHtml($res->getContent(), "Admin {$url}");
        }
    }

    private function assertValidW3cAndAccessibleHtml(string $html, string $context): void
    {
        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($html), "[{$context}] Thiếu <!DOCTYPE html>.");

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new DOMXPath($dom);

        // 1. Kiểm tra <html lang="vi"> & <title>
        $htmlEl = $xpath->query('//html')->item(0);
        $this->assertInstanceOf(DOMElement::class, $htmlEl, "[{$context}] Thiếu thẻ <html>.");
        $this->assertSame('vi', $htmlEl->getAttribute('lang'), "[{$context}] Thẻ <html> phải có lang=\"vi\".");

        $title = trim((string) $xpath->evaluate('string(//head/title)'));
        $this->assertNotSame('', $title, "[{$context}] Thiếu nội dung <title>.");

        // 2. Không được trùng lặp thuộc tính id trên cùng một trang
        $seenIds = [];
        /** @var DOMElement $elWithId */
        foreach ($xpath->query('//*[@id]') as $elWithId) {
            $id = $elWithId->getAttribute('id');
            $this->assertNotSame('', trim($id), "[{$context}] Có thuộc tính id rỗng.");
            $this->assertArrayNotHasKey($id, $seenIds, "[{$context}] Trùng lặp id=\"{$id}\".");
            $seenIds[$id] = $elWithId;
        }

        // 3. Không có input[type=hidden] chứa autocomplete (Lỗi W3C Nu Checker)
        $hiddenAutocomplete = $xpath->query('//input[@type="hidden" and @autocomplete]');
        $this->assertSame(0, $hiddenAutocomplete->length, "[{$context}] input[type=hidden] không được có thuộc tính autocomplete.");

        // 4. Không có span[aria-disabled] (Cảnh báo W3C Nu Checker) và không có inline style / inline event handler
        $this->assertSame(0, $xpath->query('//span[@aria-disabled]')->length, "[{$context}] <span> không được dùng aria-disabled.");
        $this->assertSame(0, $xpath->query('//*[@style]')->length, "[{$context}] Không được dùng inline style.");

        // 5. Mọi thẻ <article> phải có heading h2..h6 bên trong (Cảnh báo W3C Nu Checker)
        /** @var DOMElement $article */
        foreach ($xpath->query('//article') as $article) {
            $headingsInArticle = $xpath->query('.//h2|.//h3|.//h4|.//h5|.//h6', $article);
            $this->assertGreaterThan(0, $headingsInArticle->length, "[{$context}] Thẻ <article> thiếu tiêu đề h2-h6.");
        }

        // 6. Thứ tự phân cấp tiêu đề h1 -> h2 -> h3 không được nhảy cấp (Lỗi W3C & Lighthouse heading-order)
        $headings = $xpath->query('//h1|//h2|//h3|//h4|//h5|//h6');
        $this->assertGreaterThan(0, $headings->length, "[{$context}] Trang phải có ít nhất một tiêu đề <h1>.");
        $h1Count = $xpath->query('//h1')->length;
        $this->assertSame(1, $h1Count, "[{$context}] Trang phải có đúng 1 thẻ <h1> (hiện có {$h1Count}).");

        $prevLevel = 0;
        /** @var DOMElement $h */
        foreach ($headings as $idx => $h) {
            $level = (int) substr(strtolower($h->tagName), 1);
            if ($idx === 0) {
                $this->assertSame(1, $level, "[{$context}] Tiêu đề đầu tiên của trang phải là <h1>, nhưng gặp <{$h->tagName}>.");
            } else {
                $this->assertLessThanOrEqual(
                    $prevLevel + 1,
                    $level,
                    "[{$context}] Nhảy cấp tiêu đề từ <h{$prevLevel}> sang <h{$level}> (\"{$h->textContent}\")."
                );
            }
            $prevLevel = $level;
        }

        // 7. Mọi thẻ <label> phải có nội dung chữ thực (không chỉ chứa &nbsp;) và trỏ đúng form control hợp lệ
        $labelableTags = ['input', 'select', 'textarea', 'button'];
        /** @var DOMElement $label */
        foreach ($xpath->query('//label') as $label) {
            $labelText = trim(str_replace("\xC2\xA0", ' ', $label->textContent));
            $this->assertNotSame('', $labelText, "[{$context}] Có thẻ <label> rỗng hoặc chỉ chứa &nbsp;.");

            if ($label->hasAttribute('for')) {
                $forId = $label->getAttribute('for');
                $this->assertArrayHasKey($forId, $seenIds, "[{$context}] <label for=\"{$forId}\"> trỏ tới ID không tồn tại.");
                $target = $seenIds[$forId];
                $tag = strtolower($target->tagName);
                $this->assertContains($tag, $labelableTags, "[{$context}] <label for=\"{$forId}\"> trỏ tới thẻ <{$tag}> không phải form control.");
                if ($tag === 'input') {
                    $this->assertNotSame('hidden', strtolower($target->getAttribute('type')), "[{$context}] <label for=\"{$forId}\"> không được trỏ tới input[type=hidden].");
                }
            } else {
                $nestedControls = $xpath->query('.//input[not(@type="hidden")]|.//select|.//textarea', $label);
                $this->assertGreaterThan(0, $nestedControls->length, "[{$context}] Thẻ <label> (\"{$labelText}\") không có thuộc tính for và cũng không bọc form control.");
            }
        }

        // 8. Mọi ô nhập liệu (input/select/textarea) hiển thị phải có <label> hoặc aria-label (Lighthouse label rule)
        /** @var DOMElement $ctrl */
        foreach ($xpath->query('//input|//select|//textarea') as $ctrl) {
            $tag = strtolower($ctrl->tagName);
            $type = strtolower($ctrl->getAttribute('type'));
            if ($tag === 'input' && in_array($type, ['hidden', 'submit', 'button', 'reset'], true)) {
                continue;
            }

            $hasAria = trim($ctrl->getAttribute('aria-label')) !== '' || trim($ctrl->getAttribute('aria-labelledby')) !== '';
            $wrappedInLabel = $xpath->query('ancestor::label', $ctrl)->length > 0;
            $id = $ctrl->getAttribute('id');
            $hasForLabel = $id !== '' && $xpath->query("//label[@for='{$id}']")->length > 0;

            $this->assertTrue(
                $hasAria || $wrappedInLabel || $hasForLabel,
                "[{$context}] Phần tử <{$tag} name=\"{$ctrl->getAttribute('name')}\"> thiếu <label> hoặc aria-label."
            );
        }

        // 9. Mọi thẻ <img> phải có thuộc tính alt (Lighthouse image-alt)
        /** @var DOMElement $img */
        foreach ($xpath->query('//img') as $img) {
            $this->assertTrue($img->hasAttribute('alt'), "[{$context}] Thẻ <img src=\"{$img->getAttribute('src')}\"> thiếu thuộc tính alt.");
        }
    }
}
