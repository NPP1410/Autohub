<?php
$pageName = 'product'; $pageTitle = 'รายละเอียดสินค้า'; $_title = $product['brand'].' '.$product['name'].' | Alpha Auto';
$esc = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// Shared header emits the title directly; escape the product-controlled portion first.
$_title = $esc($_title);
$money = fn ($satang) => number_format($satang / 100, 2);
?>
<!DOCTYPE html>
<html lang="th">
<head><?php require resource_path('views/frontend/partials/inc_header.php'); ?><link rel="stylesheet" href="<?= $esc(\App\Support\FrontendAsset::url('css/catalog.css')) ?>"></head>
<body>
<?php require resource_path('views/frontend/partials/inc_topmenu.php'); ?>
<main class="main-content">
    <?php require resource_path('views/frontend/partials/inc_topbar.php'); ?>
    <div class="page-content catalog-page">
        <?php if (!empty($facets['price_note'])): ?><div class="catalog-notice" role="note"><?= $esc($facets['price_note']) ?></div><?php endif; ?>
        <?php if ($facets['is_demo']): ?><div class="catalog-notice" role="note">ข้อมูลตัวอย่างสำหรับพัฒนา — ราคา สต็อก และรายละเอียดต้องยืนยันจากหลังบ้านก่อนเปิดสั่งซื้อจริง</div><?php endif; ?>
        <a class="catalog-back" href="<?= $esc(route('frontend.catalog.index')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> กลับรายการสินค้า</a>
        <div class="product-detail-page"><section class="product-detail-card"><div class="row g-4">
            <div class="col-12 col-lg-5"><div class="product-gallery__main"><img src="<?= $esc(asset($product['image'])) ?>" alt="<?= $esc(!empty($product['image_is_default']) ? 'ภาพประกอบหมวด'.$facets['categories'][$product['category']]['label'] : $product['brand'].' '.$product['name']) ?>"></div><?php if (!empty($product['image_is_default'])): ?><p class="catalog-default-image-label mt-2">รูปประกอบประเภทสินค้า</p><?php endif; ?></div>
            <div class="col-12 col-lg-7"><div class="product-info">
                <div class="product-info__brand"><?= $esc($product['brand']) ?></div><div class="product-info__heading"><h1><?= $esc($product['name']) ?></h1><div class="product-info__price"><strong><?= $product['price_satang'] === null ? 'สอบถามราคา' : $money($product['price_satang']).' ฿' ?></strong><?php if (($product['compare_at_satang'] ?? 0) > $product['price_satang']): ?><del><?= $money($product['compare_at_satang']) ?></del><?php endif; ?></div></div>
                <div class="product-info__meta"><p><strong>รหัสสินค้า:</strong> <?= $esc($product['sku']) ?></p><p><strong>หมวดหมู่:</strong> <?= $esc($facets['categories'][$product['category']]['label']) ?></p><?php if ($product['size'] !== ''): ?><p><strong>ขนาด:</strong> <?= $esc($product['size']) ?></p><?php endif; ?><?php if ($product['unit'] !== ''): ?><p><strong>หน่วยขาย:</strong> <?= $esc($product['unit']) ?></p><?php endif; ?></div>
                <?php require resource_path('views/frontend/partials/catalog-stock.php'); ?>
                <?php $cartShowQuantity=true; require resource_path('views/frontend/partials/cart-button.php'); ?>
                <?php require resource_path('views/frontend/partials/favorite-button.php'); ?>
                <div class="product-info__description"><h2>รายละเอียดสินค้า</h2><p><?= $esc($product['description']) ?></p></div>
                <?php if (!empty($product['specifications'])): ?><section class="catalog-specifications"><h2>ข้อมูลจำเพาะ</h2><dl><?php foreach ($product['specifications'] as $label => $value): ?><dt><?= $esc($label) ?></dt><dd><?= $esc($value) ?></dd><?php endforeach; ?></dl></section><?php endif; ?>
                <p class="catalog-pending">เพิ่มสินค้าในตะกร้าได้แล้ว การยืนยันสต็อก ค่าจัดส่ง และคำสั่งซื้อจะเปิดให้ใช้งานในขั้นตอนถัดไป</p>
            </div></div>
        </div></section></div>
    </div>
    <?php require resource_path('views/frontend/partials/inc_footer.php'); ?>
</main>
<?php require resource_path('views/frontend/partials/scriptjs.php'); ?>
<?php require resource_path('views/frontend/partials/favorite-scripts.php'); ?>
<?php require resource_path('views/frontend/partials/cart-scripts.php'); ?>
</body>
</html>