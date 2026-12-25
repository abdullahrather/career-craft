# Development

How to change CareerCraft and check the change. [Run it locally](run-locally.md) first.

## Checks

The same checks run in CI on every pull request:

```bash
docker compose run --rm app vendor/bin/pest               # tests, browser tests included
docker compose run --rm app vendor/bin/phpstan analyse    # static analysis
docker compose run --rm app vendor/bin/pint --test        # code style
docker compose run --rm app composer audit                # known security holes in PHP packages
docker compose run --rm vite npm audit --omit=dev         # and in the frontend's packages
docker run --rm -v "$PWD:/repo" zricethezav/gitleaks:v8.30.1 git /repo --redact   # keys or passwords in any commit
```

Static analysis runs at Larastan's strictest level (`max`). CI fails on any known hole in a PHP package, on a high or critical one in a frontend package, and on any secret found in the history.

Tests use their own database, `careercraft_test`, so they never touch your development data.

The browser tests in `tests/Browser` use [Pest's browser testing](https://pestphp.com/docs/browser-testing) with Chromium. They cover signing up, confirming the email, making a CV and taking a job from saved through applied and interviewing to an offer, and check the public pages for JavaScript errors. Before the first run, build the frontend and download Chromium (into `.playwright`, which Git ignores):

```bash
docker compose exec vite npm run build
docker compose run --rm app npx playwright install chromium
```

A failing browser test saves a screenshot in `tests/Browser/Screenshots`.

`tests/Feature/PerformanceBudgetTest.php` holds the performance budget for pages:
- **Database queries:** each main page has a maximum, measured for an account with plenty in it. Adding more applications, CVs, letters and jobs must not add queries, which catches a query per row.
- **CSS and JavaScript:** what every page loads has a maximum size, gzipped: 12 KB of CSS and 5 KB of JavaScript, plus 30 KB for "Online now" when Reverb is set up.

A page over budget fails the tests with what it measured. Raise a budget only when the extra work is worth it.

## Languages

Every screen and email is in English and German. Text is written in English inside `__()`, and `lang/de.json` holds the German. Validation and sign-in messages are in `lang/de/*.php`. A test fails when a text has no German, when German is no longer used, when a `:placeholder` differs between the two, or when a German language file is missing a message.

The app follows the browser's language until someone picks one from the header.

## Logo

The logo is a C with a spark, next to the name. Its source is `public/favicon.svg`, and the header draws the same mark from `resources/views/components/logo-mark.blade.php`. In a workspace with its own logo, coaches and candidates see that logo instead.

- **Browser and phone icons:** `favicon.svg`, `favicon.ico` (16, 32 and 48 pixels) and `apple-touch-icon.png` (180 pixels) in `public/`.
- **Emails:** every email starts with the mark (`public/mail-logo.png`, as mail clients don't show SVG) and the name as text, so the name still reads when images are blocked. The image loads from `APP_URL`, so recipients see it only when that address is reachable for them. The header is `resources/views/vendor/mail/html/header.blade.php`.
- **Printed pages:** the app's own pages, such as the company brief and the progress report, print with the logo at the top (only the logo row of the sidebar is printed). CVs and cover letters never carry it: they are the candidate's own documents.
- **Shared links:** every page carries Open Graph and Twitter card tags, so a link pasted into a chat or social network shows `public/social-preview.png` (1200 × 630) with the page's title.

## Releases

Every merged pull request is tagged and released automatically: a patch release by default, a minor release with the `release:minor` label, and none with `skip-release`.
