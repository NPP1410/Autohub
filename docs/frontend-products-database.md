## สถานะล่าสุด 26 พฤศจิกายน 2026

ได้รับไฟล์ Excel สินค้าจริงแล้ว และนำเข้ายาง 257 SKU กับ EV/อุปกรณ์ 19 SKU บน DB โฮสต์เรียบร้อย รายละเอียดและผลตรวจอยู่ใน [customer-products-2026-11-26.md](customer-products-2026-11-26.md) ส่วนด้านล่างอธิบายการเชื่อม schema/SQL และขั้นตอนเตรียมเดิม

# ใช้ products เป็นสินค้าหลักสำหรับยางและเครื่องชาร์จ EV

## โครงสร้างที่เพิ่ม

- `products`: รหัสขาย ชื่อ ราคา รายละเอียด ยี่ห้อ หน่วยและรูป ใช้เป็นแหล่งหลักเดียว ไม่อ่าน `inventory_master` ซ้ำ
- `categories`: เตรียมรหัส `AUTO-TIRE` และ `AUTO-EV-CHARGER` ไม่แปลง Software/Hardware เดิมเป็นยาง
- `product_catalog_details`: mapping หมวดหน้าบ้าน สเปกเฉพาะ และสถานะเผยแพร่ แยกจากข้อมูล TR Cloud เพื่อไม่ถูก sync ทับ
- `product_catalog_details.product_id` คือเลข `products.id`; ส่วน `products.product_id` คือรหัส SKU ภายนอก

ยางมี `tire_size` และสเปก load_index/speed_rating/tread_pattern/warranty เครื่องชาร์จมี power_kw/connector/voltage/phase/cable_length/warranty เก็บสเปกใน JSON ที่จำกัด key ตามชนิดสินค้า ไม่เปิดแก้ข้อมูลบัญชีหรือต้นทุน

## ลำดับเปิดใช้จริง

### 1. เตรียมสินค้าจริงและยืนยัน DB

SQL ที่ได้รับมีโปรแกรมบัญชี เมาส์และคีย์บอร์ด ยังไม่มีสินค้ายาง/EV ขอข้อมูลจริงอย่างน้อยประเภทละ 1 SKU จากหลังบ้านก่อน เพื่อทดสอบชื่อ ราคา หน่วย ยี่ห้อ รูปและสเปก ไม่เปลี่ยนสินค้าเดิมให้กลายเป็นยางโดยเดาเอง

ถ้าจะ import SQL ให้เริ่มใน DB พัฒนาแยก ไฟล์มี `CREATE DATABASE alpha`, `USE alpha` และข้อมูลแอดมิน session/สิทธิ์ ไม่ควร import ทั้งไฟล์ทับ DB ใช้งาน เลือกตารางและตรวจความสัมพันธ์ก่อน งานนี้ยังไม่ import หรือเปลี่ยน DB จริง

### 2. รัน migration และเตรียมหมวดหมู่

จากโฟลเดอร์ Laravel เมื่อมี `products` และ `categories` ตาม schema แล้ว:

```sh
php artisan migrate --path=database/migrations/2026_11_24_000001_create_product_catalog_details_table.php
php artisan frontend:prepare-catalog --dry-run
php artisan frontend:prepare-catalog
```

prepare เพิ่มเฉพาะรหัสหมวดที่ยังไม่มี ไม่แก้รายการเดิม รันซ้ำได้ หากหลังบ้านมีรหัสหมวดยาง/EV จริงอยู่แล้ว ให้ตกลงและแก้ `config/frontend_catalog.php` ก่อน prepare

**migration/prepare/catalog-product เขียนลง DB ที่ `.env` เชื่อมอยู่ ถ้าเป็น host ก็มีผลบน host โดยตรง** ยังไม่รันคำสั่งเหล่านี้กับ DB จริง บน host ใช้ `/usr/local/php83/bin/php` แทน `php`

### 3. เพิ่มสินค้าใน products ผ่านหลังบ้าน/TR Cloud แล้วเลือกเผยแพร่

แทน SKU ด้านล่างด้วยรหัสที่มีอยู่จริง คำสั่งไม่สร้างสินค้าหรือราคา:

```sh
php artisan frontend:catalog-product YOUR-TIRE-SKU --kind=tire --tire-size=255/45R19 --spec=load_index=104 --spec=speed_rating=W
php artisan frontend:catalog-product YOUR-EV-SKU --kind=charger --spec=power_kw=7 --spec="connector=Type 2" --spec=phase=1
```

แก้สเปกด้วยคำสั่งเดิมได้ โดยคงค่าเดิมที่ไม่ได้ส่งมา ปิดเผยแพร่:

```sh
php artisan frontend:catalog-product YOUR-TIRE-SKU --unpublish
```

คำสั่งเขียนเฉพาะ metadata ไม่แก้ชื่อ ราคา หมวดข้อความ หรือสถานะจาก TR Cloud สินค้าต่างรุ่น/ขนาดที่ขายคนละ SKU ควรเป็นคนละแถวใน products ปัจจุบันจัดสเปกผ่าน CLI ยังไม่ได้เพิ่มฟอร์มหลังบ้าน

TR sync ต้องรักษา `products.id` ของ SKU เดิมด้วย upsert ไม่ truncate/delete แล้วสร้างใหม่ เพราะมี FK ของ metadata และต้องไม่ sync ทับตาราง metadata นี้

### 4. เปิดโหมดอ่านฐานข้อมูล

ใน `.env`:

```dotenv
FRONTEND_CATALOG_SOURCE=database
```

```sh
php artisan config:clear
php artisan frontend:publish-assets
```

ทดสอบ `/frontend/product.php` ระบบแสดงเฉพาะรายการที่เลือกเผยแพร่ พร้อม `products.status=1`, `obsolete=0`, `restrict=0` และหมวดเปิดใช้งาน หากยังไม่เผยแพร่จะเป็นรายการว่าง ไม่มีการสร้างยางปลอม หาก schema ยังไม่พร้อมจะตอบ 503 อย่างชัดเจน ไม่มี fallback ตัวอย่างเงียบ ๆ

ค่าเริ่มต้นปัจจุบันเป็น `database` หลังนำเข้าข้อมูลจริง หากต้องการชุดตัวอย่างเพื่อพัฒนา ให้ตั้ง `demo` แบบเจาะจงแล้ว clear config

### 5. ค่อยต่อสต็อกและคำสั่งซื้อ

โหมด DB แสดง “รอยืนยันสต็อก” และปิดการกรอง/เรียงตามสต็อก ไม่ใช้ maximum_stock/reorder_point เป็นยอดคงเหลือ ขอ schema/API ยอดพร้อมขาย แยกคลังและยอดจองก่อนเพิ่ม stock ledger

ราคาหน้านี้คือ sell_price มาตรฐาน ยังไม่เดาส่วนลด กลุ่มลูกค้า หรือภาษีรวม/แยก ต้องยืนยันกับหลังบ้านก่อนทำ checkout ไม่มีการส่งราคาซื้อ ต้นทุน หรือรหัสบัญชีไปหน้าบ้าน รูปที่ไม่พร้อมใช้ placeholder

## ทดสอบ

```sh
php artisan test --filter=FrontendDatabaseCatalogTest
```

ใช้ SQLite :memory: สร้างตารางก่อนเขียนข้อมูล ไม่ใช้ DB จาก .env ทดสอบการเผยแพร่ หมวด สเปก ค้นหา/กรอง/เรียง/แบ่งหน้า ราคา ข้อมูลภายในไม่รั่ว stock ไม่ปลอม และโหมด demo เดิม
