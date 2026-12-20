# StageHub setup

## Requirements

- PHP 8.2 or newer with `pdo_mysql`, `fileinfo`, and `gd` enabled.
- Composer 2.
- MySQL 8.
- Git.

## Install on Windows (XAMPP)

1. Clone the private repository and switch to the integration branch.
2. Run `composer install`.
3. Copy `.env.example` to `.env.local`.
4. Edit `.env.local` and set `DATABASE_URL` to your local MySQL credentials. For a default XAMPP installation, the example uses user `root` with an empty password.
5. Create the database:

   ```powershell
   php bin/console doctrine:database:create --if-not-exists
   ```

6. Generate the initial migration once (the repository currently has no committed initial migration yet):

   ```powershell
   php bin/console doctrine:migrations:diff
   ```

7. Apply the migration:

   ```powershell
   php bin/console doctrine:migrations:migrate
   ```

8. Start the local server:

   ```powershell
   php -S 127.0.0.1:8000 -t public
   ```

9. Open `http://127.0.0.1:8000`.

If PHP reports that the GD extension is missing, enable `extension=gd` in the active XAMPP `php.ini` and restart the terminal/Apache.

Do not commit `.env.local`; it contains machine-specific database credentials.
