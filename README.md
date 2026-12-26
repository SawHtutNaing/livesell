# Eain Oo Nar POS

Clothing-shop sales and inventory application for [eainoonar.sawhtutnaing.com](https://eainoonar.sawhtutnaing.com).

- Repository: `SawHtutNaing/livesell`
- Production branch: `eainoonar`
- Server directory: `/var/www/eainoonar`
- Stack: Laravel 12, Livewire 3 / Volt, Alpine, Tailwind and Vite; MySQL/MariaDB in production.

## Inventory and sales

Each item has one code and barcode, with two independent stock records: `Dz` and `Pcs`. Each unit has its own quantity, remaining stock, buy price, and retail / medium / wholesale / special selling prices. Retail is the default. The other three prices are optional. Older Excel files without a Special price column preserve that price. A blank cell in that column clears it. Dz stock does not automatically convert into Pcs. The same item sold in different units appears on separate invoice rows.

Company / brand names are categories. Supplier management, credit purchases, payables, variants, monthly targets and township selection are absent from the working UI. Historical migrations and compatibility models remain so existing databases can still upgrade safely.

Items use separate list (`/items`), create (`/items/create`) and edit (`/items/{item}/edit`) pages. Each account uses its first shop and owner as the defaults; historical records retain their references.

Sales support partial payment and customer receivables. Refunds link to the original invoice and return stock to the original unit when restocking is selected. Reports cover inventory by unit, dead stock, sales, refunds, profit and expenses.

## Invoice numbers and printing

Application time is fixed to `Asia/Yangon` (UTC+06:30) in code. `APP_TIMEZONE` does not override it.

New sales use `EON-YYYYMMDD-0001`; refunds use `RF-YYYYMMDD-0001`. Each account has separate daily sale/refund counters. The counter restarts at Myanmar midnight and uses the issue day even if the editable sale/refund date is backdated. Existing invoice numbers stay unchanged. Deleting an invoice does not reuse its number. Allocation uses database transactions, a unique account/day/prefix key and row locks.

Saving an invoice, editing it, or creating a refund opens `/invoices/{invoice}/print`. The page shows the receipt with **Print**, **Bluetooth print**, **Edit**, **New invoice** and **Back to invoices** actions. Browser printing uses the same 80 mm receipt image shown in the preview. Receipt visibility and logo choices from Settings apply to both print methods. Opening, refreshing or printing a preview does not create another invoice or change stock.

## Accounts, settings and guide

The public home page contains the Burmese operating guide for categories, items, invoices and daily work. Its POS link sends guests to login and signed-in users to the first page their role can open. Every app header links back to the guide.

Accounts use a globally unique username and a hashed 6–12 digit PIN. Existing users set their own first PIN from Profile while keeping their current session. Shop admins manage their own staff and permissions. For recovery, run `php artisan app:set-user-pin USER_ID`; the command prompts privately for the PIN. Provision the platform owner with `php artisan app:make-super-admin USERNAME`. Do not pass PINs through command arguments.

Item images and barcode sticker/generation tools are off by default and controlled in Settings. Barcode scanning remains available when sticker tools are off. Disabling images preserves existing image files and rejects new uploads.

Shop admins can download a private compressed JSON database backup from Dashboard or Settings. It contains that account's records, users and migration metadata; uploaded image files are separate. UI actions for resetting business data are removed.

## Deployment and development

Push to the `eainoonar` branch to use the existing `.github/workflows/deploy-eainoonar.yml` deployment. It builds assets, applies the pushed commit, runs new migrations and rebuilds Laravel caches. Keep server configuration in its `.env` and deployment credentials in GitHub Secrets. Preserve the production `APP_KEY`.

For a development checkout:

```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure a separate development database in .env, then:
php artisan migrate
php artisan storage:link
npm ci
npm run build
php artisan serve
```

Validation uses a disposable SQLite database configured by `phpunit.xml`:

```bash
php artisan test
npm run build
```

Important implementation files:

| Responsibility | Location |
| --- | --- |
| Account isolation | `Tenancy`, `TenantScope`, `BelongsToTenant`, `TenantRule` |
| Unit stock movement | `App\Support\Stock` |
| Invoice allocation | `App\Support\InvoiceNumbers` |
| Receipt data and rendering | `InvoiceReceipt`, `partials/invoice-print-script.blade.php` |
| Page permissions | `App\Support\Permissions` and `App\Support\Menu` |
| Imports and account backups | `ItemImport`, `EainoonarStock`, `TenantBackup` |
| Burmese UI text | `lang/my.json` and `resources/views/guide` |

## Opening-stock catalog

`database/data/eainoonar-stock-2026-11-21.json` contains the reviewed 242 item codes and 52 brand categories. Opening totals are 2,954 Dz and 3,755 Pcs. PDF Page and No. fields are excluded. The listed quantity goes directly into its listed unit: 60 Dz means 60 Dz. Buy/retail prices initially start at zero; medium/wholesale/special prices are empty and editable.

The one-time import migration handles accounts previously imported with the old mapping. The maintenance command `php artisan app:eainoonar-stock` previews a catalog import; `--tenant=ID` selects an account when there are several. Its explicit `--reset --yes` operation is an administrative recovery tool that backs up and replaces business data while preserving accounts and settings. Re-running an already successful catalog import leaves later business activity untouched. It is not part of normal deployments or daily use.

Do not commit generated database exports, local preview files or server notes. Use the application backup feature or private server backups for operational data.
