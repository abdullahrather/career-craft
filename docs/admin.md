# Admin panel

People on the team get an **Admin panel** link in the sidebar, which opens a [Filament](https://filamentphp.com) panel at `/admin`. It uses the normal sign-in, including two-factor login, and only people with a role get in. The first admin is made from the command line: `php artisan careercraft:admin you@example.com` (`--remove` takes it away).

- **Roles:** each part of the panel needs a permission, and a role is a set of them.
  - **Admin** may do everything, including anything added later, and can't be changed or deleted.
  - **Support** starts with seeing users, signing in as them, reading the audit log and handling support tickets and feedback.
  - Admins can make more roles, or change Support, from these permissions: see users, change plans and roles, sign in as someone, see AI usage and cost, change the AI settings, see the audit log, manage roles, switch parts of the app on and off, see the platform's figures, handle support tickets and feedback, and write help articles and updates.
- **Dashboard figures:**
  - Sign-ups today, in the last 7 and 30 days and in all.
  - People active today and in the last 7 days.
  - How many came with a code.
  - A chart of sign-ups against active people over the last 30 days.
  - Bar charts of people by industry, by target role and by code batch.
  - **Active** means the person used the app that day: one row per person per day, with nothing about what they did, and an admin signed in as someone doesn't count.
  - **Target role** is the first part of the profile headline, so "Backend developer, PHP and Laravel" and "Backend Developer at Elbwerk" both count as "backend developer". The top 10 are shown and the rest grouped.
  - Seen by those with the "see the platform's figures" permission.
- **Online now:** how many people have the app open at this moment, with their names and emails, updated live as they come and go.
  - Every signed-in page joins a [Reverb](https://reverb.laravel.com) presence channel, which shares only account numbers. The names come from the server, and only for those who may see the figures. The first 50 are listed by name.
  - An admin signed in as someone doesn't count as that person.
  - It needs the Reverb server: see [Online now](optional-services.md#online-now-optional). Without it, the card says that live presence is off.
- **Users:** everyone with an account, with their plan (Free, Pro or Lifetime, counting a Stripe subscription), roles, AI credits this month and when they signed up.
  - Search by name or email, and filter by plan or role.
  - Whoever may change plans and roles can do so for others, never for their own roles. Only admins hand out or take away Admin.
- **Support tickets:** the questions people sent from **Support**, those waiting for the team first, filterable by status and by who has them (me or nobody).
  - A ticket's page shows the messages. From there the team replies, gives the ticket to someone on the team, and closes it or opens it again.
  - A ticket waits for the team until someone answers, then for the person, and each new message moves it back. The person gets the answer by email, and a new message from them goes to whoever has the ticket, or to the whole team while nobody does. Someone given a ticket by a colleague is told by email.
  - Giving a ticket to someone and changing its status go into the audit log.
- **Feedback:** what people sent from Support, newest first, filterable by kind and searchable. Delete an item once it has been dealt with. Seen by those who handle support tickets.
- **Help center** and **Updates:** write, publish and delete articles and updates, each in one language. An article's address follows its title until it is set by hand, and it must be unique within its language.
- **AI usage:** requests, tokens in and out, and cost per person, provider and model, for this month, last month or all time. Costs use the token prices set in AI settings when each request was made.
- **Sign in as:** a team member can sign in as someone to see what they see and help them.
  - They confirm their password first, and the link only works from the panel and for 10 minutes.
  - A banner shows whose account it is, with **Back to my account**, even on the email confirmation page.
  - No one on the team can be signed in as, and the confirmed password doesn't carry over to the other account.
- **Audit log:** a read-only list of each sign-in-as, plan change, change to someone's roles, saved or deleted role, switched feature flag, support ticket assignment or status change, and candidate account opened from a workspace. Each entry says who, what, to whom, the details ("Free → Pro") and when, with the IP address, filterable by what and by who.
- **Workspaces:** every workspace with its owner, coaches against seats, and candidates. Whoever may change plans and roles sets a workspace's seats.
- **Feature flags:** parts of the app can be switched for **everyone**, **the team only** (so everyone with a role can try them first) or **nobody**.
  - The parts are Find jobs (with saved searches and their alert emails), the apply queue, portfolios (the editor and the public pages), interview prep, insights and the browser extension (its API and settings card).
  - A part that is off leaves the menu and the links to it, its pages and the extension's API answer "not found", and job alerts wait until it is back on.
  - Each switch applies at once and goes into the audit log.
  - The flags use [Laravel Pennant](https://laravel.com/docs/pennant): `Feature::active('insights')`, `@feature('insights')` and its route middleware.
- **How the app is running:** [Laravel Pulse](https://pulse.laravel.com) at `/pulse`, for admins and roles with that permission. It shows the server's CPU, memory and disk (from the `pulse` container), the busiest users, queues, slow requests, queries, jobs and outgoing requests, cache hits and exceptions. Pulse keeps 7 days of figures and records no request contents, only addresses, timings and user ids.
- **Alerts:** admins, and roles that may see how the app is running, get an email when something goes wrong, each kind at most once an hour. The scheduler checks every 5 minutes for jobs that failed in the last hour, more than 100 jobs waiting, a queue worker that hasn't run a job for 15 minutes, a latest backup older than 26 hours (or none), and Reverb out of reach while it's in use. An error the app reports is emailed as it happens, with its class, place and message, once an hour for each place. Alerts go straight out, not through the queue, so they arrive while it is down; they need the database and mail. Run the check by hand with `php artisan careercraft:check-health`.

## Support

**Support** in the sidebar is where people ask the team a question. They see their questions with their status, read the answers and reply there, and get each answer by email too. They can close a question, and replying opens it again. Each person can send 10 messages an hour, new questions and replies together, so nobody floods the team's inboxes. The team answers in the [admin panel](#admin-panel).

The same page takes **feedback**: an idea, something that isn't working, or something they like. The team reads it in the admin panel but doesn't answer it. Each person can send 5 an hour.

## Help center and updates

Two public pages, linked in the landing page's menu and at the foot of the app's sidebar:

- **Help center** (`/help`): articles on how CareerCraft works, with a way to ask the team at the end of each.
- **Updates** (`/updates`): what is new, newest first, 20 to a page.

The team writes both in the admin panel, in Markdown, each article or update in English or German. Visitors read their own language, or English while nothing is written in theirs. An article shows once it is published, and an update from its date on, so either can be prepared as a draft. Any HTML in the text is shown as text.
