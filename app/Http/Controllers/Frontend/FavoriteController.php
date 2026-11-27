<?php
namespace App\Http\Controllers\Frontend;
use App\Contracts\Frontend\ProductCatalog;
use App\Http\Controllers\Controller;
use App\Services\Frontend\Favorites;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class FavoriteController extends Controller {
    public function update(Request $request, ProductCatalog $catalog, Favorites $favorites) {
        $data = $request->validate(['sku'=>['required','string','max:100'], 'saved'=>['required','boolean']]);
        abort_unless($favorites->ready(), 503, 'ระบบรายการโปรดยังไม่พร้อมใช้งาน');
        $saved = $request->boolean('saved');
        // Removal remains possible even after an item is unpublished. Never accept another user ID.
        if ($saved) abort_if($catalog->find($data['sku']) === null, 404);
        $query = DB::table('frontend_favorites')->where('frontend_user_id', auth('frontend')->id())->where('sku', $data['sku']);
        if ($saved) {
            $now = now();
            DB::table('frontend_favorites')->upsert([
                ['frontend_user_id'=>auth('frontend')->id(),'sku'=>$data['sku'],'created_at'=>$now,'updated_at'=>$now]
            ], ['frontend_user_id','sku'], ['updated_at']);
        } else $query->delete();
        $message = $saved ? 'เพิ่มสินค้าในรายการโปรดแล้ว' : 'นำสินค้าออกจากรายการโปรดแล้ว';
        if ($request->expectsJson()) return response()->json(['saved'=>$saved,'message'=>$message]);
        return back()->with('frontend.status', $message)->with('frontend.status_icon', 'success');
    }
}
