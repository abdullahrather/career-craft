# Optional services

Everything here is off until you set it up, and CareerCraft works without it.

## Spoken answers with Whisper (optional)

Spoken answers in mock interviews work without setup through the browser's speech recognition. To keep the audio on your machine instead, run [speaches](https://speaches.ai), a free Whisper server with the OpenAI API, and download a model once:

```bash
docker run -d --name speaches -p 8001:8000 -v speaches-hf:/home/ubuntu/.cache/huggingface ghcr.io/speaches-ai/speaches:latest-cpu
curl -X POST http://localhost:8001/v1/models/Systran/faster-whisper-small
```

Then, in **AI settings**, set the address of the Whisper server to `http://host.docker.internal:8001/v1` and the model to `Systran/faster-whisper-small`. Any other Whisper server with the OpenAI API works the same way. The small model understands English and German; a larger one, such as `Systran/faster-whisper-medium`, mishears fewer words but is slower.

## Sign in with Google or GitHub (optional)

The buttons appear once you add your own app keys to `.env`: `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, or `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET`. Set the callback URL in the provider's settings to `http://localhost:8000/auth/google/callback` or `http://localhost:8000/auth/github/callback`.

## Send and read with Gmail (optional)

The same Google keys let candidates send applications through their Gmail and read employers' replies in it. In the Google Cloud project behind those keys:

1. Enable the Gmail API.
2. Add `http://localhost:8000/settings/mail/gmail/callback` (sending) and `http://localhost:8000/settings/mailbox/gmail/callback` (replies) as authorised redirect URIs.
3. Add the `https://www.googleapis.com/auth/gmail.send` and `https://www.googleapis.com/auth/gmail.readonly` scopes to the OAuth consent screen. `gmail.send` is a sensitive scope and `gmail.readonly` a restricted one: while the app is in testing, only the test users you list can connect, and Google reviews the app before anyone else can.

## Send and read with Outlook (optional)

Register a free app in the [Microsoft Entra admin center](https://entra.microsoft.com) (App registrations → New registration):

1. Supported account types: accounts in any organizational directory and personal Microsoft accounts.
2. Redirect URIs: platform Web, `http://localhost:8000/settings/mail/outlook/callback` (sending) and `http://localhost:8000/settings/mailbox/outlook/callback` (replies).
3. API permissions: Microsoft Graph, delegated, `Mail.Send`, `Mail.Read`, `User.Read` and `offline_access`.
4. Certificates & secrets: a new client secret.

Then set `MICROSOFT_CLIENT_ID` (the application ID) and `MICROSOFT_CLIENT_SECRET` (the secret's value) in `.env`. `MICROSOFT_TENANT` defaults to `common`, for personal and work accounts alike.

## Paying with Stripe (optional)

Payments run on your own [Stripe](https://stripe.com) account. A Stripe account is free, and in test mode no money moves. Without these settings, paying is hidden.

1. In the Stripe Dashboard, stay in **test mode**.
2. **Product catalog:** add a product for Pro with a recurring monthly price, and one for Lifetime with a one-off price. Copy each price's ID (`price_…`).
3. **Settings → Tax:** add your business address and turn on automatic tax, so Checkout adds VAT. Stripe only charges tax where you add a tax registration, such as Germany.
4. **Settings → Billing → Customer portal:** save the settings, with invoice history and cancelling turned on.
5. **Developers → API keys:** copy the secret key (`sk_test_…`).
6. In `.env`, set `PLAN_LIMITS=true`, `STRIPE_SECRET`, `STRIPE_PRICE_PRO` and `STRIPE_PRICE_LIFETIME`. Keep `.env` out of Git.
7. **Webhooks:** Stripe has to reach `/stripe/webhook` to confirm payments. Locally, forward them with the [Stripe CLI](https://docs.stripe.com/stripe-cli), which also runs in Docker. Next to `docker compose up`, it joins the app's network and forwards the events CareerCraft uses:

   ```bash
   docker run -d --name careercraft-stripe --network career-craft_default -e STRIPE_API_KEY=sk_test_… stripe/stripe-cli listen \
     --events checkout.session.completed,checkout.session.async_payment_succeeded,customer.subscription.created,customer.subscription.updated,customer.subscription.deleted,customer.updated,customer.deleted,invoice.payment_action_required,invoice.payment_succeeded \
     --forward-to http://app:8000/stripe/webhook
   docker run --rm -e STRIPE_API_KEY=sk_test_… stripe/stripe-cli listen --print-secret
   ```

   The second command prints the signing secret (`whsec_…`): set it as `STRIPE_WEBHOOK_SECRET`. `docker logs careercraft-stripe` shows each event as it arrives, and `docker rm -f careercraft-stripe` stops it. On a server, `docker compose exec app php artisan cashier:webhook` creates the webhook in Stripe instead, and the Dashboard shows its secret.

   Paying only shows once the signing secret is set, and until then `/stripe/webhook` refuses every request, so nobody can post a made-up payment.

Pay with the test card `4242 4242 4242 4242`, any future date and any CVC.

## Virus scanning with ClamAV (optional)

1. Run `docker compose --profile scan up -d`. ClamAV downloads its virus signatures on the first start, which takes a few minutes, and keeps them up to date. It needs about 1.5 GB of memory.
2. Set `CLAMAV_HOST=clamav` in `.env` and run `docker compose restart app queue`.

To check it, upload the [EICAR test file](https://www.eicar.org/download-anti-malware-testfile/) as a CV: it's turned away as `Eicar-Test-Signature`. Without `CLAMAV_HOST`, uploads aren't scanned.

## Online now (optional)

"Online now" on the admin dashboard runs on [Laravel Reverb](https://reverb.laravel.com), a WebSocket server that comes with the app and runs in its own container. Nothing leaves your machine.

1. In `.env`, set `BROADCAST_CONNECTION=reverb` and fill in `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET` with any random letters and digits, such as the output of `openssl rand -hex 16`. Keep `.env` out of Git.
2. Start the server with the rest: `docker compose --profile realtime up -d`.
3. Restart the app and Vite so they pick up the settings: `docker compose restart app vite`.

The app reaches the server as `reverb:8080` and the browser as `localhost:8080`; on a server, point the `VITE_REVERB_*` settings at its public address and use `https`.

## Logs and figures in Grafana (optional)

A [Grafana](https://grafana.com/oss/grafana/) dashboard with the app's figures and logs, all on your machine:

1. Run `docker compose --profile monitoring up -d`. This starts Grafana, [Loki](https://grafana.com/oss/loki/), which stores the logs for 7 days, and [Alloy](https://grafana.com/oss/alloy/), which sends `storage/logs` to Loki.
2. Open http://localhost:3000 and sign in as `admin` with the password `admin`. Grafana asks you to choose a new password, and then opens the CareerCraft dashboard.

The dashboard shows:
- requests by signed-in people
- slow requests, slow queries and errors
- the queue: queued, done and failed
- failed jobs in the last 24 hours
- CPU and memory
- log messages by level, and the log itself, filterable by level

The figures come from what Pulse keeps in the database (7 days), so the `pulse` container must be running for CPU and memory. Grafana signs in to the database with the app's local login and is reachable only from your machine. On a server, give it a read-only database user. The test suite's own log messages are left out.
