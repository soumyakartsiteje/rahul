# 📍 Attendance System (Selfie + Geofence + Live Tracking)

Mobile-app style web attendance system — PHP + MySQL, free hosting (InfinityFree) par chalta hai.

## Features
- **Admin:** user ID/password banana, reference photo lagana, date-wise attendance dekhna
- **Photo match:** punch photo aur reference photo side-by-side, Approve / Reject
- **Geofence:** map par center + radius set karna, bahar se punch par ⚠️ flag
- **Live tracking:** punched-in users ka live map (har ~10 sec refresh)
- **User:** login → selfie → Punch In / Punch Out, apni history

## Files
| File | Kaam |
|---|---|
| `index.html` | App UI (mobile style) |
| `api.php` | Backend API |
| `setup.php` | Tables + admin ek baar banata hai (baad me delete karein) |
| `config.sample.php` | Settings ka sample → copy karke `config.php` banayein |
| `uploads/` | Photos (PHP execution band, `.htaccess` ke saath) |

## Setup
1. MySQL database banayein.
2. `config.sample.php` ko `config.php` naam se copy karke DB details aur admin password bharein.
3. Sab files server ke `htdocs` / `public_html` me upload karein.
4. HTTPS chalu karein (camera aur GPS ke liye zaroori).
5. `https://yourdomain/setup.php` kholein → sab "OK" aaye → **setup.php delete karein**.
6. `index.html` kholkar admin se login karein.

## Security notes
- `config.php` aur uploaded photos ko Git me commit na karein.
- Admin password strong rakhein aur setup ke baad `setup.php` hata dein.
- Photo match manual hai (admin aankhon se dekhta hai); auto face-recognition nahi hai.

## Requirements
PHP 7.4+ (PDO MySQL), MySQL/MariaDB, HTTPS.
