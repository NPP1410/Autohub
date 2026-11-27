# รายการโปรดหน้าบ้าน

- หน้า `/frontend/favorites.php` แสดงสินค้าที่บันทึกเฉพาะบัญชีที่เข้าสู่ระบบ ค้นหา กรอง และแบ่งหน้าได้
- ปุ่มหัวใจในรายการสินค้าและรายละเอียดสินค้า เพิ่ม/นำออกพร้อม SweetAlert รองรับ POST ปกติเมื่อปิด JavaScript
- เก็บ SKU ใน `frontend_favorites` โดยมี unique (frontend_user_id, sku) และลบตามบัญชีเมื่อบัญชีถูกลบ
- POST `/frontend/favorites` รับเฉพาะ sku และ saved (1/0); ใช้เจ้าของจาก frontend guard, CSRF และจำกัดความถี่ ไม่รับ user ID จากผู้ใช้
- อ่านสินค้าและราคาปัจจุบันจาก ProductCatalog ตาม B2C/B2B สินค้าปิดเผยแพร่จะไม่ปรากฏและเพิ่มใหม่ไม่ได้
- Migration: `php artisan migrate --path=database/migrations/2026_11_26_000002_create_frontend_favorites_table.php`
- ไม่แก้ข้อมูลสินค้าหรือระบบหลังบ้าน
