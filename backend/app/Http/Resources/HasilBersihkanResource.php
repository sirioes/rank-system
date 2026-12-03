<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Admin\HasilBersihkan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class HasilBersihkanResource extends JsonResource
{
    public function __construct(private readonly HasilBersihkan $hasil)
    {
        parent::__construct($hasil);
    }

    /**
     * @return array{cabang_dihapus: int, baris_dihapus: int}
     */
    public function toArray(Request $request): array
    {
        return self::counts($this->hasil);
    }

    /**
     * @return array{cabang_dihapus: int, baris_dihapus: int}
     */
    private static function counts(HasilBersihkan $hasil): array
    {
        return ['cabang_dihapus' => $hasil->cabangDihapus, 'baris_dihapus' => $hasil->barisDihapus];
    }
}
