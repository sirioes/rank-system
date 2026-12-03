<?php

declare(strict_types=1);

namespace App\Http\Errors;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class ForeignOriginException extends AccessDeniedHttpException {}
