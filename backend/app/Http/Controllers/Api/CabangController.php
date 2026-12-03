<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Cabang\HapusCabang;
use App\Application\Cabang\Query\CabangQuery;
use App\Application\Cabang\Query\DetailCabang;
use App\Application\Cabang\Query\RankingQuery;
use App\Application\Cabang\UnggahCabang;
use App\Application\Exceptions\CabangSudahAdaException;
use App\Application\Exceptions\CabangTidakDitemukanException;
use App\Application\Exceptions\FileBukanXlsxException;
use App\Application\Exceptions\FileTerlaluBesarException;
use App\Application\Exceptions\HeaderTidakDitemukanException;
use App\Application\Exceptions\NamaCabangTidakValidException;
use App\Application\Exceptions\TerlaluBanyakBarisException;
use App\Application\Exceptions\TidakAdaBarisValidException;
use App\Http\Requests\HalamanRequest;
use App\Http\Requests\UploadCabangRequest;
use App\Http\Resources\CabangListResource;
use App\Http\Resources\CatatanResource;
use App\Http\Resources\DetailCabangResource;
use App\Http\Resources\RankingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class CabangController
{
    public function __construct(private readonly CabangQuery $cabangQuery) {}

    public function index(): CabangListResource
    {
        return new CabangListResource($this->cabangQuery->daftar());
    }

    /**
     * @throws FileBukanXlsxException
     * @throws FileTerlaluBesarException
     * @throws CabangSudahAdaException
     * @throws NamaCabangTidakValidException
     * @throws HeaderTidakDitemukanException
     * @throws TidakAdaBarisValidException
     * @throws TerlaluBanyakBarisException
     */
    public function store(UploadCabangRequest $request, UnggahCabang $unggahCabang): JsonResponse
    {
        set_time_limit(config()->integer('rekap.max_process_seconds'));

        $hasil = $unggahCabang->handle($request->toCommand());

        return (new DetailCabangResource($this->detail($hasil->id), $hasil->peringatan))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * @throws CabangTidakDitemukanException
     */
    public function show(int $id): DetailCabangResource
    {
        return new DetailCabangResource($this->detail($id));
    }

    /**
     * @throws CabangTidakDitemukanException
     */
    public function destroy(int $id, HapusCabang $hapusCabang): Response
    {
        $hapusCabang->handle($id);

        return response()->noContent();
    }

    /**
     * @throws CabangTidakDitemukanException
     */
    public function ranking(int $id, HalamanRequest $request, RankingQuery $rankingQuery): RankingResource
    {
        $detail = $this->detail($id);

        return new RankingResource(
            $rankingQuery->ranking($id, $request->searchTerm(), $request->page(), $request->pageSize()),
            $detail->ringkasan->totalScaled,
        );
    }

    public function catatan(int $id, HalamanRequest $request): CatatanResource
    {
        if (! $this->cabangQuery->exists($id)) {
            throw new CabangTidakDitemukanException;
        }

        return new CatatanResource($this->cabangQuery->catatan($id, $request->page(), $request->pageSize()));
    }

    private function detail(int $id): DetailCabang
    {
        return $this->cabangQuery->detail($id) ?? throw new CabangTidakDitemukanException;
    }
}
