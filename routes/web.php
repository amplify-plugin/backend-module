<?php

// --------------------------
// Custom Backpack Routes
// --------------------------
// This route file is loaded automatically by Backpack\Base.
// Routes you generate using Backpack\Generators will be placed here.

use Amplify\System\Backend\Http\Controllers\Admin\BulkProductImageUpdateController;
use Amplify\System\Backend\Http\Controllers\Admin\ContactCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\CustomerGroupCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\EventActionCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\EventVariableCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\ClassificationCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\ProductCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\ServerInfoController;
use Amplify\System\Backend\Http\Controllers\Admin\SiteCrudController;
use Amplify\System\Backend\Http\Controllers\Admin\SystemConfigurationCrudController;
use Amplify\System\Backend\Http\Controllers\AlexusmaiFileManagerController;
use Amplify\System\Cms\Http\Controllers\PageCrudController;
use Amplify\System\Marketing\Http\Controllers\CampaignCrudController;
use Amplify\System\Utility\Http\Controllers\FailedJobCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::group(['namespace' => 'Amplify\System\Backend\Http\Controllers\Admin'], function () {
    Route::get('force-reset-password/{user}', 'Auth\ForceUpdatePasswordController@edit')
        ->name('admin.force-password.reset')->withoutMiddleware('admin_password_reset_required');

    Route::post('force-reset-password/{user}', 'Auth\ForceUpdatePasswordController@update')
        ->withoutMiddleware('admin_password_reset_required');

    Route::get('logout', function () {
        backpack_auth()->logout();
        request()->session()->regenerateToken();

        return redirect()->route('backpack.auth.login');
    });

    // custom admin routes
    Route::crud('attribute', 'AttributeCrudController');
    Route::crud('attributevalue', 'AttributeValueCrudController');
    Route::crud('category', 'CategoryCrudController');
    Route::crud('contact', 'ContactCrudController');
    Route::crud('customer', 'CustomerCrudController');
    Route::crud('product', 'ProductCrudController');
    Route::crud('custom-product', 'CustomProductCrudController');
    Route::post('product/sku/remove/{parent_id}/{sku_id}', 'ProductCrudController@removeSku')
        ->middleware('can:product.remove-sku')
        ->name('product.removeSku');
    Route::crud('classification', 'ClassificationCrudController');
    Route::post('product/bulk-archive', 'ProductCrudController@bulkArchive')
        ->middleware('can:product.update')
        ->name('bulk-archive');
    Route::post('product/bulk-publish', 'ProductCrudController@bulkPublish')
        ->middleware('can:product.publish')
        ->name('bulk-publish');
    Route::crud('search', 'SearchCrudController');
    Route::crud('site_only', 'SiteOnlyCrudController');
    Route::crud('site', 'SiteCrudController');
    Route::crud('siteconfig', 'SiteConfigCrudController');
    Route::crud('option', 'OptionCrudController');
    Route::crud('manufacturer', 'ManufacturerCrudController');
    Route::crud('brand', 'BrandCrudController');
    Route::crud('query-category', 'ReportCategoryCrudController');
    Route::crud('saved-query', 'AdhocPromptSuggestionCrudController');
    Route::crud('saved-report', 'SavedDynamicReportCrudController');
    Route::crud('dynamic-report', 'AdhocReportCrudController');
    Route::crud('new-report', 'NewReportCrudController');
    Route::crud('standard-report', 'StandardReportCrudController');
    Route::crud('my-report', 'MyReportCrudController');
    Route::crud('order', 'OrderCrudController');
    Route::crud('draft-order', 'DraftOrderCrudController');
    Route::crud('quote', 'QuoteCrudController');
    Route::crud('invoice', 'InvoiceCrudController');
    Route::crud('payment', 'PaymentCrudController');


    Route::crud('merchandising-zone', 'MerchandisingZoneCrudController');
    Route::crud('subscriber', 'SubscriberCrudController');
    Route::crud('campaign', 'CampaignCrudController');
    Route::crud('product-analytics', 'ProductAnalyticsCrudController');

    Route::crud('email', 'EmailCrudController');
    Route::crud('shipping', 'ShippingCrudController');
    Route::crud('tax', 'TaxCrudController');
    Route::crud('warehouse', 'WarehouseCrudController');
    Route::crud('store', 'StoreCrudController');
    Route::crud('site-pricing', 'SitePricingCrudController');
    Route::crud('customer-group', 'CustomerGroupCrudController');
    Route::crud('customer-registration', 'CustomerRegistrationCrudController');
    Route::crud('account-request', 'ContactRegistrationCrudController');
    Route::crud('localization', 'LocalizationCrudController');
    Route::crud('document-type', 'DocumentTypeCrudController');

    Route::crud('order-list', 'OrderListCrudController');
    Route::crud('list-item', 'ListItemCrudController');
    Route::crud('trigger', 'TriggerCrudController');
    Route::crud('event-action', 'EventActionCrudController');
    Route::crud('event-template', 'EventTemplateCrudController');
    Route::crud('system-configuration', 'SystemConfigurationCrudController');
    Route::crud('event-variable', 'EventVariableCrudController');
    Route::crud('event-recipent', 'EventRecipentCrudController');
    Route::crud('synchronization', 'SynchronizationCrudController');
    Route::crud('account-title', 'AccountTitleCrudController');
    Route::get('invoice/invoice-summary/{customerCode}', 'InvoiceCrudController@invoiceSummary')
        ->middleware('can:invoice.list');
    Route::get('invoice/invoice-details/{invoiceNumber}/{customerCode}',
        'InvoiceCrudController@invoiceDetails')
        ->middleware('can:invoice.list')
        ->name('admin.invoice.invoice-details');
    Route::get('notification/unreadcount', [
        'uses' => 'NotificationCrudController@unreadCount',
        'as' => 'crud.notification.unreadcount',
        'middleware' => 'can:notification.list',
    ]);
    Route::post('notification/dismissall', [
        'uses' => 'NotificationCrudController@dismissAll',
        'as' => 'crud.notification.dismissall',
        'middleware' => 'can:notification.update',
    ]);
    Route::post('notification/{notification_id}/dismiss', [
        'uses' => 'NotificationCrudController@dismiss',
        'as' => 'crud.notification.dismiss',
        'middleware' => 'can:notification.update',
    ]);
    Route::crud('notification', 'NotificationCrudController');
    Route::crud('report', 'ReportCrudController');
    Route::crud('tag', 'TagCrudController');
    Route::get('message/recent', 'MessageCrudController@recent')->middleware(['can:message.list', 'throttle:60,1'])->name('admin.message.recent');
    Route::get('message/recipients/{type}', 'MessageCrudController@recipients')
        ->whereIn('type', ['user', 'contact'])
        ->middleware(['can:message.list', 'throttle:60,1'])
        ->name('admin.message.recipients');
    Route::get('message/{thread}/messages', 'MessageCrudController@messages')->whereNumber('thread')->middleware(['can:message.list', 'throttle:60,1'])->name('admin.message.messages');
    Route::post('message/{thread}/messages', 'MessageCrudController@reply')->whereNumber('thread')->middleware(['can:message.update', 'throttle:60,1'])->name('admin.message.messages.store');
    Route::crud('message', 'MessageCrudController');
    Route::crud('event', 'WebinarCrudController');
    Route::crud('event-type', 'WebinarTypeCrudController');
    Route::crud('contact-login', 'ContactLoginCrudController');
    Route::crud('threshold-range', 'ThresholdRangeCrudController');
    Route::crud('industry-classification', 'IndustryClassificationCrudController');
    Route::crud('customer-address', 'CustomerAddressCrudController');
    Route::crud('customer-role', 'Auth\CustomerRoleCrudController');
    Route::crud('customer-permission', 'Auth\CustomerPermissionCrudController');
    Route::crud('user', 'Auth\UserCrudController');
    Route::crud('role', 'Auth\RoleCrudController');
    Route::crud('permission', 'Auth\PermissionCrudController');

    // ---- Reports ----
    Route::prefix('charts')->group(function () {
        Route::get('monthly-order-amount',
            'Charts\MonthlyOrderAmountChartController@response')
            ->middleware('can:order.list')
            ->name('charts.monthly-order-amount.index');
        Route::get('contacts',
            'Charts\LatestContactsChartController@response')
            ->middleware('can:contact.list')
            ->name('charts.latest-contacts.index');
        Route::get('customers',
            'Charts\LatestCustomersChartController@response')
            ->middleware('can:customer.list')
            ->name('charts.latest-customers.index');
        Route::get('weekly-order-by-quarterly',
            'Charts\WeeklyOrderByQuarterlyChartController@response')
            ->middleware('can:order.list')
            ->name('charts.weekly-order-by-quarterly.index');
        Route::get('weekly-order-by-last-quarterly',
            'Charts\WeeklyOrderByLastQuarterlyChartController@response')
            ->middleware('can:order.list')
            ->name('charts.weekly-order-by-last-quarterly.index');
    });
    Route::get('report/{id}/viewreport', 'ReportCrudController@viewReport')->name('admin.report.viewreport');

    Route::crud('country', 'CountryCrudController');
    Route::crud('state', 'StateCrudController');

    Route::crud('model-code', 'ModelCodeCrudController');
    Route::crud('company', 'CompanyCrudController');
    Route::crud('custom-part-number', 'CustomPartNumberCrudController');
    Route::crud('relationship-type', 'RelationshipTypeCrudController');
    Route::crud('product-relation', 'ProductRelationCrudController');
    Route::crud('catalog', 'CatalogCrudController');
    Route::crud('env-variable', 'EnvVariableController');
    Route::crud('notice', 'NoticeCrudController');
    Route::crud('security-setting', 'Settings\SecuritySettingController');
    Route::crud('google-setting', 'Settings\GoogleSettingController');
    Route::crud('seo-setting', 'Settings\SeoSettingController');
    Route::crud('prop65-setting', 'Settings\Prop65SettingController');
    Route::crud('order-setting', 'Settings\OrderSettingController');
    Route::crud('api-setting', 'Settings\ApiSettingController');
    Route::crud('cms-setting', 'Settings\CmsSettingController');
    Route::crud('invoice-setting', 'Settings\InvoiceSettingController');
    Route::crud('frontend-setting', 'Settings\FrontendSettingController');
    Route::crud('report-setting', 'Settings\ReportSettingController');
    Route::crud('export-setting', 'Settings\ExportSettingController');
    Route::crud('cart', 'CartCrudController');
});

