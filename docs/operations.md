# Backups and load test

## Backups

The scheduler backs up the database and every stored document at 02:00 each day, into `storage/app/backups`, and keeps the latest 14. To make one now:

```bash
docker compose exec app php artisan careercraft:backup
```

A backup is one ZIP file encrypted with AES-256 under `APP_KEY`, and the documents in it stay encrypted with that key too, so only an app with the same `APP_KEY` can restore it. Keep a copy of `APP_KEY` somewhere safe that isn't next to the backups, and copy the backups off the machine.

To restore one, which replaces every account, document and setting:

```bash
docker compose exec app php artisan careercraft:restore storage/app/backups/careercraft-2026-12-04-020000.zip
```

The database is restored in a single transaction, so a restore that fails leaves it as it was. Restore into the same version of the app the backup came from.

## Load test (optional)

A [k6](https://k6.io) script has signed-in people browse the main pages at the same time. Each person signs in once with a fictional account of their own, then opens dashboard, applications, CVs, jobs, discover, insights, profile and settings, pausing a second between pages:

```bash
docker compose exec app php artisan careercraft:load-test-users 20
docker compose run --rm k6 run /scripts/browse.js
docker compose exec app php artisan careercraft:load-test-users --remove
```

Set more people with `-e USERS=100` (and make that many accounts first). The run fails when more than 1% of requests fail, or the slowest 5% of pages take over 1.5 seconds. `--remove` deletes the accounts with their sessions and Pulse's figures about them. The command refuses to run in production.

On the development setup (`php artisan serve` with 4 workers, on a laptop):

| People | Requests | Failed | Typical page | 95% of pages within |
|---|---|---|---|---|
| 20 | 1,636 | 0 | 85 ms | 118 ms |
| 100 | 5,124 | 0 | 761 ms | 1.4 s |

At 100 people the 4 workers are the limit, at about 46 requests a second; a production server with PHP-FPM or Octane and more workers goes further.
