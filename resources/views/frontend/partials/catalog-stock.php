<?php if ($product['stock'] === null): ?>
<p class="catalog-stock">รอยืนยันสต็อก</p>
<?php else: ?>
<p class="catalog-stock <?= $product['stock'] > 0 ? 'is-available' : 'is-empty' ?>"><?= $product['stock'] > 0 ? 'มีสต็อก '.$product['stock'].' '.$esc($product['unit']) : 'สินค้าหมด' ?></p>
<?php endif; ?>