# အိမ်သုံးပစ္စည်း ၅ မျိုးဖြင့် demo စမ်းရန်

ဤ demo တွင် ပစ္စည်းအစစ် ဝယ်ထားရန် မလိုပါ။ အင်တာနက်ပေါ်မှ ရွေးထားသော ပုံများကို
download လုပ်ပြီး Lambda ဖြင့် vector ပြောင်းကာ Telegram မှ ပြန်ပို့စမ်းနိုင်သည်။
ပစ္စည်းတစ်ခုလျှင် မြန်မာ/English alias များကို တစ်ခုချင်းစီ သိမ်းပေးထားသည်။
ဈေးနှုန်းနှင့် လက်ကျန်သည် စမ်းသပ်ရန် သတ်မှတ်ထားသော ကိန်းဂဏန်းများသာ ဖြစ်သည်။

## Server update

```bash
cd /var/www/smartwear
git pull --ff-only origin claude/jolly-hamilton-fhcpi9
php artisan migrate --force
npm run build
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
```

## Demo ရွေးရန်

- Super admin → `/tenants` တွင် demo အတွက်သုံးမည့်ဆိုင်၏ **Change demo database** နှိပ်ပါ။
- ပုံ၊ အမည်၊ ဈေးနှုန်း၊ လက်ကျန်၊ alias များကို ကြည့်နိုင်သည်။ **Apply household demo** သည်
  ရွေးထားသောဆိုင်၏ items၊ invoices၊ purchases၊ customers၊ expenses နှင့် ဆက်စပ် business data ကို
  ဖယ်ပြီး household item ၅ ခု ထည့်မည်။ ရှိပြီးသားဆိုင်ကို ပြောင်းမည်ဆို checkbox ဖြင့် အတည်ပြုပါ။
- Users/passwords၊ Telegram bot credentials/chats၊ platform AI keys နှင့် tenant feature switches
  မပြောင်းပါ။ ဆိုင်အမည်၊ logo၊ phone နှင့် အခြား settings ကို ဆက်ထားပြီး household description နှင့်
  size/color options ကိုသာ demo အတွက် ချိန်ပေးသည်။ အခြားဆိုင်ဒေတာ မထိပါ။
- ဆိုင်အသစ်ဖန်တီးရာတွင် **Fill with demo data → Household demo (5 items with aliases)**
  ကိုလည်း ရွေးနိုင်သည်။ Clothing demo 24 items ကိုလည်း ယခင်အတိုင်း ရွေးနိုင်သည်။
- ဒီအဆင့်တွင် server က ပုံမဒေါင်းပါ၊ Lambda မခေါ်ပါ။

## ပုံ download / vector ပြောင်းရန်

`/tenants` တွင် ဆိုင်နာမည်အောက် **Shop ID** ကို ပြထားသည်။ အောက်က `3` ကို မင်း demo ဆိုင်၏
ID ဖြင့် ပြောင်းပါ။ PHP-FPM ကို `www-data` ဖြင့် run ထားသော Lightsail အတွက်:

```bash
cd /var/www/smartwear
sudo -u www-data /usr/bin/php artisan app:demo-photos 3
```

ဒါက ပုံ ၅ ပုံကို public `items/demo-household-{tenant}-{code}.jpg` အဖြစ် သိမ်းပြီး
သက်ဆိုင်ရာ item cover နှင့် ချိတ်သည်။ Vector မပြောင်းသေးပါ။

Lambda ဆက်တင်ပြင်ပြီး ဆိုင်၏ Telegram/AI ကို ဖွင့်ထားလျှင်:

```bash
sudo -u www-data /usr/bin/php artisan app:demo-photos 3 --index
```

မဒေါင်းရသေးသောပုံကို download လုပ်ပြီး private reference photo နှင့်ချိတ်ကာ `vision` queue သို့
ထည့်မည်။ Worker က Lambda သို့ ပို့ပြီး vector သိမ်းမည်။ ထပ် run လုပ်လည်း ပုံတူကို ထပ်မထည့်ပါ။
ပုံ download တစ်ပုံပဲမအောင်လျှင် ပြန် run လုပ်ပြီး အောင်ပြီးသားများကို ဆက်သုံးနိုင်သည်။
Source မှ ပြန် download ချင်လျှင် `--refresh` ထပ်ထည့်ပါ။ Failed reference ကိုလည်း ပြန်စမ်းပေးသည်။

Worker မဖွင့်ရသေးလျှင် သီးခြား SSH terminal တွင်:

```bash
cd /var/www/smartwear
sudo -u www-data /usr/bin/php artisan queue:work vision --queue=vision --sleep=2 --tries=1 --timeout=120
```

