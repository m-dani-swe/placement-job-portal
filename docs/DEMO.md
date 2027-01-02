# Demo walkthrough

One opportunity followed from posting to shortlisting, across all three roles. All data is synthetic and was produced by `php artisan migrate:fresh --seed`. Sample logins are in the [README](../README.md#sample-accounts).

## Start

### 1. Home page with log in and register.

![Step 1](demo/01-home.png)

## Employer

### 2. **Dashboard:** job counts, applicants and stages.

![Step 2](demo/02-employer-dashboard.png)

### 3. **Company:** edit the company profile. Verification status is shown.

![Step 3](demo/03-employer-company.png)

### 4. **Post an opportunity** with required skills.

![Step 4](demo/04-employer-post-job.png)

### 5. **My opportunities:** the new post waits for admin approval.

![Step 5](demo/05-employer-my-opportunities.png)

## Admin

### 6. **Dashboard:** analytics, posts awaiting approval, companies and accounts.

![Step 6](demo/06-admin-dashboard.png)

### 7. The post is approved and a company verified.

![Step 7](demo/07-admin-after-approval.png)

### 8. **Skills:** add or remove entries in the shared list.

![Step 8](demo/08-admin-skills.png)

### 9. **Activity log:** who did what.

![Step 9](demo/09-admin-activity-log.png)

## Candidate

### 10. **Dashboard:** profile completeness, application counts and recent updates.

![Step 10](demo/10-candidate-dashboard.png)

### 11. **Profile:** details, skills and visibility.

![Step 11](demo/11-candidate-profile.png)

### 12. **Search** finds the newly approved post.

![Step 12](demo/12-candidate-search.png)

### 13. The opportunity page.

![Step 13](demo/13-candidate-job.png)

### 14. **Apply** with a cover letter and resume.

![Step 14](demo/14-candidate-apply.png)

### 15. Applying twice is not possible.

![Step 15](demo/15-candidate-applied.png)

## Employer reviews

### 16. The application arrives with its resume.

![Step 16](demo/16-employer-applicants.png)

### 17. Moved to reviewing, then shortlisted.

![Step 17](demo/17-employer-shortlisted.png)

### 18. **Find candidates** who chose to be searchable.

![Step 18](demo/18-employer-find-candidates.png)

## Candidate follows up

### 19. **Notifications** for each status change.

![Step 19](demo/19-candidate-notifications.png)

### 20. **My applications**, with withdraw.

![Step 20](demo/20-candidate-applications.png)

### 21. The timeline shows the changes, including a withdrawal.

![Step 21](demo/21-candidate-dashboard-after.png)
