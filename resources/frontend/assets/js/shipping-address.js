document.querySelectorAll('[data-shipping-address]').forEach(widget => {
    if (widget.dataset.initialized) return;
    widget.dataset.initialized = 'true';
    const province = widget.querySelector('[name="shipping_province_code"]');
    const district = widget.querySelector('[name="shipping_district_code"]');
    const subdistrict = widget.querySelector('[name="shipping_subdistrict_code"]');
    const postal = widget.querySelector('[name="shipping_postal_code"]');
    const status = widget.querySelector('[data-address-status]');
    const retry = widget.querySelector('[data-address-retry]');
    let subdistricts = JSON.parse(widget.querySelector('[data-address-initial]').textContent);
    let revision = 0;
    let pending = null;
    let retryLevel = 'province';

    function fill(select, rows, placeholder) {
        select.replaceChildren(new Option(placeholder, ''));
        rows.forEach(row => select.add(new Option(row.name, row.code)));
        select.disabled = !rows.length;
    }

    function labels() {
        const bangkok = province.value === '10';
        widget.querySelector('[data-district-label]').textContent = (bangkok ? 'เขต' : 'อำเภอ') + '*';
        widget.querySelector('[data-subdistrict-label]').textContent = (bangkok ? 'แขวง' : 'ตำบล') + '*';
    }

    async function load(level) {
        const current = ++revision;
        pending?.abort();
        pending = new AbortController();
        retryLevel = level;
        retry.hidden = true;
        if (level === 'province') fill(district, [], 'เลือกเขต/อำเภอ');
        fill(subdistrict, [], 'เลือกแขวง/ตำบล');
        fill(postal, [], 'เลือกพื้นที่ก่อน');
        subdistricts = [];
        labels();
        if (!province.value || (level === 'district' && !district.value)) { status.textContent = ''; return; }
        status.textContent = 'กำลังโหลดพื้นที่…';
        try {
            const url = new URL(widget.dataset.optionsUrl, location.href);
            url.searchParams.set('province', province.value);
            if (level === 'district') url.searchParams.set('district', district.value);
            const response = await fetch(url, {signal: pending.signal, headers: {'Accept':'application/json'}});
            if (!response.ok) throw new Error('Address options unavailable');
            const data = await response.json();
            if (current !== revision) return;
            if (level === 'province') fill(district, data.districts, 'เลือกเขต/อำเภอ');
            else { subdistricts = data.subdistricts; fill(subdistrict, subdistricts, 'เลือกแขวง/ตำบล'); }
            status.textContent = '';
        } catch (error) {
            if (current !== revision || error.name === 'AbortError') return;
            status.textContent = 'โหลดพื้นที่ไม่สำเร็จ กรุณาลองอีกครั้ง';
            retry.hidden = false;
        }
    }

    province.addEventListener('change', () => load('province'));
    district.addEventListener('change', () => load('district'));
    subdistrict.addEventListener('change', () => {
        const row = subdistricts.find(row => row.code === subdistrict.value);
        const codes = row?.postcodes || [];
        fill(postal, codes.map(code => ({code: code.code, name: code.code + (codes.length > 1 ? ' — ' + code.detail : '')})), 'เลือกพื้นที่ก่อน');
        if (codes.length) postal.value = codes[0].code;
        status.textContent = codes.length > 1 ? 'พื้นที่นี้มีหลายรหัสไปรษณีย์ กรุณาตรวจสอบหมู่หรือซอยก่อนบันทึก' : '';
    });
    retry.addEventListener('click', () => load(retryLevel));
});
