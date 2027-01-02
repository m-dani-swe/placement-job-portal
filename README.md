# Placement Job Portal

A job and application tracker built with Laravel, Vue 3, Inertia and Tailwind CSS.

## What it does

| Role | Can |
|---|---|
| Candidate | Keep a profile with skills, education and experience; search and apply with a resume; follow, withdraw and get notified about applications |
| Employer | Manage a company, post opportunities with skills, review applicants and move them through stages, search candidates who opted in |
| Admin | Approve posts, verify companies, manage skills, deactivate accounts, view analytics and the activity log |

See the [demo walkthrough](docs/DEMO.md) for screenshots of each flow.

## Requirements

- PHP 8.3+
- Composer 2
- Node.js 22+
- MySQL 8

Built with PHP 8.3.38, Laravel 13.49.0, Node 24.15.0 and MySQL 8.4.3.

## Setup

```bash
git clone https://github.com/m-dani-swe/placement-job-portal.git
cd placement-job-portal
composer install
cp .env.example .env
php artisan key:generate
mysql -u root -e "CREATE DATABASE placement_job_portal;"
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

On Windows Command Prompt, use `copy .env.example .env` instead of `cp`.

Then open http://localhost:8000.

## Sample accounts

The seeder creates synthetic data only. All accounts use the password `password`.

| Role | Email |
|---|---|
| Candidate | test@example.com |
| Employer | employer@example.com |
| Admin | admin@example.com |

To reset the database: `php artisan migrate:fresh --seed`

Notifications are queued, so run `php artisan queue:work` in a second terminal while you try the app. Without it, no notifications appear.

## API

Endpoints are under `/api/v1`. Register or log in to get a token, then send it as `Authorization: Bearer <token>`.
See [docs/API.md](docs/API.md) for every endpoint and `docs/postman/` for the Postman collection.

## Tests

```bash
npm run build
php artisan test
```

If your MySQL user has a password, add it to `.env` before running the migration, and add `-p` to the `mysql` command.

## Notifications and uploads

- Status notifications appear in the app and are emailed. Both are queued, so run `php artisan queue:work`. With `MAIL_MAILER=log` they are written to `storage/logs/laravel.log`.
- Resumes may be up to 5 MB, so set `upload_max_filesize=5M` (or higher) and `post_max_size=8M` in `php.ini`.

## Deployment

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for the production checklist, backups, monitoring and rollback.

## Documentation

| Document | Contents |
|---|---|
| [docs/DATABASE.md](docs/DATABASE.md) | Tables, relationships and indexes |
| [docs/API.md](docs/API.md) | REST API and Postman collection |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Production setup, backups and rollback |
| [docs/SECURITY_AUDIT.md](docs/SECURITY_AUDIT.md) | Security checks, fixes and known gaps |
| [docs/DEMO.md](docs/DEMO.md) | Walkthrough with screenshots |

## Admin and performance

See [docs/ADMIN.md](docs/ADMIN.md). Run `php artisan profile:queries` on local MySQL to regenerate the profiling results.
