# Admin, reporting and performance

## Access
Admin routes sit behind `auth` and the `role:admin` middleware (`EnsureUserHasRole`). Other roles get 403. Admin accounts cannot be created through registration.

## Moderation
- **Employer verification:** verify a company, or remove verification.
- **Opportunities:** a new post from an employer is `pending` and hidden from candidates until an admin approves it. A rejection can carry a note, which the employer sees. Editing the title or description sends the post back to `pending`.
- **Accounts:** candidates and employers can be deactivated. Admins cannot.
- **Activity log:** `/admin/logs`, filtered by action, 20 per page. Entries cannot be changed or deleted through the model.

## Metrics
All are counted in the database (`AnalyticsService`), not by loading models.

| Metric | Definition |
| --- | --- |
| Applications per stage | `GROUP BY status` on applications |
| Conversion rate | Applications that ever reached a stage (shortlisted, interview, hired) divided by all applications |
| Open roles by type and city | Approved, active, unexpired opportunities, `GROUP BY type` and `city`, top 10. There is no category field, so type stands in for it |
| Average time to first review | Hours from applying to the first employer move out of `submitted`. Withdrawals are excluded |

## Indexes
| Index | Columns | Why |
| --- | --- | --- |
| `opportunities_listing_index` | status, moderation_status, published_at | Both filters are equalities, then results are read in date order |
| `applications_stage_index` | status, created_at | Lets the per-stage count read the index alone |
| `histories_first_review_index` | from_status, application_id, to_status, created_at | Finds moves out of `submitted` and covers the columns the average needs |

Measured query counts and plans are in [performance-results.md](performance-results.md). On small tables MySQL may still choose a full scan.

## Caching and errors
- The report is cached for 5 minutes. Saving or deleting an application or opportunity clears it after the transaction commits.
- Only plain arrays are cached.
- If the report fails, the error is logged and the page shows a short message. Moderation keeps working.
