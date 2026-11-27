<?php

namespace App\Repositories\Frontend;

use App\Contracts\Frontend\ProductCatalog;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DatabaseProductCatalog implements ProductCatalog
{
    private function ready(): bool
    {
        return Schema::hasTable('products') && Schema::hasTable('categories') && Schema::hasTable('product_catalog_details')
            && Schema::hasColumn('product_catalog_details', 'retail_price_available')
            && (!$this->wholesale() || Schema::hasTable('product_wholesale_prices'));
    }

    private function wholesale(): bool { return auth('frontend')->user()?->isBusiness() ?? false; }
    private function priceColumn(): string { return $this->wholesale() ? 'wholesale.amount' : 'CASE WHEN c.retail_price_available = 1 OR p.sell_price > 0 THEN p.sell_price ELSE NULL END'; }

    private function visible(): Builder
    {
        $query = DB::table('products as p')
            ->join('product_catalog_details as c', 'c.product_id', '=', 'p.id')
            ->join('categories as category', 'category.id', '=', 'c.category_id')
            ->where('c.is_published', true)->whereIn('c.kind', array_keys(config('frontend_catalog.kinds')))
            ->where('p.status', true)->where('p.obsolete', false)->where('p.restrict', false)
            ->where('category.status', true)->where('p.product_id', '<>', '')->where('p.sell_price', '>=', 0);
        if ($this->wholesale()) $query->leftJoin('product_wholesale_prices as wholesale', function ($join) { $join->on('wholesale.product_id', '=', 'p.id')->where('wholesale.is_active', true); });
        return $query;
    }

    public function search(array $filters, int $page = 1): LengthAwarePaginator
    {
        if (!$this->ready()) return new LengthAwarePaginator([], 0, 12, 1);
        $query = $this->visible();
        if (array_key_exists('_skus', $filters)) $query->whereIn('p.product_id', $filters['_skus']);
        foreach (preg_split('/\s+/u', Str::lower(trim($filters['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $query->where(function (Builder $match) use ($pattern) {
                foreach (['p.product_id', 'p.product_name', 'p.product_name_en', 'p.brand', 'p.sell_detail', 'c.tire_size'] as $column) {
                    $match->orWhereRaw("LOWER($column) LIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }
        if (!empty($filters['category'])) $query->where('c.kind', $filters['category']);
        if (!empty($filters['brand'])) $query->where('p.brand', $filters['brand']);
        if (isset($filters['min_price']) && $filters['min_price'] !== '') $query->where(DB::raw($this->priceColumn()), '>=', $filters['min_price']);
        if (isset($filters['max_price']) && $filters['max_price'] !== '') $query->where(DB::raw($this->priceColumn()), '<=', $filters['max_price']);
        // Never substitute maximum_stock/reorder_point for available stock.
        if (!empty($filters['in_stock'])) $query->whereRaw('1 = 0');
        match ($filters['sort'] ?? 'sku') {
            'price_asc' => $query->orderByRaw($this->priceColumn().' IS NULL')->orderBy(DB::raw($this->priceColumn())),
            'price_desc' => $query->orderByRaw($this->priceColumn().' IS NULL')->orderByDesc(DB::raw($this->priceColumn())),
            'name' => $query->orderBy('p.brand')->orderBy('p.product_name'),
            default => $query,
        };
        $query->orderBy('p.product_id');
        $total = (clone $query)->count();
        $page = min(max(1, $page), max(1, (int) ceil($total / 12)));
        $items = $query->select($this->columns())->forPage($page, 12)->get()->map(fn ($row) => $this->normalize($row))->all();
        return new LengthAwarePaginator($items, $total, 12, $page);
    }

    public function find(string $sku): ?array
    {
        if (!$this->ready()) return null;
        $row = $this->visible()->where('p.product_id', $sku)->select($this->columns())->first();
        return $row ? $this->normalize($row) : null;
    }

    public function facets(): array
    {
        $categories = [];
        foreach (config('frontend_catalog.kinds') as $kind => $settings) $categories[$kind] = ['label' => $settings['label'], 'count' => 0];
        $ready = $this->ready(); $brands = []; $total = 0;
        if ($ready) {
            foreach ($this->visible()->select('c.kind')->selectRaw('COUNT(*) as aggregate')->groupBy('c.kind')->get() as $row) {
                $categories[$row->kind]['count'] = (int) $row->aggregate; $total += (int) $row->aggregate;
            }
            $brands = $this->visible()->whereNotNull('p.brand')->where('p.brand', '<>', '')->select('p.brand')->distinct()->orderBy('p.brand')->pluck('p.brand')->all();
        }
        return ['categories' => $categories, 'brands' => $brands, 'total' => $total, 'is_demo' => false,
            'supports_stock' => false, 'is_available' => $ready,
            'price_note' => $this->wholesale() ? 'ราคาขายส่ง B2B — สินค้าที่ยังไม่กำหนดราคากรุณาสอบถามผู้ดูแล' : 'ราคาขายปลีก B2C — สินค้าที่ยังไม่กำหนดราคาแสดงสอบถามราคา กรุณายืนยันภาษีและเงื่อนไขก่อนสั่งซื้อ'];
    }

    private function columns(): array
    {
        // Do not expose purchase prices, costs, accounting codes or unrestricted model serialization.
        return ['p.product_id', 'p.product_name', 'p.sell_detail', DB::raw($this->priceColumn().' as catalog_price'), 'p.brand', 'p.unit', 'p.thumbnail', 'c.kind', 'c.tire_size', 'c.specifications', 'c.source_description'];
    }

    private function normalize(object $row): array
    {
        $price = explode('.', (string) $row->catalog_price, 2);
        $satang = ((int) $price[0] * 100) + (int) str_pad(substr($price[1] ?? '', 0, 2), 2, '0');
        $image = ltrim((string) $row->thumbnail, '/');
        $imageIsDefault = !preg_match('~^(uploads|storage|frontend-assets)/[a-zA-Z0-9_./-]+\.(png|jpe?g|webp|gif|avif)$~i', $image) || str_contains($image, '..') || !is_file(public_path($image));
        if ($imageIsDefault) {
            $image = config('frontend_catalog.kinds.'.$row->kind.'.default_image', 'frontend-assets/images/product-placeholder.svg');
        }
        $values = json_decode($row->specifications ?? '{}', true);
        $specifications = [];
        foreach (config('frontend_catalog.specifications.'.$row->kind, []) as $key => $label) {
            if (is_array($values) && isset($values[$key]) && is_scalar($values[$key])) $specifications[$label] = (string) $values[$key];
        }
        return ['sku' => $row->product_id, 'name' => $row->product_name, 'brand' => $row->brand ?? '',
            'category' => $row->kind, 'size' => $row->tire_size ?? '', 'unit' => $row->unit ?? '',
            'price_satang' => $row->catalog_price === null ? null : $satang, 'compare_at_satang' => null, 'stock' => null, 'image' => $image, 'image_is_default' => $imageIsDefault,
            'description' => $row->source_description ?? trim(strip_tags($row->sell_detail ?? '')), 'specifications' => $specifications];
    }
}