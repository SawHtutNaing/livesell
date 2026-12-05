# Eain Noonar (အိမ်ဦးနား) — POS

**https://eainoonar.sawhtutnaing.com** — အထည်ဆိုင်အတွက် POS (အရောင်း၊ လက်ကျန်၊ အဝယ်၊ အကြွေး၊ report)။
SmartWear POS ကို အခြေခံပြီး ဆိုင်တစ်ဆိုင်အတွက် သီးသန့် server folder၊ သီးသန့် database နဲ့ run ထားတာပါ။

> **နောက်ထပ် Claude Code session အတွက် handoff စာ** — အလုပ်မစခင် ဒီစာကို အရင်ဖတ်ပါ။
> စကားပြောတာ **မြန်မာလို**၊ code / commit / comment တွေ **English**။

---

## ၁။ Repo နဲ့ branch များ

Repo: **`SawHtutNaing/livesell`** (Laravel app တစ်ခုတည်း၊ site တစ်ခုချင်းစီ branch ခွဲထား)

| Branch | Site | Server folder | မှတ်ချက် |
|---|---|---|---|
| **`eainoonar`** | eainoonar.sawhtutnaing.com | `/var/www/eainoonar` | **ဒီ branch** — အစစ်ဆိုင် |
| `claude/jolly-hamilton-fhcpi9` | smartwear.sawhtutnaing.com | `/var/www/smartwear` | SmartWear — **demo ပြဖို့**၊ feature အသစ်တွေ ဒီမှာ အရင်လုပ် |
| `bookshop` | bookshop.sawhtutnaing.com | `/var/www/bookshop` | စာအုပ်ဆိုင် version (သီးခြား) |

**`eainoonar` = SmartWear `d8e8fba` အထိ** (ဆိုဒ်၊ လက်လီ/လက်လတ်/လက်ကား ဈေး၊ Excel import၊ ပစ္စည်းအားလုံးဖျက်၊ invoice ပြင်ဆင်ချက်များ ပါ)။
SmartWear မှာ နောက်ထပ်ရှိတာ — **`d30a269` Telegram bot (အဆင့် ၁)** — eainoonar မှာ **မပါသေးပါ** (လိုမှ merge)။

### SmartWear က feature ကို Eain Noonar ထဲ ယူချင်ရင်
```bash
git checkout eainoonar
git merge --ff-only claude/jolly-hamilton-fhcpi9   # မရရင် git merge claude/jolly-hamilton-fhcpi9
git push origin eainoonar
```
ပြီးရင် server မှာ အပိုင်း ၃ ရဲ့ update command။

---

## ၂။ Server (AWS Lightsail)

- Debian, user `admin`, **RAM 1GB (swap 2GB) — အရမ်းတင်းနေပြီ** (site ၃ ခု + MariaDB)။ အမြဲ run နေမယ့် process (queue worker, Python စသည်) **မထည့်ပါနဲ့**။
- nginx (`/etc/nginx/conf.d/eainoonar.sawhtutnaing.com.conf`), PHP 8.3-FPM (`/run/php/php8.3-fpm.sock`), MariaDB
- HTTPS: certbot ✅
- Database: **`eainoonar`** (user `eainoonar`) — password က server `.env` ထဲမှာပဲ
- Repo ကို `admin` user နဲ့ SSH clone ထားတာ (`git@github.com:SawHtutNaing/livesell.git`)
- ⚠️ **`.env` ထဲက `APP_KEY` ကို ဘယ်တော့မှ မပြောင်းပါနဲ့** (စာဝှက်ထားတဲ့ data တွေ ပြန်ဖတ်မရတော့ပါ)

### Setup အခြေအနေ
- ✅ Clone, `.env`, `composer install`, `key:generate`, `migrate`, `storage:link`, `npm run build`
- ✅ nginx + SSL
- ✅ Super admin account (`php artisan app:make-super-admin` — email/password ကို ဆိုင်ပိုင်ရှင် သိပါတယ်)
- ⏳ **Super admin → Shop Accounts → New Shop Account** နဲ့ "Eain Noonar" ဆိုင်အကောင့် ဆောက်ရန် (**sample data ပိတ်ထား**)
- ⏳ ဆိုင်အကောင့်နဲ့ ဝင်ပြီး Settings (ဆိုင်နာမည်၊ ဖုန်း၊ ဆိုဒ်ဖွင့်)၊ ယူနစ် `လက်လီ` / `လက်လတ်` / `လက်ကား`၊ ပစ္စည်းများ (Excel import ရ)

