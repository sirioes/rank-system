<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'cabang', timestamps: false)]
#[Fillable(['nama', 'filename', 'sha256', 'uploaded_at', 'rows_ok', 'rows_skipped'])]
final class Cabang extends Model
{
    /**
     * @return HasMany<Transaksi, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    /**
     * @return HasMany<Catatan, $this>
     */
    public function catatan(): HasMany
    {
        return $this->hasMany(Catatan::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'immutable_datetime',
            'rows_ok' => 'integer',
            'rows_skipped' => 'integer',
        ];
    }
}
