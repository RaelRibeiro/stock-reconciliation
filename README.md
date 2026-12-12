# Stock Reconciliation

A Laravel API and Artisan command for comparing ERP inventory snapshots with physical warehouse counts. Each submitted batch produces a persistent, SKU-sorted discrepancy report. The CLI previews the same calculations before import.

![Laravel Artisan output comparing expected and counted inventory](docs/preview.webp)

## Run locally

Requires PHP 8.4, Composer and PDO SQLite. On a fresh clone:

```text
composer install
php -r "touch('database/stock.sqlite');"
php artisan migrate
php artisan stock:check examples/stock.csv
php -S 127.0.0.1:8085 -t public public/index.php
```

```text
curl -H "Content-Type: text/csv" --data-binary "@examples/stock.csv" http://127.0.0.1:8085/api/batches/warehouse-a
curl http://127.0.0.1:8085/api/batches/warehouse-a
composer test
```

Batch IDs are case-insensitive. Reordering equivalent rows preserves the fingerprint and returns the original report. A changed snapshot on the same ID returns 409. A transaction commits the report and its counts together. The API caps file size and row count, rejects duplicate SKUs and requires nonnegative integer counts.

The default database is SQLite. Set `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and optionally `DB_HOST` / `DB_PORT` for a MySQL database. GitHub Actions runs the test suite against SQLite and a fresh MySQL database. The Artisan command uses Laravel Console on Symfony Console. The local API sample binds to loopback and uses fixture data.
