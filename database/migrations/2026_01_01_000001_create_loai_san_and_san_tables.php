<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loai_san', function (Blueprint $table) {
            $table->id();
            $table->string('ma', 20)->unique();
            $table->string('ten', 100)->unique();
            $table->string('ten_khong_dau', 100)->index();
            $table->text('mo_ta')->nullable();
            $table->string('hinh_anh', 500)->nullable();
            $table->boolean('trang_thai')->default(true);
            $table->timestamps();
        });

        Schema::create('san', function (Blueprint $table) {
            $table->id();
            $table->string('ma_san', 20)->unique();
            $table->foreignId('loai_san_id')
                ->constrained('loai_san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('ten', 150);
            $table->string('ten_khong_dau', 150)->index();
            $table->string('khu_vuc', 100);
            $table->unsignedTinyInteger('suc_chua')->default(10);
            $table->text('mo_ta');
            $table->string('hinh_anh', 500);
            $table->string('trang_thai', 30)->default('hoat_dong');
            $table->timestamps();

            $table->index(['loai_san_id', 'trang_thai'], 'idx_san_loai_trang_thai');
            $table->index('ten', 'idx_san_ten');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE san ADD CONSTRAINT chk_san_suc_chua CHECK (suc_chua >= 2)");
            DB::statement("ALTER TABLE san ADD CONSTRAINT chk_san_trang_thai CHECK (trang_thai IN ('hoat_dong', 'bao_tri', 'ngung_hoat_dong'))");
        }

        Schema::create('tien_ich', function (Blueprint $table) {
            $table->id();
            $table->string('ten', 100)->unique();
            $table->string('bieu_tuong', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('san_tien_ich', function (Blueprint $table) {
            $table->foreignId('san_id')
                ->constrained('san')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('tien_ich_id')
                ->constrained('tien_ich')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->primary(['san_id', 'tien_ich_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('san_tien_ich');
        Schema::dropIfExists('tien_ich');
        Schema::dropIfExists('san');
        Schema::dropIfExists('loai_san');
    }
};
