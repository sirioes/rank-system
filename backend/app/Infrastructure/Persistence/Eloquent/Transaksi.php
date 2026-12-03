<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'transaksi', timestamps: false)]
#[Fillable(['cabang_id', 'row_no', 'telp', 'nama', 'total_scaled'])]
final class Transaksi extends Model
{
    /**
     * @return BelongsTo<Cabang, $this>
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_no' => 'integer',
            'telp' => 'string',
            'total_scaled' => 'integer',
        ];
    }
}
