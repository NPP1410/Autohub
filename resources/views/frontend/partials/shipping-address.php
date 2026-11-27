<?php
// $shippingMember is optional on registration. Preserve unstructured legacy addresses verbatim.
$shippingMember = $shippingMember ?? null;
$addressService = app(\App\Services\Frontend\ThaiAddress::class);
$addressEscape = fn ($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$addressValue = fn ($field) => old($field, $shippingMember?->{$field} ?? '');
$addressLine = old('shipping_address_line', $shippingMember?->shipping_address_line ?? $shippingMember?->shipping_address ?? '');
$addressOptions = $addressService->options((string)$addressValue('shipping_province_code'), (string)$addressValue('shipping_district_code'));
$addressSelectedSubdistrict = collect($addressOptions['subdistricts'])->firstWhere('code', (string)$addressValue('shipping_subdistrict_code'));
?>
<fieldset class="shipping-address member-profile__field--full" data-shipping-address data-options-url="<?= $addressEscape(route('frontend.address-options')) ?>" style="border:0;padding:0;margin:0;min-width:0;width:100%">
    <legend class="h6 mb-3">Shipping address / ที่อยู่จัดส่ง</legend>
    <div class="row g-3">
        <div class="col-12"><label class="form-label" for="shipping_address_line">บ้านเลขที่ หมู่บ้าน อาคาร ซอย ถนน*</label><textarea class="form-control" id="shipping_address_line" name="shipping_address_line" rows="3" maxlength="1000" autocomplete="shipping address-line1" required><?= $addressEscape($addressLine) ?></textarea></div>
        <div class="col-12 col-sm-6"><label class="form-label" for="shipping_province_code">จังหวัด*</label><select class="form-select" id="shipping_province_code" name="shipping_province_code" autocomplete="shipping address-level1" required><option value="">เลือกจังหวัด</option><?php foreach($addressOptions['provinces'] as $row): ?><option value="<?= $addressEscape($row['code']) ?>" <?= $addressValue('shipping_province_code')===$row['code']?'selected':'' ?>><?= $addressEscape($row['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-12 col-sm-6"><label class="form-label" for="shipping_district_code" data-district-label><?= $addressValue('shipping_province_code')==='10'?'เขต':'เขต/อำเภอ' ?>*</label><select class="form-select" id="shipping_district_code" name="shipping_district_code" autocomplete="shipping address-level2" required <?= !$addressOptions['districts']?'disabled':'' ?>><option value="">เลือกเขต/อำเภอ</option><?php foreach($addressOptions['districts'] as $row): ?><option value="<?= $addressEscape($row['code']) ?>" <?= $addressValue('shipping_district_code')===$row['code']?'selected':'' ?>><?= $addressEscape($row['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-12 col-sm-6"><label class="form-label" for="shipping_subdistrict_code" data-subdistrict-label><?= $addressValue('shipping_province_code')==='10'?'แขวง':'แขวง/ตำบล' ?>*</label><select class="form-select" id="shipping_subdistrict_code" name="shipping_subdistrict_code" autocomplete="shipping address-level3" required <?= !$addressOptions['subdistricts']?'disabled':'' ?>><option value="">เลือกแขวง/ตำบล</option><?php foreach($addressOptions['subdistricts'] as $row): ?><option value="<?= $addressEscape($row['code']) ?>" <?= $addressValue('shipping_subdistrict_code')===$row['code']?'selected':'' ?>><?= $addressEscape($row['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-12 col-sm-6"><label class="form-label" for="shipping_postal_code">รหัสไปรษณีย์*</label><select class="form-select" id="shipping_postal_code" name="shipping_postal_code" autocomplete="shipping postal-code" required <?= !$addressSelectedSubdistrict?'disabled':'' ?>><option value="">เลือกพื้นที่ก่อน</option><?php foreach($addressSelectedSubdistrict['postcodes'] ?? [] as $postcode): ?><option value="<?= $addressEscape($postcode['code']) ?>" <?= $addressValue('shipping_postal_code')===$postcode['code']?'selected':'' ?>><?= $addressEscape($postcode['code'].(count($addressSelectedSubdistrict['postcodes'])>1?' — '.$postcode['detail']:'')) ?></option><?php endforeach; ?></select></div>
    </div>
    <p class="small text-muted mt-2">รหัสไปรษณีย์จะเติมตามพื้นที่ หากมีหลายรหัสให้เลือกตามหมู่หรือซอยของคุณ</p>
    <?php if($shippingMember?->shipping_address && !$shippingMember?->shipping_subdistrict_code): ?><p class="small text-muted">นำที่อยู่เดิมมาใส่ให้แล้ว กรุณาตรวจช่องบ้านเลขที่/ถนนและเลือกพื้นที่ก่อนบันทึกครั้งแรก</p><?php endif; ?>
    <p class="small" data-address-status role="status" aria-live="polite"></p><button class="btn btn-sm btn-outline-secondary" type="button" data-address-retry hidden>โหลดพื้นที่อีกครั้ง</button>
    <noscript>กรุณาเปิด JavaScript เพื่อเลือกจังหวัด เขต/อำเภอ และแขวง/ตำบล</noscript>
    <script type="application/json" data-address-initial><?= json_encode($addressOptions['subdistricts'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?></script>
</fieldset>
<script src="<?= $addressEscape(asset('frontend-assets/js/shipping-address.js')) ?>" defer></script>
