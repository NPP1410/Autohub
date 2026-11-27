# Frontend product catalog

The default source is now the database. Customer data and the actual host import are documented in [customer-products-2026-11-26.md](customer-products-2026-11-26.md).

## Screens

- `/frontend/product.php`: authenticated customer catalog, 12 products per page.
- `/frontend/search.php`: the same searchable catalog, preserving the original search links.
- `/frontend/product-detail.php?sku=ZC-PCR0001`: product details by exact SKU; unknown/unpublished SKUs return 404.
- Search matches all space-separated terms across SKU, brand, name, size and full description, case-insensitively. Filters and pagination use shareable GET URLs.
- Category and brand filters use actual published products. Price filtering/sorting uses the current account's retail or shared B2B wholesale price. Unknown prices are excluded from numeric price ranges and sort last.
- Empty results offer a reset action. Out-of-range pages resolve to the last page. Invalid filters receive validation feedback.
- Stock is unavailable until a reliable stock source is connected. Stock filtering/sorting is disabled for DB data.

## Sources and DTO

`ProductController` depends on `App\Contracts\Frontend\ProductCatalog`. Configure `FRONTEND_CATALOG_SOURCE=database` for `DatabaseProductCatalog`. The explicit `demo` option retains the 18 illustrative fixtures for development, with a visible sample-data notice. B2B demo prices are unavailable rather than presented as wholesale prices.

The adapter implements `search(filters, page): LengthAwarePaginator`, `find(sku): ?array`, and `facets(): array`. DB filtering, sorting and pagination execute in SQL.

| Field | Meaning |
| --- | --- |
| `sku` | Exact stable unique identifier |
| `name`, `brand` | Display text; unknown brand remains empty |
| `category`, `size` | Stable category key and supplied tire size |
| `price_satang` | Integer THB satang, or **null when unknown**; zero is an explicitly confirmed zero price |
| `compare_at_satang` | Optional comparison price |
| `stock` | Available quantity, or **null when unconfirmed** |
| `unit` | Confirmed sale unit, empty when unknown |
| `image` | Approved existing public image path, otherwise a neutral placeholder |
| `description` | Plain text, escaped by the view; customer original description is preserved separately from legacy HTML |
| `specifications` | Allowed labels and text values only |

Facets provide category counts, brands, total, `is_demo`, `is_available`, `supports_stock`, optional `supports_prices` and a price note. Purchase prices, costs, accounting fields and source audit references are never serialized into the frontend DTO.

## DB ownership

See [frontend-products-database.md](frontend-products-database.md) for schema and publication rules and [frontend-membership.md](frontend-membership.md) for account pricing. Preserve `products.id` during TR Cloud sync; do not truncate/delete products linked to catalog metadata.

Real ordering must revalidate price and stock on the server. This catalog is not a stock reservation, checkout, payment or order submission. Other original dashboard/cart/promotion sample pages remain outside the catalog data integration.

## Assets and verification

```sh
php artisan frontend:publish-assets
php artisan test --filter="CustomerProductImportTest|FrontendDatabaseCatalogTest|FrontendMembershipTest"
```

The existing host workflow publishes catalog CSS and the placeholder image. Source hashes invalidate the catalog stylesheet cache. Feature tests use isolated in-memory SQLite instead of the database selected in `.env`.
