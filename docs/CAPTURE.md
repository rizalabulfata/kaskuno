# KasKuno Chat Capture & OCR Guide

This document covers setup, operation, and security for Telegram, WhatsApp Cloud API, and Web Receipt OCR capture.

## 1. Environment Variables

Configure these keys in `.env` (see `.env.example`):

```env
CAPTURE_ENABLED=true
CAPTURE_OCR_DRIVER=vision_llm   # fake | vision_llm
CAPTURE_QUEUE=capture

TELEGRAM_BOT_TOKEN=
TELEGRAM_BOT_USERNAME=
TELEGRAM_WEBHOOK_SECRET=

WHATSAPP_ACCESS_TOKEN=
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_APP_SECRET=
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_BUSINESS_NUMBER=

LLM_DRIVER=openai
LLM_ENDPOINT=https://api.openai.com/v1/chat/completions
LLM_API_KEY=
LLM_MODEL=gpt-4o-mini
```

## 2. Telegram Bot Setup

1. Create a bot via `@BotFather` (`/newbot`) and copy the bot token & username.
2. Generate a random `TELEGRAM_WEBHOOK_SECRET` (32+ chars).
3. Register webhook and Indonesian slash commands:
   ```bash
   php artisan telegram:set-webhook https://your-domain.example/webhooks/telegram
   php artisan telegram:set-commands
   ```

## 3. WhatsApp Cloud API Setup

1. Create a Meta App with **WhatsApp** product enabled.
2. Set Webhook Callback URL to `https://your-domain.example/webhooks/whatsapp` and Verify Token to `WHATSAPP_VERIFY_TOKEN`.
3. Subscribe to the `messages` webhook field.
4. Set `WHATSAPP_APP_SECRET` (used for `X-Hub-Signature-256` HMAC-SHA256 raw-body verification).

## 4. Queue Worker, Scheduler & Local Dev

Run the capture queue worker and scheduler:

```bash
php artisan queue:work --queue=capture,default
php artisan schedule:work
```

For local webhook testing with a tunnel (e.g., `cloudflared` or `ngrok`), point `telegram:set-webhook` and the Meta Webhook URL to your HTTPS tunnel URL. Run `php artisan capture:doctor` to verify tokens and reachability.

## 5. Security & Privacy Guarantees

- Webhook routes (`/webhooks/*`) have no session/auth/CSRF middleware, are rate-limited (`300/min` per IP), and verify provider signatures (`X-Telegram-Bot-Api-Secret-Token` / `X-Hub-Signature-256`) before parsing.
- Media downloads enforce allow-listed provider hosts (`api.telegram.org`, `*.fbsbx.com`, `*.whatsapp.net`) to prevent SSRF.
- Receipt images are MIME-sniffed via `finfo`, re-encoded via GD (stripping all EXIF/GPS metadata), stored on the private `local` disk, and served only via signed, workspace-authorized routes with `Cache-Control: private`.
- Bot HTML output escapes all user-provided strings via `TelegramChannel::escapeHtml()`.
- Scheduled maintenance prunes expired drafts (`capture:expire-drafts` hourly), expired attachments (`attachments:prune` daily), and old inbound messages (`inbound-messages:prune` daily).
