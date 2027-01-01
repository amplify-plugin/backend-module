<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics;

use Amplify\System\Backend\Http\Controllers\Admin\Charts\ChartController;
use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

class VisitsPerCountryChartController extends ChartController
{
    public function setup()
    {
        $this->chart = new Chart;

        // AJAX route for chart data
        $this->chart->load(backpack_url('charts/google-analytics/visits-per-country'));

        $this->chart->minimalist(false);
        $this->chart->displayLegend(false);

        // Horizontal bars (Chart.js 4: indexAxis = y)
        $this->chart->options(['indexAxis' => 'y']);

        $visitsPerCountry = Analytics::get(
            period: Period::days(30),
            metrics: ['sessions'],
            dimensions: ['country'],
            maxResults: 100,
            orderBy: [OrderBy::metric('sessions', false),]
        )->toArray();

        $this->chart->labels(array_column($visitsPerCountry, 'country'));

        $this->chart->dataset('Visits per country', 'pie', array_column($visitsPerCountry, 'sessions'));

    }

    /**
     * Respond to AJAX calls with all the chart data points.
     */
    public function data()
    {

    }
}
