# Project Prompt Analysis

## 1. Goal and Intent
The prompt defines a **learning-first** Dockerized PHP stack (Magento-like in topology, not complexity). The focus is on understanding service orchestration and integration across web, app, data, cache, search, and queue layers.

Primary intent:
- Learn containerized LEMP-style architecture plus supporting infra.
- Demonstrate end-to-end request flow and cross-service communication.
- Keep code intentionally simple and readable.

## 2. Required Stack (Explicit)
Core runtime services:
- `nginx` as web server / reverse proxy to PHP-FPM
- `php-fpm` (PHP 8.4) for application execution
- `mysql` for persistence

Supporting infra services:
- `varnish` in front of Nginx for HTTP caching
- `opensearch` for indexing/search simulation
- `rabbitmq` for async message flow

## 3. Functional Scope
The application must include:
- MySQL connection
- CRUD operations
- Basic PHP routing
- Simple HTML interface (no framework)

Integration demonstrations required:
- On create action, enqueue a RabbitMQ message
- Index/search with OpenSearch

## 4. Architecture Validation
Expected path:
`User -> Varnish -> Nginx -> PHP-FPM -> MySQL`

Additional side flows:
- `PHP -> RabbitMQ`
- `PHP -> OpenSearch`

This is a valid learning architecture and mirrors common commerce-stack patterns:
- Cache edge (Varnish)
- Web gateway (Nginx)
- App runtime (PHP-FPM)
- Persistent store (MySQL)
- Async processing (RabbitMQ)
- Search engine (OpenSearch)

## 5. Deliverables Mapping
Prompt requests 11 outputs. Suggested mapping:
1. Folder structure: root-level tree in README
2. Dockerfiles: primarily for PHP (optional customizations for others)
3. `docker-compose.yml`: all services, networks, volumes, healthchecks, restart policies
4. Nginx config: `nginx/default.conf`
5. Varnish config: `varnish/default.vcl`
6. PHP app: files in `app/` (`index.php`, `db.php`, CRUD handlers)
7. MySQL init: `mysql/init.sql`
8. RabbitMQ producer: `app/queue.php` (or helper module)
9. OpenSearch integration: `app/search.php` + indexing logic
10. `.env`: credentials and service settings
11. Runbook: `README.md` startup + verification steps

## 6. Infrastructure Constraints to Enforce
Mandatory Docker practices:
- Internal Docker network for inter-service DNS (`service_name:port`)
- Named volumes for stateful services (`mysql`, `opensearch`, `rabbitmq`)
- Environment variables for secrets/config (via `.env` and compose interpolation)
- Healthchecks (especially mysql, opensearch, rabbitmq, php-fpm, nginx)
- Restart policies (`unless-stopped` or `always`)

## 7. Implementation Considerations
### PHP 8.4 compatibility
- Confirm base image availability (`php:8.4-fpm` expected in modern registries).
- Install MySQL extension (`pdo_mysql` at minimum).

### Service startup ordering
- `depends_on` should be combined with healthchecks where possible.
- App should gracefully handle transient dependency unavailability.

### Varnish behavior
- Bypass cache for non-idempotent methods (`POST`, `PUT`, `DELETE`).
- Avoid caching authenticated/admin-like requests if later added.

### OpenSearch footprint
- Single-node dev config with memory limits to keep local usage reasonable.
- Ensure index creation is idempotent.

### RabbitMQ integration
- Queue declaration should be idempotent.
- Producer errors should fail gracefully without breaking core CRUD flow.

## 8. Suggested Minimal Data Model
Use a simple `products` table for all demonstrations:
- `id` (PK)
- `name`
- `description`
- `price`
- `created_at`

This supports CRUD UI + queue event + search indexing.

## 9. Verification Checklist
Functional checks:
- CRUD works through browser via Varnish endpoint.
- Create operation inserts DB row, sends queue message, indexes in OpenSearch.
- Search endpoint returns indexed records.

Infra checks:
- All containers healthy
- Data persists across container restarts
- Varnish caches GET responses
- Logs are readable for each service

## 10. Risks and Mitigations
- **Resource pressure** (OpenSearch heavy): set JVM heap conservatively.
- **Version drift** (PHP/MySQL clients): pin image tags.
- **Connection race conditions**: retry logic and health-gated startup.
- **Over-complexity for learning**: keep domain model small and endpoints minimal.

## 11. Recommended Execution Plan
1. Bootstrap folder structure and `.env`.
2. Build `docker-compose.yml` with networks/volumes/healthchecks/restart policies.
3. Add Nginx + Varnish configs and validate routing chain.
4. Implement PHP CRUD against MySQL.
5. Add RabbitMQ producer on create action.
6. Add OpenSearch index + search endpoints.
7. Add MySQL seed script.
8. Write README run instructions and validation commands.

## 12. Success Criteria
The project is successful when a learner can:
- Start the full stack with one compose command.
- Observe and understand request routing across Varnish/Nginx/PHP.
- Perform CRUD while seeing DB, queue, and search integration points.
- Modify configuration safely using `.env`, volumes, and networks.
