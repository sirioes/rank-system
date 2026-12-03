<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Cabang\Query\CabangQuery;
use App\Http\Resources\DashboardResource;

final class DashboardController
{
    public function summary(CabangQuery $cabangQuery): DashboardResource
    {
        return new DashboardResource($cabangQuery->ringkasanDashboard());
    }
}
