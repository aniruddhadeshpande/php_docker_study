# Implementation Plan: Dockerized PHP Learning Stack

## Summary
Build a minimal, runnable learning project that demonstrates the full flow `User -> Varnish -> Nginx -> PHP-FPM -> MySQL`, plus async/event integrations `PHP -> RabbitMQ` and `PHP -> OpenSearch`.  
Implementation will prioritize clarity over abstraction: plain PHP files, simple HTML forms, one table (`products`), and explicit service wiring in Docker Compose.

## Implementation Changes
1. **Container orchestration (single `docker-compose.yml`)**
- Define 6 services: `varnish`, `nginx`, `php`, `mysql`, `rabbitmq`, `opensearch`.
- Use one shared app network (e.g., `backend`) for service-to-service DNS by service name.
- Add named volumes for `mysql`, `rabbitmq`, and `opensearch` data persistence.
- Add restart policy `unless-stopped` for all services.
- Add healthchecks:
  - MySQL: `mysqladmin ping`
  - RabbitMQ: `rabbitmq-diagnostics ping`
  - OpenSearch: HTTP health endpoint
  - PHP: `php-fpm -t` (or process check)
  - Nginx: `nginx -t`
  - Varnish: backend probe or process check
- Gate dependencies with health-aware `depends_on` where supported.

2. **Runtime images and config**
- PHP image: `php:8.4-fpm` with `pdo_mysql`, `curl`, and required tooling; install Composer only if needed for AMQP client.
- Nginx config: route `*.php` to `php:9000`, serve app from `/var/www/html/public` (or `/var/www/html` with direct entrypoint).
- Varnish config:
  - Backend = Nginx service
  - Cache only safe methods (`GET`, `HEAD`)
  - Pass-through for `POST/PUT/DELETE` and dynamic query conditions
  - Add debug header (e.g., cache hit/miss indicator) for learning visibility.

3. **Application behavior (plain PHP)**
- Implement basic routing via query/action parameter in one entrypoint (`list/create/edit/update/delete/search`), with small include helpers.
- MySQL CRUD for `products`:
  - List all products
  - Create new product
  - Update existing product
  - Delete product
- On successful create:
  - Publish RabbitMQ message to queue `product.created`
  - Index created record into OpenSearch index `products`
- Search endpoint:
  - Query OpenSearch by product name/description
  - Return simple HTML results (no JS framework).
- Error handling:
  - Show friendly message in UI when queue/search integrations fail
  - Do not block core DB CRUD if RabbitMQ/OpenSearch is temporarily unavailable.

4. **Database initialization**
- `mysql/init.sql` creates `products` table and inserts seed rows.
- Table contract:
  - `id` BIGINT auto-increment PK
  - `name` VARCHAR(255) not null
  - `description` TEXT null
  - `price` DECIMAL(10,2) not null
  - `created_at` TIMESTAMP default current timestamp.

5. **Developer UX and docs**
- Provide `.env.example` with all required variables and a copied `.env` template.
- README includes:
  - Start/stop commands
  - First-run init behavior
  - URLs and ports
  - Verification flow for CRUD, cache behavior, queue publish, and search
  - Troubleshooting quick checks.

## Public Interfaces and Contracts
- **HTTP endpoints (via Varnish port)**
  - `GET /` list page
  - `GET /?action=create` form
  - `POST /?action=store`
  - `GET /?action=edit&id={id}`
  - `POST /?action=update&id={id}`
  - `POST /?action=delete&id={id}`
  - `GET /?action=search&q={term}`
- **Environment variables**
  - DB: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
  - RabbitMQ: `RABBITMQ_HOST`, `RABBITMQ_PORT`, `RABBITMQ_USER`, `RABBITMQ_PASS`, `RABBITMQ_QUEUE`
  - OpenSearch: `OPENSEARCH_HOST`, `OPENSEARCH_PORT`, `OPENSEARCH_INDEX`
  - App: `APP_ENV`, `APP_DEBUG` (optional for verbosity).

## Test Plan
1. `docker compose up -d --build` brings all services healthy.
2. Open app through Varnish URL; product list renders seeded DB rows.
3. Create product:
- Row appears in list (MySQL success).
- RabbitMQ queue depth/message visible in management UI.
- Search for new product returns result from OpenSearch.
4. Update and delete flows persist correctly in DB and reflect in UI.
5. Varnish cache check:
- Repeated GET returns cache hit header/state.
- POST/DELETE bypass cache and reflect fresh state.
6. Restart containers and confirm persisted state remains for MySQL/OpenSearch/RabbitMQ.

## Assumptions and Defaults
- Single-node local dev stack only (no TLS, no clustering).
- OpenSearch security plugin disabled for simplicity in local learning setup.
- RabbitMQ integration is producer-only (no worker consumer required in v1).
- App uses minimal server-rendered HTML and no external PHP framework.
- If AMQP/OpenSearch libraries are unavailable, use lightweight HTTP/AMQP-compatible client path with clear fallback errors.
