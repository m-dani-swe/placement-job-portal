# Placement Job Portal

A job and application tracker built with Laravel, Vue 3, Inertia and Tailwind CSS.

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
git checkout develop
composer install
cp .env.example .env
php artisan key:generate
mysql -u root -e "CREATE DATABASE placement_job_portal;"
php artisan migrate
npm install
npm run build
php artisan serve
```

On Windows Command Prompt, use `copy .env.example .env` instead of `cp`.

Then open http://localhost:8000.

If your MySQL user has a password, add it to `.env` before running the migration, and add `-p` to the `mysql` command.