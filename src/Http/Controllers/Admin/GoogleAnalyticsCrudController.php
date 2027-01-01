<?php

namespace Amplify\System\Backend\Http\Controllers\Admin;

use Amplify\System\Abstracts\BackpackCustomCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics\VisitsPerChannelChartController;
use Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics\VisitsPerCountryChartController;
use Amplify\System\Backend\Models\SystemConfiguration;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;
use Backpack\CRUD\app\Library\Widget;
use Prologue\Alerts\Facades\Alert;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\Period;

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

        $this->data['tab'] = request('tab', 'overview');

        $this->data['tabs'] = [
            'overview' => 'Overview',
            'traffic' => 'Traffic',
            'pages' => 'Pages',
            'Audience' => 'Audience',
            'events' => 'Events',
            'tag-manager' => 'Tag Manager'
        ];

        $this->loadTrafficWidgets();
        $this->loadPagesWidgets();
        $this->loadAudienceWidgets();
        $this->loadEventsWidgets();
        $this->loadTagManagerWidgets();
        $this->loadOverviewWidgets();

        $this->crud->setListView("backend::pages.analytics.google");
    }

    private function loadTagManagerWidgets()
    {

    }

    private function loadEventsWidgets()
    {
        Widget::add([
            'type' => 'div',
            'class' => 'd-grid',
            'section' => 'pages',
            'content' => [
                [
                    'type' => 'alert',
                    'class' => 'alert alert-info mb-4',
                    'heading' => 'Visiting Pages',
                    'content' => '<b>Most viewed pages</b> shows every page people looked at. <b>Landing pages</b> are the first page of a visit: the page that has to make a good first impression.',
                    'wrapper' => ['class' => 'w-100'],
                    'section' => 'pages',
                ],
                [
                    'type' => 'table_from_ajax',
                    'name' => 'most_viewed_pages',
                    'section' => 'pages',
                    'url' => backpack_url('charts/google-analytics/most-viewed-pages'),
                    'wrapper' => ['class' => 'w-100'],
                    'content' => [
                        'header' => '<b>Most viewed pages</b>',
                    ],
                ],
                [
                    'type' => 'table_from_ajax',
                    'name' => 'landing_pages',
                    'section' => 'pages',
                    'wrapper' => ['class' => 'w-100'],
                    'url' => backpack_url('charts/google-analytics/landing-pages'),
                    'content' => [
                        'header' => '<b>Landing Pages</b>'
                    ],
                ]
            ]
        ]);
    }

    private function loadAudienceWidgets()
    {

    }

    private function loadPagesWidgets()
    {
        Widget::add([
            'type' => 'div',
            'class' => 'd-grid',
            'section' => 'events',
            'content' => [
                [
                    'type' => 'alert',
                    'class' => 'alert alert-info mb-4',
                    'heading' => 'Events',
                    'content' => 'GA4 records everything as an <b>event</b>: a page view, a scroll, a click, a purchase. Some are recorded automatically, others are sent by your site or by Tag Manager. Events you marked as <b>key events</b> are the results you care about.',
                    'wrapper' => ['class' => 'w-100'],
                    'section' => 'pages',
                ],
                [
                    'type' => 'table_from_ajax',
                    'name' => 'event_traffics',
                    'section' => 'events',
                    'url' => backpack_url('charts/google-analytics/event-traffic'),
                    'wrapper' => ['class' => 'w-100'],
                    'content' => [
                        'header' => '<b>All events</b>',
                    ],
                ],
            ]
        ]);
    }

    private function loadTrafficWidgets()
    {
        Widget::add([
            'type' => 'div',
            'class' => 'row',
            'section' => 'traffic',
            'content' => [
                [
                    'type' => 'alert',
                    'class' => 'alert alert-info mb-4',
                    'heading' => 'Visitors Traffic Sources',
                    'content' => 'How people found the site. GA4 sorts every visit into a channel (a broad group like “Organic Search”) and records the exact source / medium (like “google / organic” or “newsletter / email”).',
                    'wrapper' => ['class' => 'col-12'],
                    'section' => 'traffic',
                ],
                [
                    'type' => 'chart',
                    'name' => 'visits_per_channel',
                    'section' => 'traffic',
                    'controller' => VisitsPerChannelChartController::class,
                    'class' => 'card',
                    'wrapper' => ['class' => 'col-md-6'],
                    'content' => [
                        'header' => '<b>Visits by channel</b>',
                    ],
                ],
                [
                    'type' => 'chart',
                    'name' => 'visits_per_country',
                    'section' => 'traffic',
                    'controller' => VisitsPerCountryChartController::class,
                    'class' => 'card',
                    'wrapper' => ['class' => 'col-md-6'],
                    'content' => [
                        'header' => '<b>Visits by country</b>',
                    ],
                ],
                [
                    'type' => 'table_from_ajax',
                    'name' => 'traffic_per_channel',
                    'class' => 'card',
                    'section' => 'traffic',
                    'wrapper' => ['class' => 'col-12'],
                    'url' => backpack_url('charts/google-analytics/traffics-per-channel'),
                    'content' => [
                        'header' => '<b>Channels</b>'
                    ],
                ],
                [
                    'type' => 'table_from_ajax',
                    'class' => 'card',
                    'name' => 'source_traffic',
                    'section' => 'traffic',
                    'wrapper' => ['class' => 'col-12'],
                    'url' => backpack_url('charts/google-analytics/source-traffic'),
                    'content' => [
                        'header' => '<b>Source / Medium</b>'
                    ],
                ],
            ]
        ]);
    }

    private function loadOverviewWidgets()
    {

    }
}
