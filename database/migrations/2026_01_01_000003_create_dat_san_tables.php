<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dat_san', function (Blueprint $table) {
            $table->id();
            $table->string('ma_don', 30)->unique();
            $table->foreignId('nguoi_dung_id')
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('san_id')
                ->constrained('san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('ngay_dat_san');
            $table->decimal('tong_tien', 12, 0);
            $table->decimal('ty_le_coc', 5, 2)->default(50.00);
            $table->decimal('tien_coc', 12, 0);
            $table->decimal('tien_coc_da_thanh_toan', 12, 0)->default(0);
            $table->decimal('so_tien_hoan', 12, 0)->default(0);
            $table->string('trang_thai', 30)->default('cho_thanh_toan_coc');
            $table->string('trang_thai_hoan_coc', 30)->default('khong_ap_dung');
            $table->text('ghi_chu')->nullable();
            $table->string('ly_do_huy', 500)->nullable();
            $table->timestamp('thoi_diem_dat')->useCurrent();
            $table->timestamp('thoi_diem_huy')->nullable();
            $table->foreignId('nguoi_xac_nhan_id')
                ->nullable()
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['nguoi_dung_id', 'trang_thai'], 'idx_dat_san_nguoi_dung');
            $table->index(['san_id', 'ngay_dat_san'], 'idx_dat_san_san_ngay');
            $table->index(['trang_thai', 'ngay_dat_san'], 'idx_dat_san_trang_thai_ngay');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE dat_san ADD CONSTRAINT chk_dat_san_tong_tien CHECK (tong_tien >= 0)");
            DB::statement("ALTER TABLE dat_san ADD CONSTRAINT chk_dat_san_tien_coc CHECK (tien_coc >= 0 AND tien_coc <= tong_tien)");
            DB::statement("ALTER TABLE dat_san ADD CONSTRAINT chk_dat_san_hoan CHECK (so_tien_hoan >= 0 AND so_tien_hoan <= tien_coc_da_thanh_toan)");
            DB::statement("ALTER TABLE dat_san ADD CONSTRAINT chk_dat_san_trang_thai CHECK (trang_thai IN ('cho_thanh_toan_coc', 'cho_xac_nhan', 'da_xac_nhan', 'da_nhan_san', 'hoan_thanh', 'da_huy', 'vang_mat'))");
            DB::statement("ALTER TABLE dat_san ADD CONSTRAINT chk_dat_san_hoan_coc CHECK (trang_thai_hoan_coc IN ('khong_ap_dung', 'cho_hoan', 'da_hoan', 'mat_coc'))");
        }

        Schema::create('chi_tiet_dat_san', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_san_id')
                ->constrained('dat_san')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('san_id')
                ->constrained('san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('ngay');
            $table->foreignId('khung_gio_id')
                ->constrained('khung_gio')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->decimal('don_gia', 12, 0);
            $table->decimal('thanh_tien', 12, 0);
            $table->timestamps();

            $table->unique(['dat_san_id', 'khung_gio_id'], 'uq_ctds_don_khung_gio');
            $table->index(['san_id', 'ngay', 'khung_gio_id'], 'idx_ctds_san_ngay_kg');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE chi_tiet_dat_san ADD CONSTRAINT chk_ctds_gia CHECK (don_gia > 0 AND thanh_tien > 0)');
        }

        // Bảng chiếm chỗ bảo đảm chống đặt trùng ở tầng CSDL bằng UNIQUE(san_id, ngay, khung_gio_id).
        // Khi hủy đơn, xóa bản ghi chiếm chỗ trong transaction để giải phóng ô lịch mà vẫn giữ nguyên lịch sử đơn.
        Schema::create('lich_chiem_cho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('san_id')
                ->constrained('san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('ngay');
            $table->foreignId('khung_gio_id')
                ->constrained('khung_gio')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('dat_san_id')
                ->constrained('dat_san')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('chi_tiet_dat_san_id')
                ->constrained('chi_tiet_dat_san')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['san_id', 'ngay', 'khung_gio_id'], 'uq_lich_chiem_cho_slot');
            $table->index(['ngay', 'san_id'], 'idx_lich_chiem_cho_ngay_san');
        });

        Schema::create('lich_su_trang_thai_dat_san', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_san_id')
                ->constrained('dat_san')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('tu_trang_thai', 30)->nullable();
            $table->string('den_trang_thai', 30);
            $table->foreignId('nguoi_thuc_hien_id')
                ->nullable()
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('ghi_chu', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['dat_san_id', 'created_at'], 'idx_lstt_dat_san');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_su_trang_thai_dat_san');
        Schema::dropIfExists('lich_chiem_cho');
        Schema::dropIfExists('chi_tiet_dat_san');
        Schema::dropIfExists('dat_san');
    }
};
