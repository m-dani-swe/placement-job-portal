# Database

MySQL 8. The migrations in `database/migrations` are the source of truth; this page summarises them.

```mermaid
erDiagram
    users ||--o| candidate_profiles : has
    candidate_profiles ||--o{ educations : lists
    candidate_profiles ||--o{ experiences : lists
    users ||--o{ companies : owns
    companies ||--o{ opportunities : posts
    users ||--o{ opportunities : posted_by
    opportunities ||--o{ applications : receives
    users ||--o{ applications : submits
    applications ||--o{ application_status_histories : records
    users ||--o{ application_status_histories : changed_by
    opportunities ||--o{ opportunity_skill : requires
    skills ||--o{ opportunity_skill : tags
    users ||--o{ candidate_skill : has
    skills ||--o{ candidate_skill : tags
    users ||--o{ audit_logs : acts
    users ||--o{ notifications : receives
```

## Tables

Every table has `id`, `created_at` and `updated_at` unless noted.

| Table | Main columns | Keys and rules |
|---|---|---|
| `users` | name, email, password, role (candidate, employer, admin), status (active, suspended, deactivated) | unique email |
| `candidate_profiles` | user_id, headline, bio, city, experience_years, resume_path (not used; resumes are stored per application), visibility (private, searchable) | unique user_id, cascade |
| `educations` | candidate_profile_id, institution, degree, start_year, end_year | cascade |
| `experiences` | candidate_profile_id, company_name, title, start_date, end_date, description | cascade |
| `companies` | owner_id, name, slug, industry, city, website, verification_status (pending, verified, rejected), deleted_at | unique slug, restrict |
| `opportunities` | company_id, posted_by, title, slug, description, type, work_mode, city, salary_min, salary_max, status (draft, active, closed), moderation_status (pending, approved, rejected), moderation_note, deadline, published_at, deleted_at | unique slug, restrict |
| `skills` | name | unique name |
| `opportunity_skill` | opportunity_id, skill_id (no id or timestamps) | composite primary key, cascade |
| `candidate_skill` | candidate_id (a user), skill_id (no id or timestamps) | composite primary key, cascade |
| `applications` | opportunity_id, candidate_id, status, cover_note, resume_path | **unique (opportunity_id, candidate_id)**, restrict |
| `application_status_histories` | application_id, changed_by, from_status, to_status, note (not used yet), created_at | insert only, restrict |
| `audit_logs` | actor_id (empty for system actions), action, subject_type, subject_id, properties, created_at | no foreign key on the subject |
| `notifications` | uuid id, type, notifiable_type, notifiable_id, data, read_at | Laravel's polymorphic table |

Laravel and Sanctum also create `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` and `personal_access_tokens`.

## Indexes

| Index | Used for |
|---|---|
| users(role) | Accounts by role |
| candidate_profiles(visibility, city, experience_years) | Candidate search |
| opportunities(status, moderation_status, published_at) | Public listing |
| opportunities(status, published_at) | Latest posts |
| opportunities(status, city, type, published_at) | City and type filters |
| opportunities(status, work_mode, published_at) | Work mode filter |
| opportunities(company_id, status) | An employer's posts |
| FULLTEXT opportunities(title, description) | Present, but keyword search currently uses `LIKE` on title and company name |
| opportunity_skill(skill_id, opportunity_id) | Posts by skill |
| candidate_skill(skill_id, candidate_id) | Candidates by skill |
| applications(opportunity_id, status, created_at) | Applicant list |
| applications(candidate_id, created_at) | A candidate's applications |
| applications(status, created_at) | Analytics by stage |
| application_status_histories(application_id, created_at) | Timeline |
| application_status_histories(from_status, application_id, to_status, created_at) | Time to first review |
| audit_logs(subject_type, subject_id), audit_logs(action, created_at) | Activity log |

Measured results are in [performance-results.md](performance-results.md).

## Rules worth knowing

- Application status moves `submitted → reviewing → shortlisted → interview → offered → hired`, one step at a time. It can become `rejected` or `withdrawn` from any stage before `hired`.
- `applications.status` repeats the latest history row to keep lists simple. Both are written in one transaction.
- Companies and opportunities are soft deleted, and accounts are deactivated, so application history is kept.
- The seeder refuses to run when `APP_ENV=production`.

[ARCHITECTURE.md](ARCHITECTURE.md) is the original week 1 design. Where they differ, this page is current.
