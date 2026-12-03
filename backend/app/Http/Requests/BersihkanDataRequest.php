<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BersihkanDataRequest extends FormRequest
{
    public const string PATH = 'api/v1/admin/bersihkan-data';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function konfirmasi(): ?string
    {
        $konfirmasi = $this->post('konfirmasi');

        return is_string($konfirmasi) ? $konfirmasi : null;
    }
}
