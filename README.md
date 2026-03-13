# Dockerized PHP Learning Stack

A minimal learning project for Docker orchestration and service integration with:

- Varnish
- Nginx
- PHP 8.4 (FPM)
- MySQL
- RabbitMQ
- OpenSearch

Request flow:

`User -> Varnish -> Nginx -> PHP-FPM -> MySQL`

Side integrations:

- `PHP -> RabbitMQ` (publish event on create)
- `PHP -> OpenSearch` (index/search products)

## Project Structure

```text
.
├── app/
│   ├── db.php
│   ├── index.php
│   ├── queue.php
│   └── search.php
├── mysql/
│   └── init.sql
├── nginx/
│   └── default.conf
├── php/
│   └── Dockerfile
├── varnish/
│   └── default.vcl
├── .env
├── .env.example
├── docker-compose.yml
└── README.md
```

## Quick Start

1. Ensure Docker and Docker Compose are installed.
2. Copy environment file (already included in this repo):

```bash
cp .env.example .env
```

3. Start all services:

```bash
docker compose up -d --build
```

4. Open the app through Varnish:

- App (Varnish): `http://localhost` or `http://php-docker.test`
- Direct Nginx (bypass cache): `http://localhost:8081`
- RabbitMQ UI: `http://localhost:15672` (`guest` / `guest`)
- OpenSearch API: `http://localhost:9200`

## CRUD and Integration Endpoints

- `GET /` list products
- `GET /?action=create` create form
- `POST /?action=store` create product
- `GET /?action=edit&id={id}` edit form
- `POST /?action=update&id={id}` update product
- `POST /?action=delete&id={id}` delete product
- `GET /?action=search&q={term}` search products from OpenSearch

## Verify the Learning Goals

1. Open `http://localhost` (or `http://php-docker.test`) and confirm seeded products are listed.
2. Create a product:
   - Confirm it appears in list (MySQL).
   - Check RabbitMQ queue in management UI (`product.created`).
   - Search for it at `/?action=search&q=...` (OpenSearch).
3. Update and delete a product and confirm changes in UI.
4. Check Varnish behavior:
   - Repeat `GET /` and inspect `X-Cache` response header (`MISS` then `HIT`).
   - `POST` actions always bypass cache.
5. Restart stack and verify persistence:

```bash
docker compose down
docker compose up -d
```

## Useful Commands

```bash
# Validate compose file
docker compose config

# See health/logs
docker compose ps
docker compose logs -f varnish nginx php mysql rabbitmq opensearch

# Stop and remove containers (keep named volumes)
docker compose down

# Stop and remove containers + volumes (fresh reset)
docker compose down -v
```

## Troubleshooting

- If OpenSearch is slow to start, wait 30-60 seconds and check logs:
  `docker compose logs -f opensearch`
- If OpenSearch reports missing admin password, ensure `.env` includes `OPENSEARCH_INITIAL_ADMIN_PASSWORD` with a strong value.
- If MySQL init data is missing, remove volume and recreate:
  `docker compose down -v && docker compose up -d --build`
- If RabbitMQ publish warnings appear in UI, confirm management port and credentials in `.env`.

## Notes

- This project is intentionally simple for learning and does not include auth, CSRF, or production hardening.
- Queue/search failures are shown as warnings and do not block core CRUD behavior.
