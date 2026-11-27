<?php

namespace App\Http\Controllers\Frontend;

use App\Contracts\Frontend\ProductCatalog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private ProductCatalog $catalog) {}

    public function favorites(Request $request) { return $this->index($request); }

    public function index(Request $request)
    {
        $facets = $this->catalog->facets();
        $sorts = ['sku', 'name'];
        if ($facets['supports_prices'] ?? true) $sorts = array_merge($sorts, ['price_asc', 'price_desc']);
        if ($facets['supports_stock'] ?? true) $sorts[] = 'stock';
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', Rule::in(array_keys($facets['categories']))],
            'brand' => ['nullable', Rule::in($facets['brands'])],
            'in_stock' => ['nullable', 'boolean', function ($attribute, $value, $fail) use ($facets) {
                if (!($facets['supports_stock'] ?? true) && $value) $fail('ยังไม่มีข้อมูลสต็อกสำหรับกรองสินค้า');
            }],
            'min_price' => ($facets['supports_prices'] ?? true) ? ['nullable', 'numeric', 'min:0', 'max:10000000'] : ['prohibited'],
            'max_price' => !($facets['supports_prices'] ?? true) ? ['prohibited'] : array_merge(['nullable', 'numeric', 'min:0', 'max:10000000'], $request->filled('min_price') ? ['gte:min_price'] : []),
            'sort' => ['nullable', Rule::in($sorts)],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);
        $filters['q'] = trim($filters['q'] ?? '');
        $isFavorites = $request->routeIs('frontend.favorites.index');
        $favoriteSkus = app(\App\Services\Frontend\Favorites::class)->skus();
        $searchFilters = $filters;
        if ($isFavorites) $searchFilters['_skus'] = $favoriteSkus;
        $products = $this->catalog->search($searchFilters, (int) ($filters['page'] ?? 1));
        unset($filters['page']);
        $products->withPath(route($isFavorites ? 'frontend.favorites.index' : 'frontend.catalog.index'))->appends($filters);
        return response()->view('frontend.pages.product', compact('products', 'filters', 'facets', 'isFavorites', 'favoriteSkus'), ($facets['is_available'] ?? true) ? 200 : 503);
    }

    public function show(Request $request)
    {
        $data = $request->validate(['sku' => ['nullable', 'string', 'max:100']]);
        // Preserve existing links from the original design that do not yet include an SKU.
        $sku = $data['sku'] ?? ($this->catalog->search([], 1)->items()[0]['sku'] ?? '');
        $product = $this->catalog->find($sku);
        abort_if($product === null, 404);
        $facets = $this->catalog->facets();
        $favoriteSkus = app(\App\Services\Frontend\Favorites::class)->skus();
        return view('frontend.pages.product-detail', compact('product', 'facets', 'favoriteSkus'));
    }
}