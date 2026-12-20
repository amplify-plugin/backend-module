<?php

namespace Amplify\System\Backend\Http\Controllers\Admin;

use Amplify\System\Backend\Models\Category;
use Amplify\System\Backend\Models\CategoryProduct;
use Amplify\System\Backend\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SelectProductsController
{
    public function search(Request $request): JsonResponse
    {
        $input = $request->validate([
            'category_id' => 'nullable|integer|min:1',
            'filter_category_id' => 'nullable|integer|min:1',
            'term' => 'nullable|string|max:255',
            'include_skus' => 'nullable|boolean',
            'per_page' => 'nullable|integer|in:10,12,25,50',
            'page' => 'nullable|integer|min:1',
            'codes_file' => 'nullable|file|max:512',
        ]);
        $categoryId = $input['category_id'] ?? null;
        $this->authorize($categoryId ? 'category.update' : 'product.list');

        $includeSkus = $input['include_skus'] ?? false;
        $products = Product::query()->with('productImage');
        if ($categoryId) {
            $products->withExists(['categories as already_added' => fn (Builder $query) => $query->whereKey($categoryId)]);
        }
        if ($request->hasFile('codes_file')) {
            $products->unless($includeSkus, fn (Builder $query) => $query->doesntHave('parentProducts'));
            return $this->lookupCodes($request, $products);
        }

        $term = trim($input['term'] ?? '');
        $filterId = $input['filter_category_id'] ?? null;
        $matchProducts = function (Builder $query) use ($term, $includeSkus) {
            $query->unless($includeSkus, fn (Builder $query) => $query->doesntHave('parentProducts'))
                ->when($term !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($term) {
                    $query->where('product_name', 'like', '%'.$term.'%')->orWhere('product_code', 'like', '%'.$term.'%');
                }));
        };
        $categories = Category::query()
            ->when($filterId || mb_strlen($term) < 2,
                fn (Builder $query) => $query->where('parent_id', $filterId),
                fn (Builder $query) => $query->whereHas('products', $matchProducts))
            ->get()->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->label,
            ]);

        if (mb_strlen($term) < 2 && ! $filterId) {
            return response()->json(['products' => [], 'categories' => $categories, 'last_page' => 1, 'total' => 0]);
        }

        $matchProducts($products);
        $page = $products->when($filterId, fn (Builder $query) => $query->whereHas('categories', fn (Builder $query) => $query->whereKey($filterId)))
            ->orderBy('id')->paginate($input['per_page'] ?? 12);

        return response()->json([
            'products' => $page->getCollection()->map($this->formatProduct(...)),
            'categories' => $categories,
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function store(Request $request, Category $category): JsonResponse
    {
        $this->authorize('category.update');
        $ids = $request->validate([
            'products' => 'required|array|max:1000',
            'products.*' => 'required|integer|min:1|distinct',
        ])['products'];
        if (Product::query()->whereKey($ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['products' => 'One or more products are unavailable.']);
        }

        $category->getConnection()->transaction(function () use ($category, $ids) {
            $category->newQuery()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();
            foreach ($ids as $id) {
                CategoryProduct::query()->firstOrCreate(['category_id' => $category->id, 'product_id' => $id]);
            }
        });

        return response()->json(['message' => 'Products added.']);
    }

    private function lookupCodes(Request $request, Builder $products): JsonResponse
    {
        $file = $request->file('codes_file')->openFile();
        if ($file->fread(3) !== "\xEF\xBB\xBF") {
            $file->rewind();
        }
        $codes = [];
        while (($row = $file->fgetcsv(',', '"', '')) !== false) {
            $code = trim($row[0] ?? '');
            if (count($row) !== 1 || ! mb_check_encoding($code, 'UTF-8') || strlen($code) > 255) {
                throw ValidationException::withMessages(['codes_file' => 'Use one UTF-8 product code per row.']);
            }
            if ($code !== '') {
                $codes[mb_strtolower($code)] = $code;
            }
        }
        if (! $codes || count($codes) > 1000) {
            throw ValidationException::withMessages(['codes_file' => 'Upload between 1 and 1000 distinct product codes.']);
        }

        $matches = $products->whereIn('product_code', array_values($codes))->get()->toBase()
            ->groupBy(fn (Product $product) => mb_strtolower($product->product_code));
        $ambiguous = $matches->filter(fn ($items) => $items->count() > 1)->keys();
        if ($ambiguous->isNotEmpty()) {
            throw ValidationException::withMessages(['codes_file' => 'Multiple products match these codes: '.$ambiguous->implode(', ').'. Select them by search.']);
        }

        return response()->json([
            'products' => $matches->only(array_keys($codes))->map(fn ($items) => $this->formatProduct($items->first()))->values(),
            'unmatched' => array_values(array_diff_key($codes, $matches->all())),
        ]);
    }

    private function formatProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->local_product_name,
            'code' => $product->product_code,
            'image' => $product->productImage?->main,
            'assigned' => (bool) $product->already_added,
        ];
    }

    private function authorize(string $permission): void
    {
        abort_unless(backpack_user()?->can($permission) || is_super_admin(), 403);
    }
}
