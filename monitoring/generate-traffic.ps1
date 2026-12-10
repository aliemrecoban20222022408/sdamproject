# Generate demo traffic for Prometheus / Grafana evidence.
# Usage: powershell -File monitoring/generate-traffic.ps1

$baseUrl = "http://localhost:8000"

Write-Host "Sending normal requests to $baseUrl ..."
1..20 | ForEach-Object {
    curl.exe -s -o NUL "$baseUrl/"
    curl.exe -s -o NUL "$baseUrl/health"
}

Write-Host "Sending error requests (404) ..."
1..10 | ForEach-Object {
    curl.exe -s -o NUL "$baseUrl/missing-page-$_"
}

Write-Host "Writing INFO, WARNING and ERROR log lines ..."
docker exec sdamproject php -r "require 'vendor/autoload.php'; `$app = require 'bootstrap/app.php'; `$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); Illuminate\Support\Facades\Log::info('Demo info log for Loki search.', ['event' => 'demo.info', 'student_id' => '20222022408']); Illuminate\Support\Facades\Log::warning('Demo warning log for Loki level filter.', ['event' => 'demo.warning', 'student_id' => '20222022408']); Illuminate\Support\Facades\Log::error('Demo error log for Loki level filter.', ['event' => 'demo.error', 'student_id' => '20222022408']);"

Write-Host "Done. Open Grafana dashboard:"
Write-Host "http://localhost:3000/d/esof401-laravel-todo/esof401-laravel-todo-monitoring"
Write-Host "Prometheus targets: http://localhost:9090/targets"
