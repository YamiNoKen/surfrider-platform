# StageHub setup

1. Install PHP 8.2+, Composer, and MySQL 8.
2. `composer install`
3. Copy `.env` to `.env.local` and set your database credentials in `DATABASE_URL`.
4. Create the database: `php bin/console doctrine:database:create`
5. Run migrations: `php bin/console doctrine:migrations:migrate`
6. Start the server: `php -S 127.0.0.1:8000 -t public`

After `composer install`, run `composer require symfony/security-bundle symfony/form symfony/asset` when the team is ready for authentication and forms. Each member generates their own migrations after agreeing in the group.
