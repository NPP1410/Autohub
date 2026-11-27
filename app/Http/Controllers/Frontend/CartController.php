<?php
namespace App\Http\Controllers\Frontend;
use App\Contracts\Frontend\ProductCatalog;
use App\Http\Controllers\Controller;
use App\Services\Frontend\Cart;
use Illuminate\Http\Request;
class CartController extends Controller {
    public function index(Cart $cart, ProductCatalog $catalog) {
        abort_unless($cart->ready(),503,'ระบบตะกร้ายังไม่พร้อมใช้งาน');
        return view('frontend.pages.cart', ['cart'=>$cart->summary($catalog)]);
    }
    public function add(Request $r, Cart $cart, ProductCatalog $catalog) { return $this->change($r,$cart,$catalog,'add'); }
    public function update(Request $r, Cart $cart, ProductCatalog $catalog) { return $this->change($r,$cart,$catalog,'update'); }
    public function remove(Request $r, Cart $cart, ProductCatalog $catalog) { return $this->change($r,$cart,$catalog,'remove'); }
    private function change(Request $request, Cart $cart, ProductCatalog $catalog, string $operation) {
        $data=$request->validate(['sku'=>['required','string','max:100'],'quantity'=>$operation==='remove'?['prohibited']:['required','integer','min:1','max:'.Cart::MAX_QUANTITY]]);
        // Allow removal of items no longer published, but reject adding/updating hidden items.
        if($operation!=='remove') {
            $product=$catalog->find($data['sku']);
            abort_if($product===null,404);
            $data['sku']=$product['sku'];
        }
        $cart->change($data['sku'],(int)($data['quantity']??0),$operation);
        $message=match($operation){'add'=>'เพิ่มสินค้าในตะกร้าแล้ว','update'=>'อัปเดตจำนวนสินค้าแล้ว',default=>'นำสินค้าออกจากตะกร้าแล้ว'};
        if($request->expectsJson()) return response()->json(['message'=>$message,'quantity_count'=>$cart->count()]);
        return back()->with('frontend.status',$message)->with('frontend.status_icon','success');
    }
}
