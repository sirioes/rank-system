<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catatan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cabang_id')->constrained('cabang')->cascadeOnDelete();
            $table->integer('row_no');
            $table->text('keterangan');
            $table->text('isi_asli');
            $table->index(['cabang_id', 'row_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan');
    }
};
