# REST API v1

Base URL (local): `http://127.0.0.1:8000/api/v1`

## Basics

- Send `Accept: application/json`, and `Content-Type: application/json` with a body.
- Protected endpoints need `Authorization: Bearer <token>`.
- Success responses wrap the result in `data`. Lists are paginated (20 per page) and add `links` and `meta`.
- Responses are shaped by Laravel `JsonResource` classes, so password hashes and file paths are never returned.
- Limits: 6 requests a minute on register and login, 60 a minute elsewhere.

## Errors

| Status | Meaning | Body |
|---|---|---|
| 401 | Missing or invalid token | `{"message": "Unauthenticated."}` |
| 403 | Wrong role or not the owner | `{"message": "This action is unauthorized."}` |
| 404 | No such record | `{"message": "Resource not found."}` |
| 409 | Already applied | `{"message": "You have already applied for this opportunity."}` |
| 422 | Validation failed | See below |
| 429 | Too many requests | `{"message": "Too Many Attempts."}` |

```json
{
  "message": "The experience years field must be an integer.",
  "errors": {
    "experience_years": ["The experience years field must be an integer."]
  }
}
```

## Authentication

| Method and path | Access | Body | Success |
|---|---|---|---|
| POST `/auth/register` | Public | `name`, `email`, `password`, `password_confirmation`, `role` (`candidate` or `employer`) | 201 |
| POST `/auth/login` | Public | `email`, `password` | 200 |
| POST `/auth/logout` | Signed in | none | 204 |

Wrong credentials and inactive accounts return 422.

```json
{
  "data": {
    "token": "<token>",
    "user": { "id": 111, "name": "Test User", "email": "test@example.com", "role": "candidate" }
  }
}
```

## Opportunities

| Method and path | Access | Success | Errors |
|---|---|---|---|
| GET `/opportunities` | Signed in | 200 | 401, 422 |
| GET `/opportunities/{id}` | Open: anyone signed in. Draft, closed or expired: owner or admin | 200 | 401, 403, 404 |
| POST `/opportunities` | Company owner or admin | 201 | 401, 403, 422 |
| PUT `/opportunities/{id}` | Company owner or admin | 200 | 401, 403, 404, 422 |
| DELETE `/opportunities/{id}` | Company owner or admin | 204 (soft delete) | 401, 403, 404 |

List filters: `keyword`, `city`, `type`, `work_mode`, `skill_id`, and `mine=1` for your own companies' listings.

Create fields:

| Field | Rule |
|---|---|
| `company_id`, `title`, `description` | required |
| `type` | required: `full_time`, `part_time`, `internship`, `contract` |
| `work_mode` | required: `onsite`, `remote`, `hybrid` |
| `city`, `salary_min`, `salary_max` | optional, maximum not below minimum |
| `status` | optional: `draft` (default), `active`, `closed` |
| `deadline` | optional date, today or later |
| `skill_ids` | optional array |

Update accepts the same fields except `company_id`, all optional.

```json
{
  "data": {
    "id": 51,
    "title": "Updated Role",
    "slug": "postman-test-role-xvocvc",
    "description": "Synthetic listing.",
    "type": "internship",
    "work_mode": "remote",
    "city": null,
    "salary_min": null,
    "salary_max": null,
    "status": "active",
    "deadline": null,
    "published_at": "2026-12-27T07:44:00.000000Z",
    "company": { "id": 1, "name": "Example Ltd", "slug": "example-ltd", "industry": "Retail", "city": "Peshawar", "website": "https://example.com", "verification_status": "pending" },
    "skills": ["PHP", "Laravel"]
  }
}
```

## Candidate profile

Candidates only, and only their own.

| Method and path | Success | Errors |
|---|---|---|
| GET `/candidate/profile` | 200 | 401, 403, 404 (no profile yet) |
| PUT `/candidate/profile` | 200, or 201 when first created | 401, 403, 422 |
| DELETE `/candidate/profile` | 204 | 401, 403 |

Fields, all optional: `headline`, `bio`, `city`, `experience_years` (0 to 60), `visibility` (`private` or `searchable`), `skill_ids`, `educations[]` (`institution`, `degree`, `start_year`, `end_year`), `experiences[]` (`company_name`, `title`, `start_date`, `end_date`, `description`). Sending `educations` or `experiences` replaces the whole list.

```json
{
  "data": {
    "id": 1,
    "headline": "Junior developer",
    "bio": "Synthetic bio.",
    "city": "Mardan",
    "experience_years": 1,
    "visibility": "private",
    "skills": ["PHP", "Laravel"],
    "educations": [],
    "experiences": []
  }
}
```

## Applications

| Method and path | Access | Success | Errors |
|---|---|---|---|
| POST `/opportunities/{id}/apply` | Candidate, open opportunity | 201 | 401, 403, 404, 409, 422 |
| GET `/applications` | Signed in | 200 | 401 |

`apply` accepts an optional `cover_note` and an optional `resume` (PDF or DOCX, up to 5 MB, sent as `multipart/form-data`). Candidates see their own applications, employers see those for their companies (with the candidate's `id` and `name`), and admins see all.

```json
{
  "data": {
    "id": 301,
    "status": "submitted",
    "cover_note": "Synthetic cover note.",
    "applied_at": "2026-12-27T07:44:00.000000Z",
    "opportunity": { "id": 51, "title": "Updated Role", "company": { "id": 1, "name": "Example Ltd" } }
  }
}
```

The `opportunity` object is shortened here. It has the same fields as above, without `skills`.

## Other endpoints

| Method and path | Access | Success |
|---|---|---|
| GET `/skills` | Signed in | 200 |
| GET, POST `/companies` | Employer or admin (the list shows your own) | 200, 201 |
| GET, PUT, DELETE `/companies/{id}` | Owner or admin | 200, 200, 204 |

Company fields: `name` (required on create), `industry`, `city`, `website`.

## Verification with Postman

1. Run `php artisan migrate:fresh --seed`, then `php artisan serve`.
2. In Postman, import `docs/postman/collection.json` and `docs/postman/environment.json`.
3. Select the **Placement local** environment. It holds `{{base_url}}` and one token per role, filled in by the login requests. From the command line: `npx newman run docs/postman/collection.json -e docs/postman/environment.json`. Login is limited to 6 a minute, so wait a minute between repeated runs.
4. Run the whole collection in order. Each request has a JavaScript assertion.

Wait a minute between runs to stay within the login limit.

## Application status

`PATCH /applications/{id}/status` with `status`. Only the employer who owns the company may call it. Allowed steps are submitted, reviewing, shortlisted, interview, offered, hired, one at a time, or `rejected` from any open stage. Returns 200, or 401, 403, 404, 422.

## Moderation

`PATCH /admin/opportunities/{id}` with `decision` (`approved` or `rejected`) and an optional `note`. Admins only. Returns 200, or 401, 403, 404, 422.

