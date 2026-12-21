<?php

namespace Amplify\System\Backend\Traits;

use Amplify\System\Backend\Menus\Sidebar;
use Illuminate\Contracts\Container\BindingResolutionException;

trait HasBackendMenu
{
    /**
     * @throws BindingResolutionException
     */
    private function registerMenus(): void
    {
        /**
         * @var Sidebar $sidebar
         */
        $sidebar = $this->app->make('sidebar');

        $sidebar->item('Dashboard')
            ->icon('la la-home')
            ->url(backpack_url('dashboard'));

        $sidebar->group('Reports')
            ->icon('las la-file-alt')
            ->canAny('query-category.list', 'saved-query.list', 'saved-report.list', 'dynamic-report.list')
            ->items(function ($catalog) {
                $catalog->item('Query Categories')
//                    ->can('query-category.list')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->icon('la la-tree')
                    ->url(backpack_url('query-category'));

                $catalog->item('Saved Queries')
//                    ->can('saved-query.list')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->icon('la la-list-alt')
                    ->url(backpack_url('saved-query'));

                $catalog->item('Saved Reports')
//                    ->can('saved-report.list')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->icon('la la-medkit')
                    ->url(backpack_url('saved-report'));

                $catalog->item(' Dynamic Reports')
//                    ->can('dynamic-report.list')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->icon('las la-file-medical')
                    ->url(backpack_url('dynamic-report'));
            });

        $sidebar->group('Catalog')
            ->icon('la la-clipboard')
            ->canAny('category.list', 'classification.list', 'product.list',
                'custom-product.list', 'attribute.list', 'option.list', 'document-type.list',
                'product-image.list', 'catalog.list', 'brand.list', 'model-code.list',
                'manufacturer.list', 'custom-part-number.list', 'relationship-type.list',
                'product.bulk-image-update', 'product-relation.list'
            )
            ->items(function ($catalog) {
                $catalog->item('Catalogs')
                    ->can('catalog.list')
                    ->icon('la la-tree')
                    ->url(backpack_url('catalog'));

                $catalog->item('Categories')
                    ->can('category.list')
                    ->icon('la la-list-alt')
                    ->url(backpack_url('category'));

                $catalog->item('Classifications')
                    ->can('classification.list')
                    ->if(fn() => config('amplify.pim.use_classifications'))
                    ->icon('la la-medkit')
                    ->url(backpack_url('classification'));

                $catalog->item('Products')
                    ->can('product.list')
                    ->icon('la la-dropbox')
                    ->url(backpack_url('product'));

                $catalog->item('Custom Products')
                    ->can('custom-product.list')
                    ->if(fn() => config('amplify.client_code') == 'RHS')
                    ->icon('la la-dropbox')
                    ->url(backpack_url('custom-product'));

                $catalog->item('Attributes')
                    ->can('attribute.list')
                    ->icon('la la-bolt')
                    ->url(backpack_url('attribute'));

                $catalog->item('Model Codes')
                    ->can('model-code.list')
                    ->if(fn() => config('amplify.client_code') == 'RHS')
                    ->icon('la la-code')
                    ->url(backpack_url('model-code'));

                $catalog->item('Options')
                    ->can('option.list')
                    ->icon('la la-tasks')
                    ->url(backpack_url('option'));

                $catalog->item('Document Types')
                    ->can('document-type.list')
                    ->icon('la la-file-excel')
                    ->url(backpack_url('document-type'));

                $catalog->item('Brands')
                    ->can('brand.list')
                    ->icon('la la-image')
                    ->url(backpack_url('brand'));

                $catalog->item('Manufacturers')
                    ->can('manufacturer.list')
                    ->icon('las la-warehouse')
                    ->can('manufacturer.list')
                    ->url(backpack_url('manufacturer'));

                $catalog->item('Custom Part Numbers')
                    ->can('custom-part-number.list')
                    ->if(fn() => config('amplify.client_code') == 'STV')
                    ->icon('la la-tags')
                    ->url(backpack_url('custom-part-number'));

                $catalog->item('Relationship Types')
                    ->can('relationship-type.list')
                    ->icon('la la-tag')
                    ->url(backpack_url('relationship-type'));

                $catalog->item('Product Relations')
                    ->can('product-relation.list')
                    ->icon('la la-sticky-note')
                    ->url(backpack_url('product-relation'));

                $catalog->item('Add Image to Products')
                    ->can('product.add-image-to-products')
                    ->icon('la la-upload')
                    ->url(backpack_url('products/bulk-image-update'));
            });

        $sidebar->group('Customers')
            ->icon('las la-users')
            ->canAny('industry-classification.list', 'customer.list', 'registration-request.list',
                'contact.list', 'account-request.list', 'customer-group.list', 'customer-role.list',
                'customer-permission.list', 'customer-address.list')
            ->items(function ($customers) {
                $customers->item('Industry Classifications')
                    ->can('industry-classification.list')
                    ->icon('las la-industry')
                    ->url(backpack_url('industry-classification'));

                $customers->item('Account Titles')
                    ->can('account-title.list')
                    ->icon('las la-file')
                    ->url(backpack_url('account-title'));

                $customers->item('Customers')
                    ->can('customer.list')
                    ->icon('las la-building')
                    ->url(backpack_url('customer'));

                $customers->item('Registration Requests')
                    ->can('registration-request.list')
                    ->if(fn() => !config('amplify.erp.auto_create_cash_customer'))
                    ->icon('la la-file-archive-o')
                    ->url(backpack_url('customer-registration'));

                $customers->item('Contacts')
                    ->can('contact.list')
                    ->icon('la la-users')
                    ->url(backpack_url('contact'));

                $customers->item('Account Requests')
                    ->can('account-request.list')
                    ->icon('la la-user-plus')
                    ->url(backpack_url('account-request'));


                $customers->item('Customer Groups')
                    ->can('customer-group.list')
                    ->icon('las la-users')
                    ->url(backpack_url('customer-group'));

                $customers->item('Customer Roles')
                    ->can('customer-role.list')
                    ->icon('las la-id-card')
                    ->url(backpack_url('customer-role'));

                $customers->item('Customer Permissions')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->icon('las la-user-slash')
                    ->url(backpack_url('customer-permission'));

                $customers->item('Customer Address')
                    ->can('customer-address.list')
                    ->icon('la la-address-book')
                    ->url(backpack_url('customer-address'));
            });

        $sidebar->group('Utilities')
            ->icon('las la-tools')
            ->canAny('data-transformation.list', 'import-definition.list',
                'import-job.list', 'icecat-definition.list', 'export.list',
                'icecat-transformation.list', 'scheduled-job.list', 'backup.list')
            ->items(function ($utilities) {
                $utilities->item('Data Transformations')
                    ->icon('las la-exchange-alt')
                    ->can('data-transformation.list')
                    ->url(backpack_url('data-transformation'));

                $utilities->item('Import Definitions')
                    ->icon('las la-upload')
                    ->can('import-definition.list')
                    ->url(backpack_url('import-definition'));

                $utilities->item('Import Jobs')
                    ->icon('la la-file-import')
                    ->can('import-job.list')
                    ->url(backpack_url('import-job'));

                $utilities->item('Exports')
                    ->icon('las la-file-export')
                    ->can('export.list')
                    ->url(backpack_url('export'));

//                $utilities->item('Scheduled Jobs')
//                    ->icon('lar la-clock')
//                    ->can('scheduled-job.list')
//                    ->url(backpack_url('scheduled-job'));

                $utilities->item('Backups')
                    ->icon('la la-hdd-o')
                    ->can('backup.list')
                    ->url(backpack_url('backup'));

                $utilities->item('Jobs')
                    ->icon('las la-tasks')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->url(backpack_url('job'));

                $utilities->item('Failed Jobs')
                    ->icon('las la-exclamation-triangle')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->url(backpack_url('failed-job'));

                $utilities->item('Server Info')
                    ->icon('la la-gears')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->url(backpack_url('server-info'));

                $utilities->item('API Logs')
                    ->icon('la la-hdd-o')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->url(backpack_url('api-log'));

                $utilities->item('Mail Logs')
                    ->icon('la la-envelope')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->url(backpack_url('mail-log'));

                $utilities->item('Synchronization')
                    ->icon('la la-sync')
                    ->can('synchronization.list')
                    ->url(backpack_url('synchronization'));
            });

        $sidebar->group('Icecat')
            ->if(fn() => !empty(config('amplify.icecat.icecat_username', '')))
            ->icon('las la-code-branch')
            ->canAny('icecat-definition.list', 'icecat-transformation.list')
            ->items(function ($icecat) {
                $icecat->item('Icecat Definitions')
                    ->icon('la la-file-import')
                    ->can('icecat-definition.list')
                    ->url(backpack_url('icecat-definition'));

                $icecat->item('Icecat Transformations')
                    ->can('icecat-transformation.list')
                    ->url(backpack_url('icecat-transformation'));
            });

        $sidebar->group('Orders')
            ->icon('las la-shopping-cart')
            ->canAny('order.list', 'quote.list', 'invoice.list', 'payment.list', 'customer-list.list', 'order-rule.list',
                'customer-order-rule.list', 'customer-order-rule-track.list')
            ->items(function ($orders) {
                $orders->item('Carts')
                    ->icon('las la-shopping-cart')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->url(backpack_url('cart'));

                $orders->item('Orders')
                    ->icon('las la-shopping-bag')
                    ->can('order.list')
                    ->url(backpack_url('order'));

                $orders->item('Draft Orders')
                    ->icon('las la-cart-arrow-down')
                    ->can('draft-order.list')
                    ->url(backpack_url('draft-order'));

                $orders->item('Quotes')
                    ->icon('las la-quote-right')
                    ->can('quote.list')
                    ->url(backpack_url('quote'));

                $orders->item('Invoices')
                    ->icon('las la-file-invoice-dollar')
                    ->can('invoice.list')
                    ->url(backpack_url('invoice'));

                $orders->item('Order List')
                    ->icon('las la-file-contract')
                    ->can('order-list.list')
                    ->url(backpack_url('order-list'));
            });

        $sidebar->group('Locations')
            ->icon('la la-location-arrow')
            ->canAny('warehouse.list', 'store.list', 'country.list', 'state.list')
            ->items(function ($locations) {
                $locations->item('Warehouses')
                    ->icon('la la-home')
                    ->can('warehouse.list')
                    ->url(backpack_url('warehouse'));

                $locations->item('Countries')
                    ->icon('la la-map')
                    ->can('country.list')
                    ->url(backpack_url('country'));

                $locations->item('States')
                    ->icon('la la-map-pin')
                    ->can('state.list')
                    ->url(backpack_url('state'));
            });

        $sidebar->group('CMS');

        $sidebar->group('SEO Analytics')
            ->icon('la la-globe')
            ->canAny(['google-analytics.list'])
        ->items(function ($seo) {
            $seo->item('Product Analytics')
                ->icon('las la-history')
                ->can('product-analytics.list')
                ->url(backpack_url('product-analytics'));

            $seo->item('Google Analytics')
                ->icon('la la-google')
                ->if(fn() => !empty(config('amplify.google.google_analytics_client_id'))
                    && !empty(config('amplify.google.google_analytics_client_id')))
                ->can('google-analytics.list')
                ->url(backpack_url('google-analytics'));

            $seo->item('Google Analytics')
                ->icon('la la-google')
                ->if(fn() => !empty(config('amplify.google.google_analytics_client_id'))
                    && !empty(config('amplify.google.google_analytics_client_id')))
                ->can('google-analytics.list')
                ->url(backpack_url('google-analytics'));
        });

        $sidebar->group('Help Desk')
            ->icon('las la-ticket-alt')
            ->canAny('ticket.list', 'ticket-department.list')
            ->items(function ($ticketing) {
                $ticketing->item('Tickets')
                    ->icon('las la-ticket-alt')
                    ->can('ticket.list')
                    ->url(backpack_url('ticket'));

                $ticketing->item('Ticket Department')
                    ->icon('las la-ticket-alt')
                    ->can('ticket-department.list')
                    ->url(backpack_url('ticket-department'));
            });

        $sidebar->group('Form Builder')
            ->icon('la la-file-invoice')
            ->canAny('form.list', 'form-response.list')
            ->items(function ($forms) {
                $forms->item('Forms')
                    ->icon('las la-list')
                    ->can('form.list')
                    ->url(backpack_url('form'));

                $forms->item('Responses')
                    ->icon('las la-chart-area')
                    ->can('form-response.list')
                    ->url(backpack_url('form-response'));
            });

        $sidebar->group('Marketing')
            ->icon('las la-chalkboard')
            ->canAny('campaign.list', 'merchandising-zone.list', 'subscriber.list', 'recently-viewed-product.list')
            ->items(function ($marketing) {
                $marketing->item('Campaigns')
                    ->icon('las la-bullhorn')
                    ->can('campaign.list')
                    ->url(backpack_url('campaign'));

                $marketing->item('Merchandising Zones')
                    ->icon('las la-landmark')
                    ->can('merchandising-zone.list')
                    ->url(backpack_url('merchandising-zone'));

                $marketing->item('Subscribers')
                    ->icon('las la-user-friends')
                    ->can('subscriber.list')
                    ->url(backpack_url('subscriber'));
            });

        $sidebar->group('Settings')
            ->icon('la la-cog')
            ->canAny('shipping-option.list', 'threshold-range.list', 'system-configuration.list',
                'cms-setting.list', 'security-setting.list', 'order-setting.list', 'invoice-setting.list',
                'seo-setting.list', 'prop65-setting.list', 'google-api-setting.list', 'api-setting.list'
            )
            ->items(function ($settings) {
                $settings->item('System Configuration')
                    ->icon('las la-sliders-h')
                    ->url(backpack_url('system-config'));

                $settings->group('Shipping')
                    ->icon('las la-shipping-fast')
                    ->canAny('shipping-option.list', 'threshold-range.list')
                    ->items(function ($shipping) {
                        $shipping->item('Shipping Options')
                            ->icon('la la-ship')
                            ->can('shipping-option.list')
                            ->url(backpack_url('shipping'));

                        $shipping->item('Threshold Ranges')
                            ->icon('las la-sliders-h')
                            ->can('threshold-range.list')
                            ->url(backpack_url('threshold-range'));
                    });

                $settings->item('CMS')
                    ->can('cms-setting.list')
                    ->icon('la la-file-contract')
                    ->url(backpack_url('cms-setting'));

                $settings->item('Security')
                    ->can('security-setting.list')
                    ->icon('la la-shield')
                    ->url(backpack_url('security-setting'));

                $settings->item('Order')
                    ->can('order-setting.list')
                    ->icon('la la-shopping-cart')
                    ->url(backpack_url('order-setting'));

                $settings->item('Invoice')
                    ->can('invoice-setting.list')
                    ->icon('la la-file')
                    ->url(backpack_url('invoice-setting'));

                $settings->item('SEO')
                    ->can('seo-setting.list')
                    ->icon('lab la-searchengin')
                    ->url(backpack_url('seo-setting'));

                $settings->item('Prop65')
                    ->can('prop65-setting.list')
                    ->icon('la la-exclamation-triangle')
                    ->url(backpack_url('prop65-setting'));

                $settings->item('Google API')
                    ->can('google-api-setting.list')
                    ->icon('la la-google')
                    ->url(backpack_url('google-setting'));

                $settings->item('API')
                    ->can('api-setting.list')
                    ->icon('la la-android')
                    ->url(backpack_url('api-setting'));

                $settings->item('Companies')
                    ->can('company.list')
                    ->icon('la la-building')
                    ->url(backpack_url('company'));

                $settings->item('Reports')
                    ->can('report-setting.list')
                    ->icon('las la-file-alt')
                    ->url(backpack_url('report-setting'));

                $settings->item('Exports')
                    ->can('export-setting.list')
                    ->icon('la la-download')
                    ->url(backpack_url('export-setting'));
            });

        $sidebar->group('Notification')
            ->icon('lar la-bell')
            ->canAny('trigger.list', 'event-template.list', 'event-action.list')
            ->items(function ($notification) {
                $notification->item('Trigger')
                    ->icon('las la-pause')
                    ->can('trigger.list')
                    ->url(backpack_url('trigger'));

                $notification->item('Templates')
                    ->icon('las la-file')
                    ->can('event-template.list')
                    ->url(backpack_url('event-template'));

                $notification->item('Notifications')
                    ->icon('las la-share')
                    ->can('notification.list')
                    ->url(backpack_url('event-action'));
            });

        $sidebar->group('Authorization')
            ->icon('la la-users')
            ->canAny('user.list', 'role.list', 'permission.list', 'audit.list', 'contact-login.list')
            ->items(function ($auth) {
                $auth->item('Users')
                    ->icon('la la-user')
                    ->can('user.list')
                    ->url(backpack_url('user'));

                $auth->item('Roles')
                    ->icon('la la-id-badge')
                    ->can('role.list')
                    ->url(backpack_url('role'));

                $auth->item('Permissions')
                    ->if(fn() => backpack_user()->isAdmin())
                    ->icon('las la-user-slash')
                    ->url(backpack_url('permission'));

                $auth->item('Activity Logs')
                    ->icon('la la-angry')
                    ->can('activity-log.list')
                    ->url(backpack_url('audit'));

                $auth->item('Contact logins')
                    ->icon('las la-sign-in-alt')
                    ->can('contact-login.list')
                    ->url(backpack_url('contact-login'));
            });

        $sidebar->item('Messages')
            ->icon('la la-comments')
            ->can('message.list')
            ->url(backpack_url('message'));

        $sidebar->item('File Manager')
            ->icon('la la-files-o')
            ->can('file-manager.list')
            ->url(backpack_url('file-manager'));

        $sidebar->group('Event')
            ->icon('las la-calendar')
            ->canAny('event.list', 'event-type.list')
            ->items(function ($event) {
                $event->item('Event Types')
                    ->icon('las la-list')
                    ->can('event-type.list')
                    ->url(backpack_url('event-type'));

                $event->item('Event')
                    ->icon('las la-calender-plus')
                    ->can('event.list')
                    ->url(backpack_url('event'));
            });
    }
}
