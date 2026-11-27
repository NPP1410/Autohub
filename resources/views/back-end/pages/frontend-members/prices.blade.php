@extends('back-end.pages.frontend-members.shell')
@section('member-content')
<div class="card"><div class="card-body">
    <h4>กำหนดราคาสินค้า B2C / B2B</h4>
    <p>ตั้งราคาขายปลีก B2C และราคาขายส่ง B2B แยกกันต่อ SKU ลูกค้าจะเห็นราคาตามประเภทบัญชี โดย B2B ทุกคนใช้ราคาขายส่งเดียวกัน</p>
    <div class="alert alert-info">ช่องว่าง = ยังไม่กำหนดราคา และแสดง “สอบถามราคา” บนหน้าบ้าน กรอก 0 เฉพาะเมื่อต้องการตั้งราคาเป็น 0 บาท การบันทึกแต่ละช่องจะไม่เปลี่ยนราคาอีกประเภท</div>
    <form method="get" action="{{ route('webpanel.product-prices') }}" class="d-flex gap-2 mb-3">
        <input class="form-control" name="q" value="{{ request('q') }}" maxlength="150" placeholder="รหัสหรือชื่อสินค้า" aria-label="ค้นหารหัสหรือชื่อสินค้า">
        <button class="btn btn-outline-primary">ค้นหา</button>
    </form>
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th scope="col">รหัส / สินค้า</th><th scope="col">ราคาขายปลีก B2C (บาท)</th><th scope="col">ราคาขายส่ง B2B (บาท)</th></tr></thead>
        <tbody>
        @forelse($products as $product)
            @php
                $retailKnown = (bool)$product->retail_price_available || (float)$product->sell_price > 0;
                $canEdit = \App\Helpers\Helper::canEdit('customer');
            @endphp
            <tr>
                <td>{{ $product->product_id }}<br>{{ $product->product_name }}</td>
                <td>
                    <form class="d-flex gap-2" method="post" action="{{ route('webpanel.product-prices.retail', ['id'=>$product->id]) }}">
                        @csrf
                        <input class="form-control" type="number" step="0.01" min="0" max="9999999999999.99" name="retail_amount"
                            value="{{ $retailKnown ? number_format($product->sell_price, 2, '.', '') : '' }}" placeholder="ยังไม่กำหนด"
                            aria-label="ราคาขายปลีก B2C {{ $product->product_id }}" @disabled(!$canEdit)>
                        <button class="btn btn-primary text-nowrap" @disabled(!$canEdit)>บันทึก B2C</button>
                    </form>
                </td>
                <td>
                    <form class="d-flex gap-2" method="post" action="{{ route('webpanel.product-prices.wholesale', ['id'=>$product->id]) }}">
                        @csrf
                        <input class="form-control" type="number" step="0.01" min="0" max="9999999999999.99" name="amount"
                            value="{{ $product->is_active ? number_format($product->amount, 2, '.', '') : '' }}" placeholder="ยังไม่กำหนด"
                            aria-label="ราคาขายส่ง B2B {{ $product->product_id }}" @disabled(!$canEdit)>
                        <button class="btn btn-primary text-nowrap" @disabled(!$canEdit)>บันทึก B2B</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3">ยังไม่มีสินค้าหน้าบ้าน</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $products->links() }}
</div></div>
@endsection
