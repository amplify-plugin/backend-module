<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics;

use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

class MostViewedPagesChartController extends Controller
{
    public function index(): JsonResponse
    {
        $metrics = [
            'screenPageViews',
            'activeUsers',
            'userEngagementDuration',
        ];

        $mostViewedPages = Analytics::get(
            Period::days(7),
            $metrics,
            dimensions: ['pagePath', 'pageTitle'],
            maxResults: 25,
            orderBy: [OrderBy::metric('screenPageViews')],
        );

        return response()->json([
            'header' => [
                ['title' => 'Page'],
                ['title' => 'Views'],
                ['title' => 'Users'],
                ['title' => 'Time per user']
            ],
            'data' => $mostViewedPages->map(function ($item) {
                $item['pagePath'] = $item['pagePath'] . "<br><smal class='text-muted'>{$item['pageTitle']}</smal>";
                unset($item['pageTitle']);
                return $item;
            })->toArray(),
        ]);

    }
}
