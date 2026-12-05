# Multi-Domain CMS + RESTful API (Laravel 12)

ระบบจัดการบทความแบบหลายโดเมน (Multi-Domain CMS) พร้อม RESTful API แยกสำหรับแต่ละเว็บไซต์ พัฒนาด้วย **Laravel 12 + Sanctum + Blade + Tailwind CSS + Alpine.js**

## บทบาทผู้ใช้งานและบัญชีทดสอบ (Demo Seeder)

| บทบาท             | อีเมล                 | รหัสผ่าน      | สิทธิ์การใช้งาน                                                              |
| ----------------- | --------------------- | ------------- | ---------------------------------------------------------------------------- |
| `admin_dev`       | `dev@cms.local`       | `password123` | ดูแลทั้งระบบ, สร้าง/เปิด-ปิดโดเมน, กำหนดสิทธิ์ผู้ใช้, โอนย้ายบทความข้ามโดเมน |
| `admin_webmaster` | `webmaster@cms.local` | `password123` | จัดการเฉพาะโดเมนที่ได้รับอนุญาต (`tech-daily`, `health-hub`) เท่านั้น        |

## วิธีติดตั้งและเริ่มต้นใช้งานบน XAMPP

```powershell
cd C:\xampp\htdocs\Multi-Domain-CMS
C:\xampp\php\php.exe artisan migrate:fresh --seed
C:\xampp\php\php.exe artisan storage:link
C:\xampp\php\php.exe artisan serve
```

เข้าใช้งานหน้าเว็บแอดมินได้ที่: `http://127.0.0.1:8000/login`

## การนำเข้าข้อมูลจากไฟล์ SQL เดิม (`backend_articles.sql`)

1. สร้างฐานข้อมูลชั่วคราวใน phpMyAdmin (เช่น `backend_articles`) แล้ว Import ไฟล์ `backend_articles.sql`
2. ตั้งค่าการเชื่อมต่อใน `.env`:

```env
LEGACY_DB_HOST=127.0.0.1
LEGACY_DB_PORT=3306
LEGACY_DB_DATABASE=backend_articles
LEGACY_DB_USERNAME=root
LEGACY_DB_PASSWORD=
```

3. ตรวจสอบ/ปรับชื่อคอลัมน์ (ถ้าต่างจากค่ามาตรฐาน) ใน [config/legacy_migration.php](config/legacy_migration.php)
4. ทดสอบแบบ Dry-Run และรันนำเข้าจริง:

```powershell
C:\xampp\php\php.exe artisan cms:import-legacy --dry-run
C:\xampp\php\php.exe artisan cms:import-legacy --domain-code=legacy-main --domain-name="Main Website" --domain-host=main.example.com --images-dir="C:\xampp\htdocs\old-cms\uploads"
```

## การทดสอบ RESTful API ด้วย Postman

Import ไฟล์ [docs/Multi-Domain-CMS.postman_collection.json](docs/Multi-Domain-CMS.postman_collection.json) เข้า Postman ได้ทันที

### Public Content API (สำหรับ React / Vue / Angular)

แนบ Header `X-Domain-Key` (เช่น `dom_tech_daily_demo_key_2026`) หรือ `X-Domain-Code` (เช่น `tech-daily`):

- `GET /api/v1/public/domain`
- `GET /api/v1/public/articles?page=1&per_page=10&category=ai-trends&tag=ai&search=...`
- `GET /api/v1/public/articles/{slug}`
- `GET /api/v1/public/categories`
- `GET /api/v1/public/tags`

### การตั้งเวลาเผยแพร่บทความอัตโนมัติ (Scheduled Publish)

ตั้ง Task Scheduler / Cronjob ให้รันทุกนาที:

```powershell
C:\xampp\php\php.exe artisan schedule:run
```

หรือสั่งเผยแพร่ทันทีด้วยมือ:

```powershell
C:\xampp\php\php.exe artisan cms:publish-scheduled
```

## การเปิดใช้ PHP GD สำหรับปรับขนาดและบีบอัดรูปอัตโนมัติบน XAMPP

เปิดไฟล์ `C:\xampp\php\php.ini` และเอา `;` หน้า `;extension=gd` ออก แล้วรีสตาร์ต Apache (หากยังไม่ได้เปิด ระบบจะยังคงบันทึกรูปภาพต้นฉบับได้ตามปกติโดยไม่เกิด Error)
