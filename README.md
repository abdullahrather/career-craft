# <img src="public/favicon.svg" width="40" alt=""> CareerCraft

[![CI](https://github.com/abdullahrather/career-craft/actions/workflows/ci.yml/badge.svg)](https://github.com/abdullahrather/career-craft/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abdullahrather/career-craft)](https://github.com/abdullahrather/career-craft/releases)
[![Documentation](https://img.shields.io/badge/docs-guides-005B52)](https://careercraft.abdullahrather.com)
[![License: MIT](https://img.shields.io/github/license/abdullahrather/career-craft)](./LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/abdullahrather/career-craft)](https://github.com/abdullahrather/career-craft/commits/main)

![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire 4](https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white)
![Filament 5](https://img.shields.io/badge/Filament-5-FDAE4B)
![PostgreSQL 18](https://img.shields.io/badge/PostgreSQL-18-4169E1?logo=postgresql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-FF4438?logo=redis&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?logo=docker&logoColor=white)

An AI-assisted job search platform. You keep one structured career profile, and CareerCraft turns it into tailored CVs and cover letters, finds jobs that fit, tracks every application, reads employer replies and helps you prepare for interviews. It's built for the German job market first, in English and German.

**Status:** complete, v0.16.0. Every planned feature is built, tested and released: the career profile and CV import, the CV builder, an AI writing assistant with a fact guard, job analysis with tailored CVs and cover letters, job search and alerts, the apply queue and browser extension, sending applications and reading employer replies, application tracking, interview prep, a public portfolio, insights, plans, support, workspaces for coaches and agencies, and the admin panel. Production readiness is covered too: data export and deletion, encryption at rest, backups, monitoring and alerts, browser tests, and the logo everywhere. All of it is in English and German, with a dark theme. It runs locally with Docker; there is no hosted version.

**[Documentation](https://careercraft.abdullahrather.com)** · [CVs and cover letters](docs/cvs-and-letters.md) · [Finding jobs](docs/finding-jobs.md) · [Run it](#run-it)

## Screenshots

| | |
|---|---|
| ![Job analysis: the required skills found in the profile, and a calculated match](docs/screenshots/1-job-analysis.webp) | ![The CV builder with the German Lebenslauf and its live A4 preview](docs/screenshots/2-cv-builder.webp) |
| ![A cover letter in DIN 5008 layout, next to its editor](docs/screenshots/3-cover-letter.webp) | ![The company brief, to read and print before the interview](docs/screenshots/4-company-brief.webp) |
| ![Mock interview feedback: a score per answer, the STAR parts and a stronger answer](docs/screenshots/5-mock-interview.webp) | ![A coach's workspace with the candidates it looks after](docs/screenshots/6-workspace.webp) |

The people and companies are made up.

## What it does

- **[One career profile](docs/career-profile.md):** typed in, or read from a CV or a LinkedIn export, and every document comes from it.
- **[CVs and cover letters](docs/cvs-and-letters.md):** twelve templates, among them the German Lebenslauf, tailored to a job in English or German.
- **Nothing made up:** a fact guard checks what the AI writes against your profile, and whatever it can't find there waits for your yes.
- **[Finding jobs](docs/finding-jobs.md):** free job sources in one list, ranked by your profile, with a queue that prepares applications and a browser extension that fills in forms. You always press submit.
- **[Tracking](docs/applications.md):** a board of applications, sending by email, employers' replies sorted by themselves, and what works best so far.
- **[Interviews](docs/applications.md#interview-prep):** likely questions, a mock interview by text or voice with feedback, and a company brief.
- **[A public portfolio](docs/portfolio.md)** made from the profile, and **[workspaces](docs/workspaces.md)** for career coaches and their candidates.
- **[Your data](docs/accounts.md):** documents are encrypted, everything can be downloaded or deleted, and with the local AI nobody's text leaves the machine.

## Run it

You need Docker. On Windows, clone the project inside WSL2. No paid service is needed.

```bash
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate
docker compose up
```

The app runs at http://localhost:8000, and http://localhost:8025 shows every email it sends. For the AI features, install [Ollama](https://ollama.com) and run `ollama pull qwen3.5:9b`.

- [More about running it](docs/run-locally.md): all addresses, which model fits your graphics card, and Claude or another provider instead
- [Optional services](docs/optional-services.md): Gmail, Outlook, Stripe, Whisper, virus scanning, live presence and Grafana
- [Backups and the load test](docs/operations.md), [the admin panel](docs/admin.md) and [plans](docs/plans.md)
- [Development](docs/development.md): checks, languages, the logo and releases

## Stack

| Part | Choice |
|---|---|
| Backend | PHP 8.5, Laravel 13 |
| Interface | Livewire 4, Alpine.js, Tailwind CSS 4, Vite 8 |
| Data | PostgreSQL 18, Redis 8 |
| Email in development | Mailpit, and GreenMail as a demo mailbox |
| Reading mailboxes | ImapEngine (IMAP) |
| PDF | Gotenberg (headless Chromium), PhpWord for Word files |
| Accounts | Laravel Fortify, Laravel Socialite |
| AI | Laravel AI SDK: Ollama (free, local) by default, or Claude or an OpenAI-compatible API |
| Quality | Pest 5, Larastan 3 at the strictest level, Pint |

Everything runs in Docker, so PHP doesn't need to be installed on your machine.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security problems go through [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE)
