<?php

namespace Amplify\System\Backend\Http\Controllers\Admin\Charts\GoogleAnalytics;

use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

class EventTrafficChartController extends Controller
{
    private array $events = [
        // Standard events
        'page_view' => 'A page was viewed.',
        'session_start' => 'A new session started.',
        'first_visit' => 'A user visited the website for the first time.',
        'user_engagement' => 'A user actively engaged with the website.',
        'scroll' => 'A user scrolled approximately 90% of a page.',
        'click' => 'A user clicked an outbound link.',
        'file_download' => 'A user downloaded a file.',
        'search' => 'A user performed a search.',
        'view_search_results' => 'Search results were displayed.',
        'sign_up' => 'A user registered for an account.',
        'login' => 'A user logged into an account.',
        'share' => 'A user shared content.',
        'generate_lead' => 'A user submitted information to express interest in a product or service.',
        'contact' => 'A user contacted the business.',

        // Ecommerce events
        'view_item_list' => 'A user viewed a list of products. (Shop Event)',
        'select_item' => 'A user selected a product from a product list. (Shop Event)',
        'view_item' => 'A user viewed a product detail page. (Shop Event)',
        'add_to_wishlist' => 'A user added a product to their wishlist. (Shop Event)',
        'add_to_cart' => 'A user added a product to their shopping cart. (Shop Event)',
        'remove_from_cart' => 'A user removed a product from their shopping cart. (Shop Event)',
        'view_cart' => 'A user viewed their shopping cart. (Shop Event)',
        'begin_checkout' => 'A user started the checkout process. (Shop Event)',
        'add_shipping_info' => 'A user submitted shipping information during checkout. (Shop Event)',
        'add_payment_info' => 'A user submitted payment information during checkout. (Shop Event)',
        'purchase' => 'A user completed a purchase. (Shop Event)',
        'refund' => 'A purchase was refunded. (Shop Event)',
        'view_promotion' => 'A user viewed a promotional offer. (Shop Event)',
        'select_promotion' => 'A user selected a promotional offer. (Shop Event)',
    ];

    public function index(): JsonResponse
    {
        $eventTraffics = Analytics::get(
            Period::days(7),
            ['eventCount', 'sessions', 'activeUsers', 'newUsers', 'engagedSessions'],
            dimensions: ['eventName'],
            maxResults: 100,
            orderBy: [OrderBy::metric('eventCount')],
        );

        return response()->json([
            'header' => [
                ['title' => 'Event'],
                ['title' => 'Count'],
                ['title' => 'Visits'],
                ['title' => 'Active Users'],
                ['title' => 'New Users'],
                ['title' => 'Engaged'],
            ],
            'data' => $eventTraffics->map(function ($item) {
                $message = $item['eventName'];

                if(isset($this->events[$message])) {
                    $message .= "<br><small class='text-muted'>" . $this->events[$item['eventName']] . "</small>";
                }

                $item['eventName'] = $message;

                return $item;
            })->toArray(),
//            'footer' => [
//                ['value' => 'Total', 'class' => 'font-weight-bold'],
//                ['value' => '2,760', 'class' => 'font-weight-bold'],
//                ['value' => '217', 'class' => 'font-weight-bold'],
//                ['value' => '$24,525.00', 'class' => 'font-weight-bold text-success'],
//            ],
        ]);

    }
}
