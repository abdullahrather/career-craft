# Run it locally

You need Docker. On Windows, clone the project inside WSL2 (for example into your Ubuntu home folder) and run the commands there, as Laravel recommends: Docker reads files on a Windows drive so slowly that every page takes seconds, and edits don't reload the page.

```bash
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate
docker compose up
```

| Address | What |
|---|---|
| http://localhost:8000 | The app |
| http://localhost:8025 | Mailpit, which catches every email the app sends |
| (inside Docker only) | Gotenberg, which makes the PDFs |
| (inside Docker only) | GreenMail, a demo mailbox for trying replies (IMAP on port 3143) |
| localhost:5433 | PostgreSQL, for a database tool (user and password `careercraft`) |

The first `docker compose up` installs the frontend packages, which takes a minute.

## AI

By default the AI runs on [Ollama](https://ollama.com) on your machine, outside Docker, for free. Install it, then download the model once:

```bash
ollama pull qwen3.5:9b
```

A CV takes about 10 to 30 seconds on a laptop with a graphics card. `OLLAMA_URL` and `OLLAMA_MODEL` in `.env` change where Ollama runs and which model it uses. LinkedIn import and everything else work without it.

Models tested with CareerCraft's prompts and its fact guard suite (`vendor/bin/pest tests/Live`). Pick by your graphics card's memory (on Windows: Task Manager → Performance → GPU; with NVIDIA: `nvidia-smi`; on a Mac with Apple silicon, its memory):

| Memory | Model | Download | Notes |
|---|---|---|---|
| 8 GB or more | `qwen3.5:9b` (default) | 6.6 GB | The most complete job reading and the best German. |
| 6 GB | `qwen2.5:7b` | 4.7 GB | The fastest. Weaker German, and misses skills a post names as alternatives. |
| 10 GB or more | `gemma4:12b` | 8 GB | Passes the fact guard suite, but writes mixed German and English when tailoring a CV. |

Without a graphics card, Ollama runs on the processor, much more slowly. A model's first request after a while takes extra seconds while it loads.

To change the AI, make your account an admin and open **AI settings** in the sidebar (`/admin/ai`):

```bash
docker compose exec app php artisan careercraft:admin you@example.com
```

There you choose Ollama, Claude or any OpenAI-compatible API, the model, a timeout, a daily token allowance per person and token prices, and send a test that streams the answer. Keys for paid providers go in `.env` (`ANTHROPIC_API_KEY`, `OPENAI_COMPATIBLE_API_KEY`) and are never stored in the database. Every AI request is recorded with its tokens and cost, by person and by model.
