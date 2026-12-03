<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table): void {
            $table->index(['cabang_id', 'telp', 'total_scaled', 'nama'], 'transaksi_ranking_index');
            $table->dropIndex(['cabang_id', 'telp']);
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table): void {
            $table->index(['cabang_id', 'telp']);
            $table->dropIndex('transaksi_ranking_index');
        });
    }
};
