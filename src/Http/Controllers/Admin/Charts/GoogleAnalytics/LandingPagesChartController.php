<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics;

use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

class LandingPagesChartController extends Controller
{
    public function index(): JsonResponse
    {
        $metrics = [
            'sessions',
            'engagedSessions',
        ];

        $landingPages = Analytics::get(
            Period::days(7),
            $metrics,
            dimensions: ['landingPage'],
            maxResults: 25,
            orderBy: [OrderBy::metric('sessions')],
        );

        return response()->json([
            'header' => [
                ['title' => 'First page of the visit'],
                ['title' => 'Visits'],
                ['title' => 'Engaged'],
            ],
            'data' => $landingPages->toArray(),
        ]);

    }
}
