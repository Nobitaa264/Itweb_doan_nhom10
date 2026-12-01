<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khung_gio', function (Blueprint $table) {
            $table->id();
            $table->string('ma', 20)->unique();
            $table->string('ten', 50);
            $table->time('gio_bat_dau');
            $table->time('gio_ket_thuc');
            $table->unsignedTinyInteger('thu_tu')->unique();
            $table->boolean('la_gio_vang')->default(false);
            $table->boolean('trang_thai')->default(true);
            $table->timestamps();

            $table->unique(['gio_bat_dau', 'gio_ket_thuc'], 'uq_khung_gio_thoi_gian');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE khung_gio ADD CONSTRAINT chk_khung_gio_hop_le CHECK (gio_ket_thuc > gio_bat_dau)');
        }

        Schema::create('bang_gia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loai_san_id')
                ->constrained('loai_san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('khung_gio_id')
                ->constrained('khung_gio')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('nhom_ngay', 20);
            $table->decimal('don_gia', 12, 0);
            $table->string('ghi_chu', 255)->nullable();
            $table->boolean('trang_thai')->default(true);
            $table->timestamps();

            $table->unique(['loai_san_id', 'khung_gio_id', 'nhom_ngay'], 'uq_bang_gia_quy_tac');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE bang_gia ADD CONSTRAINT chk_bang_gia_nhom_ngay CHECK (nhom_ngay IN ('ngay_thuong', 'cuoi_tuan'))");
            DB::statement('ALTER TABLE bang_gia ADD CONSTRAINT chk_bang_gia_don_gia CHECK (don_gia > 0)');
        }

        Schema::create('khoa_san', function (Blueprint $table) {
            $table->id();
            $table->foreignId('san_id')
                ->constrained('san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('ngay');
            $table->foreignId('khung_gio_id')
                ->nullable()
                ->constrained('khung_gio')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('ly_do', 255);
            $table->foreignId('nguoi_tao_id')
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('trang_thai', 20)->default('dang_khoa');
            $table->timestamps();

            $table->index(['san_id', 'ngay', 'trang_thai'], 'idx_khoa_san_tra_cuu');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE khoa_san ADD CONSTRAINT chk_khoa_san_trang_thai CHECK (trang_thai IN ('dang_khoa', 'da_mo'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('khoa_san');
        Schema::dropIfExists('bang_gia');
        Schema::dropIfExists('khung_gio');
    }
};
