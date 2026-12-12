<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_san_id')
                ->constrained('dat_san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('ma_giao_dich', 64)->unique();
            $table->string('request_id', 64)->nullable()->unique();
            $table->string('ma_giao_dich_cong', 64)->nullable();
            $table->string('cong_thanh_toan', 30)->default('vnpay');
            $table->string('loai_thanh_toan', 30)->default('dat_coc');
            $table->decimal('so_tien', 12, 0);
            $table->string('trang_thai', 30)->default('khoi_tao');
            $table->json('du_lieu_phan_hoi')->nullable();
            $table->timestamp('thoi_diem_thanh_toan')->nullable();
            $table->timestamps();

            $table->index(['dat_san_id', 'trang_thai'], 'idx_thanh_toan_don_trang_thai');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE thanh_toan ADD CONSTRAINT chk_thanh_toan_so_tien CHECK (so_tien > 0)');
            DB::statement("ALTER TABLE thanh_toan ADD CONSTRAINT chk_thanh_toan_cong CHECK (cong_thanh_toan IN ('vnpay', 'tien_mat_tai_san'))");
            DB::statement("ALTER TABLE thanh_toan ADD CONSTRAINT chk_thanh_toan_loai CHECK (loai_thanh_toan IN ('dat_coc', 'thanh_toan_con_lai'))");
            DB::statement("ALTER TABLE thanh_toan ADD CONSTRAINT chk_thanh_toan_trang_thai CHECK (trang_thai IN ('khoi_tao', 'thanh_cong', 'that_bai', 'het_han'))");
        }

        Schema::create('hoan_coc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_san_id')
                ->constrained('dat_san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('thanh_toan_id')
                ->nullable()
                ->constrained('thanh_toan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->decimal('so_tien_coc', 12, 0);
            $table->decimal('so_tien_hoan', 12, 0);
            $table->string('phuong_thuc', 30)->default('chuyen_khoan_thu_cong');
            $table->string('trang_thai', 30)->default('cho_xu_ly');
            $table->string('ma_hoan_tien_cong', 64)->nullable();
            $table->string('ly_do', 500);
            $table->foreignId('nguoi_xu_ly_id')
                ->nullable()
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamp('thoi_diem_hoan')->nullable();
            $table->timestamps();

            $table->index(['dat_san_id', 'trang_thai'], 'idx_hoan_coc_don');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE hoan_coc ADD CONSTRAINT chk_hoan_coc_tien CHECK (so_tien_coc >= 0 AND so_tien_hoan >= 0 AND so_tien_hoan <= so_tien_coc)');
            DB::statement("ALTER TABLE hoan_coc ADD CONSTRAINT chk_hoan_coc_phuong_thuc CHECK (phuong_thuc IN ('vnpay_sandbox', 'chuyen_khoan_thu_cong', 'khong_hoan'))");
            DB::statement("ALTER TABLE hoan_coc ADD CONSTRAINT chk_hoan_coc_trang_thai CHECK (trang_thai IN ('cho_xu_ly', 'da_hoan_qua_cong', 'da_xac_nhan_ngoai_cong', 'tu_choi_mat_coc'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hoan_coc');
        Schema::dropIfExists('thanh_toan');
    }
};