---

## ၃။ Update command (server)

> **စည်းကမ်း:** Claude က server ပေါ်မှာ `composer install` / `npm install` / `php artisan migrate` ကို **ကိုယ်တိုင် မ run ရ** — code ရေး၊ push၊ ပြီးရင် command ကို ဆိုင်ပိုင်ရှင်ကို ပေးရုံ။ Library အသစ်ဆို `composer.json` / `package.json` (+ lock) ထဲ ထည့်ပေး။

```bash
cd /var/www/eainoonar
git checkout -- package-lock.json
git pull origin eainoonar
composer install --no-dev --optimize-autoloader     # composer.json/lock ပြောင်းမှ
php artisan migrate --force                         # migration အသစ်ပါမှ
npm run build                                       # css/js/blade ပြောင်းရင်
php artisan optimize:clear && php artisan optimize
```

---

## ၄။ App မှာ ဘာတွေပါလဲ

- **ဆိုင်အများ (multi-tenant)** — database တစ်ခုထဲ၊ table တိုင်းမှာ `tenant_id`၊ login user ရဲ့ ဆိုင်ဒေတာပဲ မြင်ရ
- **ပစ္စည်း + ဆိုဒ်** — ဆိုဒ်တစ်ခုချင်း ဝယ်ဈေး၊ **လက်လီ / လက်လတ် / လက်ကား** ဈေး၊ လက်ကျန်
- **Excel import** (`Name, Size, Quantity, Buy price, Retail price, Medium price, Wholesale price, Category, Code`)၊ နမူနာဖိုင် ဒေါင်းလို့ရ
- **ပစ္စည်းအမည် ဆိုင်တစ်ဆိုင်ထဲ မတူရ**
- **ပစ္စည်းအားလုံး ဖျက်မည်** (admin, `DELETE` ရိုက်မှ) — ပစ္စည်း + ဘောက်ချာ + အဝယ် အကုန်
- ဘောက်ချာ (ဆိုဒ်ရွေး၊ ဈေးအဆင့်ရွေး — လက်လီ default)၊ ငွေပြန်အမ်း၊ ရရန်ရှိငွေ (အကြွေး)၊ အဝယ် / ပေးရန်ရှိငွေ၊ အသုံးစရိတ်
- Report — အရောင်းရဆုံး၊ လက်ကျန်၊ အမြတ်၊ မြို့နယ်၊ မရောင်းရသော ပစ္စည်း၊ ငွေပြန်အမ်း
- ဘားကုဒ် ထုတ်/စတစ်ကာ print၊ Loyalty point
- မြန်မာ / English ပြောင်း၊ Sidebar menu စီ/ဖုံး၊ ဝန်ထမ်း role အလိုက် permission
- Super admin — ဆိုင်အကောင့်ဆောက်၊ သက်တမ်းတိုး၊ ဆိုင်းငံ့

---

## ၅။ Code အကြောင်း (developer)

**Stack:** Laravel 12, Livewire 3 (+ Volt), Alpine, Tailwind (Material blue ကို `indigo` နေရာမှာ)၊ Vite၊ Pest (sqlite in-memory)၊ MariaDB။ ဖောင့် Padauk (ကွင်း `( )` က system font)။

| အရာ | ဘယ်မှာ |
|---|---|
| ဆိုင်ခွဲခြား | `App\Models\Concerns\BelongsToTenant`, `TenantScope`, `App\Support\Tenancy` (`runAs()`), validation `TenantRule::unique/exists` |
| လက်ကျန်ရွေ့ | **`App\Support\Stock::move(itemId, ?variantId, delta)` ကနေပဲ** — ဆိုဒ်ရှိရင် `item_variants.left_stock`၊ မရှိရင် `items.left_stock`၊ `syncItem()` |
| ဆိုဒ် | `ItemVariant` (item တိုင်းမှာ default variant တစ်ခု)၊ ဈေး `item_variant_prices` |
| ဈေးအဆင့် | `App\Support\ItemSizes::LEVELS` — unit `လက်လီ` / `လက်လတ်` / `လက်ကား` (unit မှာ အရေအတွက် မရှိတော့ — ဈေးနာမည်သက်သက်) |
| Permission | `App\Support\Permissions` (`page.action`)၊ menu `App\Support\Menu::ITEMS` |
| Excel | `App\Support\ItemImport`၊ `App\Exports\ItemImportSample` |
| ဖျက်ခြင်း | `App\Support\ItemCleaner`, `App\Support\InvoiceCleaner` |
| ဘာသာပြန် | `__()` + `lang/my.json` |
| Alert | `swal:message`, `swal:confirm` (`requireText` ပါ) |

