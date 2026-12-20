# Changelog — WebAllCo Team Notes

## [1.0.0] — 2026-10-04

### ✨ Added
- کلاس `Jalali` برای پشتیبانی کامل از تقویم شمسی (تبدیل، اعتبارسنجی، سال کبیسه، نمایش نسبی، i18n ماه‌ها و روزها)
- Date Picker شمسی سبک (Vanilla JS، بدون وابستگی) با دکمه‌های امروز / فردا / هفته آینده / پاک کردن
- فایل `admin-menu.css` برای اصلاح سایز لوگوی منو (۲۰×۲۰) و Badge شمارنده منشن
- فایل `readability-fix.css` برای اصلاح کنتراست و خوانایی
- فایل `datepicker.css` برای استایل تقویم
- نمایش نسبی تاریخ («۲ ساعت پیش»، «دیروز»، «فردا»)
- نمایش «عقب‌افتاده» برای Due Date های گذشته
- تنظیمات: انتخاب تقویم (شمسی / میلادی / هر دو)، جداکننده، نوع ارقام
- Endpoint های `wac_jalali_to_gregorian` و `wac_gregorian_to_jalali`
- تکمیل خودکار @mention در متن یادداشت و کامنت
- متغیرهای CSS جدید (Semantic Dark)

### 🔧 Changed
- ترتیب enqueue اصلاح شد (menu → brand → admin → readability → datepicker → scripts)
- Badge های اولویت با رنگ‌های تیره‌تر
- لینک‌ها با رنگ teal روشن روی پس‌زمینه Navy
- Focus State استاندارد (`:focus-visible`)
- نمایش تاریخ در همه Templates به شمسی

### 🐛 Fixed
- مشکل سایز لوگو در منوی پیشخوان
- مشکل کنتراست Badge ها روی یادداشت‌های رنگی
- مشکل خوانایی لینک‌ها روی Navy/Teal
- اعتبارسنجی `Jalali::is_valid_jalali()`: اسفند ۳۰ روزه فقط در سال کبیسه معتبر است (در نسخه مرجع سند همیشه ۳۱ روز می‌پذیرفت)
- `Jalali::to_jalali()` از `strtr` استفاده می‌کند تا جایگزینی متوالی توکن‌ها خروجی را خراب نکند
- متغیر `$users` در `wp_localize_script` تعریف نشده بود؛ اکنون از `Admin::team_users()` پر می‌شود

### 📏 Contrast (measured, WCAG 2.x)
| جفت رنگ | نسبت |
|---|---|
| سفید روی Danger Dark `#c0392b` | 5.44:1 |
| متن تیره روی Warning Dark `#d68910` | 5.72:1 |
| سفید روی Success Dark `#1e8449` | 4.72:1 |
| متن سفید روی یادداشت Navy | 11.54:1 |
| لینک Teal Light روی یادداشت Navy | 7.49:1 |
| متن تیره روی یادداشت Teal | 6.43:1 |

> توجه: متن **سفید** روی `#d68910` فقط 2.82:1 است، بنابراین Badge «مهم» متن تیره دارد. متن Teal Light روی پس‌زمینه Teal فقط 1.63:1 است، بنابراین یادداشت Teal متن تیره دارد.

### 🔐 Security
- Nonce برای همه AJAX ها، Capability Check، Sanitize و Escape کامل
- Rate Limiting (بر پایه transient، قابل تنظیم)
- Ownership Check برای ویرایش و حذف (نویسنده یا مدیر)
- Logger برای عملیات حساس
