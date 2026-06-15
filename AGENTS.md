# Veloura Fashion. — PHP Shopping Website

## Architecture

- Procedural PHP 7.4+/8.x with MySQL/MariaDB, no framework
- No package manager, build tools, tests, linter, or typechecker
- Every page calls `session_start()` then includes `header.php` or `footer.php`
- `database.php` is included for DB access; credentials: `root` / `root2020` / `db_shop`
- Two auth systems: `user_mast` (bcrypt via `password_hash`/`password_verify`) and `admin_mast` (plaintext comparison)

## Setup

```sql
CREATE DATABASE IF NOT EXISTS db_shop;
SOURCE database/website.sql;
```

## Key endpoints

| Path | Purpose |
|---|---|
| `index.php` | Homepage with carousel + featured products |
| `detail.php?p_id=N` | Product detail + add-to-cart / buy-now |
| `add_to_cart.php` | POST handler — requires login session |
| `cart_detail.php` | View/edit/delete cart items |
| `checkout.php?cart_id=N` or `?cart_detail_id=N` | Billing form, creates order |
| `login.php` | Logs in both admin_mast (plaintext) and user_mast (bcrypt) |
| `admin_login.php` | Admin-only login (plaintext) |
| `admin_index.php` | Admin dashboard (requires `admin_id` session) |
| `adminer.php` | Adminer 4.8.1 — full DB admin tool (no auth gate) |
| `info.php` | `phpinfo()` |

## Admin accounts (from SQL seed)

| Email | Password |
|---|---|
| `admins@gmail.com` | `0531` |
| `adminm@gmail.com` | `1110` |

## Cart & checkout flow

1. `cart_mast` holds one row per user; `cart_detail` holds line items (p_id, qnt, size)
2. `add_to_cart.php` — creates cart if missing, upserts items. `buy_now` skips cart and goes direct to checkout
3. Checkout accepts `cart_id` (buy all) or `cart_detail_id` (buy single item), creates `bill_mast` + `order_mast` + `order_detail`, decrements stock
4. GST is hardcoded at 2% (`$gst_rate = 0.02`)

## Security notes

- **SQL injection throughout** — all queries use string interpolation with `$_GET`/`$_POST` values. No prepared statements. An agent should expect this as the norm.
- Admin passwords are stored in plaintext in `admin_mast`
- `adminer.php` has no auth gate (requires DB credentials only)

## Image paths

Product images are stored under `img/` in category subfolders: `women/`, `men/`, `couple/`. Paths in DB are like `women/w1_cs1.jpg`.

## Database tables

`about`, `admin_mast`, `advertisement`, `bill_mast`, `cart_detail`, `cart_mast`, `category_mast`, `order_detail`, `order_mast`, `product_mast`, `user_mast`

## Running locally

```bash
php -S localhost:8000
```
