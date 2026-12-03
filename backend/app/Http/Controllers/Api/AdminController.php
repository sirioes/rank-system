<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Admin\BersihkanData;
use App\Application\Exceptions\KonfirmasiSalahException;
use App\Http\Requests\BersihkanDataRequest;
use App\Http\Resources\HasilBersihkanResource;

final class AdminController
{
    /**
     * @throws KonfirmasiSalahException
     */
    public function bersihkanData(BersihkanDataRequest $request, BersihkanData $bersihkanData): HasilBersihkanResource
    {
        return new HasilBersihkanResource($bersihkanData->handle($request->konfirmasi()));
    }
}
