# StageHub: Internship Management Platform

StageHub is a web platform for managing internships at TEK-UP University of Digital Sciences and similar institutions. It replaces the scattered emails and paper forms used for internship agreements, applications, and evaluations, and it gives universities a clear view of which students are placed.

## Problem

Internship paperwork (agreements, applications, evaluations) is spread across emails and paper forms. Universities have difficulty tracking which students have been placed and where.

## Main Actors

- **Student** (TEK-UP): builds a profile, applies to offers, tracks applications, and downloads documents.
- **Company representative**: has an agreement with TEK-UP, publishes offers, and reviews applications.
- **Academic supervisor**: generates and tracks internship agreements and submits academic evaluations.
- **Administrator**: manages users, roles, skills, and views placement statistics.

## Key Features

- Companies publish internship offers with required skills.
- Students build profiles, upload CVs and photos, and apply with a motivation letter.
- Supervisors generate and track internship agreements.
- Companies and supervisors submit evaluations.
- Notifications track status changes at every step.
- Administrators view placement statistics.

### File Integration

| File type | Used for |
|---|---|
| PDF | Student CVs, motivation letters, signed internship agreements, evaluation reports (downloadable) |
| Images | Company logos, student profile photos |

## Data Model

The platform is built around 10 entities with varied relationship types and an inheritance-friendly `User` model.

| Entity | Attributes |
|---|---|
| User | id, email, password (hashed), roles, firstName, lastName |
| StudentProfile | id, studentNumber, program, promotion, cvPath, photoPath |
| Company | id, name, sector, city, website, logoPath, verified (bool) |
| InternshipOffer | id, title, description, startDate, endDate, durationWeeks, city, status (draft, published, closed) |
| Skill | id, name |
| Application | id, status (submitted, shortlisted, accepted, rejected, withdrawn), motivationLetter, letterPath, submittedAt |
| InternshipAgreement | id, status (draft, pending, signed), filePath, signedAt |
| Evaluation | id, type (company or academic), score, comments, reportPath, submittedAt |
| Notification | id, message, isRead, createdAt |
| ActivityLog | id, action, entityType, entityId, createdAt |

## Team Division

### Member 1: Offers and Companies

**Entities:** Company, InternshipOffer, Skill

**Scope:**
- Full CRUD for companies and offers. Skills are managed by administrators.
- Frontend: company dashboard, offer creation and edit forms, public offer catalog with search and filters (skill, city, duration), offer detail page with logo.
- Backend: logo upload with validation, offer search and filtering with Doctrine QueryBuilder, pagination, company verification workflow.

### Member 2: Students and Applications

**Entities:** StudentProfile, Application, Notification

**Scope:**
- Students manage their profile and applications. Notifications are created and read.
- Frontend: student profile with CV upload, application form, "My applications" page with status tracking, notification center.
- Backend: PDF upload validation, application status transitions, notification dispatch on status change, downloadable CV and motivation letter.

### Member 3: Authentication, Agreements, and Administration

**Entities:** User, InternshipAgreement, Evaluation, ActivityLog

**Scope:**
- Administrators manage users and roles. Supervisors manage agreements. Evaluations are created and edited by their authors.
- Frontend: login and registration, role-based dashboards, agreement generation and signing page, evaluation forms, admin statistics dashboard, activity log viewer.
- Backend: security configuration (firewall, roles, voters), PDF agreement generation and download, admin statistics queries, audit logging via event subscribers.

## Technical Highlights

- Security with roles and voters for application ownership
- Forms and file uploads with validation
- PDF generation for internship agreements
- Notifications on status changes
- Search and filtering
- Admin statistics and audit logs

## Workflow

1. **Getting access:** The student registers with a TEK-UP institutional email (`@tek-up.tn`). Registration is the only entry point. After login, the student sees a dashboard with offers, applications, and notifications.
2. **Completing the profile:** Before applying, the student enters their program, promotion, and student number, then uploads a CV (PDF) and optionally a profile photo. An incomplete profile blocks applications, so companies always receive usable information.
3. **Browsing offers:** The student searches the catalog of published offers from verified partner companies. They can filter by skill, city, or duration. Each offer shows the company, required skills, and dates.
4. **Applying:** The student submits an application with a motivation letter (PDF). The system checks the file type and size, then saves the application as `submitted`. A second application to the same offer is rejected. The company receives a notification.
5. **Tracking:** The student follows the application on the "My applications" page and can withdraw while it is still open. Each status change triggers a notification:
   - *Shortlisted:* the company wants to know more.
   - *Rejected:* the application ends, and the student can apply elsewhere.
   - *Accepted:* the internship moves to the agreement stage.
6. **Internship agreement:** After acceptance, the academic supervisor generates the agreement PDF from the application data. The student is notified, downloads the document, and uploads the signed version. Once complete, the supervisor and company are notified and the status becomes `signed`.
7. **The internship:** The student completes the internship. The platform does not manage daily work, but the signed agreement records a fixed period and status.
8. **Evaluation:** The company submits its evaluation (score and comments), and the supervisor submits an academic evaluation. Once submitted, the student can view and download both from their profile but cannot edit them.
9. **Closing:** The application is marked as completed. The activity log records every step for administrator statistics and audits.

Each step notifies the next person who needs to act, so no one has to check for updates manually. This replaces the email chains and paper forms the platform is meant to remove.
