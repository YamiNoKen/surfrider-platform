# StageHub setup and security

## Requirements

- PHP 8.2 or newer
- Composer
- MySQL 8
- PHP extensions: pdo_mysql, fileinfo, gd, mbstring and dom

## Local setup

1. Install dependencies:

   composer install

2. Create your environment file:

   - Windows PowerShell: Copy-Item .env.example .env
   - Linux/macOS: cp .env.example .env

3. Edit \`.env\` and set \`DATABASE_URL\` for your local MySQL database. Keep machine-specific values in a local-only \`.env.local\` file.

4. Create the database and apply migrations:

   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate

5. Create the first administrator:

   php bin/console app:create-admin

6. Start the Symfony application:

   symfony server:start

## Account and role policy

- Public registration is reserved for students and requires a TEK-UP institutional email address ending in \`@tek-up.tn\`.
- Student passwords must contain at least 12 characters and are stored as password hashes.
- Administrators, academic supervisors and company representatives are provisioned by an administrator.
- The registration form never accepts a role from the visitor. A public user cannot grant themselves administrator, supervisor or company permissions.
- Login throttling limits repeated failed sign-in attempts.
- An administrator can reset an account password from Administration → User management.
- Existing student profiles are linked to User accounts by the migration. Their initial passwords are intentionally unusable; an administrator must reset each legacy account's password before that person can sign in.

## Files and privacy

- Student CVs, motivation letters, signed agreements and evaluation reports are stored under \`var/uploads/\` and are served only through ownership-checked controller routes.
- Company logos and offer catalog PDFs remain under \`public/uploads/\` and are accessible to authenticated application users.
- Do not commit \`.env\`, \`.env.local\`, database credentials or real upload files.
- Do not load development fixtures into production.

## Verification

GitHub Actions checks Composer dependencies, PHP syntax, Symfony YAML/Twig templates, MySQL migrations, Doctrine schema validation and PHPUnit on the integration and Member 3 delivery branches.
