<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabang', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->text('filename');
            $table->text('sha256');
            $table->dateTime('uploaded_at');
            $table->integer('rows_ok');
            $table->integer('rows_skipped');
        });

        DB::statement(DB::getDriverName() === 'mysql'
            ? 'CREATE UNIQUE INDEX cabang_nama_lower_unique ON cabang ((lower(nama)))'
            : 'CREATE UNIQUE INDEX cabang_nama_lower_unique ON cabang (lower(nama))');
    }

    public function down(): void
    {
        Schema::dropIfExists('cabang');
    }
};
