# SmartWear ပုံဖြင့်ပစ္စည်းရှာဖွေမှု

Branch: `claude/jolly-hamilton-fhcpi9`

Lambda သည် ရှိပြီးသား CLIP model ဖြင့် ပုံတစ်ပုံကို 512 ကိန်းဂဏန်း vector အဖြစ် ပြောင်းပေးသည်။
Model ကို အစမှ train ခြင်း မဟုတ်ပါ။ SmartWear က ပစ္စည်းနှင့်ချိတ်ထားသော နမူနာပုံ vector များကို
သိမ်းပြီး Telegram မှလာသော ပုံနှင့် နှိုင်းယှဉ်သည်။ Item၊ ဈေးနှုန်း၊ လက်ကျန်နှင့် size ကို
ဆိုင်၏ database မှသာ ယူသည်။ ပုံတူပြီး size ပဲကွာလျှင် ပုံကြည့်ရုံဖြင့် size ကို မသိနိုင်ပါ။

## ၁။ Lightsail တွင် update လုပ်ရန်

```bash
cd /var/www/smartwear
git pull --ff-only origin claude/jolly-hamilton-fhcpi9
php artisan migrate --force
npm ci
npm run build
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
```

Composer/npm package အသစ် မထည့်ထားပါ။ PHP GD/fileinfo နှင့် cURL လိုအပ်သည်။
ရှိပြီးသား APP_KEY ကို မပြောင်းပါနှင့်။ Token များကို ထို key ဖြင့် encrypt လုပ်ထားသည်။

## ၂။ ပုံပြင်ဆင်ရန် worker ကို ဖွင့်ရန်

ပုံတင်ခြင်းနှင့် Telegram webhook ကို Lambda စောင့်နေခြင်းမှ ကင်းစေရန် သီးသန့်
`vision` database queue သုံးထားသည်။ Worker မဖွင့်လျှင် ပုံများသည် Queued မှာ ကျန်နေမည်။
ရှိပြီးသား jobs/failed_jobs migrations ကို အသုံးပြုသည်။

စတင်စမ်းသပ်ရန် terminal တစ်ခုတွင်:

```bash
cd /var/www/smartwear
sudo -u www-data /usr/bin/php artisan queue:work vision --queue=vision --sleep=2 --tries=1 --timeout=120 --max-time=3600
```

ဤ command သည် worker ကို တစ်နာရီကြာလျှင် ရပ်ပေးသည်။ အမြဲဖွင့်ထားရန် Supervisor သုံးပါ။
ဒီ Debian server တွင် PHP-FPM user ကို `www-data` ဟု ယူထားသည်။ PHP-FPM ကို အခြား user ဖြင့်
run ထားလျှင် ထို user နှင့် ပြောင်းသုံးပါ။ Private ပုံဖိုင်များကို admin user worker ဖြင့်
ဖတ်မရနိုင်သောကြောင့် web process နှင့် user တူရန် လိုသည်။

```bash
sudo apt-get update
sudo apt-get install -y supervisor
sudo nano /etc/supervisor/conf.d/smartwear-vision.conf
```

ထိုဖိုင်တွင်:

```ini
[program:smartwear-vision]
directory=/var/www/smartwear
command=/usr/bin/php /var/www/smartwear/artisan queue:work vision --queue=vision --sleep=2 --tries=1 --timeout=120 --max-time=3600
user=www-data
numprocs=1
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=180
redirect_stderr=true
stdout_logfile=/var/www/smartwear/storage/logs/vision-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
```

