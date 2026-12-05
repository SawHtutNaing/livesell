<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Eain Oo Nar POS အသုံးပြုပုံ — ပစ္စည်းများ၊ အမျိုးအစားများနှင့် ဘောင်ချာများကို အဆင့်လိုက် အသုံးပြုရန် လမ်းညွှန်။">
    <title>Eain Oo Nar — အသုံးပြုပုံ | User Guide</title>
    <link rel="icon" href="/favicon.ico?v=home" type="image/x-icon">
    @include('partials.fonts')
    @vite('resources/css/app.css')
</head>
<body class="cc-app guide-page bg-gray-50 text-gray-900">
    <a href="#guide-content" class="cc-skip-link sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">လမ်းညွှန်ကို ဖတ်ရန်</a>
    <header class="sticky top-0 z-40 border-b border-gray-200 bg-white">
        <nav aria-label="ပင်မလမ်းညွှန်" class="mx-auto flex min-h-[76px] max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('guide') }}" class="flex min-w-0 items-center gap-3 font-display text-lg font-bold sm:text-xl">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-application-logo class="h-7 w-7" /></span>
                <span>Eain Oo Nar</span>
            </a>
            <a href="{{ route('pos.open') }}" class="cc-button-primary shrink-0" aria-label="POS" title="POS သို့ ဝင်ရန်">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="13" rx="2"/><path d="M8 21h8m-4-5v5M7 7h4m-4 4h2m6-4h2m-2 4h2" stroke-linecap="round"/></svg>
                <span>POS</span>
            </a>
        </nav>
    </header>

    <div class="mx-auto max-w-7xl px-4 pb-16 pt-8 sm:px-6 lg:px-8 lg:pt-12">
        <section class="mb-8 rounded-2xl border border-gray-200 bg-white p-6 sm:p-9">
            <p class="font-display text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">Eain Oo Nar · User Guide</p>
            <h1 class="mt-4 text-3xl font-bold leading-relaxed tracking-tight sm:text-4xl">အသုံးပြုပုံ</h1>
            <p class="mt-4 max-w-3xl text-base leading-loose text-gray-600">ဆိုင်၏ ပစ္စည်းစာရင်း၊ အမျိုးအစားနှင့် အရောင်းဘောင်ချာများကို နေ့စဉ်အသုံးပြုရာတွင် လိုက်နာရမည့် အဆင့်များကို ဤစာမျက်နှာတွင် စုစည်းထားပါသည်။ ပထမဆုံး အသုံးပြုသူများအတွက် အစမှဖတ်နိုင်ပြီး၊ အသုံးပြုပြီးသူများကလည်း လိုအပ်သော ခေါင်းစဉ်ကို တိုက်ရိုက်ရွေးဖတ်နိုင်ပါသည်။</p>
            <div class="mt-6 flex flex-wrap gap-2 text-sm">
                <a class="rounded-lg bg-gray-100 px-3 py-2 font-medium hover:bg-brand-50" href="#items-guide">ပစ္စည်းများ · Items</a>
                <a class="rounded-lg bg-gray-100 px-3 py-2 font-medium hover:bg-brand-50" href="#categories-guide">အမျိုးအစားများ · Categories</a>
                <a class="rounded-lg bg-gray-100 px-3 py-2 font-medium hover:bg-brand-50" href="#invoices-guide">ဘောင်ချာများ · Invoices</a>
            </div>
        </section>

        @php
            $contents = ['getting-started' => 'စတင်အသုံးပြုရန်', 'categories-guide' => '၁။ အမျိုးအစားများ', 'items-guide' => '၂။ ပစ္စည်းများ', 'invoices-guide' => '၃။ အရောင်းဘောင်ချာများ', 'daily-work' => 'နေ့စဉ်အသုံးပြုရမည့် အစဉ်', 'common-questions' => 'မေးလေ့ရှိသော အချက်များ'];
        @endphp
        <div class="grid items-start gap-8 lg:grid-cols-[240px_minmax(0,1fr)]">
            <aside class="lg:sticky lg:top-28">
                <nav aria-label="မာတိကာ" class="hidden rounded-xl border border-gray-200 bg-white p-5 lg:block">
                    <p class="mb-4 text-sm font-bold text-gray-900">ဤလမ်းညွှန်တွင် ပါဝင်သည်များ</p>
                    <ol class="space-y-1">@foreach ($contents as $id => $label)<li><a href="#{{ $id }}" class="block rounded-lg px-3 py-3 text-sm leading-relaxed text-gray-600 hover:bg-brand-50 hover:text-brand-700">{{ $label }}</a></li>@endforeach</ol>
                </nav>
                <details class="rounded-xl border border-gray-200 bg-white p-4 lg:hidden">
                    <summary class="cursor-pointer text-sm font-semibold">မာတိကာ — ခေါင်းစဉ်ရွေးဖတ်ရန်</summary>
                    <nav aria-label="ဖုန်းအတွက် မာတိကာ" class="mt-3"><ol class="space-y-2">@foreach ($contents as $id => $label)<li><a href="#{{ $id }}" class="block rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-brand-50">{{ $label }}</a></li>@endforeach</ol></nav>
                </details>
            </aside>
            <main id="guide-content" tabindex="-1" class="guide-article min-w-0 rounded-xl border border-gray-200 bg-white p-5 outline-none sm:p-8 lg:p-10">
                @include('guide.getting-started')
                @include('guide.categories')
                @include('guide.items')
                @include('guide.invoices')
                @include('guide.daily-work')
            </main>
        </div>
        <footer class="mt-10 flex flex-wrap items-center justify-between gap-3 text-sm text-gray-500"><p>Eain Oo Nar · အသုံးပြုသူ လမ်းညွှန်</p><a href="#" class="font-medium text-brand-700 hover:underline">စာမျက်နှာထိပ်သို့ ↑</a></footer>
    </div>
</body>
</html>
