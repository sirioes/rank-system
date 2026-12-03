<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Cabang\UnggahCabang;
use App\Application\Cabang\UnggahCabangCommand;
use App\Application\Cabang\UploadLimits;
use App\Application\Exceptions\FileBukanXlsxException;
use App\Application\Exceptions\FileTerlaluBesarException;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

final class UploadCabangRequest extends FormRequest
{
    private const array SIZE_ERRORS = [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE];

    private const int MAX_FILENAME_LENGTH = 255;

    private const string CONTROL_CHARACTERS = '/\p{Cc}/u';

    private const string INVALID_FILENAME = 'Nama file terlalu panjang atau berisi karakter yang tidak valid.';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file'],
            'nama' => ['nullable', 'string', 'max:'.UnggahCabang::MAX_NAMA_LENGTH],
            'timpa' => ['nullable', 'in:0,1,true,false'],
        ];
    }

    public function toCommand(): UnggahCabangCommand
    {
        $file = $this->file('file');
        $path = $file instanceof UploadedFile ? $file->getRealPath() : false;
        if (! $file instanceof UploadedFile || $path === false) {
            throw new FileBukanXlsxException;
        }

        return new UnggahCabangCommand(
            $path,
            $file->getClientOriginalName(),
            $this->string('nama')->toString(),
            $this->boolean('timpa'),
        );
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $file = $this->file('file');
                if (! $file instanceof UploadedFile) {
                    return;
                }
                $name = $file->getClientOriginalName();
                if (mb_strlen($name) > self::MAX_FILENAME_LENGTH || preg_match(self::CONTROL_CHARACTERS, $name) !== 0) {
                    $validator->errors()->add('file', self::INVALID_FILENAME);
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $file = $this->file('file');
        if ($file instanceof UploadedFile && in_array($file->getError(), self::SIZE_ERRORS, true)) {
            throw FileTerlaluBesarException::upload(app(UploadLimits::class)->maxUploadMegabytes);
        }
    }
}
