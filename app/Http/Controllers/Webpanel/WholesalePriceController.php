<?php

namespace App\Http\Controllers\Webpanel;

use App\Http\Controllers\Controller;
use App\Services\Frontend\MemberAdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WholesalePriceController extends Controller
{
    public function __construct(private MemberAdminAccess $access) {}

    private function check(string $action): void
    {
        $this->access->check($action);
        abort_unless($this->access->allCustomers(), 403);
    }

    public function index(Request $request)
    {
        $this->check('view');
        $query = DB::table('products as p')
            ->join('product_catalog_details as c', 'c.product_id', '=', 'p.id')
            ->leftJoin('product_wholesale_prices as w', 'w.product_id', '=', 'p.id');
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'page' => ['nullable', 'integer', 'min:1']]);
        if (filled($filters['q'] ?? null)) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($q) => $q->where('p.product_id', 'like', $term)->orWhere('p.product_name', 'like', $term));
        }
        $products = $query->orderBy('p.product_id')->select([
            'p.id', 'p.product_id', 'p.product_name', 'p.sell_price', 'c.retail_price_available', 'w.amount', 'w.is_active',
        ])->paginate(20)->withQueryString();

        return view('back-end.pages.frontend-members.prices', [
            'products' => $products, 'prefix' => 'back-end', 'segment' => 'webpanel', 'folder' => 'customer',
            'name_page' => 'ราคาสินค้า B2C / B2B',
            'navs' => [
                ['url' => 'webpanel/customer/frontend-members', 'name' => 'สมาชิกหน้าบ้าน', 'last' => 0],
                ['url' => 'webpanel/customer/product-prices', 'name' => 'ราคาสินค้า B2C / B2B', 'last' => 1],
            ],
        ]);
    }

    private function priceRules(): array
    {
        // Money stays a decimal string; absence is an error, blank is an explicit clear action.
        return ['present', 'nullable', 'string', 'regex:/^\d{1,13}(\.\d{1,2})?$/'];
    }

    public function saveRetail(Request $request, int $id)
    {
        $this->check('edit');
        $data = $request->validate(['retail_amount' => $this->priceRules()]);
        DB::transaction(function () use ($data, $id) {
            abort_unless(DB::table('products')->where('id', $id)->lockForUpdate()->first(), 404);
            abort_unless(DB::table('product_catalog_details')->where('product_id', $id)->exists(), 422, 'กรุณาจัดหมวดสินค้าหน้าบ้านก่อนตั้งราคา');
            $known = $data['retail_amount'] !== null && $data['retail_amount'] !== '';
            DB::table('products')->where('id', $id)->update([
                'sell_price' => $known ? $data['retail_amount'] : '0', 'updated_at' => now(),
            ]);
            DB::table('product_catalog_details')->where('product_id', $id)->update([
                'retail_price_available' => $known, 'updated_at' => now(),
            ]);
        });
        return $this->saved('บันทึกราคาขายปลีก B2C แล้ว');
    }

    // Retained for the old wholesale-only POST route as well as the new B2B form.
    public function save(Request $request, int $id)
    {
        $this->check('edit');
        abort_unless(DB::table('products')->where('id', $id)->exists(), 404);
        $data = $request->validate(['amount' => $this->priceRules()]);
        if ($data['amount'] === null || $data['amount'] === '') {
            DB::table('product_wholesale_prices')->where('product_id', $id)->delete();
        } else {
            DB::table('product_wholesale_prices')->upsert([[
                'product_id' => $id, 'amount' => $data['amount'], 'is_active' => true,
                'updated_by' => Auth::guard('admin')->id(), 'created_at' => now(), 'updated_at' => now(),
            ]], ['product_id'], ['amount', 'is_active', 'updated_by', 'updated_at']);
        }
        return $this->saved('บันทึกราคาขายส่ง B2B แล้ว');
    }

    private function saved(string $message)
    {
        return redirect()->route('webpanel.product-prices')
            ->with('frontend.status', $message)->with('frontend.status_icon', 'success');
    }
}
