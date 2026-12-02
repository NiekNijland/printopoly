<?php

declare(strict_types=1);

namespace App\Http\Controllers\Health\Health;

use App\Modules\Health\Enums\HealthStatus;
use App\Modules\Health\Services\HealthService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ShowController
{
    public function __invoke(Request $request, HealthService $health): Response
    {
        $report = $health->report();
        $status = $report->status === HealthStatus::OK ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE;
        $response = $report->toResponse($request)->setStatusCode($status);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
