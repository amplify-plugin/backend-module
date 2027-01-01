<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics;

use Amplify\System\Backend\Http\Controllers\Admin\Charts\ChartController;
use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\Period;

class VisitsPerChannelChartController extends ChartController
{
    private array $channels = [
        'Direct' => 0,
        'Organic Search' => 0,
        'Referral' => 0,
        'Affiliates' => 0,
        'AI Assistant' => 0,
        'Audio' => 0,
        'Cross-network' => 0,
        'Display' => 0,
        'Email' => 0,
        'Mobile Push Notifications' => 0,
        'Organic Shopping' => 0,
        'Organic Social' => 0,
        'Organic Video' => 0,
        'Paid Other' => 0,
        'Paid Search' => 0,
        'Paid Shopping' => 0,
        'Paid Social' => 0,
        'Paid Video' => 0,
        'SMS' => 0,
        'Unassigned' => 0,
    ];

    public function setup()
    {
        $this->chart = new Chart;

        // AJAX route for chart data
        $this->chart->load(backpack_url('charts/google-analytics/visits-per-channel'));

        $this->chart->minimalist(false);
        $this->chart->displayLegend(false);

        // Horizontal bars (Chart.js 4: indexAxis = y)
        $this->chart->options(['indexAxis' => 'y']);

        $visitsPerChannel = Analytics::get(
            period: Period::days(7),
            metrics: ['sessions'],
            dimensions: ['sessionDefaultChannelGroup'],
            maxResults: 100
        );

        $dataset = [
            'labels' => array_keys($this->channels),
            'count' => array_values($this->channels),
        ];

        $visits = [];

        foreach ($visitsPerChannel as $visit) {
            $visits[$visit['sessionDefaultChannelGroup']] = $visit['sessions'];
        }

        foreach ($dataset['labels'] as $key => $label) {
            $dataset['count'][$key] = $visits[$label] ?? 0;
        }


        $this->chart->labels($dataset['labels']);

        $this->chart->dataset('Visits per channel', 'bar', $dataset['count']);

    }

    /**
     * Respond to AJAX calls with all the chart data points.
     */
    public function data()
    {

    }
}
