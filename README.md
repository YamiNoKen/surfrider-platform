# StageHub: Internship Management Platform

StageHub is a web platform for managing internships at TEK-UP University of Digital Sciences and similar institutions. It replaces the scattered emails and paper forms used for internship agreements, applications, and evaluations, and gives the university a clear view of student placements.

## Problem

Internship paperwork (agreements, applications, evaluations) is spread across emails and paper forms. Universities have difficulty tracking which students have been placed and where.

## Main Actors

- **Student:** builds a profile, applies to offers, tracks applications, and downloads documents.
- **Company representative:** manages a company profile, publishes offers after verification, and reviews applications.
- **Academic supervisor:** generates and tracks internship agreements and submits academic evaluations.
- **Administrator:** provisions accounts, manages access, verifies companies, and views placement statistics and audit records.

## Key Features

- Company representatives manage company profiles and internship offers.
- Administrators verify partner companies before their offers can be published.
- Administrators maintain the shared skill catalog used by student profiles and internship offers.
- Students build profiles, upload CVs and photos, and apply with a motivation letter.
- Company representatives review applications and shortlist, accept, or reject candidates.
- Students track application progress and receive notifications at each status change.
- Supervisors generate and track internship agreements.
- Companies and supervisors submit evaluations.
- Administrators filter audit records and export statistics as CSV.

### File Integration

| File type | Used for |
|---|---|
| PDF | Student CVs, motivation letters, signed internship agreements, evaluation reports |
| Images | Company logos, student profile photos |

## Data Model

The model is centered on \`User\` and its role-specific subclasses. Student information is kept in a one-to-one \`StudentProfile\`; companies own internship offers; applications connect students to offers; agreements and evaluations complete the internship workflow.

| Entity | Main attributes |
|---|---|
| User | id, email, hashed password, roles, firstName, lastName |
| StudentProfile | id, studentNumber, program, promotion, cvPath, photoPath, linkedin, github, skills |
| Company | id, name, sector, city, website, logoPath, verified |
| InternshipOffer | id, title, description, startDate, endDate, durationWeeks, city, status |
| Skill | id, name (shared administrator-managed catalog) |
| Application | id, status, message, cvPath, coverLetterPath, submittedAt |
| InternshipAgreement | id, status, filePath, signedAt |
| Evaluation | id, type, score, comments, reportPath, submittedAt |
| Notification | id, message, isRead, createdAt |
| ActivityLog | id, action, entityType, entityId, createdAt |
| Administrator | User subtype |
| AcademicSupervisor | User subtype |
| CompanyRepresentative | User subtype, linked to a company |

## Team Division

### Member 1: Offers and Companies

- Company and offer management.
- Skill management and offer search/filtering.
- Company verification workflow and validated public assets.

### Member 2: Students and Applications

- Student profile and application management.
- PDF uploads, application status transitions and notifications.
- Student application tracking and private document downloads.

### Member 3: Authentication, Agreements, Evaluations and Administration

- User authentication and role-based access.
- Supervisor agreement generation and signing workflow.
- Academic and company evaluations.
- Administrator account management, company verification, statistics, CSV export and audit log.

## Technical Highlights

- Symfony and Doctrine ORM with MySQL.
- Role-based access control and ownership checks.
- Password hashing, login throttling and CSRF protection.
- Validated PDF/image uploads; private documents are served through ownership-checked routes.
- PDF agreement generation with remote resources disabled.
- Notifications for application, agreement and evaluation workflow events.
- Shared activity logging for important business actions.

## Workflow

1. **Registration:** Students register with their TEK-UP institutional email (\`@tek-up.tn\`). Public registration always creates a student account; staff roles are provisioned by an administrator.
2. **Profile completion:** Before applying, a student must enter their student number, program and promotion, and upload a CV (PDF). A profile photo is optional.
3. **Company verification:** An administrator provisions a company representative (the account can be linked to an existing company or left unassigned). The representative creates the company profile, then an administrator verifies it before offers can be published.
4. **Browsing offers:** Students search published offers from verified companies and filter by skill, city and duration.
5. **Applying:** The student submits a CV and motivation letter (PDF). A student can have only one application per offer. The initial status is \`submitted\`, and the company receives a notification.
6. **Reviewing:** The company can move an application from \`submitted\` to \`shortlisted\`, \`accepted\` or \`rejected\`. A shortlisted application can then be accepted or rejected. Each change notifies the student.
7. **Tracking:** Students follow their applications and may withdraw while the workflow permits it. A rejected application can be submitted again.
8. **Internship agreement:** After acceptance, the academic supervisor generates the agreement PDF. The student downloads it and uploads the signed document. The supervisor and company are notified when signing is complete.
9. **Evaluation:** The company and academic supervisor submit their respective evaluations. The student can view and download the resulting documents.
10. **Administration and audit:** Administrators review platform statistics, export summary reports as CSV, verify companies and filter the activity log.

The application statuses are \`submitted\`, \`shortlisted\`, \`accepted\`, \`rejected\` and \`withdrawn\`. The application workflow, database migration and interface use the same status vocabulary.