Route::post('failed-job/{id}/retry', [FailedJobCrudController::class, 'retry']);
/*
|--------------------------------------------------------------------------
| Site active/deactivate routes
|--------------------------------------------------------------------------
*/
Route::controller(SiteCrudController::class)->prefix('site')->group(function () {
    Route::post('{id}/deactivate', 'deactivate');
    Route::post('{id}/activate', 'activate');
});

/*
|--------------------------------------------------------------------------
| Site cache clear
|--------------------------------------------------------------------------
*/
Route::post('clear-cache', function (Request $request) {
    try {

        Artisan::call('optimize:clear');

        Log::debug(Artisan::output());

        Auth::guard(backpack_guard_name())->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        cacheAll();

        return response()->json(['message' => 'Cache clear successfully. You may need to re-logged in.', 'success' => true]);

    } catch (\Throwable $exception) {
        $reference = (string) Str::uuid();

        Log::error('Unable to clear cache.', [
            'reference' => $reference,
            'exception' => $exception::class,
            'at' => $exception->getFile().':'.$exception->getLine(),
        ]);

        return response()->json([
            'message' => 'Unable to clear cache.',
            'reference' => $reference,
            'success' => false,
        ], 500);
    }
})->middleware('can:system.cache-clear')->name('clear-cache.clear');

