<?php $isSaved = in_array($product['sku'], $favoriteSkus ?? [], true); ?>
<form class="catalog-favorite-form" method="post" action="<?= $esc(route('frontend.favorites.update')) ?>" data-favorite-form>
    <input type="hidden" name="_token" value="<?= $esc(csrf_token()) ?>">
    <input type="hidden" name="sku" value="<?= $esc($product['sku']) ?>">
    <input type="hidden" name="saved" value="<?= $isSaved ? '0' : '1' ?>">
    <button class="catalog-favorite<?= $isSaved ? ' is-saved' : '' ?>" type="submit" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" aria-label="<?= $esc(($isSaved ? 'นำออกจากรายการโปรด: ' : 'เพิ่มในรายการโปรด: ').$product['name']) ?>">
        <i class="bi <?= $isSaved ? 'bi-heart-fill' : 'bi-heart' ?>" aria-hidden="true"></i><span><?= $isSaved ? 'บันทึกแล้ว' : 'รายการโปรด' ?></span>
    </button>
</form>
