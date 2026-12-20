<?php

/**
 * Created by Reliese Model.
 */

namespace Amplify\System\Backend\Models;

use Amplify\System\Backend\Traits\DynamicDBConnectionTrait;
use Amplify\System\Scopes\DatabaseScope;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Backpack\CRUD\app\Models\Traits\SpatieTranslatable\HasTranslations;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as ContractsAuditable;

class Category extends Model implements ContractsAuditable
{
    use Auditable, CrudTrait, DynamicDBConnectionTrait, HasTranslations, Sluggable, SoftDeletes;

    protected $table = 'categories';

    protected $casts = [
        'is_top_nav' => 'bool',
        'parent_id' => 'int',
        'level' => 'int',
        'featured' => 'bool',
    ];

    protected $guarded = [
        'id',
    ];

    protected $appends = ['label', 'old_image'];

    protected array $translatable = ['category_name'];

    public function showCloneCategoryBtn($crud): string
    {
        return '<a class="btn btn-sm btn-link" href="' . route('category.clone', $this->id)
            . '" data-toggle="tooltip" title="Create Classifcation"><i class="lar la-copy"></i> Create Classifcation</a>';
    }

    public function showCloneCategoryAndCreateCatalogBtn(): string
    {
        return '<a class="btn btn-sm btn-link" href="' . route('category.clone-and-create-catalog', $this->id)
            . '" data-toggle="tooltip" title="Create Catalog"><i class="lar la-clone"></i> Create Catalog</a>';
    }

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    public static function categoryTree(int $leafId): \Illuminate\Support\Collection
    {
        $sql = <<<'SQL'
        WITH RECURSIVE category_tree AS (
            SELECT id, category_code, category_name, category_slug, image, parent_id, 0 AS depth
            FROM categories
            WHERE id = ?

            UNION ALL

            SELECT c.id, c.category_code, c.category_name, c.category_slug, c.image, c.parent_id, ct.depth + 1
            FROM categories c
            INNER JOIN category_tree ct
                ON c.id = ct.parent_id
        )
        SELECT id, category_code, category_name, image, category_slug
        FROM category_tree
        ORDER BY depth DESC
    SQL;

        return collect(array_map(function ($item) {

            $item = (array)$item;

            $item['category_name'] = json_decode($item['category_name'], true)[config('app.locale')] ?? $item['category_name'];

            return new static($item);

        }, DB::select($sql, [$leafId])));
    }

    public static function descendantsCount(array $ids = []): Collection
    {
        if (empty($ids)) {
            return collect();
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $query = "
        with recursive descendants as (
            select
                id as root_id,
                id as category_id
            from categories
            where id in ($placeholders)

            union all

            select
                d.root_id,
                c.id as category_id
            from categories c
            inner join descendants d on c.parent_id = d.category_id
        )
        select
            c.*,
            count(d.category_id) - 1 as descendants_count
        from descendants d
        inner join categories c on c.id = d.root_id
        group by c.id
    ";

        return static::hydrate(DB::select($query, $ids))->each(function ($category) {
            $category->setAttribute('descendants_count', (int) $category->descendants_count);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    /**
     * For Pivot CategoryProduct
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->with('productImage')->withTimestamps();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id', 'id')->with('children');
    }

    public function child(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id', 'id');
    }

    /**
     * @throws \JsonException
     */
    private function getDataOfAvailableLocale($original_field_name): string
    {
        $locale = $_GET['locale'] ?? app()->getLocale();
        $data = $this->getTranslation($original_field_name, $locale);

        if (empty($data) && !empty($this->attributes[$original_field_name])) {
            $original_data = json_decode($this->attributes[$original_field_name] ?? '',
                false,
                512,
                JSON_THROW_ON_ERROR);
            $data = $original_data->{$locale} ?? collect($original_data)->first();
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS
    |--------------------------------------------------------------------------
    */

    /**
     * @throws \JsonException
     */
    public function getLabelAttribute(): string
    {
        return $this->attributes['label'] = $this->getDataOfAvailableLocale('category_name');
    }

    /*
    |--------------------------------------------------------------------------
    | MUTATORS
    |--------------------------------------------------------------------------
    */

    public function getOldImageAttribute(): string
    {
        return $this->image ?? '';
    }

    public function productsLink()
    {
        return route('frontend.shop.index') . '/Products/Products/' . ($this->category_name ?? '');
    }

    /**
     * Return the sluggable configuration array for this model.
     */
    public function sluggable(): array
    {
        return [
            'category_slug' => [
                'source' => 'category_name',
                'onUpdate' => true,
                'method' => function ($value, $separator) {
                    if (empty($value)) {
                        return '';
                    }

                    $value = preg_replace('/[^a-zA-Z0-9-.]+/', $separator, $value);
                    $value = preg_replace("/{$separator}+/", $separator, $value);

                    return trim(trim($value, $separator));
                }
            ],
        ];
    }

    /**
     * The "booted" method of the Category model.
     *
     * This method is automatically called when the model is being booted.
     * It registers global scopes that should be applied to all queries for this model.
     * In this case, it adds the DatabaseScope to filter records based on database context.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new DatabaseScope);
    }
}
