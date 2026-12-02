<?php

namespace Amplify\System\Backend\Http\Controllers\Admin;

use Amplify\System\Abstracts\BackpackCustomCrudController;
use Amplify\System\Backend\Http\Requests\ProductRelationRequest;
use Amplify\System\Backend\Models\Product;
use Amplify\System\Backend\Models\ProductRelation;
use Amplify\System\Backend\Models\ProductRelationshipType;
use Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
use Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanel;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Class ProductRelationCrudController
 *
 * @property-read CrudPanel $crud
 */
class ProductRelationCrudController extends BackpackCustomCrudController
{
    use CreateOperation;
    use DeleteOperation;
    use ListOperation;
    use UpdateOperation;

    /**
     * Configure the CrudPanel object. Apply settings to all operations.
     *
     * @return void
     */
    public function setup()
    {
        CRUD::setModel(ProductRelation::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/product-relation');
        CRUD::setEntityNameStrings('product-relation', 'product relations');
    }

    /**
     * Define what happens when the List operation is loaded.
     *
     * @see  https://backpackforlaravel.com/docs/crud-operation-list-entries
     *
     * @return void
     */
    protected function setupListOperation()
    {
        CRUD::addBaseClause('with', [
            'product',
            'productRelationType',
            'relatedProduct',
        ]);

        CRUD::addFilter(
            ['name' => 'relation_type', 'type' => 'select2_multiple', 'label' => 'Relation Type'],
            ProductRelationshipType::all()->pluck('display_name', 'id')->toArray(),
            function ($value) {
                $this->crud->addClause('whereIn',
                    'product_relationship_type_id', json_decode($value, true)
                );
            }
        );

        CRUD::column('id');
        CRUD::addColumns([
            [
                'name' => 'product_id',
                'label' => 'Product',
                'type' => 'relationship',
                'entity' => 'product',
                'attribute' => 'display_name',
                'limit' => 70,
                'model' => Product::class,
                'searchLogic' => $this->searchProductColumn('product'),
            ],
            [
                'name' => 'product_relationship_type_id',
                'label' => 'Relation',
                'type' => 'relationship',
                'entity' => 'productRelationType',
                'attribute' => 'name',
                'model' => ProductRelationshipType::class,
                'searchLogic' => 'select',
            ],
            [
                'name' => 'related_product_id',
                'label' => 'Related Product',
                'type' => 'relationship',
                'entity' => 'relatedProduct',
                'attribute' => 'display_name',
                'limit' => 70,
                'model' => Product::class,
                'searchLogic' => $this->searchProductColumn('relatedProduct'),
            ],
        ]);
        CRUD::column('updated_at')->type('datetime')->label('Updated')->orderable(true);
    }

    /**
     * Define what happens when the Create operation is loaded.
     *
     * @see https://backpackforlaravel.com/docs/crud-operation-create
     *
     * @return void
     */
    protected function setupCreateOperation()
    {
        CRUD::setValidation(ProductRelationRequest::class);

        CRUD::addFields([
            [
                'label' => 'Product',
                'type' => 'easyask_product_search',
                'name' => 'product_id',
                'attribute' => 'display_name',
                'placeholder' => 'Select Product',
                'delay' => 200,
                'ajax' => true,
                'entity' => 'product',
                'default' => old('product_id', $this->crud->entry->product_id ?? null),
            ],
            [
                'name' => 'product_relationship_type_id',
                'label' => 'Relation',
                'type' => 'relationship',
                'entity' => 'productRelationType',
                'attribute' => 'name',
                'model' => ProductRelationshipType::class,
            ],
            [
                'label' => 'Related Product',
                'type' => 'easyask_product_search',
                'name' => 'related_product_id',
                'attribute' => 'display_name',
                'placeholder' => 'Select Product',
                'delay' => 200,
                'ajax' => true,
                'entity' => 'relatedProduct',
                'default' => old('product_id', $this->crud->entry->product_id ?? null),
            ],
        ]);
    }

    /**
     * Define what happens when the Update operation is loaded.
     *
     * @see https://backpackforlaravel.com/docs/crud-operation-update
     *
     * @return void
     */
    protected function setupUpdateOperation()
    {
        $this->setupCreateOperation();
    }

    private function searchProductColumn(string $relation): \Closure
    {
        return function ($query, $column, $searchTerm) use ($relation) {
            $operator = config('backpack.operations.list.searchOperator', 'like');

            $query->orWhereHas($relation, function ($product) use ($searchTerm, $operator) {
                $product->where('product_code', $operator, '%' . $searchTerm . '%')
                    ->orWhere('product_name', $operator, '%' . $searchTerm . '%');
            });
        };
    }
}
