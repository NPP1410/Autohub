document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-cart-form]').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            if (button.disabled) return;
            button.disabled = true;
            try {
                if (form.dataset.cartForm === 'remove' && window.Swal) {
                    const answer = await Swal.fire({icon:'question',titleText:'นำสินค้านี้ออกจากตะกร้า?',showCancelButton:true,confirmButtonText:'นำออก',cancelButtonText:'ยกเลิก',confirmButtonColor:'#ff4b32'});
                    if (!answer.isConfirmed) return;
                }
                const response = await fetch(form.action, {method:'POST',credentials:'same-origin',headers:{Accept:'application/json'},body:new FormData(form)});
                if (response.redirected) { window.location.assign(response.url); return; }
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const validation = data.errors ? Object.values(data.errors).flat().join('\n') : '';
                    throw new Error(response.status === 419 ? 'เซสชันหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่' : response.status === 404 ? 'สินค้านี้ไม่พร้อมใช้งานแล้ว กรุณารีเฟรชตะกร้า' : validation || 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
                }
                document.querySelectorAll('[data-cart-count]').forEach(function (badge) { badge.textContent = data.quantity_count; badge.hidden = data.quantity_count === 0; });
                if (window.frontendAlert) await window.frontendAlert(data.message,'success');
                if (window.location.pathname.endsWith('/cart.php')) window.location.reload();
            } catch (error) {
                if (window.frontendAlert) await window.frontendAlert(error.message,'error');
                else window.alert(error.message);
            } finally { button.disabled = false; }
        });
    });
});
