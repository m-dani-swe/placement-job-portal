# Security audit and code review log

Reviewed: `develop` at `a03fd45`, then the fixes on `security/w6-audit-fixes`. Line numbers refer to the code after the fixes.

Method: reading the routes and code, temporary probe tests to reproduce suspected problems, and the automated suite (94 tests passing).

## 1. OWASP checks

| Risk | What was checked | Result |
| --- | --- | --- |
| Broken access control (IDOR) | Role middleware: `routes/web.php:35,41,54`, `routes/api.php:23,29,31,34`. Ownership: `ResumeController.php:15`, `ApplicantController.php:16`, `OpportunityStatusController.php:15`, `UpdateApplicationStatusRequest.php:13`, `UpdateOpportunityRequest.php:13`, `UpdateCompanyRequest.php:11`, `Api/V1/OpportunityController.php:48,70`, `Api/V1/CompanyController.php:25,42`. Lists are scoped: `Api/V1/ApplicationController.php:29,32` | Pass. Covered by `SecurityContractTest` and `BackendCoreTest` |
| SQL injection | Every raw `where` binds its value: `OpportunityController.php:37-38`, `CandidateSearchService.php:34-36`, `DashboardService.php:117`. The only interpolated column, `AnalyticsService.php:73`, receives the fixed strings `type` or `city`; the expression at line 90 is built from constants | Pass |
| XSS | No `v-html` or `innerHTML` in `resources`, and no `{!! !!}` in Blade views. Company links must be http or https: `StoreCompanyRequest.php:21`, `UpdateCompanyRequest.php:20`, and again at `Opportunities/Show.vue:38` | Pass. No Content-Security-Policy yet |
| CSRF | Web routes use Laravel's default protection. A POST to `/login` without a token returned 419, including a cross-site one. The API uses bearer tokens, not cookies | Pass |
| Mass assignment | `User.php:25` leaves out role and status. `Application.php:16` allows only the cover note. `Opportunity.php:19` leaves out company, poster and moderation status. No `$request->all()` or `$guarded` in `app` | Pass |
| Sensitive data exposure | Password and remember token hidden (`User.php:18`). Shared props are limited (`HandleInertiaRequests.php:35`). Candidate search sends no email. The API returns only candidate id and name (`ApplicationResource.php:19`) | Fixed: tokens never expired. `.env.example` has `APP_DEBUG=true` for local work and must be `false` in production |
| File upload safety | PDF or DOCX, 5 MB (`ApplyRequest.php:19`), UUID name (`ApplicationService.php:23`), private disk with public serving off (`config/filesystems.php:36`). Script, HTML and disguised files are rejected in `SecurityContractTest` | Pass. No malware scanning |
| Rate limiting | Web login 5 attempts (`LoginRequest.php:69`). API login and register 6 a minute, other API calls 60 (`AppServiceProvider.php:31-32`) | Fixed: web registration and password reset had none (`routes/auth.php:19,30,37`) |
| Security headers | `AddSecurityHeaders.php:16-18`, registered at `bootstrap/app.php:23` | Fixed: none were sent |

Dependencies: `npm audit` reported 0 vulnerabilities. The `composer audit` result is recorded in the pull request.

## 2. Defects fixed

### 2.1 A deactivated employer's jobs stayed open
- **Reproduce:** deactivate an employer, then look for their active jobs. The job was still open to applications.
- **Root cause:** `UserService::deactivate` changed the account but not its opportunities.
- **Fix:** active jobs are closed in the same transaction and logged. Closing keeps application history. They do not reopen automatically.
- **Commit:** `a5645fe`
- **Test:** `tests/Feature/Regression/DeactivatedEmployerTest.php`

### 2.2 API tokens never expired
- **Reproduce:** create a token, move the clock 400 days, call `/api/v1/applications`. The response was 200.
- **Root cause:** Sanctum's default `expiration` is `null`.
- **Fix:** tokens expire 7 days after creation (`SANCTUM_EXPIRATION`, in minutes).
- **Commit:** `3410874`
- **Test:** `tests/Feature/Regression/TokenExpiryTest.php`

### 2.3 Web registration and password reset were not rate limited
- **Reproduce:** 12 registrations in a row from one address all succeeded.
- **Root cause:** the API had limits, but the Breeze web routes had none.
- **Fix:** the `auth` limiter (6 a minute per IP) on register, forgot-password and reset-password.
- **Commit:** `b29c544`
- **Test:** `tests/Feature/Regression/AuthRateLimitTest.php`

### 2.4 No security headers
- **Reproduce:** request `/login`. `X-Frame-Options` and `X-Content-Type-Options` were absent.
- **Root cause:** Laravel does not add them by default.
- **Fix:** middleware on every response, including resume downloads.
- **Commit:** `5c1281a`
- **Test:** `tests/Feature/Regression/SecurityHeadersTest.php`

### 2.5 Expired jobs counted as published
- **Reproduce:** give an active job a past deadline. The employer dashboard still counted it as published.
- **Root cause:** the dashboard counted by status only, while candidates also filter by deadline.
- **Fix:** both use the same `active()` rule, and expired jobs have their own figure.
- **Commit:** `231fb31`
- **Test:** `tests/Feature/Regression/ExpiredJobCountTest.php`

### 2.6 Page links pointed to the API (fixed earlier)
- **Reproduce:** click Opportunities in the sidebar. An API error appeared instead of the page.
- **Root cause:** API and web routes had the same names. Earlier tests used direct URLs, so they did not catch it.
- **Fix:** API route names are prefixed with `api.`.
- **Commit:** `287690b`
- **Test:** `test_page_links_point_to_pages_not_the_api` in `ApplyFlowTest.php`

## 3. Review points and responses

These came from comparing the work with the mentor benchmark solutions.

| Point | Response |
| --- | --- |
| Resume download should send `nosniff` | Done in `5c1281a` |
| Benchmark names every download `.pdf` | Not adopted. DOCX is allowed, so the real extension is kept |
| Test another employer on the API status endpoint | Open. The web route is tested (`SearchQueuesSecurityTest`), the API route is not for this case |
| Show application status as a badge | Open. Readability only |

## 4. Known gaps

- Forgot-password replies differently for unknown addresses, and registration says when an email is taken. Both let someone check whether an account exists.
- Changing a password does not revoke existing API tokens.
- Resume downloads are not logged.
- Applying just as a job closes shows a plain 403 page.
- No Content-Security-Policy or malware scanning.
- Production also needs HTTPS, secure cookies and `APP_DEBUG=false`.
