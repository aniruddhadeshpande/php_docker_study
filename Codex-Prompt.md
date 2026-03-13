You are a senior DevOps and PHP engineer.

Your task is to create a **dummy learning project** that helps study **PHP, MySQL, and Docker infrastructure** similar to a simplified Magento-like stack.

The goal is **learning Docker orchestration and service integration**, not building a complex application.

### Project Requirements

Create a minimal **PHP web application** using:

* PHP 8.4 (FPM)
* MySQL
* Nginx

The application should demonstrate:

* MySQL database connection
* CRUD operations (Create, Read, Update, Delete)
* Basic routing using PHP
* Simple HTML interface (no frameworks required)

### Docker Infrastructure

Create a **Dockerized environment** using `docker-compose`.

The stack should include the following services:

1. **Nginx**

   * Acts as web server
   * Routes requests to PHP-FPM

2. **PHP 8.4 FPM**

   * Runs the PHP application
   * Includes required PHP extensions for MySQL

3. **MySQL**

   * Stores application data
   * Initialize with a sample table and dummy data

4. **Varnish**

   * Placed in front of Nginx
   * Used as HTTP caching layer

5. **OpenSearch**

   * Used to simulate product search capability
   * Include example indexing of data

6. **RabbitMQ**

   * Used for background jobs
   * Example: queue a task when a new record is created

### Architecture

The request flow should look like:

User → Varnish → Nginx → PHP-FPM → MySQL

Additional services:

* PHP → RabbitMQ (send async job)
* PHP → OpenSearch (index/search data)

### Deliverables

Generate the following:

1. **Project folder structure**
2. **Dockerfiles (if needed)**
3. **docker-compose.yml**
4. **Nginx configuration**
5. **Varnish configuration**
6. **Sample PHP application**
7. **MySQL initialization script**
8. **Example RabbitMQ producer**
9. **Example OpenSearch indexing/search script**
10. `.env` file for configuration
11. Instructions to run the project

### Expected Folder Structure

/project-root
├── docker-compose.yml
├── .env
├── nginx/
│   └── default.conf
├── varnish/
│   └── default.vcl
├── php/
│   └── Dockerfile
├── app/
│   ├── index.php
│   ├── db.php
│   ├── create.php
│   ├── queue.php
│   └── search.php
├── mysql/
│   └── init.sql

### Development Constraints

* Use **Docker networks** for service communication
* Use **Docker volumes** for persistent data
* Use **environment variables** for credentials
* Add **healthchecks** for services
* Use **restart policies**

### Learning Objective

The project should help understand:

* LEMP containerization
* Reverse proxy architecture
* Cache layer (Varnish)
* Search engine integration
* Message queue integration
* Docker networking and volumes

Ensure the code is **simple, readable, and well commented**, since this project is intended for learning DevOps and container orchestration.
