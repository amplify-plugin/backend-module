<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts;

use Backpack\CRUD\app\Http\Controllers\ChartController as BackpackChartController;

class ChartController extends BackpackChartController
{
    /**
     * Charts 8 renders with Chart.js 4. Backpack still points Chart.js widgets at 2.9.4.
     */
    protected function setLibraryFilePathFromDatasetType($dataset)
    {
        parent::setLibraryFilePathFromDatasetType($dataset);

        if ($dataset === 'ConsoleTVs\Charts\Classes\Chartjs\Dataset') {
            $this->setLibraryFilePath('https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js');
        }
    }
}
