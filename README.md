# PARTWAY — เว็บไซต์อะไหล่รถยนต์ (PHP)

Frontend เว็บไซต์ขายอะไหล่รถยนต์ แยกไฟล์เป็นส่วน ๆ ด้วย PHP include เพื่อให้จัดการง่ายและเป็นระเบียบ

## โครงสร้างไฟล์

```
partway-php/
├── index.php                 ← ไฟล์หลัก ประกอบทุกส่วนเข้าด้วยกัน
├── includes/                 ← ส่วนประกอบ HTML แต่ละส่วนของหน้าเว็บ
│   ├── head.php               (meta, fonts, Tailwind config, CSS)
│   ├── topbar.php             (แถบบนสุด: สาขา, เบอร์โทร)
│   ├── header.php             (โลโก้, ค้นหา, ไอคอนบัญชี/ตะกร้า)
│   ├── mega-menu.php          (เมนูหมวดหมู่แบบ dropdown)
│   ├── mobile-nav.php         (เมนูสำหรับมือถือ)
│   ├── hero.php               (แบนเนอร์หลัก)
│   ├── vehicle-finder.php     (วิดเจ็ตค้นหาอะไหล่ตามรุ่นรถ)
│   ├── trust-strip.php        (ป้ายความน่าเชื่อถือ 4 รายการ)
│   ├── categories.php         (กริดหมวดหมู่สินค้า)
│   ├── flash-sale.php         (โซน Flash Sale + นับถอยหลัง)
│   ├── brands.php             (แถบแบรนด์รถยนต์)
│   ├── products.php           (ส่วนสินค้า: ตัวกรอง + กริดสินค้า + pagination)
│   ├── product-filters.php    (แถบตัวกรองด้านข้าง)
│   ├── product-card.php       (การ์ดสินค้า 1 ใบ — ใช้ซ้ำในลูป)
│   ├── pagination.php         (ปุ่มแบ่งหน้า)
│   ├── newsletter.php         (สมัครรับข่าวสาร)
│   └── footer.php             (ส่วนท้ายเว็บไซต์)
├── data/                      ← ข้อมูลตัวอย่าง (mock data) แยกจากหน้าตา
│   ├── categories.php
│   ├── brands.php
│   └── products.php
└── assets/
    ├── css/style.css          (CSS เสริมนอกเหนือจาก Tailwind)
    └── js/
        ├── tailwind-config.js (ธีมสี/ฟอนต์ของ Tailwind)
        └── main.js             (เมนูมือถือ, นับถอยหลัง Flash Sale)
```

## วิธีรัน

ต้องมี PHP ติดตั้งในเครื่อง (PHP 7.4 ขึ้นไป) จากนั้นรันคำสั่งนี้ในโฟลเดอร์ `partway-php/`:

```bash
php -S localhost:8000
```

แล้วเปิดเบราว์เซอร์ไปที่ `http://localhost:8000`

หรือหากใช้ XAMPP / Laragon / MAMP ให้คัดลอกโฟลเดอร์ `partway-php` ไปไว้ใน `htdocs` (หรือโฟลเดอร์ที่ตั้งเป็น web root) แล้วเปิด `http://localhost/partway-php/`

> เว็บไซต์นี้ยังเป็น **Frontend เท่านั้น** ปุ่มต่าง ๆ เช่น ค้นหา, ใส่ตะกร้า, สมัครสมาชิก ยังไม่เชื่อมต่อฐานข้อมูลหรือระบบหลังบ้านจริง ข้อมูลสินค้า/หมวดหมู่/แบรนด์ทั้งหมดเป็น mock data ในโฟลเดอร์ `data/` ซึ่งออกแบบให้พร้อมเชื่อมต่อกับฐานข้อมูลจริงได้ในอนาคต โดยแก้ให้ `load_data()` ดึงจากฐานข้อมูลแทนไฟล์ array

## ระบบตะกร้าสินค้า / คำสั่งซื้อ (ใหม่)

ฟีเจอร์ที่เพิ่มเข้ามา ใช้ฐานข้อมูลจริงทั้งหมด (auto-migrate ตอนรันครั้งแรกเหมือนระบบสมาชิก/สินค้า):

- **ตะกร้าสินค้า** (`cart.php`, `includes/cart.php`) — เก็บใน session, เพิ่ม/แก้จำนวน/ลบสินค้าได้ทั้งสมาชิกและผู้เยี่ยมชม (ต้องล็อกอินตอนไปหน้าชำระเงิน)
- **โค้ดส่วนลด + แต้มสะสม** — กรอกโค้ดหรือใช้แต้มแลกส่วนลดได้ในหน้าตะกร้า จัดการโค้ดได้ที่ Admin → โค้ดส่วนลด
- **เลือกขนส่ง** (`checkout.php`) — มาตรฐาน หรือด่วนพิเศษ (ต้องแนบลิงก์ Google Maps)
- **ชำระเงิน** (`order.php`) — โอนผ่านบัญชีธนาคาร หรือสแกนพร้อมเพย์ (สร้าง QR อัตโนมัติผ่าน promptpay.io) พร้อมแนบสลิปรอตรวจสอบ
- **ระบบหลังบ้าน** — Admin → คำสั่งซื้อ: ยืนยัน/ปฏิเสธสลิป, อัปเดตสถานะจัดส่ง, ยกเลิกคำสั่งซื้อ (คืนสต๊อก/แต้มอัตโนมัติ); Admin → ตั้งค่าการชำระเงิน: ตั้งค่าบัญชีธนาคาร/พร้อมเพย์/ค่าส่ง/อัตราแต้มสะสม

ไฟล์หลักที่เพิ่ม: `includes/cart.php`, `includes/orders.php`, `includes/settings.php`, `cart.php`, `cart-action.php`, `checkout.php`, `order.php`, `my-orders.php`, `admin/orders.php`, `admin/order-detail.php`, `admin/discount-codes.php`, `admin/discount-code-form.php`, `admin/payment-settings.php`

## ปรับแต่งง่าย ๆ

- **เพิ่ม/แก้สินค้า**: แก้ไฟล์ `data/products.php`
- **เพิ่ม/แก้หมวดหมู่**: แก้ไฟล์ `data/categories.php`
- **เพิ่ม/แก้แบรนด์**: แก้ไฟล์ `data/brands.php`
- **เปลี่ยนสีธีม**: แก้ `assets/js/tailwind-config.js`
- **เปลี่ยนฟอนต์/สไตล์เสริม**: แก้ `assets/css/style.css`