**Test:** server မှာ မ run ပါ — developer စက်မှာ `php artisan test` (sqlite)။

---

## ၆။ Telegram Bot + AI ပုံရှာ (SmartWear မှာ လုပ်နေဆဲ)

စီစဉ်ထားတဲ့ အဆင့်များ (SmartWear branch ပေါ်မှာ လုပ်ပြီးမှ Eain Noonar ကို merge):

| အဆင့် | အခြေအနေ |
|---|---|
| ၁. Super admin က ဆိုင်အလိုက် Telegram/AI ဖွင့်ပိတ်၊ Bot ချိတ်ဆက်စာမျက်နှာ (BotFather လမ်းညွှန်)၊ AI မပါ bot (အမည်ရှာ၊ လက်လီဈေး + ဆိုဒ် ✅/❌)၊ Telegram Chat စာမျက်နှာ (ဝန်ထမ်း ဝင်ဖြေ/ပုံပို့) | ✅ SmartWear `d30a269` |
| ၂. ပစ္စည်း အမည်ခွဲ (alias) | ⏳ |
| ၃. AI စာသားနားလည် (Groq → Gemini, key ကို super admin ထည့်) + ဆိုင်ဘက် AI ခလုတ် | ⏳ |
| ၄. ပစ္စည်းပုံအကွက် ၅ ကွက် (ရှေ့/ဘေး/လက်ကိုင်/စင်ပေါ်/label) — camera သို့ gallery | ⏳ |
| ၅. AWS Lambda ပုံမှတ် + ဝယ်သူ ပုံနဲ့ရှာ (ခလုတ် ၃ ခု) | ⏳ Lambda code ✅ / SmartWear ဘက် ⏳ |
| ၆. တိကျမှု တိုင်းတာ | ⏳ |

- **ပုံမှတ် service:** repo **`SawHtutNaing/lambda`** (`main`) — CLIP (fastembed) on AWS Lambda, "သုံးမှ ပိုက်ဆံကုန်"။ AWS setup လမ်းညွှန်က အဲ့ repo ရဲ့ README (မြန်မာ)။ GitHub Actions test အားလုံး ✅။ AWS setup ကို ဆိုင်ပိုင်ရှင် ကိုယ်တိုင်လုပ်ရန် ⏳။
- ဆုံးဖြတ်ပြီးသားများ: ဝယ်သူကို **လက်လီဈေး + ရှိ/ကုန်** ပဲ ပြ (ဆိုင်အလိုက် ပြောင်းရ)၊ ဈေး/အရေအတွက်ကို AI မပြောရ (code က ပုံသေစာနဲ့)၊ ပုံနဲ့ရှာရင် ခလုတ်နဲ့ ဝယ်သူကို အတည်ပြုခိုင်း၊ ဝယ်သူပုံ ရက် ၉၀ သိမ်း၊ ဝန်ထမ်းက ဝယ်သူတစ်ယောက်ချင်းကို "ဝန်ထမ်းဖြေမယ်" ခလုတ်နဲ့ bot ကို ရပ်ခိုင်းပြီးမှ စာရိုက်ရ။
- Telegram ဖွင့်တဲ့ site မှာ cron လို: `* * * * * cd /var/www/<site> && php artisan schedule:run >> /dev/null 2>&1`

---

## ၇။ Claude Code အတွက် အလုပ်လုပ်ပုံ

- Commit message အဆုံးမှာ —
  ```
  Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>
  ```
