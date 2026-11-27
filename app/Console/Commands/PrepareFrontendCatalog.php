<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrepareFrontendCatalog extends Command
{
    protected $signature = 'frontend:prepare-catalog {--dry-run : Show required categories without writing}';
    protected $description = 'Prepare tire/EV category records without changing existing products or categories';

    public function handle(): int
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('product_catalog_details')) {
            $this->error('กรุณารัน migration ของสินค้า/หมวดหมู่ และ product_catalog_details ก่อน'); return self::FAILURE;
        }
        foreach (config('frontend_catalog.kinds') as $kind => $data) {
            $exists = DB::table('categories')->where('category_id', $data['category_code'])->exists();
            $this->line($data['category_code'].' — '.$data['label'].' — '.($exists ? 'มีแล้ว ไม่แก้ไข' : ($this->option('dry-run') ? 'จะเพิ่ม' : 'เพิ่มหมวดหมู่')));
            if (!$exists && !$this->option('dry-run')) {
                DB::table('categories')->insertOrIgnore(['category_id' => $data['category_code'], 'name' => $data['name_en'],
                    'name_th' => $data['label'], 'name_en' => $data['name_en'], 'status' => true, 'sort_order' => 100,
                    'created_at' => now(), 'updated_at' => now()]);
            }
        }
        return self::SUCCESS;
    }
}