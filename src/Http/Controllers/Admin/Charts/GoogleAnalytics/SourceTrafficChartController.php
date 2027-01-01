<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics;

use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

class SourceTrafficChartController extends Controller
{
    public function index(): JsonResponse
    {
        $metrics = ['sessions', 'activeUsers', 'newUsers', 'engagedSessions', 'screenPageViews',];

        $trafficPerSource = Analytics::get(
            Period::days(7),
            $metrics,
            dimensions: ['sessionSourceMedium'],
            maxResults: 25,
            orderBy: [OrderBy::metric('sessions')],
        );

        return response()->json([
            'header' => [
                ['title' => 'Source / medium'],
                ['title' => 'Visits'],
                ['title' => 'Users'],
                ['title' => 'New Users'],
                ['title' => 'Engaged'],
                ['title' => 'Views'],
            ],
            'data' => $trafficPerSource->toArray(),
//            'footer' => [
//                ['value' => 'Total', 'class' => 'font-weight-bold'],
//                ['value' => '2,760', 'class' => 'font-weight-bold'],
//                ['value' => '217', 'class' => 'font-weight-bold'],
//                ['value' => '$24,525.00', 'class' => 'font-weight-bold text-success'],
//            ],
        ]);

    }
}
