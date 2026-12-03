<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cabang_id')->constrained('cabang')->cascadeOnDelete();
            $table->integer('row_no');
            $table->text('telp');
            $table->text('nama')->default('');
            $table->bigInteger('total_scaled');
            $table->index(['cabang_id', 'telp']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
