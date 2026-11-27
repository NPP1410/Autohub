<?php

namespace App\Console\Commands;

use App\Services\Frontend\ProductImportFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportCustomerProducts extends Command
{
    protected $signature = 'frontend:import-customer-products {--file= : Validated customer product JSON} {--apply : Write records; default is dry run} {--publish : Publish eligible products without reactivating existing inactive products}';
    protected $description = 'Import customer SKUs without inventing prices, inventory, images or overwriting existing TR Cloud data';

    public function handle(ProductImportFile $loader): int
    {
        try {
            $file = $loader->load($this->option('file') ?: null);
        } catch (\Throwable $error) {
            $this->error('ข้อมูลนำเข้าไม่ถูกต้อง: '.$error->getMessage());
            return self::FAILURE;
        }
        foreach (['products', 'categories', 'product_catalog_details'] as $table) {
            if (!Schema::hasTable($table)) {
                $this->error('กรุณารัน migration ก่อน: '.$table);
                return self::FAILURE;
            }
        }
        if (!Schema::hasColumn('product_catalog_details', 'retail_price_available')) {
            $this->error('กรุณารัน migration 2026_11_26_000001_add_customer_product_source ก่อน');
            return self::FAILURE;
        }
        $rows = $file['products'];
        $skus = array_column($rows, 'sku');
        $existing = DB::table('products')->whereIn('product_id', $skus)->get()->keyBy('product_id');
        $this->table(['หมวด', 'SKU ในไฟล์'], [
            ['ยางรถยนต์', count(array_filter($rows, fn ($r) => $r['kind'] === 'tire'))],
            ['EV และอุปกรณ์', count(array_filter($rows, fn ($r) => $r['kind'] === 'charger'))],
        ]);
        $this->line('เพิ่มใหม่ '.(count($rows) - $existing->count()).' / รหัสเดิม '.$existing->count().' — คงราคา รูป สถานะ และข้อมูลบัญชีเดิม');
        if (!$this->option('apply')) {
            $this->info('DRY RUN — ไม่เขียนข้อมูล ใช้ --apply เมื่อตรวจรายการแล้ว และ --publish เมื่อต้องการเผยแพร่');
            return self::SUCCESS;
        }
        $publish = (bool) $this->option('publish');
        $result = DB::transaction(function () use ($rows, $skus, $publish) {
            $now = now();
            // Re-read within the transaction. Do not overwrite data created/changed by another process.
            $existing = DB::table('products')->whereIn('product_id', $skus)->lockForUpdate()->get()->keyBy('product_id');
            $categories = [];
            foreach (config('frontend_catalog.kinds') as $kind => $settings) {
                DB::table('categories')->insertOrIgnore(['category_id' => $settings['category_code'],
                    'name' => $settings['name_en'], 'name_th' => $settings['label'], 'name_en' => $settings['name_en'],
                    'status' => true, 'sort_order' => 100, 'created_at' => $now, 'updated_at' => $now]);
                $categories[$kind] = DB::table('categories')->where('category_id', $settings['category_code'])->first();
            }
            $new = [];
            foreach ($rows as $row) {
                if ($existing->has($row['sku'])) continue;
                $new[] = ['product_id' => $row['sku'], 'product_name' => $row['name'], 'sell_detail' => $row['description'],
                    'brand' => $row['brand'] ?: null, 'category' => config('frontend_catalog.kinds.'.$row['kind'].'.category_code'),
                    // Required legacy numeric field is paired with retail_price_available=false below.
                    'sell_price' => 0, 'status' => $publish, 'obsolete' => false, 'restrict' => false,
                    'created_at' => $now, 'updated_at' => $now];
            }
            foreach (array_chunk($new, 100) as $chunk) DB::table('products')->insert($chunk);
            $products = DB::table('products')->whereIn('product_id', $skus)->get()->keyBy('product_id');
            if ($products->count() !== count($rows)) throw new \RuntimeException('SKU ไม่ตรงกับฐานข้อมูล กรุณาตรวจการใช้ตัวพิมพ์ใหญ่/เล็ก');
            $metadata = DB::table('product_catalog_details')->whereIn('product_id', $products->pluck('id'))->get()->keyBy('product_id');
            $details = []; $published = 0; $preserved = 0;
            foreach ($rows as $row) {
                $product = $products[$row['sku']];
                $category = $categories[$row['kind']];
                $eligible = $publish && $product->status && !$product->obsolete && !$product->restrict && $category->status;
                if ($metadata->has($product->id)) {
                    $old = $metadata[$product->id];
                    if ($old->kind !== $row['kind']) throw new \RuntimeException('หมวดสินค้าเดิมขัดกับไฟล์: '.$row['sku']);
                    // Existing manual specifications/source/price state remain authoritative.
                    if ($eligible && !$old->is_published) DB::table('product_catalog_details')->where('id', $old->id)->update(['is_published' => true, 'updated_at' => $now]);
                    $preserved++;
                } else {
                    $details[] = ['product_id' => $product->id, 'category_id' => $category->id, 'kind' => $row['kind'],
                        'tire_size' => $row['tire_size'], 'specifications' => json_encode($row['specifications'], JSON_UNESCAPED_UNICODE),
                        'source_description' => $row['description'], 'source_references' => json_encode($row['sources'], JSON_UNESCAPED_UNICODE),
                        'retail_price_available' => $existing->has($row['sku']), 'is_published' => $eligible,
                        'created_at' => $now, 'updated_at' => $now];
                }
                if ($eligible) $published++;
            }
            foreach (array_chunk($details, 100) as $chunk) DB::table('product_catalog_details')->insert($chunk);
            return ['new' => count($new), 'metadata' => count($details), 'preserved' => $preserved, 'published' => $published];
        });
        $this->info('นำเข้าสำเร็จ: '.json_encode($result, JSON_UNESCAPED_UNICODE));
        $this->line('ไม่มีการเพิ่มราคาขายส่ง รูป หรือยอดสต็อก สินค้าใหม่แสดงสอบถามราคาจนกว่าจะกำหนดราคาจริง');
        return self::SUCCESS;
    }
}
