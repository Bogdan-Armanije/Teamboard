# Teamboard API

![Tests](https://github.com/Bogdan-Armanije/Teamboard/actions/workflows/tests.yml/badge.svg)

REST API for team task management, built with Laravel.
A React frontend is planned next.

## Features

- Token authentication (Laravel Sanctum)
- Teams with members and ownership transfer
- Projects, tasks and comments with policy-based authorization
- Task filtering, sorting and pagination
- Queued email notifications when a task is assigned
- Feature tests (Pest) running on every push

## Tech stack

Laravel 13, PHP 8.4, MySQL 8.4, Docker, Pest, GitHub Actions

## Running locally

```bash
git clone https://github.com/Bogdan-Armanije/Teamboard.git
cd Teamboard
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose up -d
docker compose exec app php artisan migrate --seed
```

- API: http://localhost:8000/api
- Emails (Mailpit): http://localhost:8025
- Test user: `test@example.com` / `password`
