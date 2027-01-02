# Placement Job Portal v1.0.0

A job and application tracker for candidates, employers and admins, built with Laravel 13, Vue 3, Inertia, Tailwind CSS and MySQL.

## Included

- Registration and sign in with candidate, employer and admin roles
- Candidate profiles with skills, education and experience
- Company profiles and opportunities with required skills
- Search and filtering for opportunities and candidates
- Applications with resume upload, status pipeline and withdrawal
- In-app and email notifications
- Admin moderation, company verification, skill list, analytics and activity log
- REST API with Sanctum tokens

## New in this release

- Notifications page with an unread count
- My applications page with withdraw
- My opportunities page for employers
- Company editing
- Skills on new opportunities
- Skill management for admins
- New home page and logo

## Checks

- PHPUnit: 101 tests, 537 assertions, all passing ([report](test-report.txt))
- Postman collection: 25 requests, 35 assertions, no failures
- Browser walkthrough of all three roles on a fresh seed: no console or server errors
- `composer audit` and `npm audit`: no known vulnerabilities

## Demo

[Annotated walkthrough](DEMO.md)

## Known limitations

- Notifications need a running queue worker.
- An opportunity cannot be edited in the web app after posting. It can be closed, reopened or changed through the API.
- Accounts cannot be reactivated from the web app.
- See [the security audit](SECURITY_AUDIT.md#4-known-gaps) for security gaps.
