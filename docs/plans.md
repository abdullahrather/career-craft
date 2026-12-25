# Plans

CareerCraft has three plans, Free, Pro and Lifetime, for running it as a service for others. Limits are **off by default**, so an installation for yourself has none. Set `PLAN_LIMITS=true` in `.env` to turn them on.

| | Free | Pro | Lifetime |
|---|---|---|---|
| AI credits a month | 150 | 2,000 | 2,000 |
| CVs tailored to a job a month | 3 | No limit | No limit |
| Jobs waiting in the apply queue | 5 | 50 | 50 |

- **AI credits:** every AI request uses one. They work alongside the daily token limit an admin can set, and whichever is reached first stops the AI until it starts again.
- **Tailored CVs:** each CV tailored from a job page or the apply queue counts, and deleting one doesn't give it back. A queued job counts from the moment it's queued, because its CV is made in the background; it stops counting if it's skipped or its job post can't be read.
- **Apply queue:** jobs that are queued but not yet approved or skipped.
- Credits and tailored CVs start again on the 1st of each month. When a limit is reached, the page says which one and when it starts again, and the settings show what's used.
- The limits are in `config/plans.php`. To put an account on a plan by hand: `docker compose exec app php artisan careercraft:plan email@example.com pro`.

### Paying (optional)

With Stripe set up (see [Paying with Stripe](optional-services.md#paying-with-stripe-optional)), the plan card in the settings offers **Upgrade to Pro** (monthly) and **Buy Lifetime** (one payment), both through Stripe Checkout:

- **The plan changes when Stripe confirms the payment**, by webhook, not when the person comes back from Checkout. Pro lasts while the subscription is active, including the rest of a cancelled month ("Cancelled: Pro until 11 December 2026"). Lifetime is granted when its payment is confirmed paid, including a bank payment that clears days later.
- **VAT:** Stripe Tax works out VAT from the billing address, which Checkout asks for, and businesses can enter their VAT number.
- **Invoices:** Stripe makes one for every payment. **Billing and invoices** opens Stripe's billing page, where people download invoices, change their card or cancel Pro.
- Someone on Pro cancels it before buying Lifetime, so they're never charged for both.

### Codes

Codes give the Lifetime plan or a discount, for example for a deal on a software marketplace or a newsletter. They come in batches. Each code can be used a set number of times, once per person, and a batch can expire.

```bash
# 500 single-use Lifetime codes that work until the end of 31 January 2027
docker compose exec app php artisan careercraft:codes marketplace-2026 500 --lifetime --expires=2027-01-31
# 20 codes for 20% off the next payment, each usable 50 times
docker compose exec app php artisan careercraft:codes newsletter 20 --percent=20 --uses=50
# Each batch, and how often its codes were redeemed
docker compose exec app php artisan careercraft:code-batches
```

- **The codes** look like `ABCD-EFGH-JKLM`, with no letters or digits that can be mistaken for one another. Each batch is written to `storage/app/plain/codes/<batch>.csv`, ready to upload to a marketplace.
- **Redeeming:** people enter a code under **Have a code?** on the plan card, in any mix of case, spaces or dashes. A link such as `https://your-site/redeem?code=ABCD-EFGH-JKLM` fills it in, and it waits there through signing up or in. Ten tries an hour per person, so codes can't be guessed.
- **A Lifetime code** grants Lifetime at once. A Pro subscription that would charge again is cancelled, so it ends with the month already paid. Someone already on Lifetime keeps the code to pass on.
- **A discount code** needs payments through Stripe. It takes its percentage (1 to 99) off the next payment, either Pro's first month or Lifetime, with one Stripe coupon per batch, shown to the customer as "Discount code". It is used up once Stripe confirms that payment, so an abandoned checkout leaves it for the next one. A person can hold one discount at a time.
