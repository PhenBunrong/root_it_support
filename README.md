# Root IT Support

Legacy Laravel 7 storefront and administration application. Runtime requirements and dependency versions are defined in `composer.json` and `package.json`.

## Local setup

1. Install PHP/Composer and Node.js versions compatible with the locked dependencies.
2. Copy `.env.example` to `.env`, configure the database and mail transport, and generate an application key with `php artisan key:generate`.
3. Install dependencies with `composer install` and `npm install`.
4. Run `php artisan migrate` and build frontend assets with `npm run production`.
5. To create a local administrator, set `SEED_ADMIN_EMAIL` and a unique `SEED_ADMIN_PASSWORD` of at least 12 characters in `.env`, then run `php artisan db:seed`.

The user seeder never truncates accounts, does not reset an existing password, skips production, and creates no account when the seed credentials are absent.

## Deployment notes

- Set `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, and production database/session/cache settings.
- Configure `STRIPE_KEY` and `STRIPE_SECRET` only when card payments are enabled. Payment credentials must remain outside source control.
- Run migrations as a controlled deployment step and serve the application through the `public` directory.
- The application uses Laravel 7-era packages; plan a framework and dependency upgrade before adopting current PHP runtimes or exposing the app to untrusted traffic.
