<?php

namespace App\Http\Controllers;

use App\Metrics\PrometheusRegistry;
use Illuminate\Http\Response;
use Prometheus\RenderTextFormat;

class MetricsController extends Controller
{
    /**
     * Expose Prometheus metrics in text exposition format.
     */
    public function __invoke(PrometheusRegistry $prometheus): Response
    {
        return response($prometheus->render(), 200)
            ->header('Content-Type', RenderTextFormat::MIME_TYPE);
    }
}
