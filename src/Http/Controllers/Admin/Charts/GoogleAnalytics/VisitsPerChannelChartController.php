<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics;

use Amplify\System\Backend\Http\Controllers\Admin\Charts\ChartController;
use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Illuminate\Http\JsonResponse;

class VisitsPerChannelChartController extends ChartController
{
    public function setup()
    {
        $this->chart = new Chart;

        // Placeholder channels - swap for real data source later.
        $labels = ['Direct', 'Organic Search', 'Referral', 'Social', 'Email', 'Paid Ads'];

        $this->chart->labels($labels);

        // AJAX route for chart data
        $this->chart->load(backpack_url('charts/google-analytics/visits-per-channel'));

        $this->chart->minimalist(false);
        $this->chart->displayLegend(false);

        // Horizontal bars (Chart.js 4: indexAxis = y)
        $this->chart->options(['indexAxis' => 'y']);
    }

    /**
     * Respond to AJAX calls with all the chart data points.
     *
     */
    public function data()
    {
        $data = [420, 1180, 260, 590, 310, 175];

        $this->chart->dataset('Visits', 'bar', $data);
    }
}
