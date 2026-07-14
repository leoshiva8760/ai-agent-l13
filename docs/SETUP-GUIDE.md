# AI Agent L13 — Complete Setup Guide

Step-by-step guide for running this Laravel 13 project with **MySQL**, **Redis**, **Horizon**, **cron**, Product Chat, and the optional AI agent.

---

## 1. What this project includes

| Piece | What it does |
|-------|----------------|
| Product Chat (`/chat-bot`) | Type a product name (or “lowest price” / “highest price”) and get details + stock |
| Product API (`POST /products/lookup`) | Backend used by the chat UI |
| MySQL | Primary database for products and app data |
| Redis | Queue backend for background jobs |
| Horizon (`/horizon`) | Dashboard and workers that process queued jobs |
| Scheduler / cron | Runs Laravel’s schedule every minute (queues `TestJob`) |
| SalesAssistant agent | Optional AI agent (needs API keys with credit) |

---

## 2. Requirements

Install on your machine:

1. **Docker Desktop** (Docker + Docker Compose)
2. **Git**
3. **Composer** + **PHP 8.3+** (optional for local non-Docker commands)
4. (Optional) AI keys: Gemini / OpenAI / DeepSeek — only for the AI agent endpoint

---

## 3. Clone and prepare environment

```bash
git clone git@github.com:leoshiva8760/ai-agent-l13.git
cd ai-agent-l13

cp .env.example .env
```

Generate an application key (on the host if PHP/Composer are installed):

```bash
composer install
php artisan key:generate
```

If you only use Docker, you can run key generation later inside the container:

```bash
docker compose run --rm app php artisan key:generate
```

Make sure `.env` has at least:

```env
APP_KEY=base64:...          # set by key:generate
APP_URL=http://localhost:8080
APP_PORT=8080

DB_CONNECTION=mysql
DB_DATABASE=ai_agent
DB_USERNAME=ai_agent
DB_PASSWORD=secret

QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=file
REDIS_CLIENT=phpredis
```

**Note:** Inside Docker, Compose overrides `DB_HOST=mysql` and `REDIS_HOST=redis` automatically. Your `.env` can keep `DB_HOST=127.0.0.1` / `REDIS_HOST=127.0.0.1` for tools on the host.

---

## 4. Start the full Docker stack

```bash
docker compose up -d --build
```

This starts five services:

| Container | Service | Purpose |
|-----------|---------|---------|
| `ai-agent-app` | `app` | Laravel web app (host **8080** → container 8000) |
| `ai-agent-mysql` | `mysql` | MySQL 8.4 (host **3316** → container 3306) |
| `ai-agent-redis` | `redis` | Redis (host **6379**) |
| `ai-agent-horizon` | `horizon` | Queue workers + Horizon metrics |
| `ai-agent-scheduler` | `scheduler` | Cron → `php artisan schedule:run` |

Check status:

```bash
docker compose ps
docker compose logs -f app
```

On first boot, the **app** container:

1. Waits until MySQL is healthy  
2. Runs `php artisan migrate --force`  
3. Runs `php artisan db:seed --force` (sample products)  
4. Starts the PHP web server  

---

## 5. Open the application

After containers are **Up** and MySQL is **healthy**:

| URL | Use |
|-----|-----|
| http://localhost:8080 | Home |
| http://localhost:8080/chat-bot | Product Chat |
| http://localhost:8080/horizon | Horizon dashboard |

---

## 6. Use Product Chat (no AI keys needed)

1. Open http://localhost:8080/chat-bot  
2. In the text box, type a product name, for example:
   - `Wireless Earbuds Pro`
   - `Clean Code`
   - `lowest price`
   - `highest price`
3. Press **Send**  
4. The chat calls `POST /products/lookup` and shows name, SKU, category, **price**, and **quantity in stock**

Sample products come from `database/seeders/EcommerceSeeder.php`.

---

## 7. Test Redis + Horizon + TestJob

### A. Queue a job over HTTP

```bash
curl -X POST http://localhost:8080/jobs/test \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"message":"Hello Horizon"}'
```

Expected response:

```json
{"queued":true,"message":"Hello Horizon","hint":"..."}
```

### B. Queue a job from CLI

```bash
docker compose exec app php artisan jobs:test "Hello from CLI"
```

### C. Confirm it ran

1. Horizon UI: http://localhost:8080/horizon → **Recent Jobs** / **Completed**  
2. App log:

```bash
docker compose exec app grep "TestJob processed" storage/logs/laravel.log | tail
```

### D. Scheduled job

