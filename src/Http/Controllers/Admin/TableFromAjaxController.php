<?php

namespace Amplify\System\Backend\Http\Controllers\Admin;

use Backpack\CRUD\app\Http\Controllers\CrudController;
use Illuminate\Http\JsonResponse;

class TableFromAjaxController extends CrudController
{
    /**
     * Respond to AJAX calls with the table header, data and footer.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        // Dummy data - replace with real queries later.
        return response()->json([
            'header' => [
                ['title' => 'Channel'],
                ['title' => 'Visits'],
                ['title' => 'Orders'],
                ['title' => 'Revenue'],
            ],
            'data' => [
                [
                    'channel' => 'Direct',
                    'visits' => ['value' => '420', 'class' => 'text-primary'],
                    'orders' => '35',
                    'revenue' => ['value' => '$4,250.00', 'class' => 'text-success font-weight-bold'],
                ],
                [
                    'channel' => 'Organic Search',
                    'visits' => ['value' => '1,180', 'class' => 'text-primary'],
                    'orders' => '96',
                    'revenue' => ['value' => '$11,320.00', 'class' => 'text-success font-weight-bold'],
                ],
                [
                    'channel' => 'Referral',
                    'visits' => ['value' => '260', 'class' => 'text-primary'],
                    'orders' => '18',
                    'revenue' => ['value' => '$2,105.00', 'class' => 'text-success font-weight-bold'],
                ],
                [
                    'channel' => 'Social',
                    'visits' => ['value' => '590', 'class' => 'text-primary'],
                    'orders' => '41',
                    'revenue' => ['value' => '$3,980.00', 'class' => 'text-success font-weight-bold'],
                ],
                [
                    'channel' => 'Email',
                    'visits' => ['value' => '310', 'class' => 'text-primary'],
                    'orders' => '27',
                    'revenue' => ['value' => '$2,870.00', 'class' => 'text-success font-weight-bold'],
                ],
            ],
            'footer' => [
                ['value' => 'Total', 'class' => 'font-weight-bold'],
                ['value' => '2,760', 'class' => 'font-weight-bold'],
                ['value' => '217', 'class' => 'font-weight-bold'],
                ['value' => '$24,525.00', 'class' => 'font-weight-bold text-success'],
            ],
        ]);
    }
}