အမြဲဖွင့်ထားရန် Supervisor နည်းကို [VISION_SETUP.md](VISION_SETUP.md) တွင် ကြည့်ပါ။
Items → Photos / AI တွင် **Ready to search** ဖြစ်လာမှ Telegram မှ ပုံပြန်ပို့ပါ။
Bot ချိတ်ထားရန်၊ bot ဆက်တင်၏ AI toggle ဖွင့်ထားရန်နှင့် conversation ကို bot mode ထားရန် လိုသည်။
Token ကို command ထဲ မထည့်ရပါ။ Super admin AI Settings မှ လက်ရှိ token ကို သုံးသည်။

## ပုံလင့်ခ်နှင့် credits

ဒေါင်းထားသောပုံကို မပြုပြင်ဘဲ သိမ်းသည်။ Photo credits၊ source နှင့် license လင့်ခ်များကို
demo modal နှင့် [resources/demo/household.json](../resources/demo/household.json) တွင်ပါ သိမ်းထားသည်။

| Code | ပစ္စည်း | Demo retail | Stock | ပုံ / source | Author | License |
| --- | --- | ---: | ---: | --- | --- | --- |
| HH-001 | လျှပ်စစ်ရေနွေးအိုး | 25,000 Ks | 20 | [JPEG](https://upload.wikimedia.org/wikipedia/commons/1/15/Electric_kettle_phillips_white.JPG) · [Source](https://commons.wikimedia.org/wiki/File:Electric_kettle_phillips_white.JPG) | Rafa (Cidfadon) | Public domain |
| HH-002 | ထမင်းပေါင်းအိုး | 75,000 Ks | 12 | [JPEG](https://upload.wikimedia.org/wikipedia/commons/9/96/Rice-cooker.jpg) · [Source](https://commons.wikimedia.org/wiki/File:Rice-cooker.jpg) | Aarchiba; Rama; Hohum | Public domain |
| HH-003 | စားပွဲတင်ပန်ကာ | 48,000 Ks | 15 | [JPEG](https://upload.wikimedia.org/wikipedia/commons/7/74/Table_fan.jpg) · [Source](https://commons.wikimedia.org/wiki/File:Table_fan.jpg) | DIVYALAKSHWIN | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| HH-004 | လက်ကိုင်ဒယ်အိုး | 22,000 Ks | 25 | [JPEG](https://upload.wikimedia.org/wikipedia/commons/b/b3/Cooking_frying_pan.jpg) · [Source](https://commons.wikimedia.org/wiki/File:Cooking_frying_pan.jpg) | Hans Herrington | [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/) |
| HH-005 | လက်ကိုင်ခွက် | 5,000 Ks | 40 | [JPEG](https://upload.wikimedia.org/wikipedia/commons/0/00/Mug_image.jpg) · [Source](https://commons.wikimedia.org/wiki/File:Mug_image.jpg) | Mohanraj55 | [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/) |

ဒေါင်းထားသောပုံကို Telegram မှ **photo** အဖြစ် ပို့ပါ။ File/document အဖြစ် မပို့ပါနှင့်။
တူညီသော reference ပုံကို ပြန်ပို့ခြင်းသည် download → vector → search → DB ဈေးနှုန်း ဖြေခြင်း
အလုပ်လုပ်ကြောင်း စမ်းခြင်းဖြစ်သည်။ မမြင်ဖူးသေးသော angle၊ ပစ္စည်းတူများ၊ တကယ့်ဖုန်းက ရိုက်သည့်ပုံတို့အတွက်
accuracy ကို ဒီစမ်းသပ်မှုတစ်ခုတည်းနှင့် မဆုံးဖြတ်နိုင်ပါ။

စာသားစမ်းရန်: `ရေနွေးအိုးရှိလား`၊ `electric kettle price`၊ `ထမင်းအိုးဘယ်လောက်လဲ`၊
`desk fan`၊ `ဒယ်အိုးရှိလား`၊ `coffee mug`။ Alias များကို item edit မှ တစ်ခုချင်း ပြင်နိုင်သည်။

Automated tests သည် fake JPEG/HTTP ဖြင့် tenant isolation၊ aliases၊ replacement rollback၊
confirmation၊ permissions၊ download/retry/dedup နှင့် queue ကို စစ်သည်။
`php tests/check-household-images.php` သည် အမှန်တကယ် public URLs မှ JPEG များကို download
စစ်ပြီး brightness/sharpness ကို ခန့်မှန်းသည်။ Lambda model ကို မခေါ်ပါ။
