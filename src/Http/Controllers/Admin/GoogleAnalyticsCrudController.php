<?php

namespace Amplify\System\Backend\Http\Controllers\Admin;

use Amplify\System\Abstracts\BackpackCustomCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics\VisitsPerChannelChartController;
use Amplify\System\Backend\Models\SystemConfiguration;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;
use Backpack\CRUD\app\Library\Widget;
use Prologue\Alerts\Facades\Alert;

/**
 * Class GoogleAnalyticsCrudController
 * @package App\Http\Controllers\Admin
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class GoogleAnalyticsCrudController extends BackpackCustomCrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;

    /**
     * Configure the CrudPanel object. Apply settings to all operations.
     *
     * @return void
     */
    public function setup()
    {
        CRUD::setModel(SystemConfiguration::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/google-analytics');
        CRUD::setEntityNameStrings('google-analytics', 'google analytics');
    }

    /**
     * Define what happens when the List operation is loaded.
     *
     * @see  https://backpackforlaravel.com/docs/crud-operation-list-entries
     * @return void
     */
    protected function setupListOperation()
    {
        if (empty(config('amplify.google.google_analytics_client_id')) ||
            empty(config('amplify.google.google_analytics_client_id'))) {
            Alert::error('Google analytics report required credentials are missing.')->flash();
            return redirect()->intended(backpack_url('dashboard'));
        }

        Widget::add([
            'type' => 'div',
            'class' => 'd-grid',
            'section' => 'traffic',
            'content' => [
                [
                    'type' => 'chart',
                    'name' => 'visits_per_channel',
                    'section' => 'traffic',
                    'controller' => VisitsPerChannelChartController::class,
                    'class' => 'card',
                    'wrapper' => ['class' => 'w-100'],
                    'content' => [
                        'header' => '<b>Visits by channel</b>',
                    ],
                ],
                [
                    'type' => 'table_from_ajax',
                    'class' => 'card',
                    'section' => 'traffic',
                    'wrapper' => ['class' => 'w-100'],
                    'url' => backpack_url('table-from-ajax'),
                    'content' => [
                        'header' => '<b>Channels</b>'
                    ],
                ],
                [
                    'type' => 'chart',
                    'name' => 'source_medium',
                    'section' => 'traffic',
                    'controller' => VisitsPerChannelChartController::class,
                    'class' => 'card',
                    'wrapper' => ['class' => 'w-100'],
                    'content' => [
                        'header' => '<b>Source/medium</b>',
                    ],
                ],
            ]
        ]);

        $this->crud->setListView("backend::pages.analytics.google");
    }
}
