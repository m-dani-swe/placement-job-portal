# Technical Design: Placement Job Portal

Task PK-FS-W1-02. Stack: Laravel 13, Inertia, Vue 3, Tailwind, MySQL 8.4.

## 1. Requirements and scope

The brief refers to 12 modules without naming them, so the list below is my assumption and needs confirming.

| # | Module | User story | Scope |
|---|---|---|---|
| 1 | Authentication and roles | As a user, I can register and sign in as a candidate or employer. Admins are created by seeder. | Mandatory |
| 2 | Candidate profile | As a candidate, I can maintain my profile and CV so employers can assess me. | Mandatory |
| 3 | Company profile | As an employer, I can create and edit my company. | Mandatory |
| 4 | Opportunities | As an employer, I can create, publish and close opportunities. | Mandatory |
| 5 | Search and filtering | As a candidate, I can filter by keyword, city, type, work mode and skill. As an employer, I can search candidates who opted in. | Mandatory |
| 6 | Applications | As a candidate, I can apply once to an opportunity and see my applications. | Mandatory |
| 7 | Status pipeline | As an employer, I can move an application through stages with a note. | Mandatory |
| 8 | Skills | As a candidate or employer, I can tag skills. As an admin, I can manage the list. | Mandatory |
| 9 | Notifications | As a candidate, I am told when my application status changes. | Mandatory (in-app), Stretch (email) |
| 10 | Admin moderation | As an admin, I can verify companies and remove unsuitable posts. | Mandatory |
| 11 | Dashboards and reports | As an employer or admin, I can see application counts by stage. | Stretch |
| 12 | Activity log | As an admin, I can see who changed what. | Stretch |

## 2. Database design

```mermaid
erDiagram
    users ||--o| candidate_profiles : has
    users ||--o{ companies : owns
    companies ||--o{ opportunities : posts
    opportunities ||--o{ applications : receives
    users ||--o{ applications : submits
    applications ||--o{ application_status_histories : records
    opportunities ||--o{ opportunity_skill : requires
    skills ||--o{ opportunity_skill : tags
    users ||--o{ candidate_skill : has
    skills ||--o{ candidate_skill : tags
    users ||--o{ notifications : receives
    users ||--o{ activity_logs : performs
```

Every table has an `id` primary key and timestamps unless noted.

| Table | Columns | Keys and constraints |
|---|---|---|
| users | name, email, password, role, status (active, suspended, deactivated) | UNIQUE(email) |
| candidate_profiles | user_id, headline, bio, city, experience_years, resume_path, visibility (private by default, searchable) | FK user_id, UNIQUE(user_id) |
| companies | owner_id, name, slug, industry, city, website, verification_status | FK owner_id to users, UNIQUE(slug) |
| opportunities | company_id, posted_by, title, slug, description, type, work_mode, city, salary_min, salary_max, status, deadline, published_at | FKs company_id, posted_by to users; UNIQUE(slug) |
| educations, experiences | candidate_profile_id and history fields | FK, cascade |
| skills | name | UNIQUE(name) |
| opportunity_skill | opportunity_id, skill_id (no id) | PK(opportunity_id, skill_id), both FKs |
| candidate_skill | candidate_id, skill_id (no id) | PK(candidate_id, skill_id), both FKs |
| applications | opportunity_id, candidate_id, status, cover_note, resume_path | FKs, **UNIQUE(opportunity_id, candidate_id)** |
| application_status_histories | application_id, from_status, to_status, changed_by, note, created_at | FKs, insert only |
| notifications | uuid id, type, notifiable_type, notifiable_id, data, read_at | Laravel's standard table, polymorphic (no FK) |
| activity_logs | user_id, action, subject_type, subject_id, properties, created_at | FK user_id |

### Delete rules

| Foreign key | On delete |
|---|---|
| candidate_profiles.user_id, candidate_skill (both), opportunity_skill (both) | cascade |
| companies.owner_id, opportunities.company_id, opportunities.posted_by | restrict |
| applications.opportunity_id, applications.candidate_id | restrict |
| application_status_histories.application_id, changed_by | restrict |
| activity_logs.user_id | set null (column is nullable) |

Companies and opportunities are soft deleted, and users are suspended rather than removed, so application history is kept.

`candidate_id` always refers to `users.id`. Listings are called `opportunities` because Laravel already uses `jobs` for its queue.

### Indexes

