<?php
namespace App\Services\Frontend;
use App\Contracts\Frontend\ProductCatalog;
use App\Models\Frontend\FrontendUser;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\ValidationException;
class Cart {
    public const MAX_QUANTITY = 999;
    public const MAX_LINES = 100;
    public function ready(): bool { return Schema::hasTable('frontend_cart_items'); }
    private function query() { return DB::table('frontend_cart_items')->where('frontend_user_id',auth('frontend')->id()); }
    public function count(): int { return auth('frontend')->check() && $this->ready() ? (int)$this->query()->sum('quantity') : 0; }
    public function change(string $sku, int $quantity, string $operation): void {
        abort_unless($this->ready(),503,'ระบบตะกร้ายังไม่พร้อมใช้งาน');
        DB::transaction(function() use($sku,$quantity,$operation) {
            // Serialize all changes for this account, including concurrent first additions.
            FrontendUser::whereKey(auth('frontend')->id())->lockForUpdate()->firstOrFail();
            $existing=$this->query()->where('sku',$sku)->first();
            if($operation==='remove') { $this->query()->where('sku',$sku)->delete(); return; }
            if($operation==='update' && !$existing) abort(404);
            $newQuantity=$operation==='add' ? (int)($existing->quantity??0)+$quantity : $quantity;
            if($newQuantity<1 || $newQuantity>self::MAX_QUANTITY) throw ValidationException::withMessages(['quantity'=>'จำนวนสินค้าต้องอยู่ระหว่าง 1–999 ต่อรายการ']);
            if(!$existing && $this->query()->count()>=self::MAX_LINES) throw ValidationException::withMessages(['sku'=>'ตะกร้ารองรับได้สูงสุด 100 รายการ กรุณาลบสินค้าบางรายการก่อน']);
            if($existing) $this->query()->where('sku',$sku)->update(['quantity'=>$newQuantity,'updated_at'=>now()]);
            else DB::table('frontend_cart_items')->insert(['frontend_user_id'=>auth('frontend')->id(),'sku'=>$sku,'quantity'=>$newQuantity,'created_at'=>now(),'updated_at'=>now()]);
        });
    }
    public function summary(ProductCatalog $catalog): array {
        $rows=$this->ready() ? $this->query()->orderByDesc('id')->get() : collect();
        $products=[];
        if($rows->isNotEmpty()) {
            // Fetch current visible products in batches; never trust prices posted by a browser.
            $page=$catalog->search(['_skus'=>$rows->pluck('sku')->all()],1);
            foreach($page->items() as $p) $products[$p['sku']]=$p;
            for($i=2;$i<=$page->lastPage();$i++) foreach($catalog->search(['_skus'=>$rows->pluck('sku')->all()],$i)->items() as $p) $products[$p['sku']]=$p;
        }
        $lines=[]; $subtotal=0; $unknown=0; $unavailable=0; $count=0;
        foreach($rows as $row) {
            $product=$products[$row->sku]??null;
            $lineTotal=$product!==null && $product['price_satang']!==null ? $product['price_satang']*(int)$row->quantity : null;
            $subtotal+=$lineTotal??0; $count+=(int)$row->quantity;
            if($product===null) $unavailable++; elseif($lineTotal===null) $unknown++;
            $lines[]=['sku'=>$row->sku,'quantity'=>(int)$row->quantity,'product'=>$product,'total_satang'=>$lineTotal];
        }
        return ['lines'=>$lines,'quantity_count'=>$count,'line_count'=>count($lines),'subtotal_satang'=>$subtotal,'unknown_price_count'=>$unknown,'unavailable_count'=>$unavailable,'is_complete'=>$unknown===0 && $unavailable===0];
    }
}
