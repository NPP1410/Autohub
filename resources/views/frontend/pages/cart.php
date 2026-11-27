<?php
$pageName='cart'; $pageTitle='ตะกร้าสินค้า'; $_title='ตะกร้าสินค้า | Alpha Auto';
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$money=fn($v)=>number_format($v/100,2);
?>
<!DOCTYPE html><html lang="th">
<head><?php require resource_path('views/frontend/partials/inc_header.php'); ?><link rel="stylesheet" href="<?= $esc(\App\Support\FrontendAsset::url('css/catalog.css')) ?>"><link rel="stylesheet" href="<?= $esc(\App\Support\FrontendAsset::url('css/cart.css')) ?>"></head>
<body><?php require resource_path('views/frontend/partials/inc_topmenu.php'); ?>
<main class="main-content">
<?php require resource_path('views/frontend/partials/inc_topbar.php'); ?>
<div class="page-content catalog-page customer-cart">
    <div class="catalog-heading"><div><h1>ตะกร้าสินค้า</h1><p><?= $cart['line_count'] ?> รายการ · <?= $cart['quantity_count'] ?> ชิ้น · <?= auth('frontend')->user()->isBusiness()?'ราคาขายส่ง B2B':'ราคาขายปลีก B2C' ?></p></div><a href="<?= $esc(route('frontend.catalog.index')) ?>">เลือกสินค้าเพิ่ม</a></div>
    <p class="catalog-pending">ราคาและสต็อกต้องยืนยันก่อนสั่งซื้อ ขณะนี้ยังไม่เปิดยืนยันคำสั่งซื้อและชำระเงิน</p>
    <?php if(!$cart['lines']): ?>
        <div class="catalog-empty"><i class="bi bi-cart3" aria-hidden="true"></i><h2>ยังไม่มีสินค้าในตะกร้า</h2><p>เลือกสินค้าที่ต้องการแล้วกด “เพิ่มลงตะกร้า”</p><a href="<?= $esc(route('frontend.catalog.index')) ?>">ดูสินค้าทั้งหมด</a></div>
    <?php else: ?>
    <div class="customer-cart__layout"><section aria-label="สินค้าในตะกร้า" class="customer-cart__items">
        <?php foreach($cart['lines'] as $line): $product=$line['product']; ?>
        <article class="customer-cart__item" data-cart-sku="<?= $esc($line['sku']) ?>">
            <?php if($product): ?><a href="<?= $esc(route('frontend.catalog.show',['sku'=>$line['sku']])) ?>" class="customer-cart__image"><img src="<?= $esc(asset($product['image'])) ?>" alt="<?= $esc($product['name']) ?>"></a><?php endif; ?>
            <div class="customer-cart__info">
                <span class="catalog-sku"><?= $esc($line['sku']) ?></span>
                <h2><?php if($product): ?><a href="<?= $esc(route('frontend.catalog.show',['sku'=>$line['sku']])) ?>"><?= $esc($product['name']) ?></a><?php else: ?>สินค้านี้ไม่พร้อมจำหน่ายแล้ว<?php endif; ?></h2>
                <?php if($product): ?>
                <p>ราคาต่อหน่วย: <strong><?= $product['price_satang']===null?'สอบถามราคา':$money($product['price_satang']).' ฿' ?></strong></p>
                <?php if($product['stock']===null): ?><p class="customer-cart__muted">รอยืนยันสต็อก</p><?php endif; ?>
                <form method="post" action="<?= $esc(route('frontend.cart.update')) ?>" data-cart-form="update" class="customer-cart__quantity">
                    <input type="hidden" name="_token" value="<?= $esc(csrf_token()) ?>"><input type="hidden" name="sku" value="<?= $esc($line['sku']) ?>">
                    <label for="qty-<?= $esc(hash('sha256',$line['sku'])) ?>">จำนวน</label>
                    <input id="qty-<?= $esc(hash('sha256',$line['sku'])) ?>" class="form-control" type="number" name="quantity" min="1" max="999" step="1" required value="<?= $line['quantity'] ?>">
                    <button class="catalog-favorite" type="submit">อัปเดต</button>
                </form>
                <?php else: ?><p>จำนวน <?= $line['quantity'] ?> · กรุณานำสินค้าออกจากตะกร้า</p><?php endif; ?>
                <form method="post" action="<?= $esc(route('frontend.cart.remove')) ?>" data-cart-form="remove">
                    <input type="hidden" name="_token" value="<?= $esc(csrf_token()) ?>"><input type="hidden" name="sku" value="<?= $esc($line['sku']) ?>"><button class="customer-cart__remove" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> นำออก</button>
                </form>
            </div>
            <div class="customer-cart__line-total"><span>รวม</span><strong><?= $line['total_satang']===null?($product?'สอบถามราคา':'ไม่พร้อมจำหน่าย'):$money($line['total_satang']).' ฿' ?></strong></div>
        </article>
        <?php endforeach; ?>
    </section>
    <aside class="customer-cart__summary" aria-label="สรุปตะกร้า"><h2>สรุปตะกร้าสินค้า</h2>
        <p><span>จำนวนสินค้า</span><strong><?= $cart['quantity_count'] ?> ชิ้น</strong></p>
        <p><span><?= $cart['is_complete']?'ยอดรวมสินค้า':'รวมเฉพาะสินค้าที่มีราคา' ?></span><strong data-cart-subtotal><?= $money($cart['subtotal_satang']) ?> ฿</strong></p>
        <?php if($cart['unknown_price_count']): ?><p class="customer-cart__warning">มี <?= $cart['unknown_price_count'] ?> รายการที่ต้องสอบถามราคา ยังไม่รวมในยอดนี้</p><?php endif; ?>
        <?php if($cart['unavailable_count']): ?><p class="customer-cart__warning">มี <?= $cart['unavailable_count'] ?> รายการที่ไม่พร้อมจำหน่าย ยังไม่รวมในยอดนี้</p><?php endif; ?>
        <p class="customer-cart__muted">ยังไม่รวมค่าจัดส่ง และรอยืนยันภาษี/ส่วนลดจากผู้ดูแล ยอดนี้ยังไม่ใช่ยอดชำระสุดท้าย</p>
        <p class="customer-cart__muted">ตะกร้าจะเก็บไว้ในบัญชีของคุณ และอ้างอิงราคาปัจจุบันทุกครั้งที่เปิด</p>
    </aside></div>
    <?php endif; ?>
</div><?php require resource_path('views/frontend/partials/inc_footer.php'); ?>
</main><?php require resource_path('views/frontend/partials/scriptjs.php'); ?>
<?php require resource_path('views/frontend/partials/cart-scripts.php'); ?>
</body></html>
