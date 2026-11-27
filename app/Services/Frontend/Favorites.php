<?php
namespace App\Services\Frontend;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class Favorites {
    public function ready(): bool { return Schema::hasTable('frontend_favorites'); }
    public function skus(): array {
        $id = auth('frontend')->id();
        return $id && $this->ready() ? DB::table('frontend_favorites')->where('frontend_user_id', $id)->orderByDesc('id')->pluck('sku')->all() : [];
    }
}
