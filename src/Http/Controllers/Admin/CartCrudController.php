<?php

namespace Amplify\System\Backend\Http\Controllers\Admin;

use Amplify\System\Backend\Models\Cart;
use Amplify\System\Backend\Models\CartItem;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Class CartCrudController
 * @package App\Http\Controllers\Admin
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class CartCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\BulkDeleteOperation;

    /**
     * Configure the CrudPanel object. Apply settings to all operations.
     *
     * @return void
     */
    public function setup()
    {
        CRUD::setModel(Cart::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/cart');
        CRUD::setEntityNameStrings('cart', 'carts');
    }

    /**
     * Define what happens when the List operation is loaded.
     *
     * @see  https://backpackforlaravel.com/docs/crud-operation-list-entries
     * @return void
     */
    protected function setupListOperation()
    {
        $this->crud->addFilter([
            'name' => 'status',
            'type' => 'dropdown',
            'label' => 'Status',
        ],
            function () {
                return ['1' => 'Yes', '0' => 'No'];
            },
            function ($value) {
                $this->crud->addClause('where', 'status', $value);
            });

        $this->crud->query->withCount('cartItems');

        CRUD::column('contact_id');
        CRUD::column('status');
        CRUD::column('cart_items_count')->label('Items')->type('number')->searchLogic(false);
        CRUD::column('sub_total')->type('number')->decimals(2);
        CRUD::column('tax_amount')->type('number')->decimals(2);
        CRUD::column('ship_charge')->type('number')->decimals(2);
        CRUD::column('total')->type('number')->decimals(2);
        CRUD::column('currency');
        CRUD::column('created_at');
        CRUD::column('updated_at');
    }

    /**
     * Define what happens when the Show operation is loaded.
     *
     * @see https://backpackforlaravel.com/docs/crud-operation-show
     * @return void
     */
    protected function setupShowOperation()
    {
        $this->crud->query->with('cartItems.warehouse');

        CRUD::addColumns([
            [
                'name' => 'contact_id',
                'label' => 'Contact',
                'type' => 'relationship',
                'entity' => 'contact',
                'attribute' => 'name',
            ],
            [
                'name' => 'status',
                'label' => 'Status',
                'type' => 'boolean',
            ],
            [
                'name' => 'sub_total',
                'label' => 'Sub Total',
                'type' => 'money',
            ],
            [
                'name' => 'tax_amount',
                'label' => 'Tax Amount',
                'type' => 'money',
            ],
            [
                'name' => 'ship_charge',
                'label' => 'Ship Charge',
                'type' => 'money',
            ],
            [
                'name' => 'total',
                'label' => 'Total',
                'type' => 'money',
            ],
            [
                'name' => 'created_at',
                'label' => 'Created At',
                'type' => 'datetime',
            ],
            [
                'name' => 'updated_at',
                'label' => 'Last Modified',
                'type' => 'datetime',
            ],
            [
                'name' => 'cartItems',
                'type' => 'table-related',
                'label' => 'Items',
                'columns' => [
                    [
                        'name' => 'product_image',
                        'type' => 'image',
                        'label' => 'Image',
                        'alt' => 'product_name',
                        'function' => fn (CartItem $item) => $item->product_image ?: $item->product?->productImage?->main,
                    ],
                    [
                        'name' => 'product_code',
                        'type' => 'closure',
                        'label' => 'Product Code',
                        'function' => fn (CartItem $item) => e($item->product_code),
                    ],
                    [
                        'name' => 'product_name',
                        'type' => 'closure',
                        'label' => 'Name',
                        'function' => fn (CartItem $item) => e($item->product_name ?: $item->product?->product_name),
                    ],
                    [
                        'name' => 'unitprice',
                        'type' => 'closure',
                        'label' => 'Unit Price',
                        'function' => fn (CartItem $item) => $this->formatItemAmount($item->unitprice),
                    ],
                    [
                        'name' => 'quantity',
                        'type' => 'closure',
                        'label' => 'Quantity',
                        'function' => fn (CartItem $item) => trim($this->formatQuantity($item->quantity).' '.e($item->uom)),
                    ],
                    [
                        'name' => 'subtotal',
                        'type' => 'closure',
                        'label' => 'Sub Total',
                        'function' => fn (CartItem $item) => $this->formatItemAmount($item->subtotal),
                    ],
                    [
                        'name' => 'warehouse',
                        'type' => 'closure',
                        'label' => 'Warehouse',
                        'function' => fn (CartItem $item) => e($item->warehouse?->name ?: '-'),
                    ],
                ],
            ],
        ]);
    }

    private function formatQuantity(mixed $quantity): string
    {
        if (! is_numeric($quantity)) {
            return '-';
        }

        return rtrim(rtrim(number_format((float) $quantity, 6, '.', ','), '0'), '.');
    }

    private function formatItemAmount(mixed $amount): string
    {
        if (! is_numeric($amount)) {
            return '-';
        }

        $currencyCode = $this->crud->getCurrentEntry()?->currency;
        if (! $currencyCode || ! config("amplify.constant.currency.{$currencyCode}")) {
            $currencyCode = null;
        }

        return currency_format(value: $amount, code: $currencyCode, withSymbol: true);
    }
}
