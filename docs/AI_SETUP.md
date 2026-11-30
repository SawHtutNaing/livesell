# SmartWear Telegram text AI

Branch: `claude/jolly-hamilton-fhcpi9`. This feature adds text intent extraction;
photo search and its queue worker are documented in [VISION_SETUP.md](VISION_SETUP.md).

## Server update

After the reviewed change has been pushed:

```bash
cd /var/www/smartwear
git pull origin claude/jolly-hamilton-fhcpi9
php artisan migrate --force
npm run build
php artisan optimize:clear
php artisan optimize
```

Text AI needs no new Composer/npm packages or worker. Photo search needs the dedicated
worker described in VISION_SETUP.md.
Keep the existing `APP_KEY`: provider keys, like Telegram tokens, use Laravel's
encrypted casts and depend on that key.

## Enable and test

1. Sign in as the **super admin**. Open **AI Settings** in the sidebar, or
   `/ai-settings`.
2. Add a Groq key and/or Gemini key. Model IDs are editable. The initial defaults
   are `openai/gpt-oss-20b` and `gemini-3.5-flash-lite`; account access and quotas
   still depend on each provider.
3. Save, then use **Test saved connection** for each configured provider. The
   test makes a small request and validates the returned JSON. An empty key field
   preserves the saved key. **Remove key** explicitly deletes it.
4. Turn on **Enable AI text understanding** and save.
5. In **Shop Accounts**, allow both **Telegram** and **AI** for the shop.
6. Sign in as that shop's admin. On **Telegram Bot**, enable **Use AI to understand
   customer messages** and save. The Telegram bot must already be connected.
7. Ask the bot about an actual item. Exact/name matches continue to use no AI.
   Try a longer Burmese or mixed-language question to exercise intent extraction.
   Staff can review the conversation on **Telegram Chats**.

The super admin controls the shared credentials. Shop admins and staff cannot
open AI Settings or call its save, remove, or connection-test actions. Saved keys
are never prefilled into Livewire properties or returned by model serialization.
Provider error bodies are not shown or logged.

## Runtime behavior

- Search by item name/code first. Only unresolved text goes to AI.
- Groq is tried before Gemini; providers with no key are skipped. Each request
  has an eight-second total timeout and redirects are disabled.
- AI returns only a validated intent and up to five product names/codes. Raw AI
  prose, prices, stock quantities, and arbitrary extra fields are rejected.
- Product lookup, prices, availability, and reply templates remain in Laravel
  and inside the current tenant. No catalog, cost, or supplier data is sent to AI.
- Invalid results, network errors, quota exhaustion, or missing credentials fall
  back to the existing search/not-found behavior.
- Staff takeover pauses automated answers, including a takeover while an AI
  request is running. Photo search uses the separate Lambda integration.
- Existing customer rate limits remain. Unresolved AI requests are additionally
  limited to 30 per minute per tenant, shared across customers. Super-admin
  connection tests are limited to five per minute per user.
- Chat reply metadata records `resolved_by: ai` and the provider when AI helps
  resolve the question. No provider key or raw model response is stored there.

## Verification

`tests/Feature/AiSettingsTest.php` uses fake provider and Telegram requests. It
covers authorization, encrypted storage and secret hiding, provider failures,
fallback, malformed output, tenant isolation, feature switches, direct search,
staff takeover, input limits, and rate limits. A live provider test requires a
real key entered by the super admin after deployment.

Provider references:

- https://console.groq.com/docs/structured-outputs
- https://console.groq.com/docs/models
- https://ai.google.dev/gemini-api/docs/openai
- https://ai.google.dev/gemini-api/docs/models
