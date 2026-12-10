# Curtiss POS — Online Store Production Deployment & Smoke-Check Runbook

## 1. Pre-Deployment Backup
1. Create a full MySQL backup of the live database before running any migration:
   ```bash
   mysqldump -u <user> -p <database> > backup_pre_online_store_$(date +%F_%H%M).sql
   ```
2. Verify Apache/Nginx document roots:
   - POS Admin: `/POS/`
   - Public Storefront: `/Website/`
3. Verify upload directories exist and are writable by the web server:
   - `POS/uploads/online_catalog/`
   - `Website/storage/uploads/bank_slips/` (protected by `.htaccess` & `index.html`)

## 2. Database Migration
1. Execute the consolidated idempotent schema script on the live database:
   - `POS/migrations/live_deploy_online_store_all_stages.sql`
2. Run the seed migrations (safe & repeatable—only inserts if tables are empty):
   - `php POS/migrations/create_online_store_foundation.php`
   - `php POS/migrations/create_online_catalog_schema.php`
   - `php POS/migrations/create_online_fulfillment_and_returns_schema.php`
   - `php POS/migrations/create_online_accounting_schema.php`
   - `php POS/migrations/create_online_cms_reviews_whatsapp_schema.php`

## 3. Cron Job Setup (3-Day Stock Reservation Expiry)
Configure a server cron job (every 15 minutes) to automatically release unpaid/expired 3-day reservations:
```cron
*/15 * * * * /usr/bin/php /path/to/POS/cron/release_expired_online_reservations.php >> /var/log/online_reservations.log 2>&1
```
*(Or invoke `OnlineOrder::releaseExpiredReservations()` via CLI worker.)*

## 4. Post-Deployment Configuration Checklist (Pending Business Approvals)
Configure these settings in **Online Store -> Settings / Storefront CMS / Online Finance** (no live credentials are hardcoded):
1. **SMS / OTP Gateway**: Configure live Sri Lankan SMS provider endpoint, sender ID, and API key in `OnlineCustomerAuth` / `online_settings`.
2. **Payment Gateway & KOKO**: Configure live Sampath Bank IPG or Commercial Bank MPGS merchant credentials + webhook secret, and KOKO merchant credentials.
3. **Online Bank Account**: Update `online_bank_accounts` with the real Online Store Commercial/Sampath bank account number, branch, and opening balance.
4. **Delivery Fee Rules**: Confirm `default_delivery_fee` (currently `450.00`), `free_delivery_threshold` (`10000.00`), and `promo_free_delivery_enabled`.
5. **Courier Partners**: Confirm active couriers in `online_couriers` and optional API keys if upgrading from manual waybill entry.
6. **WhatsApp Business API**: Enter `whatsapp_api_url`, `whatsapp_phone_number_id`, `whatsapp_access_token`, and `whatsapp_admin_phones`, then set `whatsapp_enabled = 1`.
7. **Review Moderation Policy**: Confirm `review_auto_publish` (`0` = manual approval required; `1` = auto-publish verified reviews).

## 5. Post-Deployment Smoke Checks
1. Log into POS as **Super Admin / Admin / Manager** -> confirm **Online Store** button appears in floating bottom nav and opens `POS/online_dashboard.php` (`ONLINE • Isolated`).
2. Log into POS as **Cashier** -> confirm direct URL access to `POS/online_dashboard.php` and `POS/api/online_*.php` returns **HTTP 403**.
3. Open `Website/index.php`, `Website/shop.php`, and `Website/sitemap.php` -> confirm only `active` products appear and `draft`/`inactive` products return 404.
4. Verify existing POS terminal checkout, branch selector, and physical branch reports remain completely unchanged.

## 6. Emergency Rollback
If a database rollback is required, execute:
- `POS/migrations/live_rollback_online_store_all_stages.sql`
*(Drops only `online_*` tables; zero impact on physical POS tables.)*
