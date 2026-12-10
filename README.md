# ESOF401 — Package, Deploy and Observe

**Ali Emre ÇOBAN**  
**Student ID:** 20222022408

Small Laravel todo application packaged with Docker, tested and deployed with GitHub Actions, monitored with Prometheus and Grafana, and logged with Grafana Loki.

This README explains how to start the application, the monitoring stack, the logging stack, and the automated tests.

## Chosen tools

| Phase | Tool | Role |
| --- | --- | --- |
| Packaging | Docker + Compose | Build the application image and start the application with Prometheus, Grafana, Loki, and Promtail |
| Deployment (CI/CD) | GitHub Actions | Run tests, build the image, push it to GitHub Container Registry, and deploy it to the VPS |
| Monitoring | Prometheus + Grafana | Scrape `/metrics` and show requests, errors, and response time |
| Logging (bonus) | Grafana Loki | Collect Laravel JSON logs, search them, and filter by log level |

## Application

The application is a todo list web page.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| `GET` | `/` | Show the todo list |
| `POST` | `/todos` | Create a todo |
| `PATCH` | `/todos/{todo}` | Mark a todo completed or incomplete |
| `DELETE` | `/todos/{todo}` | Delete a todo |
| `GET` | `/health` | Return application, database, and storage status |
| `GET` | `/metrics` | Expose Prometheus metrics |

Logs are written as structured JSON with `info`, `warning`, and `error` levels. Health check logs include the student name and student ID.

## Requirements

- Docker Desktop, or Docker Engine with Compose
- Git

Local PHP and Composer are optional. They are only needed to run tests outside GitHub Actions.

## Start everything

Run these commands from the repository root.

### 1. Clone the repository

```bash
git clone https://github.com/aliemrecoban20222022408/sdamproject.git
cd sdamproject
```

### 2. Create the local environment file

Docker Compose reads `APP_KEY` from `.env`. Do not commit `.env`.

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux or macOS:

```bash
cp .env.example .env
```

Generate a local application key:

```bash
docker run --rm php:8.2-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Open `.env` and set `APP_KEY` to the generated value, for example:

```env
APP_KEY=base64:paste-the-generated-value-here
```

### 3. Start the stack

```bash
docker compose up -d --build
```

The first start downloads the images and can take a few minutes.

Check that the services are running:

```bash
docker compose ps
```

`app`, `prometheus`, `grafana`, `loki`, and `promtail` should be running.

### Services and URLs

| Service | URL | Notes |
| --- | --- | --- |
| Todo page | http://localhost:8000 | Create, update, and delete todos |
| Health | http://localhost:8000/health | JSON status |
| Metrics | http://localhost:8000/metrics | Prometheus text format |
| Prometheus | http://localhost:9090 | Open Status → Targets |
| Prometheus targets | http://localhost:9090/targets | `laravel-app` should be `UP` |
| Prometheus alerts | http://localhost:9090/alerts | App down, high error rate, high response time |
| Grafana | http://localhost:3000 | Login: `admin` / `admin` |
| Monitoring dashboard | http://localhost:3000/d/esof401-laravel-todo | Ali Emre ÇOBAN 20222022408 Monitoring |
| Logging dashboard | http://localhost:3000/d/esof401-laravel-logs | Ali Emre ÇOBAN 20222022408 Logging |
| Loki | http://localhost:3100 | Log API only. The root path returns 404 because Loki has no web page. View logs in Grafana. |

Deployed application on the VPS:

http://77.245.146.111

Prometheus, Grafana, and Loki run locally with Docker Compose. The VPS runs the deployed application container.

### Stop the stack

```bash
docker compose down
```

## Generate traffic

Normal requests and a few errors are needed before the dashboards show results. Wait about 15 seconds after starting the stack so Prometheus can scrape `/metrics`.

Windows PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File monitoring/generate-traffic.ps1
```

This script requests `/` and `/health`, requests missing pages to produce `404` errors, and writes demo `INFO`, `WARNING`, and `ERROR` log lines that include `20222022408`.

Manual requests:

```bash
curl http://localhost:8000/
curl http://localhost:8000/health
curl http://localhost:8000/missing-page
```

On Windows PowerShell, use `curl.exe` instead of `curl`.

Then refresh Grafana. New metrics can take up to 15 seconds to appear.

## Monitoring

1. Laravel records request count, status code, and duration.
2. `GET /metrics` exposes those values in Prometheus format.
3. Prometheus scrapes `app:8000/metrics` every 15 seconds.
4. Grafana reads Prometheus and shows the provisioned dashboard.

