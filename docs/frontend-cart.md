# ตะกร้าสินค้าหน้าบ้าน

- `/frontend/cart.php`: ตะกร้าจริงแยกตามบัญชี เก็บใน `frontend_cart_items` (unique user+SKU, FK ลบตามบัญชี)
- POST `/frontend/cart/add`, `/update`, `/remove`: CSRF, frontend authentication และ rate limit; รับ SKU/จำนวนเท่านั้น ไม่ใช้ราคา ยอดรวม หรือ user ID จาก browser
- เพิ่มซ้ำรวมจำนวน, อัปเดตเป็นจำนวนใหม่, ลบได้แม้สินค้าปิดเผยแพร่; serialize การเปลี่ยนด้วย lock แถวบัญชี
- จำกัด 1–999 ต่อ SKU และ 100 SKU ต่อบัญชี เป็นข้อจำกัดตะกร้า ไม่ใช่จำนวนสต็อก
- ใช้ราคาและการเปิดเผยแพร่ปัจจุบันจาก ProductCatalog ทุกครั้ง รวมยอดด้วยจำนวนเต็มสตางค์ ตาม B2C/B2B
- ไม่มีราคา: แสดงสอบถามราคา ไม่ถือเป็นของฟรี; สินค้าปิดเผยแพร่คงแถวให้ลบได้ ไม่นับยอดรวม
- มี SweetAlert และ POST ปกติเมื่อไม่มี JavaScript; หน้าเล็กจัดบล็อกให้อ่านได้
- ยังไม่สร้าง order, ชำระเงิน, ตัด/จองสต็อก, คิดภาษี หรือค่าจัดส่ง
- Migration: `php artisan migrate --path=database/migrations/2026_11_26_000003_create_frontend_cart_items_table.php`
