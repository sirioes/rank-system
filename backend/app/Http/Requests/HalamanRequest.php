<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class HalamanRequest extends FormRequest
{
    public const int DEFAULT_PAGE_SIZE = 50;

    public const int MAX_PAGE_SIZE = 200;

    public const int MAX_PAGE = 1000000;

    private const int MAX_QUERY_LENGTH = 100;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PAGE],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PAGE_SIZE],
            'q' => ['nullable', 'string', 'max:'.self::MAX_QUERY_LENGTH],
        ];
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }

    public function pageSize(): int
    {
        return $this->integer('page_size', self::DEFAULT_PAGE_SIZE);
    }

    public function searchTerm(): ?string
    {
        $q = trim($this->string('q')->toString());

        return $q === '' ? null : $q;
    }
}
