document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-favorite-form]').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            const button = form.querySelector('button');
            if (button.disabled) return;
            button.disabled = true;
            try {
                const response = await fetch(form.action, {method: 'POST', credentials: 'same-origin', headers: {'Accept':'application/json'}, body: new FormData(form)});
                if (response.redirected) { window.location.assign(response.url); return; }
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(response.status === 419 ? 'เซสชันหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่' : (response.status === 404 ? 'สินค้านี้ไม่พร้อมใช้งานแล้ว' : 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง'));
                form.querySelector('[name="saved"]').value = data.saved ? '0' : '1';
                button.classList.toggle('is-saved', data.saved);
                button.setAttribute('aria-pressed', String(data.saved));
                button.setAttribute('aria-label', data.saved ? 'นำออกจากรายการโปรด' : 'เพิ่มในรายการโปรด');
                button.querySelector('i').className = data.saved ? 'bi bi-heart-fill' : 'bi bi-heart';
                button.querySelector('span').textContent = data.saved ? 'บันทึกแล้ว' : 'รายการโปรด';
                if (window.frontendAlert) await window.frontendAlert(data.message, 'success');
                if (window.location.pathname.endsWith('/favorites.php') && !data.saved) window.location.reload();
            } catch (error) {
                if (window.frontendAlert) await window.frontendAlert(error.message, 'error');
                else window.alert(error.message);
            } finally { button.disabled = false; }
        });
    });
});
