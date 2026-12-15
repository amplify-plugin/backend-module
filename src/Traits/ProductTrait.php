<?php

namespace Amplify\System\Backend\Traits;

use Amplify\System\Backend\Http\Controllers\Admin\ProductCrudController;
use Amplify\System\Backend\Http\Requests\ProductRequest;
use Amplify\System\Backend\Http\Resources\ProductItemsResources;
use Amplify\System\Backend\Models\Attribute;
use Amplify\System\Backend\Models\Category;
use Amplify\System\Backend\Models\CategoryProduct;
use Amplify\System\Backend\Models\Option;
use Amplify\System\Backend\Models\Product;
use Amplify\System\Backend\Models\ProductClassification;
use Amplify\System\Backend\Models\ProductImage;
use Amplify\System\Backend\Models\SkuProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use stdClass;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait ProductTrait
{
    private array $searches = [];

    private array $searchCategory = [];

    private array $finalCategoriesArray = [];

    public function getTabs(): array
    {
        return $this->tabs;
    }

    public function setTabs(array $tabs = []): void
    {
        if (array_search($this->crud->getCurrentOperation(), ['update', 'create']) !== false) {
            $tabs = collect($this->crud->settings()[$this->crud->getCurrentOperation().'.fields'])
                ->keyby('tab')
                ->keys()
                ->map(function ($key) {
                    return Str::slug($key, '-');
                })
                ->reject(function ($key) {
                    return $key == '';
                })
                ->map(function ($key) {
                    return $key;
                });
        }
        $this->tabs = collect($tabs);
    }

    public function getCurrentTab(): string
    {
        return $this->current_tab;
    }

    public function setCurrentTab(string $current_tab): void
    {
        $this->current_tab = $current_tab;
    }

    /**
     * @return Builder[]|EloquentCollection
     */
    public function fetchCategory()
    {
        return Category::query()->whereNull('parent_id')->get()
            ->sortBy(fn ($item) => $item->getLabelAttribute(), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function fetchCategoryTree(): array
    {
        $categories = Category::query()->whereNull('parent_id')->with('children')->get()
            ->sortBy(fn ($item) => $item->getLabelAttribute(), SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->toArray();

        array_unset_recursive($categories, 'children');

        return $categories;
    }

    /**
     * @return array|Builder|Builder[]|EloquentCollection|Model|null
     */
    public function fetchProductClassification()
    {
        $model = new ProductClassification;

        if ($id = request()->id) {
            return $model->query()->findOrFail($id);
        }

        $productClassifications = $model->query()
            ->whereNull('parent_id')
            ->with('children')
            ->get()
            ->sortBy(fn ($item) => $item->getLabelAttribute(), SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->toArray();

        array_unset_recursive($productClassifications, 'children');

        return $productClassifications;
    }

    /**
     * @return array
     */
    public function fetchClassificationProducts(): JsonResponse
    {
        $search = trim(request()->search);
        $paginatePerPage = request()->pagination['resultsPerPage'] ?? '';
        $product = Product::query()->with('productImage')
            ->where('product_classification_id', request()->id);

        if (request()->filled('search')) {
            $product = $product->where('product_name', 'like', '%'.$search.'%');
        }

        return response()->json($product->paginate($paginatePerPage));
    }

    public function fetchAttribute($classificationId = null, $productId = null): array
    {
        $productId = $productId == null ? request()->id : $productId;
        $classificationId = $classificationId == null ? request()->classification_id : $classificationId;

        $attributes['productClassification'] = ! $classificationId ? [] : $this->getAttributeValueFromMap(
            ProductClassification::query()
                ->findOrFail($classificationId)
                ->attributes()
                ->get()
        ) ?? [];

        $attributes['product'] = $productId
            ? Product::findOrFail($productId)->attributes()->get()->map(function ($attribute) {
                $productClassification = $this->getAttributeProductClassification($attribute);
                $productClassificationPivot = $productClassification->pivot ?? [];
                $pivot = $attribute->pivot ?? new stdClass;
                $boolean_titles = json_decode($productClassificationPivot->boolean_titles ?? '{}');

                return array_merge(
                    $attribute->toArray(),
                    [
                        'attribute_value' => $this->getLocaleValue($pivot->attribute_value ?? ''),
                        'local_attribute_value' => $this->getLocaleValue($pivot->attribute_value ?? ''),
                    ],
                    [
                        'enums' => $this->decorateEnums($productClassificationPivot->enums
                            ?? '[]'),
                        'min' => $productClassificationPivot->min ?? '',
                        'max' => $productClassificationPivot->max ?? '',
                        'boolean_true' => $boolean_titles->true ?? '',
                        'boolean_false' => $boolean_titles->false ?? '',
                        'is_required' => $productClassificationPivot->is_required ?? 0,
                        'is_multiple' => $productClassificationPivot->is_multiple ?? false,
                    ],
                );
            })->values() ?? [] : [];

        $attributes['all'] = $this->fetchAttributes();

        return $attributes;
    }

    /**
     * @return Builder[]|EloquentCollection
     */
    public function fetchAttributes()
    {
        return Attribute::query()
            ->get()
            ->sortBy(fn ($item) => $item->getLocalNameAttribute(), SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->map(function ($attribute) {
                $productClassification = $this->getAttributeProductClassification($attribute);
                $productClassificationPivot = $productClassification->pivot ?? [];
                $boolean_titles = json_decode(
                    $productClassificationPivot->boolean_titles ?? '{}'
                );

                return collect(array_merge(
                    $attribute->toArray(),
                    [
                        'attribute_value' => '',
                        'local_attribute_value' => '',
                    ],
                    [
                        'enums' => $this->decorateEnums($productClassificationPivot->enums ?? '[]'),
                        'min' => $productClassificationPivot->min ?? '',
                        'max' => $productClassificationPivot->max ?? '',
                        'boolean_true' => $boolean_titles->true ?? '',
                        'boolean_false' => $boolean_titles->false ?? '',
                        'is_required' => $productClassificationPivot->is_required ?? 0,
                    ]
                ));
            });
    }

    /**
     * @return stdClass
     */
    public function getAttributeProductClassification($attribute)
    {
        return $attribute->productClassifications()
            ->where('classification_id', request()->classification_id)
            ->first() ?? new stdClass;
    }

    /**
     * @return mixed
     */
    public function getAttributeValueFromMap($attributes)
    {
        return $attributes->map(function ($attribute) {
            $pivot = $attribute->pivot;
            $boolean_titles = json_decode(
                $pivot->boolean_titles ?? '{}'
            );

            return collect(array_merge(
                $attribute->toArray(),
                [
                    'attribute_value' => '',
                    'local_attribute_value' => '',
                ],
                [
                    'enums' => $this->decorateEnums($pivot->enums ?? '[]'),
                    'min' => $pivot->min ?? '',
                    'max' => $pivot->max ?? '',
                    'boolean_true' => $boolean_titles->true ?? '',
                    'boolean_false' => $boolean_titles->false ?? '',
                    'is_required' => $pivot->is_required ?? 0,
                    'is_multiple' => $pivot->is_multiple ?? false,
                ],
            ));
        });
    }

    public function getFile($image_type_aux, $image_parts, $folderPath, string $productCodeSlugify, string $folderPathWithProductCodeDir, bool $imagesOnly = false): string
    {
        $binary = base64_decode((string) $image_parts, true);

        if ($binary === false) {
            abort(422, 'Upload content is not valid.');
        }

        if (strlen($binary) > $this->maxUploadBytes($imagesOnly)) {
            abort(422, 'Upload is too large.');
        }

        $folderPath = $this->allowedUploadDirectory($folderPath);

        if (! str_starts_with($folderPathWithProductCodeDir, $folderPath.'/')) {
            abort(422, 'Upload directory is not allowed.');
        }

        $extension = $this->extensionForUpload($binary, (string) $image_type_aux, $imagesOnly);
        $directory = $this->containedUploadDirectory($folderPathWithProductCodeDir);
        $filename = $this->nextUploadFilename($directory, $productCodeSlugify, $extension);
        $fullPath = $directory.DIRECTORY_SEPARATOR.$filename;

        if (is_link($fullPath)) {
            abort(422, 'Upload path is not allowed.');
        }

        if (file_put_contents($fullPath, $binary, LOCK_EX) === false) {
            abort(500, 'Unable to store the upload.');
        }

        $resolvedFile = realpath($fullPath);
        $normalizedDirectory = rtrim(str_replace('\\', '/', $directory), '/').'/';
        $normalizedFile = str_replace('\\', '/', (string) $resolvedFile);

        if ($resolvedFile === false || is_link($fullPath) || ! str_starts_with($normalizedFile, $normalizedDirectory)) {
            if (is_file($fullPath) && ! is_link($fullPath)) {
                File::delete($fullPath);
            }

            abort(422, 'Upload path is not allowed.');
        }

        return $this->relativePublicPath($resolvedFile);
    }

    private function nextCurrentTab(): void
    {
        $this->tabs->map(function ($tab, $index) {
            if ($tab == $this->current_tab) {
                $this->next_tab = ($this->tabs->values())[$index + 1] ?? '';
            }
        });
    }

    public function uploadImage(Request $request): string
    {
        if ($request->image) {
            $folderPath = $this->allowedUploadDirectory($request->input('directory'));
            $productCodeSlugify = Str::lower(Str::slug((string) $request->productCode));

            if ($productCodeSlugify === '') {
                abort(422, 'Product code is required.');
            }

            $folderPathWithProductCodeDir = $folderPath.'/'.repeatString($productCodeSlugify, true);
            $imageParts = explode(';base64,', (string) $request->image);
            $imageType = explode('image/', $imageParts[0]);
            $file = $this->getFile(
                $imageType[1] ?? '',
                $imageParts[1] ?? '',
                $folderPath,
                $productCodeSlugify,
                $folderPathWithProductCodeDir,
                true
            );
        }

        return $file ?? '';
    }

    public function uploadDocument(Request $request): string
    {
        if ($request->document) {
            $folderPath = $this->allowedUploadDirectory($request->input('directory'));
            $productCodeSlugify = Str::lower(Str::slug((string) $request->productCode));

            if ($productCodeSlugify === '') {
                abort(422, 'Product code is required.');
            }

            $folderPathWithProductCodeDir = $folderPath.'/'.$productCodeSlugify;
            $documentParts = explode(';base64,', (string) $request->document);
            $file = $this->getFile(
                (string) $request->fileExtension,
                $documentParts[1] ?? '',
                $folderPath,
                $productCodeSlugify,
                $folderPathWithProductCodeDir
            );
        }

        return $file ?? '';
    }

    private function maxUploadBytes(bool $imagesOnly): int
    {
        $megabyte = 1024 * 1024;

        return $imagesOnly ? 4 * $megabyte : 300 * $megabyte;
    }

    private function allowedUploadDirectory(mixed $directory): string
    {
        $directory = str_replace('\\', '/', trim((string) $directory));
        $directory = trim($directory, '/');

        $allowed = $directory === 'uploads/images/product'
            || $directory === 'uploads/product_documents'
            || str_starts_with($directory, 'uploads/images/product/')
            || str_starts_with($directory, 'uploads/product_documents/');

        if (! $allowed || str_contains($directory, "\0") || str_contains($directory, '..')) {
            abort(422, 'Upload directory is not allowed.');
        }

        foreach (explode('/', $directory) as $segment) {
            if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9 _.-]{0,80}$/', $segment)) {
                abort(422, 'Upload directory is not allowed.');
            }
        }

        return $directory;
    }

    private function containedUploadDirectory(string $relativeDirectory): string
    {
        $relativeDirectory = $this->allowedUploadDirectory($relativeDirectory);
        $publicRoot = realpath(public_path());

        if ($publicRoot === false) {
            abort(500, 'Upload storage is unavailable.');
        }

        $targetDirectory = $publicRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);

        if (! File::isDirectory($targetDirectory)) {
            File::makeDirectory($targetDirectory, 0755, true);
        }

        $resolvedDirectory = realpath($targetDirectory);
        $normalizedRoot = rtrim(str_replace('\\', '/', $publicRoot), '/').'/';
        $normalizedDirectory = $resolvedDirectory === false
            ? ''
            : rtrim(str_replace('\\', '/', $resolvedDirectory), '/').'/';

        if ($normalizedDirectory === '' || ! str_starts_with($normalizedDirectory, $normalizedRoot.'uploads/')) {
            abort(422, 'Upload directory is not allowed.');
        }

        return $resolvedDirectory;
    }

    private function extensionForUpload(string $binary, string $requestedExtension, bool $imagesOnly): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($binary) ?: '';
        $requestedExtension = strtolower(ltrim($requestedExtension, '.'));
        $detected = $this->extensionFromMime($mime, $requestedExtension);

        if ($detected === null || ($imagesOnly && ! str_starts_with($mime, 'image/'))) {
            abort(422, 'File type is not allowed.');
        }

        if ($imagesOnly && getimagesizefromstring($binary) === false) {
            abort(422, 'File type is not allowed.');
        }

        if ($requestedExtension !== '' && ! $this->extensionsMatch($requestedExtension, $detected)) {
            abort(422, 'File type is not allowed.');
        }

        return $detected;
    }

    private function extensionFromMime(string $mime, string $requestedExtension): ?string
    {
        if (in_array($mime, ['application/zip', 'application/octet-stream'], true)
            && in_array($requestedExtension, ['xls', 'xlsx', 'doc', 'docx'], true)) {
            return $requestedExtension;
        }

        return [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'text/csv' => 'csv',
            'text/plain' => 'csv',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
        ][$mime] ?? null;
    }

    private function extensionsMatch(string $requested, string $detected): bool
    {
        $groups = [
            'jpg' => ['jpg', 'jpeg'],
            'jpeg' => ['jpg', 'jpeg'],
        ];

        return in_array($requested, $groups[$detected] ?? [$detected], true)
            || in_array($detected, $groups[$requested] ?? [$requested], true);
    }

    private function nextUploadFilename(string $directory, string $productCode, string $extension): string
    {
        $count = count(glob($directory.DIRECTORY_SEPARATOR.'*'.$productCode.'*') ?: []);
        $name = $count > 0 ? $productCode.'-'.$count : $productCode;

        return $name.'.'.$extension;
    }

    private function relativePublicPath(string $fullPath): string
    {
        $publicRoot = str_replace('\\', '/', (string) realpath(public_path()));
        $normalized = str_replace('\\', '/', $fullPath);

        return ltrim(substr($normalized, strlen($publicRoot)), '/');
    }

    /**
     * @return mixed
     */
    public function removeImage(Request $request)
    {
        if (empty($request->product_id)) {
            return $request->url;
        }

        $type = (string) $request->input('type');

        if (! in_array($type, ['main', 'thumbnail', 'additional'], true)) {
            abort(422, 'Image type is not allowed.');
        }

        $image = ProductImage::where('product_id', $request->product_id)->first();

        if (! $image) {
            return $request->url;
        }

        $stored = $image->{$type};
        $url = (string) $request->input('url');

        if (is_array($stored)) {
            if (! in_array($url, $stored, true)) {
                abort(422, 'File path is not allowed.');
            }

            $this->deleteStoredUpload($url);
            $image->{$type} = array_values(array_filter(
                $stored,
                fn (mixed $path): bool => $path !== $url
            ));
            $image->save();

            return $url;
        }

        if ((string) $stored !== $url) {
            abort(422, 'File path is not allowed.');
        }

        $this->deleteStoredUpload($url);
        $image->{$type} = null;
        $image->save();

        return $url;
    }

    /**
     * @return mixed
     */
    public function removeDocument(Request $request)
    {
        if (empty($request->product_id)) {
            abort(422, 'Product is required.');
        }

        $query = DB::table('document_type_product')
            ->where('product_id', $request->product_id);

        if (! empty($request->document_id)) {
            $query->where('id', $request->document_id);
        } else {
            $query->where('document_type_id', $request->document_type_id);

            if (! empty($request->url)) {
                $query->where('file_path', $request->url);
            } elseif (! empty($request->content)) {
                $query->where('content', $request->content);
            }
        }

        foreach ((clone $query)->get() as $document) {
            if (! empty($document->file_path)) {
                $this->deleteStoredUpload((string) $document->file_path);
            }
        }

        $query->delete();

        return $request->url;
    }

    private function deleteStoredUpload(string $url): void
    {
        $relative = str_replace('\\', '/', $url);
        $appUrl = rtrim((string) config('app.url'), '/');

        if ($appUrl !== '' && str_starts_with($relative, $appUrl)) {
            $relative = substr($relative, strlen($appUrl));
        }

        $relative = ltrim($relative, '/');
        $allowed = str_starts_with($relative, 'uploads/images/product/')
            || str_starts_with($relative, 'uploads/product_documents/');

        if ($relative === '' || ! $allowed || str_contains($relative, "\0") || str_contains($relative, '..')) {
            abort(422, 'File path is not allowed.');
        }

        $publicRoot = realpath(public_path());
        $candidate = public_path($relative);

        if ($publicRoot === false || ! is_file($candidate)) {
            return;
        }

        $resolved = realpath($candidate);
        $normalizedRoot = rtrim(str_replace('\\', '/', $publicRoot), '/').'/uploads/';
        $normalizedFile = str_replace('\\', '/', (string) $resolved);

        if ($resolved === false || ! str_starts_with($normalizedFile, $normalizedRoot)) {
            abort(422, 'File path is not allowed.');
        }

        File::delete($resolved);
    }

    private function decorateEnums($enums): Collection
    {
        return collect(json_decode($enums))
            ->map(function ($enum) {
                return ['name' => $enum, 'unique_slug' => Str::uuid()];
            });
    }

    /**
     * @return false|mixed|string
     */
    private function getLocaleValue(string $attribute_value)
    {
        $default = config('app.locale');
        $locale = request()->locale ?? $default;
        $attribute_value_json = json_decode($attribute_value, true);

        return $attribute_value_json && $attribute_value != $attribute_value_json
            ? ($attribute_value_json[$locale] ?? current($attribute_value_json))
            : $attribute_value;
    }

    public function publish(ProductRequest $request)
    {
        dd($request->all());
    }

    /**
     * @param  string  $site_search
     */
    private function getSiteSearchKeys($site_search = ''): ProductCrudController
    {
        // $site_search     = '-laptop/-2laptop/PC-Laptops/PC-Laptops/Brand:Acer/Brand:Acer';
        $site_search_arr = explode('/', $site_search);
        $search_string = null;
        $brands = $categories = [];

        foreach ($site_search_arr as $site_search) {
            switch ($site_search) {
                case strpos($site_search, '-') === 0:
                    $search_string = $search_string ?? substr($site_search, 1);
                    break;
                case strpos($site_search, 'Brand:') === 0:
                    array_push($brands, substr($site_search, 6));
                    break;
                default:
                    array_push($categories, $site_search);
                    break;
            }
        }

        $categories = array_unique($categories);
        $brands = array_unique($brands);

        $this->searches = compact('search_string', 'categories', 'brands');

        return $this;
    }

    private function getQueryBuild($query): Builder
    {
        if (! empty($this->searches['search_string']) && count($this->searches['categories']) > 0) {
            $search_string = $this->searches['search_string'];
            $categories = $this->searches['categories'];
            $query = $query->where('product_name', 'like', '%'.$search_string.'%');
            $getCategoryIds = $this->getCategoriesByCategoryCode($categories);
            $this->searchCategory = $getCategoryIds->toArray();
            $productIds = CategoryProduct::where('category_id', end($this->searchCategory))
                ->pluck('product_id');
            $query = $query->whereIn('id', $productIds);

            $this->finalCategoriesArray = collect(Category::query()
                ->where('parent_id', end($this->searchCategory))
                ->whereHas('products')
                ->withCount('products')
                ->get())
                ->map(function ($category) {
                    $item['ids'] = $category->id;
                    $item['name'] = $category->category_name;
                    $item['nodeString'] = $category->category_code;
                    $item['productCount'] = $category->products_count;

                    return $item;
                })->toArray();
        } elseif (! empty($this->searches['search_string'])) {
            $search_string = $this->searches['search_string'];
            // Get products
            $query = $query->whereHas('categories')
                ->where('product_name', 'like', '%'.$search_string.'%');
            // Get categories
            $productIds = Product::where('product_name', 'like', '%'.$search_string.'%')
                ->pluck('id');
            $getCategoryIds = CategoryProduct::whereIn('product_id', $productIds)
                ->pluck('category_id');
            $this->searchCategory = $getCategoryIds->toArray();
            $this->finalCategoriesArray = collect(Category::query()
                ->whereIn('id', $this->searchCategory)
                ->with('products', function ($query) use ($search_string) {
                    $query->where('products.product_name', 'LIKE', '%'.$search_string.'%');
                })
                ->get())
                ->map(function ($category) {
                    $item['ids'] = $category->id;
                    $item['name'] = $category->category_name;
                    $item['nodeString'] = $category->category_code;
                    $item['productCount'] = $category->products->count();

                    return $item;
                })->toArray();
        } elseif (count($this->searches['categories']) > 0) {
            $getCategoryIds = $this->getCategoriesByCategoryCode($this->searches['categories']);
            $this->searchCategory = $getCategoryIds->toArray();
            $productIds = CategoryProduct::where('category_id', end($this->searchCategory))
                ->pluck('product_id');
            $query = $query->whereIn('id', $productIds);

            $this->finalCategoriesArray =
                collect(Category::query()
                    ->where('parent_id', end($this->searchCategory))
                    ->whereHas('products')
                    ->withCount('products')
                    ->get())
                    ->map(function ($category) {
                        $item['ids'] = $category->id;
                        $item['name'] = $category->category_name;
                        $item['nodeString'] = $category->category_code;
                        $item['productCount'] = $category->products_count;

                        return $item;
                    })->toArray();
        }

        return $query;
    }

    /**
     * @return Builder[]|EloquentCollection
     */
    public function fetchProductsList()
    {
        $product = request()->returnSKUS === 'true' ? Product::query() : Product::query()->doesntHave('parentProducts');
        $paginatePerPage = isset(request()->resultsPerPage) ? request()->resultsPerPage : '';

        if ((request()->categoryProduct ?? false) == 'true') {
            $product = $this->getSiteSearchKeys(request('site_search') ?? '')->getQueryBuild($product);
            $paginationData = $product->with('productImage')->paginate($paginatePerPage);
            $mappedProductData = $paginationData->map(fn ($q) => $q->append('product_id'));
            $paginationData = $paginationData->toArray();
            unset($paginationData['data']);
            $categories = $this->finalCategoriesArray;
            $product = compact('paginationData', 'mappedProductData', 'categories');
        } else {
            $product = $product->where('id', '!=', request()->id)->get(['id', 'product_code', 'product_name']);
        }

        return $product;
    }

    /**
     * @return Builder|Builder[]|EloquentCollection|Model|null
     */
    public function fetchProductById()
    {
        $select = request()->selectAllFieldsWithAttributes
            ? '*'
            : ['id', 'product_code', 'product_name', 'product_classification_id'];

        $with = request()->selectAllFieldsWithAttributes
            ? ['productImage', 'attributes', 'productClassification.attributes', 'categories']
            : ['productImage'];

        $product = Product::query()
            ->select($select)
            ->with($with)
            ->when(filled(request('id')), function ($query) {
                $query->where('id', request('id'));
            })
            ->when(filled(request('search_key')), function ($query) {
                $key = trim((string) request('search_key'));

                $query->where(function ($q) use ($key) {
                    // only treat as ID if it's strictly digits (e.g. "40"), not "40-0001"
                    if (ctype_digit($key)) {
                        $q->where('id', (int) $key);
                    }

                    $q->orWhere('product_code', $key);
                })
                    // Prefer standalone products when duplicate product codes exist
                    ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
                    ->orderBy('id');
            })
            ->first();

        if (empty($product)) {
            throw new NotFoundHttpException('Product not found.');
        }

        if (request()->productClassificationId) {
            $product->product_classification_id = request()->productClassificationId;
            $product->save();
        }

        if (request()->categoryId) {
            $where = [
                'product_id' => $product->id,
                'category_id' => request()->categoryId,
            ];

            CategoryProduct::query()->firstOrCreate($where, []);
        }

        return $product;
    }

    public function fetchProductByName()
    {
        $rootId = config('amplify.sayt.default_catalog');

        $root = Category::query()->select('lft', 'rgt')
            ->findOrFail($rootId);

        $products = Product::query()
            ->select(['id', 'product_code', 'product_name', 'product_classification_id'])
            ->where('product_name', 'like', '%'.request('search_key').'%')
            ->orWhere('product_code', 'like', '%'.request('search_key').'%')
            ->with(['productImage'])
            ->where(function (Builder $query) use ($root) {
                $query->whereHas('categories', function ($query) use ($root) {
                    $query->whereBetween('categories.lft', [$root->lft, $root->rgt]);
                })
                    ->orWhereDoesntHave('categories');
            })
            ->get();

        if ($products->count() < 1) {
            throw new NotFoundHttpException('Product not found.');
        }

        return $products;
    }

    /**
     * @return object
     */
    public function fetchProductFromEasyaskById(Request $request)
    {
        $easyAskProduct = \Sayt::storeProductDetail($request->id);

        $product = $easyAskProduct->getFirstProduct() ?? new stdClass;
        $product->isSkuProduct = isset($product->Sku_Id) ? true : false;
        $product->seopath = $easyAskProduct->getCurrentSeoPath();

        return $product;
    }

    /**
     * @return array
     */
    public function fetchProductOption()
    {
        $options['productClassification'] = ProductClassification::findOrFail(request()->classification_id)
            ->options()
            ->get() ?? new stdClass;

        $options['product'] = request()->id
            ? Product::query()
                ->findOrFail(request()->id)
                ->options()
                ->get() ?? new stdClass
            : new stdClass;

        $options['all'] = $this->fetchProductOptions();

        return $options;
    }

    /**
     * @return Option[]|EloquentCollection
     */
    public function fetchProductOptions()
    {
        return Option::all();
    }

    protected function fetchEasyAskProducts(): JsonResponse
    {
        $seoPath = request('site_search');

        $query = null;

        if (!Str::contains($seoPath, '/') && Str::startsWith($seoPath, '-')) {
                $query = ltrim($seoPath, '-');
                $seoPath = null;
        }

        $options = [
            'return_skus' => request('returnSKUS', false),
            'per_page' => request('resultsPerPage',  request('per_page', 15)),
            'page' => request('currentPage', request('page')) == 1 ? null : request('currentPage', request('page')),
            'q' => $query
        ];

        $response = \Sayt::storeProducts($seoPath, $options);

        return response()->json($response->getNode());
    }

    /**
     * Fetch Product From Local Server for ICE Cat
     */
    public function fetchProductsFromLocal(): JsonResponse
    {
        $id = request('site_search') === '-' || ! request()->filled('site_search')
            ? ''
            : request('site_search');
        $type = request('type');
        $data = [];
        $data['products'] = $type == 'category' ? $this->getCategoryProducts($id) : $this->getLocalProduct($id);
        $data['product_search_by_id_prefix'] = config('amplify.sayt.product_search_by_id_prefix');

        return response()->json(collect($data));
    }

    /**
     * Fetch Product from Categroy list
     *
     * @param  mixed  $id
     */
    private function getCategoryProducts($id): array
    {
        $categories = Category::query()->with('products')->findOrFail($id);
        if ($categories && count($categories->products) > 0) {
            return ['items' => ProductItemsResources::collection($categories->products)->resource];
        }

        return ['items' => []];

    }

    /**
     * Fetch Product from local server
     *
     * @param  mixed  $id
     */
    private function getLocalProduct($id): array
    {
        $products = Product::query()->with('skuProducts')->where('id', $id)->get();
        if (count($products) > 0) {

            return ['items' => ProductItemsResources::collection($products)->resource];
        }

        return ['items' => []];

    }

    public function fetchSkuProducts(): JsonResponse
    {
        if (isset(request()->calledFrom) && request()->calledFrom === 'selector') {
            $sku_search = trim(request()->search);
            $paginatePerPage = request()->pagination['resultsPerPage'] ?? '';

            $SKUProducts = Product::with('attributes', 'productImage')
                ->whereHas('parentProducts', function ($query) {
                    $query->where('id', request()->parent_id);
                })
                ->where(function ($query) use ($sku_search) {
                    $query->where('product_name', 'like', '%'.$sku_search.'%')
                        ->orWhere('product_code', 'like', '%'.$sku_search.'%')
                        ->orWhere('id', 'like', '%'.$sku_search.'%');
                })
                ->paginate($paginatePerPage);
        } else {
            $sku_search = request()->skus_search;
            $paginatePerPage = request()->input('resultsPerPage', '');

            $SKUProducts = Product::with('attributes', 'productImage')
                ->doesntHave('parentProducts')
                ->where(function ($query) use ($sku_search) {
                    $query->where('product_name', 'like', '%'.$sku_search.'%')
                        ->orWhere('product_code', 'like', '%'.$sku_search.'%')
                        ->orWhere('id', 'like', '%'.$sku_search.'%');
                })
                ->paginate($paginatePerPage)
                ->toArray();
        }

        return response()->json($SKUProducts);
    }

    public function fetchSkuProductListById(): JsonResponse
    {
        $skuProductId = SkuProduct::where('parent_id', request()->parent_id)->pluck('sku_id')->toArray();

        $skuProducts = Product::with('attributes', 'productImage')
            ->whereIn('id', $skuProductId)
            ->orderBy('reorder', 'ASC')
            ->paginate(12)
            ->toArray();

        return response()->json([
            ...$skuProducts,
            'all_data' => $skuProductId,
        ], 200);
    }

    public function fetchProductBySkuId(): JsonResponse
    {
        $product = Product::query()
            ->whereNotNull('parent_id')
            ->where('sku_id', request()->sku_id)
            ->with('productImage', 'attributes')
            ->first();

        return response()->json($product);
    }

    public function fetchBundleProductsById(): JsonResponse
    {
        $bundleProducts = Product::query()
            ->where('product_type', request()->product_type ?? 'bundle')
            ->where('id', request()->id)
            ->firstOrFail('products_list');

        $products_list = collect($bundleProducts->products_list);

        $paginatePerPage = request()->pagination['resultsPerPage'] ?? 12;
        $currentPage = request()->pagination['currentPage'] ?? 1;

        $filtered_products_list = request()->search ?? false
            ? $products_list->filter(function ($item) {
                return stripos($item['Product_Name'], trim(request()->search)) !== false
                    or stripos($item['Short_Description'], trim(request()->search)) !== false
                    or stripos($item['Long_Description'], trim(request()->search)) !== false;
            })
            : $products_list;

        $data = $this->paginate($filtered_products_list, $paginatePerPage, $currentPage);

        return response()->json($data);
    }

    public function paginate($items, $perPage, $page = null, $options = []): LengthAwarePaginator
    {
        $page = $page ?? (Paginator::resolveCurrentPage()
            ?: 1);
        $items = $items instanceof Collection
            ? $items
            : Collection::make($items);

        return new LengthAwarePaginator($items->forPage($page, $perPage), $items->count(), $perPage, $page, $options);
    }

    public static function getSkuDefaultAttributes($sku_default_attributes_ids)
    {
        return Attribute::query()->whereIn('id', $sku_default_attributes_ids)
            ->get()
            ->map(function ($attribute) {
                return array_merge(
                    $attribute->toArray(),
                    [
                        'attribute_value' => '',
                        'local_attribute_value' => '',
                    ],
                );
            });
    }

    /**
     * @return mixed
     */
    public function getCategoriesByCategoryCode($category_code)
    {
        return Category::whereIn('category_code', $category_code)->pluck('id');
    }

    public function fetchRemoveAllProducts()
    {
        if (request()->removeFrom === 'category') {
            return CategoryProduct::query()
                ->where('category_id', request()->id)
                ->delete();
        }

        if (request()->removeFrom === 'productClassification') {
            return Product::query()
                ->where('product_classification_id', request()->id)
                ->update([
                    'product_classification_id' => null,
                ]);
        }

        if (request()->removeFrom === 'product') {
            return Product::query()
                ->where('id', request()->id)
                ->update([
                    'products_list' => null,
                ]);
        }
    }

    public function fetchProductSlug(): JsonResponse
    {
        $slug = request()->slug;
        $id = request()->id ?? null;

        return response()->json([
            'slug' => getProductSlug($slug, $id),
        ]);
    }
}
