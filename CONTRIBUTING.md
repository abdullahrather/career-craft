# Contributing

Thanks for looking at CareerCraft. Bug reports, ideas and pull requests are welcome.

## Issues

- **Bugs:** use the bug report form. Include the steps, what you expected and what happened.
- **Ideas:** use the feature request form, and describe the problem before the solution.
- **Security problems:** don't open an issue. Follow [SECURITY.md](SECURITY.md).

Never paste real personal data, such as CVs, emails or API keys, into an issue. Use made-up examples.

## Running it

Follow [Run it locally](docs/run-locally.md). Everything runs locally in Docker, and the AI features work with a free local model through Ollama, so no paid service is needed.

## Pull requests

1. Open an issue first for anything bigger than a small fix, so we can agree on the approach.
2. Branch from `main`, named `feat/…`, `fix/…` or `docs/…`.
3. Keep the change to one thing. Unrelated tidying belongs in its own pull request.
4. Add or update tests. A fix comes with a test that fails without it.
5. Every text on screen is in English and German. Write it in English inside `__()`, and add the German to `lang/de.json`. A test checks this (see [Languages](docs/development.md#languages)).
6. Use made-up names, companies and jobs in tests, examples and screenshots.
7. Run the checks before pushing:

   ```bash
   docker compose run --rm app vendor/bin/pest
   docker compose run --rm app vendor/bin/phpstan analyse
   docker compose run --rm app vendor/bin/pint --test
   ```

## Commit messages and titles

Commits and pull request titles follow [Conventional Commits](https://www.conventionalcommits.org/): a type, an optional scope, and a short summary.

```
feat(portfolio): themes for the public page
fix(insights): only count emails from the applied day on as replies
docs: explain the custom domain set-up
```

Common types are `feat`, `fix`, `docs`, `test`, `refactor`, `ci` and `chore`. The pull request title matters most: pull requests are squash-merged, so the title becomes the commit on `main`.

## Releases

Every merged pull request is released automatically (see [Releases](docs/development.md#releases)). The maintainer adds the `release:minor` or `skip-release` label where needed.

## Code of conduct

Taking part means following the [code of conduct](CODE_OF_CONDUCT.md).