- ဆိုင်ပိုင်ရှင်က မခိုင်းရင် **Pull Request မဖွင့်ရ** — branch ကို တိုက်ရိုက် push
- Token / password / API key တွေကို repo ထဲ၊ chat ထဲ **မထည့်ရ** — server `.env`၊ GitHub Secrets၊ app ထဲက setting (စာဝှက်) မှာပဲ
- UI က Material ပုံစံ၊ CRUD တိုင်း SweetAlert၊ စာတိုင်း မြန်မာဘာသာပြန် (`lang/my.json`) ထည့်
- Server RAM 1GB — အမြဲ run နေမယ့် process မထည့်၊ ကြာတဲ့အလုပ်ကို `defer()` / cron နဲ့

ok pr

## Public guide and username/PIN access

The public home page is the Burmese Eain Oo Nar operating guide. Its POS link sends guests to sign in and signed-in users to the first page their role can open. Every app header links back to the public guide.

Login and account forms use a globally unique username and a 6–12 digit PIN. PINs are hashed through Laravel's password field; there is no email login or email reset flow. Existing accounts receive a username during migration, keep their active sessions, and must set a PIN from Profile before signing out. Admins can provision/reset their own shop's users from Users; PIN setup status is visible in the list.

For server recovery run: php artisan app:set-user-pin USER_ID. Username and PIN confirmation are prompted interactively, with PIN entry hidden. To provision the platform owner run: php artisan app:make-super-admin USERNAME. Do not pass PINs through command arguments. Seeded demo accounts require PIN setup and do not use a shared default PIN.

Item image uploads and display are off by default, controlled by Settings → Item images. Disabling the setting hides photos and rejects new item image submissions while preserving existing files. Mobile forms use numeric PIN keypads, larger touch targets and separate Pcs/Dz price cards.

## Item pages and account controls

Application time is fixed to `Asia/Yangon` (UTC+06:30) in code, including dates, reports and browser-generated POS receipts. `APP_TIMEZONE` is ignored. New invoices use `EON-YYYYMMDD-0001`; refunds use `RF-YYYYMMDD-0001`. Each account has independent sale/refund counters that restart at Myanmar midnight. The date is the issue day, even when the editable sale/refund date is backdated. Counters use database transactions, a unique account/day/prefix key and row locks. Deleting an invoice does not reuse its number; existing invoice numbers are preserved. Deployments must run `php artisan migrate --force` and rebuild the config cache as usual.

Items use separate list (`/items`), create (`/items/create`) and edit (`/items/{item}/edit`) pages. Each account uses its first shop and owner as the defaults. The shop/owner pages edit those records only; historical records keep their invoice and item references. New invoices select the default shop automatically and do not require a township.

Sticker printing and barcode generation are off by default. Enable **Barcode sticker and generation tools** in Settings and save to show them. Barcode scanning and manual barcode entry remain available with this setting off.

Shop admins can download a compressed JSON database backup from Dashboard or Settings. The backup includes the current account's database records and login accounts, with import markers and migration names. It excludes other accounts and uploaded image files. Files are created in private storage and removed after the download is sent. Database reset and bulk item/invoice cleanup actions are no longer exposed through the UI or routes.

## Eain Noonar opening stock (21 November 2026)

The reviewed catalog has 242 item codes and 52 brand categories from `database/data/eainoonar-stock-2026-11-21.json`. Page and No. are excluded. Each item has Pcs and Dz records; the PDF quantity goes directly into the listed unit (60 Dz means 60 Dz). Opening totals are 2,954 Dz and 3,755 Pcs. Buy/retail prices start at zero; medium/wholesale prices are empty and editable. Only sales credit and customer receivables are supported. No opening invoices or transaction logs are created.

Previously imported Eain Noonar accounts are backed up, reset and reimported once during deployment using the category mapping. Other accounts are untouched. For a shop account with no previous import, preview without changing data:

```bash
php artisan migrate --force
php artisan app:eainoonar-stock
```

For a shop account not covered by that one-time upgrade, apply the reset and import:

```bash
php artisan app:eainoonar-stock --reset --yes
```

The command automatically chooses the shop account only when there is exactly one. With multiple accounts, it lists their IDs and requires `--tenant=ID`; this includes every branch/location belonging to that account. It preserves login accounts, permissions and settings. All other business tables are backed up to a private compressed JSON file before being cleared. Basic shop, township, category, owner and payment options are recreated so forms remain usable. The application is temporarily put into maintenance mode during the transaction and restored afterward. A failed import rolls back the reset. Re-running the same successful import leaves subsequent sales, stock edits and customers untouched. Uploaded item image files are retained for backup recovery.