ပြီးလျှင်:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status smartwear-vision
```

Lightsail 1 GB စက်အတွက် worker တစ်ခုပဲ စတင်သုံးပါ။ ပုံအရေအတွက်ပေါ် မူတည်ပြီး တန်းစီမည်။
Connection timeout 75 sec၊ worker timeout 120 sec၊ queue retry_after 180 sec သတ်မှတ်ထားသည်။
Lambda ကို cold start အတွက် timeout 60 sec ဖြင့် စတင်စမ်းနိုင်သည်။ Worker ကို kill ခဲ့လျှင်
pending/processing ပြသနေသောပုံကို ဖယ်ပြီး ပြန်ထည့်နိုင်သည်။ ပုံကို မထည့်မီ worker ပြန်ဖွင့်ပါ။

## ၃။ Super admin ဆက်တင်

1. Super admin ဖြင့် `/ai-settings` ကို ဖွင့်ပါ။
2. **Lambda photo search** တွင် AWS မှ Function URL အပြည့်အစုံကို ထည့်ပါ။
   HTTPS root Function URL သာ လက်ခံသည်။ URL ထဲ token/query မထည့်ပါနှင့်။
3. AWS Lambda environment variable `VISION_TOKEN` နှင့် တူသော **လက်ရှိ token** ကို ထည့်ပါ။
   Token ကို chat၊ GitHub၊ frontend သို့ မထည့်ပါနှင့်။
4. Model ID: `Qdrant/clip-ViT-B-32-vision`
5. **Enable photo search** ကို ဖွင့်ပြီး **Save photo search settings** နှိပ်ပါ။
6. **Test saved connection** နှိပ်ပါ။ သိမ်းထားသော URL/token ဖြင့် GET health စမ်းမည်။
   Token အလွတ်ထားပြီး save လုပ်လျှင် အဟောင်းကို ဆက်သုံးသည်။
7. Shop Accounts တွင် သက်ဆိုင်ရာဆိုင်၏ **Telegram** နှင့် **AI** ကို ဖွင့်ထားပါ။
8. ဆိုင် admin ၏ **Telegram Bot** ဆက်တင်တွင် bot ချိတ်ပြီး
   **Use AI to understand customer messages** ကို ဖွင့်ထားပါ။

Groq/Gemini စာသား AI key နှင့် Lambda token သည် သီးခြားဖြစ်သည်။ ပုံရှာရန် စာသား AI ကို
ဖွင့်ထားရန် မလိုသော်လည်း ဆိုင်နှင့် bot ၏ AI ခွင့်ပြုချက် လိုအပ်သည်။ Super admin သာ
shared token/URL ကို သိမ်း၊ ဖယ်၊ စမ်းနိုင်သည်။ Token ကို ပြန်မဖော်ပြပါ။

## ၄။ Item နမူနာပုံထည့်ရန်

1. ဆိုင် admin ဖြင့် **Items → ပုံများ / AI** ကို နှိပ်ပါ။
2. လက်ရှိ cover ကို သုံးချင်လျှင် **Use current item image** နှိပ်ပါ။
3. **Open camera** ဖြင့် ရိုက်ပါ သို့မဟုတ် JPEG/PNG ပုံများ တင်ပါ။
4. တစ်ပုံ 4 MB၊ အနားအရှည် 8000 pixels အထိ။ တစ်ကြိမ် ၁၀ ပုံ၊ item တစ်ခု ၂၀ ပုံအထိ။
   တူညီသောပုံကို item တစ်ခုတွင် တစ်ကြိမ်သာ သိမ်း/ပြင်ဆင်သည်။
5. **Ready to search** ဖြစ်မှ ထိုပုံကို နှိုင်းယှဉ်ရာတွင် သုံးမည်။ ပုံဝါး/မှောင်လျှင်
   ရှင်းလင်းသောပုံကို ပြန်ထည့်ပါ။ Connection ပြဿနာကို ပြင်ပြီး **Retry** နှိပ်နိုင်သည်။
6. Item တစ်ခုလျှင် ရှေ့၊ နောက်၊ pattern အနီးကပ် ပုံ ၃–၅ ပုံဖြင့် စတင်စမ်းပါ။
   အရောင်/ပုံစံ တူသော နောက်ခံများကို လျှော့ပါ။

Batch ၁၀ ပုံအပြည့် တင်မည်ဆို PHP `upload_max_filesize=4M` အနည်းဆုံး၊
`post_max_size=48M` အနည်းဆုံးနှင့် Nginx `client_max_body_size 48M;` လိုနိုင်သည်။
ရှိပြီးသား limit ကို အရင်စစ်ပြီး သက်ဆိုင်ရာ PHP-FPM/Nginx service ကို ပြန် reload လုပ်ပါ။
Livewire temporary upload validation ကို အလွန်နိမ့်အောင် သတ်မှတ်ထားခြင်း မရှိကြောင်း စစ်ပါ။

Camera သည် HTTPS နှင့် browser permission လိုသည်။ Preview quality ကို 0.5 sec ခြား
စက်ပေါ်မှာပဲ စစ်သည်။ Preview frame တိုင်း Lambda မခေါ်ပါ။ Capture လုပ်မှ
အနားအရှည် 1600 pixels အထိ JPEG အဖြစ် လျှော့ပြီး သိမ်း/ပို့သည်။ Focus/အလင်း ပြချက်သည်
heuristic ဖြစ်၍ အပြောင်ထည်၊ နောက်ခံကြောင့် မှားနိုင်သည်။ မကောင်းဟုပြလည်း ရိုက်နိုင်သော်လည်း
Lambda ၏ နောက်ဆုံး quality စစ်ချက် မအောင်လျှင် search ထဲ မထည့်ပါ။

## ၅။ Telegram ဖြင့် စမ်းရန်

1. Ready ဖြစ်သော item ပုံကို သင့် Telegram bot ဆီ ပို့ပါ။
2. ပုံနှိုင်းယှဉ်ပြီး ဆင်တူသော item တစ်ခုကို DB ဈေးနှုန်း/လက်ကျန်ဖြင့် ဖြေမည်။
3. ပစ္စည်းနှစ်ခု ဆင်တူလျှင် ရွေးစရာ button များ ပြမည်။
4. မဆိုင်သောပုံ၊ မသိမ်းရသေးသောပစ္စည်း၊ ပုံဝါး/မှောင် စသည်တို့ကိုလည်း စမ်းပါ။
5. ဝန်ထမ်းလက်လွှဲယူပြီးနောက် bot မဖြေတော့ကြောင်း စမ်းပါ။

စတင်တန်ဖိုး direct match 0.900၊ candidate 0.750၊ winner margin 0.050 ဖြစ်သည်။
ဤတန်ဖိုးများသည် သင့်ပစ္စည်းစာရင်းအတွက် သက်သေပြပြီးသား accuracy မဟုတ်ပါ။
Similarity score ကို probability သို့မဟုတ် accuracy percentage ဟု မယူပါနှင့်။
ပုံတူ/မတူ စမ်းသပ်မှုများမှသာ thresholds ကို ချိန်ပါ။ Model ပြောင်းလျှင် ပုံအားလုံးကို
Reindex လုပ်ပါ။ Model မတူသော vectors ကို နှိုင်းယှဉ်မည်မဟုတ်ပါ။

## ဒေတာနှင့် စမ်းသပ်မှု

- နမူနာပုံများသည် `storage/app/private/vision/items` တွင် private အဖြစ် ရှိသည်။
  Login၊ item permissions နှင့် ဆိုင်ပိုင်ဆိုင်မှု စစ်သော route မှသာ ပုံကြည့်နိုင်သည်။
- ပုံနှင့် vectors သည် ဆိုင်အလိုက် ခွဲထားသည်။ Item ဖျက်ခြင်းနှင့် ဆိုင်ဒေတာ reset တွင်
  ထိုဆိုင်၏ နမူနာပုံဖိုင်များကိုပါ ဖယ်သည်။ လက်ရှိ item cover ကို မရွှေ့ပါ။
- Upload/indexing ကြောင့် stock၊ ဈေးနှုန်းနှင့် variant မပြောင်းပါ။
- Tenant တစ်ခုအတွက် reference indexing + customer image embedding ပေါင်း 30/min limit ရှိသည်။
  Worker တစ်ခုဖြင့် ပိုနှေးနိုင်သည်။ Super admin health test 5/min သီးခြားဖြစ်သည်။
- Unit/feature tests တွင် HTTP fake သာ သုံးသည်။ CI မှ AWS/Groq/Gemini/Telegram အမှန်ကို မခေါ်ပါ။
- Deployment ပြီးမှ တကယ့် Lambda POST၊ camera permission/focus၊ ဖုန်း browser နှင့်
  Telegram conversation ကို အထက်ပါအဆင့်အတိုင်း စမ်းရန် လိုသည်။
