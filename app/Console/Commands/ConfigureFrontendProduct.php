<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class ConfigureFrontendProduct extends Command
{
    protected $signature = 'frontend:catalog-product {sku} {--kind= : tire or charger} {--tire-size=} {--spec=* : Allowed key=value specification; repeatable} {--unpublish} {--confirm-retail-price : Mark the existing retail price as confirmed, including zero}';
    protected $description = 'Explicitly publish/classify an existing product without modifying TR Cloud fields';

    public function handle(): int
    {
        if (!Schema::hasTable('products') || !Schema::hasTable('product_catalog_details')) {
            $this->error('กรุณารัน migration ก่อน'); return self::FAILURE;
        }
        $product = DB::table('products')->where('product_id', $this->argument('sku'))->first();
        if (!$product) { $this->error('ไม่พบรหัสสินค้าใน products — คำสั่งนี้ไม่สร้างสินค้าตัวอย่าง'); return self::FAILURE; }
        if ($this->option('unpublish')) {
            DB::table('product_catalog_details')->where('product_id', $product->id)->update(['is_published' => false, 'updated_at' => now()]);
            $this->info('ปิดเผยแพร่หน้าบ้านแล้ว'); return self::SUCCESS;
        }
        $kind = $this->option('kind');
        $settings = config('frontend_catalog.kinds.'.$kind);
        if (!is_string($kind) || !in_array($kind, ['tire', 'charger'], true) || !is_array($settings)) {
            $this->error('ระบุ --kind=tire หรือ --kind=charger'); return self::FAILURE;
        }
        if (!$product->status || $product->obsolete || $product->restrict) {
            $this->error('สินค้าถูกปิดใช้งาน เลิกจำหน่าย หรือจำกัดสิทธิ์ จึงไม่เผยแพร่หน้าบ้าน'); return self::FAILURE;
        }
        $category = DB::table('categories')->where('category_id', $settings['category_code'])->where('status', true)->first();
        if (!$category) { $this->error('ยังไม่มีหมวดหมู่ที่ใช้งานได้ กรุณารัน frontend:prepare-catalog'); return self::FAILURE; }
        $validator = Validator::make(['size' => $this->option('tire-size')], ['size' => ['nullable', 'string', 'max:100']]);
        if ($validator->fails() || ($kind !== 'tire' && filled($this->option('tire-size')))) {
            $this->error('ขนาดยางต้องไม่เกิน 100 ตัวอักษร และใช้กับ kind=tire เท่านั้น'); return self::FAILURE;
        }
        $specs = []; $allowed = config('frontend_catalog.specifications.'.$kind, []);
        foreach ($this->option('spec') as $spec) {
            $parts = explode('=', $spec, 2);
            if (count($parts) !== 2 || !isset($allowed[$parts[0]]) || trim($parts[1]) === '' || mb_strlen($parts[1]) > 200) {
                $this->error('สเปกไม่ถูกต้อง ใช้ key=value จากรายการ: '.implode(', ', array_keys($allowed))); return self::FAILURE;
            }
            $specs[$parts[0]] = trim($parts[1]);
        }
        $existing = DB::table('product_catalog_details')->where('product_id', $product->id)->first();
        $oldSpecs = $existing && $existing->kind === $kind ? (json_decode($existing->specifications ?? '{}', true) ?: []) : [];
        DB::table('product_catalog_details')->upsert([[
            'product_id' => $product->id, 'category_id' => $category->id, 'kind' => $kind,
            'tire_size' => $kind === 'tire' ? ($this->option('tire-size') ?? ($existing->tire_size ?? null)) : null,
            'specifications' => json_encode(array_merge($oldSpecs, $specs), JSON_UNESCAPED_UNICODE),
            'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            'retail_price_available' => $this->option('confirm-retail-price') ? true : ($existing->retail_price_available ?? true),
        ]], ['product_id'], ['category_id', 'kind', 'tire_size', 'specifications', 'is_published', 'retail_price_available', 'updated_at']);
        $this->info('ตั้งค่าและเผยแพร่สินค้า '.$product->product_id.' สำหรับหน้าบ้านแล้ว — ไม่เปลี่ยนชื่อ ราคา หรือสต็อก');
        return self::SUCCESS;
    }
}