/*
|--------------------------------------------------------------------------
| Product classification related routes
|--------------------------------------------------------------------------
*/
Route::controller(ClassificationCrudController::class)->prefix('product-classification')->group(function () {
    Route::get('check-use-product/{product_classification}', 'checkUseInProducts')
        ->middleware('can:classification.list');
    Route::post('update-pivot-table', 'updatePivotTable')
        ->middleware('can:classification.update');
});

/*
|--------------------------------------------------------------------------
| Product Crud routes
|--------------------------------------------------------------------------
*/
Route::controller(ProductCrudController::class)->prefix('product')->group(function () {
    Route::post('upload_image', 'uploadImage')->middleware('can:product.update');
    Route::post('upload_document', 'uploadDocument')->middleware('can:product.update');
    Route::post('remove_image', 'removeImage')->middleware('can:product.update');
    Route::post('remove_document', 'removeDocument')->middleware('can:product.update');
    Route::post('sku/create', 'storeSKUProduct')->middleware('can:product.update');
    Route::post('sku/update', 'updateSKUProduct')->middleware('can:product.update');
    Route::group(['as' => 'product.'], function () {
        Route::post(
            'status-update/{product}/{status}/{previous_status}',
            'statusUpdate'
        )->middleware('can:product.publish')->name('status-update');
        Route::post(
            'remove-from-archive/{product}/{status}/{previous_status}',
            'statusUpdate'
        )->middleware('can:product.publish')->name('remove.archive');
    });
    Route::post('update-pivot-table', 'updatePivotTable')->middleware('can:product.update');
    Route::match(['POST', 'PUT'], 'custom/save', 'save')->middleware('can:product.update');
});

