#!/bin/sh
set -eu

cd "$(dirname "$0")/.."

if [ -z "${APP_IMAGE:-}" ] || [ -z "${APP_KEY:-}" ]; then
    echo "APP_IMAGE and APP_KEY are required."
    exit 1
fi

export APP_IMAGE
export APP_KEY
export APP_URL="${APP_URL:-http://127.0.0.1}"
export PUBLIC_HOST="${PUBLIC_HOST:-127.0.0.1}"

if ! docker compose version >/dev/null 2>&1 && ! command -v docker-compose >/dev/null 2>&1; then
    sudo -n apt-get update
    sudo -n apt-get install -y docker-compose-plugin || sudo -n apt-get install -y docker-compose
fi

if docker compose version >/dev/null 2>&1; then
    compose() {
        docker compose -f docker-compose.prod.yml -p sdam "$@"
    }
elif command -v docker-compose >/dev/null 2>&1; then
    compose() {
        docker-compose -f docker-compose.prod.yml -p sdam "$@"
    }
else
    echo "Docker Compose is not installed on the VPS."
    exit 1
fi

if command -v ufw >/dev/null 2>&1; then
    sudo -n ufw allow 80/tcp || true
    sudo -n ufw allow 3000/tcp || true
    sudo -n ufw allow 9090/tcp || true
fi

docker pull "$APP_IMAGE"

docker stop sdamproject sdam-nginx sdam-prometheus sdam-grafana sdam-loki sdam-promtail >/dev/null 2>&1 || true
docker rm sdamproject sdam-nginx sdam-prometheus sdam-grafana sdam-loki sdam-promtail >/dev/null 2>&1 || true

compose pull
compose up -d --remove-orphans --force-recreate

attempt=0
until curl -fsS http://127.0.0.1/health >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 40 ]; then
        echo "Application did not become healthy."
        compose ps || true
        docker logs sdamproject || true
        docker logs sdam-nginx || true
        exit 1
    fi
    sleep 2
done

attempt=0
until curl -fsS http://127.0.0.1/prometheus/-/ready >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "Prometheus did not become ready."
        docker logs sdam-prometheus || true
        exit 1
    fi
    sleep 2
done

attempt=0
until curl -fsS http://127.0.0.1/grafana/api/health >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "Grafana did not become ready."
        docker logs sdam-grafana || true
        docker logs sdam-nginx || true
        exit 1
    fi
    sleep 2
done

index=1
while [ "$index" -le 15 ]; do
    curl -sS -o /dev/null http://127.0.0.1/ || true
    curl -sS -o /dev/null http://127.0.0.1/health || true
    curl -sS -o /dev/null "http://127.0.0.1/missing-page-${index}" || true
    index=$((index + 1))
done

docker exec sdamproject php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); Illuminate\Support\Facades\Log::info('Demo info log for Loki search.', ['event' => 'demo.info', 'student_id' => '20222022408']); Illuminate\Support\Facades\Log::warning('Demo warning log for Loki level filter.', ['event' => 'demo.warning', 'student_id' => '20222022408']); Illuminate\Support\Facades\Log::error('Demo error log for Loki level filter.', ['event' => 'demo.error', 'student_id' => '20222022408']);"

sleep 20

echo "Prometheus targets:"
curl -fsS http://127.0.0.1/prometheus/api/v1/targets || true
echo
compose ps
echo "VPS monitoring stack is running."