`routes/console.php` schedules `TestJob` **every minute**. Cron in the `scheduler` container runs `schedule:run`, which queues the job; Horizon processes it.

```bash
docker compose exec scheduler tail -f storage/logs/scheduler.log
```

---

## 8. Database (MySQL) details

| Setting | In Docker network | From your Mac |
|---------|-------------------|---------------|
| Host | `mysql` | `127.0.0.1` |
| Port | `3306` | `3316` |
| Database | `ai_agent` | `ai_agent` |
| User | `ai_agent` | `ai_agent` |
| Password | `secret` | `secret` |
| Root password | `rootsecret` | `rootsecret` |

Connect with TablePlus / DBeaver / mysql CLI:

```bash
mysql -h 127.0.0.1 -P 3316 -u ai_agent -psecret ai_agent
```

Reset schema + seed:

```bash
docker compose exec app php artisan migrate:fresh --seed
```

---

## 9. Optional: AI SalesAssistant agent

Product Chat **does not** need AI. The AI route is:

- `POST /chat-bot` (agent invoke — separate from the product lookup the UI uses by default)

1. Add keys to `.env`:

```env
GEMINI_API_KEY=...
OPENAI_API_KEY=...
DEEPSEEK_API_KEY=...
```

2. Providers are configured in `config/ai.php`  
3. Agent class: `app/Ai/Agents/SalesAssistant.php` (`#[Provider(...)]`)  
4. Restart app after changing `.env`:

```bash
docker compose up -d --force-recreate app
```

If you see “insufficient credits”, top up the provider — that is billing, not an app bug.

---

## 10. Useful Docker commands

```bash
# Start
docker compose up -d

# Rebuild after Dockerfile / dependency changes
docker compose up -d --build

# Logs
docker compose logs -f app horizon scheduler mysql redis

# Shell into app
docker compose exec app bash

# Artisan
docker compose exec app php artisan route:list
docker compose exec app php artisan horizon:status

# Stop
docker compose down

# Stop and remove DB/Redis volumes (destructive)
docker compose down -v
```

---

## 11. Ports used by this project

| Host port | Service |
|-----------|---------|
| **8080** | Laravel app |
| **3316** | MySQL |
| **6379** | Redis |

Change in `.env`:

```env
APP_PORT=8080
MYSQL_PUBLISH_PORT=3316
REDIS_PUBLISH_PORT=6379
APP_URL=http://localhost:8080
```

Then:

```bash
docker compose up -d --force-recreate
```

---

## 12. Project layout (important paths)

```text
app/
  Ai/Agents/SalesAssistant.php     # optional AI agent
  Ai/Tools/                        # agent tools
  Http/Controllers/
    AgentController.php            # chat page + agent invoke
    ProductController.php          # product lookup / price extremes
  Jobs/TestJob.php                 # sample queue job
  Providers/HorizonServiceProvider.php
docker/
  Dockerfile
  entrypoint.sh                    # migrate/seed, wait MySQL, start roles
  crontab                          # * * * * * schedule:run
docker-compose.yml
routes/web.php
routes/console.php                 # schedule + jobs:test command
config/horizon.php
config/ai.php
database/seeders/EcommerceSeeder.php
docs/AI-Agent-L13-Setup-Guide.pdf  # this guide as PDF
```

---

## 13. Troubleshooting

| Problem | Fix |
|---------|-----|
| Port already in use | Change `APP_PORT` / `MYSQL_PUBLISH_PORT` in `.env` |
| App can’t reach MySQL | Wait for `mysql` healthy: `docker compose ps` |
| Redis connection refused from browser | Use Docker stack (Compose sets `REDIS_HOST=redis`); restart `app` |
| No products in chat | `docker compose exec app php artisan db:seed` |
| Horizon empty / jobs stuck | Check `docker compose logs horizon` and `QUEUE_CONNECTION=redis` |
| AI insufficient credits | Top up Gemini/OpenAI/DeepSeek; Product Chat still works without AI |
| 419 on POST | Use CSRF from the page, or use `/jobs/test` (CSRF exempt) |

---

## 14. Quick verification checklist

- [ ] `docker compose ps` → all services Up (mysql/redis healthy)  
- [ ] http://localhost:8080/up responds  
- [ ] http://localhost:8080/chat-bot shows a product when you type a name  
- [ ] `POST /jobs/test` returns `"queued": true`  
- [ ] http://localhost:8080/horizon shows completed `TestJob`  
- [ ] Log contains `TestJob processed`  

---

*Generated for AI Agent L13 — Laravel 13 + MySQL + Redis + Horizon + cron*
