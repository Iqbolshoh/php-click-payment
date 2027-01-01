# 💳 PHP Click Payment

A small, dependency-free **PHP + MySQL** example of accepting payments through **[CLICK](https://click.uz)** (Uzbekistan) with its **SHOP-API**: a checkout page that sends the buyer to CLICK, and the two server callbacks CLICK calls back — **Prepare** and **Complete**.

| Desktop | Mobile |
|---|---|
| ![Checkout page on desktop](screenshots/checkout-desktop.webp) | <img src="screenshots/checkout-mobile.webp" alt="Checkout page on mobile" width="260"> |

---

## ✨ What it does

- 🛒 **Checkout** (`index.php`) — shows the order total; *Pay with CLICK* creates a `pending` order and redirects (HTTP 303) to `https://my.click.uz/services/pay` with `service_id`, `merchant_id`, `amount`, `transaction_param` (the order ID) and an optional `return_url`.
- 🏗️ **Prepare** (`prepare.php`, `action = 0`) — CLICK asks whether the order can be paid. The order must exist, the amount must match, and it must not be paid or cancelled. The order becomes `prepared`; a repeated Prepare returns the same `merchant_prepare_id`.
- ✅ **Complete** (`complete.php`, `action = 1`) — CLICK reports the result. On success the order becomes `paid` (exactly once); if CLICK sends a negative `error`, the order becomes `cancelled`.
- 🔐 **Signature check** on every callback: `md5` of the documented fields plus your `SECRET_KEY`, compared in constant time.
- 📝 **Log** of every request and answer (`logs/click.log` by default) without the signature.

## 🔄 Payment flow

```
Buyer ──► index.php ──(303)──► my.click.uz ──► buyer pays
                                   │
                                   ├──► POST prepare.php   (action=0)  → merchant_prepare_id
                                   └──► POST complete.php  (action=1)  → merchant_confirm_id
```

Order status in the `payments` table: `pending` → `prepared` → `paid` or `cancelled`.

## 🔏 Signatures

| Callback | `sign_string` = `md5(...)` of |
|---|---|
| Prepare | `click_trans_id` `service_id` `SECRET_KEY` `merchant_trans_id` `amount` `action` `sign_time` |
| Complete | `click_trans_id` `service_id` `SECRET_KEY` `merchant_trans_id` `merchant_prepare_id` `amount` `action` `sign_time` |

## 📬 Request and response fields

**Prepare request:** `click_trans_id`, `service_id`, `click_paydoc_id`, `merchant_trans_id`, `amount`, `action` (0), `error`, `error_note`, `sign_time`, `sign_string`<br>
**Prepare response:** `error`, `error_note`, `click_trans_id`, `merchant_trans_id`, `merchant_prepare_id`

**Complete request:** the same fields plus `merchant_prepare_id`, with `action` = 1<br>
**Complete response:** `error`, `error_note`, `click_trans_id`, `merchant_trans_id`, `merchant_confirm_id`

## ⚠️ Error codes returned

| Code | `error_note` | When |
|---:|---|---|
| 0 | Success | Accepted |
| -1 | SIGN CHECK FAILED! | Signature does not match |
| -2 | Incorrect parameter amount | Amount differs from the order |
| -3 | Action not found | `action` is not 0 (Prepare) / 1 (Complete) |
| -4 | Already paid | Order is already paid |
| -5 | User does not exist | Unknown `merchant_trans_id` in Prepare |
| -6 | Transaction does not exist | Complete for an unknown or un-prepared transaction |
| -7 | Failed to update user | Database error (details only in the log) |
| -8 | Error in request from click | A required field is missing |
| -9 | Transaction cancelled | Order cancelled, or CLICK reported an error in Complete |

## 📂 Project structure

| File | Purpose |
|---|---|
| `index.php` | Checkout page, creates the order and redirects to CLICK |
| `prepare.php` | Prepare callback |
| `complete.php` | Complete callback |
| `click.php` | Shared callback helpers: error codes, signature check, JSON answer, log |
| `config.php` | Settings (database, CLICK credentials, amount, log path) and a small `mysqli` wrapper |
| `database.sql` | `payments` table |
| `logs/.htaccess` | Denies web access to the log folder on Apache |
| `tests/fake-click.php` | Local test that plays the role of CLICK |

## 🚀 Getting started

**Requirements:** PHP 8.1+ with `mysqli` (and `curl` for the test script), MySQL or MariaDB.

1. Create the database:
   ```bash
   mysql -u root -p < database.sql
   ```
2. Configure it — either edit the fallbacks in `config.php` or set environment variables:

   | Variable | Meaning |
   |---|---|
   | `DB_SERVER`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME` | Database connection (`DB_NAME` defaults to `click_payment`) |
   | `CLICK_MERCHANT_ID`, `CLICK_SERVICE_ID`, `CLICK_MERCHANT_USER_ID`, `CLICK_SECRET_KEY` | Credentials from the CLICK merchant cabinet |
   | `PAYMENT_AMOUNT` | Demo order amount in UZS (default `1000`) |
   | `CLICK_RETURN_URL` | Optional page CLICK sends the buyer back to |
   | `CLICK_LOG_FILE` | Log path (default `logs/click.log`) |

3. In the CLICK merchant cabinet set the callback URLs to `https://your-domain/prepare.php` and `https://your-domain/complete.php`.
4. Keep the log out of reach: on Apache `logs/.htaccess` already denies it; on nginx add `location ^~ /logs/ { deny all; }` or point `CLICK_LOG_FILE` outside the web root.

## 🧪 Testing locally (no real payments)

`tests/fake-click.php` signs requests with your secret and calls your own server the way CLICK would. It reads the checkout redirect but never follows it, so CLICK is never contacted.

```bash
export DB_SERVER=127.0.0.1 DB_USERNAME=... DB_PASSWORD=... DB_NAME=click_payment
export CLICK_SERVICE_ID=12345 CLICK_MERCHANT_ID=999 CLICK_SECRET_KEY=local-test-secret
php -S 127.0.0.1:8000 &
php tests/fake-click.php http://127.0.0.1:8000
```

It runs 13 checks: checkout → Prepare → repeated Prepare → Complete → double Complete (-4), Prepare of a paid order (-4), wrong signature (-1), missing fields (-8), unknown order (-5), wrong amount (-2), Complete without Prepare (-6), and a cancelled payment (-9, twice).

## 🛠️ Technologies

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML](https://img.shields.io/badge/HTML-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS](https://img.shields.io/badge/CSS-1572B6?style=for-the-badge&logo=css3&logoColor=white)

## 📜 License

[MIT](LICENSE) © 2026 Iqbolshoh Ilhomjonov

## 🤝 Contributing

Issues and pull requests are welcome.

## 📬 Connect with Me

<p align="center">
  <a href="mailto:iilhomjonov777@gmail.com"><img src="https://img.shields.io/badge/Email-D14836?style=for-the-badge&logo=gmail&logoColor=white" alt="Email"></a>
  <a href="tel:+998997799333"><img src="https://img.shields.io/badge/Phone-25D366?style=for-the-badge&logo=phone&logoColor=white" alt="Phone"></a>
  <a href="https://github.com/iqbolshoh"><img src="https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white" alt="GitHub"></a>
  <a href="https://linkedin.com/in/iqbolshoh"><img src="https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white" alt="LinkedIn"></a>
  <a href="https://t.me/+998997799333"><img src="https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white" alt="Telegram"></a>
  <a href="https://wa.me/998997799333"><img src="https://img.shields.io/badge/WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white" alt="WhatsApp"></a>
  <a href="https://instagram.com/iqbolshoh.dev"><img src="https://img.shields.io/badge/Instagram-E4405F?style=for-the-badge&logo=instagram&logoColor=white" alt="Instagram"></a>
  <a href="https://x.com/iqbolshoh_dev"><img src="https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white" alt="X"></a>
  <a href="https://www.youtube.com/@iqbolshoh_dev"><img src="https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube&logoColor=white" alt="YouTube"></a>
</p>