| Index | Query it supports |
|---|---|
| opportunities(status, published_at) | Latest open opportunities |
| opportunities(status, city, type, published_at) | Filtering by city and type |
| opportunities(status, work_mode, published_at) | Filtering by work mode |
| opportunities(company_id, status) | An employer's listings |
| FULLTEXT opportunities(title, description) | Keyword search |
| opportunity_skill(skill_id, opportunity_id) | Opportunities by skill |
| candidate_skill(skill_id, candidate_id) | Candidate search by skill |
| candidate_profiles(visibility, city, experience_years) | Search of opted-in candidates |
| applications(opportunity_id, status, created_at) | Employer pipeline view |
| applications(candidate_id, created_at) | A candidate's applications |
| application_status_histories(application_id, created_at) | Status timeline |

Index choices will be checked with `EXPLAIN` once seed data exists.

### Normalisation

Columns depend on their table's key, and many-to-many relationships use pivot tables. `applications.status` is a deliberate exception, since it repeats the latest history row to keep pipeline queries simple. Both are written in one database transaction.

## 3. Architecture

```mermaid
flowchart LR
    V[Vue 3 pages] --> W[Inertia web routes]
    A[API clients] --> R["/api/v1 routes (Sanctum)"]
    W --> C[Controllers and Form Requests]
    R --> C
    C --> P[Policies]
    P --> S[Services]
    S --> M[(MySQL)]
    S --> Q[Queued jobs] --> N[Email and notifications]
```

1. A Vue page sends a request to an Inertia web route. API clients use `/api/v1`.
2. A Form Request validates the input, and the controller checks a Policy.
3. A Service class holds the business rule, such as changing an application's status.
4. Slow work is queued after the transaction commits.
5. The controller returns an Inertia page or a JSON resource.

### Status transitions

Statuses live in one PHP backed enum, `ApplicationStatus`, which the Service and validation both use.

`submitted → reviewing → shortlisted → interview → offered → hired`

An application can be `rejected` or `withdrawn` from any stage before `hired`. A Service rejects any other move.

### Services and API protection

`OpportunityService`, `ApplicationWorkflowService` (transitions, history and queued notification), `CandidateSearchService` and `AnalyticsService` hold the business rules. API routes use Sanctum, rate limiting (`throttle:api`) and JSON resources. Role middleware guards route groups, and Policies check ownership.

### Permissions

| Action | Candidate | Employer | Admin |
|---|---|---|---|
| Browse open opportunities | Yes | Yes | Yes |
| Edit candidate profile | Own | No | No |
| View candidate profile | Own | Own applicants and opted-in candidates | All |
| Search candidates | No | Opted-in only | All |
| Create or edit company | No | Own | All |
| Create or edit opportunity | No | Own company | All |
| Apply | Yes | No | No |
| Withdraw application | Own | No | No |
| View applications | Own | Own company | All |
| Change application status | No | Own company | No |
| Verify company, manage skills | No | No | Yes |
| Suspend users, moderate posts | No | No | Yes |
| View platform analytics | No | No | Yes |
| View activity log | No | No | Yes |

Permissions are enforced on the server with Policies. Hiding buttons in Vue is only for usability.

### Duplicate applications

The unique constraint stops two simultaneous requests from both succeeding. The application catches `UniqueConstraintViolationException` and shows a clear message. A withdrawn application keeps its row, so reapplying is not allowed in this version.

## 4. Six-week plan (proposed)

| Week | Deliverables |
|---|---|
| 1 | Environment, repository, this design |
| 2 | Migrations, models, factories, seeders, SQL reporting queries |
| 3 | Roles, policies, company and candidate profiles |
| 4 | Opportunities, search and filtering, applications |
| 5 | Status pipeline, notifications, admin moderation |
| 6 | Dashboards, tests, fixes, documentation |

### Risks

| Risk | Mitigation |
|---|---|
| Scope is too large for six weeks | Finish Mandatory items before Stretch |
| A user sees another company's data | Policy tests for every role |
| Slow search as data grows | Indexes, pagination, eager loading, `EXPLAIN` |
| Email failure delays requests | Queue with retries and backoff |
| Breeze no longer gets new features | Keep custom logic separate from its scaffolding |
| CV files are exposed | Private storage and authorised downloads |

### Synthetic data

Seeders will create about 1 admin, 10 employers with companies, 100 candidates, 50 opportunities, 30 skills and 300 applications. All names are generated and emails use `example.com`. No real personal data is used.