Open the monitoring dashboard:

http://localhost:3000/d/esof401-laravel-todo

The dashboard title contains the student name and student ID.

Panels:

- **App Status**, **Total Requests**, **Total Errors**, **Error Rate**, **Average Response Time**
- **Requests** — request rate
- **Errors** — 4xx and 5xx error rate
- **Response Time** — average, p50, and p95 latency
- **Requests by Route**, **Requests by Status Code**, **Response Time by Route**
- **Success vs Errors**, **Requests by Method**, **Prometheus Scrape Health**

Alert rules are in `monitoring/alerts.yml`:

- `LaravelAppDown`
- `HighHttpErrorRate`
- `HighResponseTime`

Configuration files:

- `monitoring/prometheus.yml`
- `monitoring/alerts.yml`
- `monitoring/grafana/provisioning/datasources/prometheus.yml`
- `monitoring/grafana/provisioning/dashboards/dashboards.yml`
- `monitoring/grafana/dashboards/laravel-app.json`

## Logging

Laravel writes structured JSON logs to `storage/logs/laravel.log`. Promtail reads that file and sends the lines to Loki. Grafana queries Loki.

Open the logging dashboard:

http://localhost:3000/d/esof401-laravel-logs

1. Set the time range to **Last 24 hours**.
2. Leave **level** on **All** and leave **Search** empty to see every log line.
3. Use **Search** to find text, for example `20222022408` or `health.check`.
4. Use **level** to show only `INFO`, `WARNING`, or `ERROR`.

Grafana Explore can run the same queries. Select the **Loki** datasource:

```text
{job="laravel"}
{job="laravel", level="ERROR"}
{job="laravel", level="WARNING"}
{job="laravel", level="INFO"}
{job="laravel"} |= "20222022408"
{job="laravel"} |= "health.check"
```

Configuration files:

- `monitoring/loki/loki.yml`
- `monitoring/loki/promtail.yml`
- `monitoring/grafana/provisioning/datasources/prometheus.yml`
- `monitoring/grafana/dashboards/laravel-logs.json`

## Tests

GitHub Actions runs the automated tests on every push to `main`.

To run the same tests locally, install PHP 8.2 and Composer, then:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Windows PowerShell:

```powershell
New-Item -ItemType Directory -Force -Path database | Out-Null
New-Item -ItemType File -Force -Path database/database.sqlite | Out-Null
php artisan test --compact
```

Linux or macOS:

```bash
mkdir -p database
touch database/database.sqlite
php artisan test --compact
```

Feature tests:

- `tests/Feature/HealthEndpointTest.php`
- `tests/Feature/MetricsEndpointTest.php`
- `tests/Feature/TodoListTest.php`

## CI/CD

Workflow file: `.github/workflows/deploy.yml`

A push to `main` starts the pipeline:

1. **test** — install dependencies and run PHPUnit
2. **build-and-push** — build the Docker image and push it to GitHub Container Registry
3. **deploy** — connect to the VPS over SSH, pull the image, and restart the application container on port 80

Successful runs are visible in the repository **Actions** tab.

Repository secrets used by the workflow:

- `APP_KEY`
- `SSH_HOST`
- `SSH_USER`
- `SSH_PRIVATE_KEY`
- `SSH_PORT`

Passwords, tokens, and private keys stay in GitHub Secrets or the local `.env` file. They are not stored in the repository.

## Project layout

```text
Dockerfile
docker-compose.yml
.github/workflows/deploy.yml
routes/web.php
app/Http/Controllers/
app/Http/Middleware/
app/Metrics/
tests/Feature/
monitoring/
  prometheus.yml
  alerts.yml
  generate-traffic.ps1
  loki/
    loki.yml
    promtail.yml
  grafana/
    dashboards/laravel-app.json
    dashboards/laravel-logs.json
    provisioning/
      datasources/prometheus.yml
      dashboards/dashboards.yml
```

## Architecture

```text
Developer → GitHub → GitHub Actions
                        ├─ test
                        ├─ build and push image (GHCR)
                        └─ deploy application container to the VPS

Local Docker Compose:
  Browser → Laravel application (:8000)
               ├─ /health
               ├─ /metrics  ← scraped by Prometheus (:9090)
               └─ JSON logs → Promtail → Loki (:3100)
  Prometheus → Grafana (:3000) monitoring dashboard
  Loki → Grafana (:3000) log search and level filter
```