/*
|--------------------------------------------------------------------------
| Customer group related routes
|--------------------------------------------------------------------------
*/
Route::controller(CustomerGroupCrudController::class)->prefix('customer-group')->middleware('can:customer-group.update')->group(function () {
    Route::post('add-customer-to-group', 'addCustomerToGroup');
    Route::post('remove-customer-from-group', 'removeCustomerFromGroup');
});

/*
|--------------------------------------------------------------------------
| Page Controller related routes
|--------------------------------------------------------------------------
*/

Route::post('page/{page}/publish/{status}', [PageCrudController::class, 'publish'])
    ->middleware('can:page.update');

/*
|--------------------------------------------------------------------------
| File manger related routes
|--------------------------------------------------------------------------
*/
Route::controller(AlexusmaiFileManagerController::class)->prefix('filemanager')->middleware('can:file-manager.list')->group(function () {
    Route::get('/', 'index')->name('alexusmai-filemanager');
    Route::get('/popup/{input_id}', 'popup')->name('alexusmai-filemanager-popup');
});

/*
|--------------------------------------------------------------------------
| Server Information
|--------------------------------------------------------------------------
*/
Route::get('server-info', ServerInfoController::class)->name('server-info');

/*
|--------------------------------------------------------------------------
| Other routes
|--------------------------------------------------------------------------
*/
Route::get('contact/get-address/{id?}', [ContactCrudController::class, 'getAddresses'])
    ->middleware('can:contact.list')
    ->name('addresses.get');
Route::get('event/get-templates/{id?}', [EventActionCrudController::class, 'getTemplates'])
    ->middleware('can:event.list')
    ->name('templates.get');
Route::get('event/get-recipents/{id?}', [EventActionCrudController::class, 'getRecipents'])
    ->middleware('can:event.list')
    ->name('recipents.get');
Route::get('event/get-variables', [EventVariableCrudController::class, 'getVariables'])
    ->middleware('can:event.list')
    ->name('variable.get');
// Route::post('quote/change-price', [QuoteLineCrudController::class, 'changePrice'])->name('change-price');
// Route::post('order/update-order', [OrderLineCrudController::class, 'updateOrder'])->name('update-order-info');
Route::get('disks', function () {
    return collect(config('filesystems.disks'))
        ->map(function (mixed $disk): array {
            $url = is_array($disk) ? ($disk['url'] ?? null) : null;

            return [
                'url' => is_string($url) ? $url : null,
            ];
        });
});


/*
|----------------------------------------------------------------------------
| System Configurations routes
|----------------------------------------------------------------------------
*/
Route::get('system-config', [SystemConfigurationCrudController::class, 'showConfig'])
    ->middleware('can:system-configuration.list')
    ->name('system-config.update');
Route::put('system-config', [SystemConfigurationCrudController::class, 'updateConfig']);
Route::get('get-page-data', [SystemConfigurationCrudController::class, 'getPageData'])
    ->middleware('can:system-configuration.list')
    ->name('page-data.get');

Route::post('campaign-store', [CampaignCrudController::class, 'store'])
    ->middleware('can:campaign.create')
    ->name('admin.campaign.store');
Route::put('campaign-update/{campaign?}', [CampaignCrudController::class, 'update'])
    ->middleware('can:campaign.update')
    ->name('admin.campaign.update');

// Image add to bulk-products
Route::get('products/bulk-image-update', [BulkProductImageUpdateController::class, 'imageForBulkProducts'])
    ->middleware('can:product.add-image-to-products');
Route::post('products/bulk-image-update', [BulkProductImageUpdateController::class, 'updateProductImages'])
    ->middleware('can:product.add-image-to-products')
    ->name('products.bulk-image.update');
