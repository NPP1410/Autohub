<form class="catalog-cart-form" method="post" action="<?= $esc(route('frontend.cart.add')) ?>" data-cart-form="add">
    <input type="hidden" name="_token" value="<?= $esc(csrf_token()) ?>">
    <input type="hidden" name="sku" value="<?= $esc($product['sku']) ?>">
    <?php if($cartShowQuantity??false): ?><label for="cartQuantity">จำนวน</label><input id="cartQuantity" class="form-control" type="number" name="quantity" value="1" min="1" max="999" step="1" required><?php else: ?><input type="hidden" name="quantity" value="1"><?php endif; ?>
    <button type="submit" class="catalog-cart-button" aria-label="<?= $esc('เพิ่มลงตะกร้า: '.$product['name']) ?>"><i class="bi bi-cart-plus" aria-hidden="true"></i> เพิ่มลงตะกร้า</button>
</form>
