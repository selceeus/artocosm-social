# Artocosm

Artocosm is a visual-first social networking application built with Laravel, Inertia, React, and TypeScript.

## Features

- Registration, login, email verification, password reset, and account settings
- Profiles with usernames, biographies, locations, avatars, and private-account settings
- Image and video post publishing, drafts, captions, hashtags, and visibility
- Following feeds, discover feeds, latest feeds, and explore search
- Likes, comments, threaded replies, and bookmarks
- Notifications, reports, and account blocking
- ULID public identifiers for users, posts, and comments

## Technology

- PHP 8.3+ and Laravel 12+
- React 19, TypeScript, and Inertia v2
- Tailwind CSS 4
- PostgreSQL or SQLite
- Laravel Fortify and database queues
- Local or S3-compatible Laravel Storage

## Local setup

1. Install dependencies:
   - `composer install`
   - `npm install`
2. Copy the environment file:
   - `copy .env.example .env`
3. Generate the application key:
   - `php artisan key:generate`
4. Create the database configured in `.env`.
5. Run migrations and seed demo accounts:
   - `php artisan migrate --seed`
6. If other public assets need it, create the public storage link:
   - `php artisan storage:link`
7. Start the app:
   - `composer run dev`

The seeded local administrator account is `test@example.com` with password `password`.

## Environment

Key settings:

- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- Post media is stored on the `local` disk in `storage\app\private\posts` and served through an authorization-checked route. It does not use `FILESYSTEM_DISK` or S3.
- For existing installations, back up and move post files from `storage\app\public\posts` to `storage\app\private\posts` without overwriting existing files. Verify the files before removing public copies. Public copies remain exposed if the public storage link is enabled.
- `QUEUE_CONNECTION=database`
- `MAIL_*` for outbound email
- AWS settings if S3-compatible storage is used for other files

## API

The JSON API is under `/api/v1`. Main route groups cover authentication, profiles, posts, feeds, interactions, search, notifications, and moderation.

Run `php artisan route:list --path=api/v1` for the registered endpoints.

## Testing

- `php artisan test`
- `php artisan test tests/Feature/ArtocosmCoreTest.php`
- `npm run types`
- `npm run build`
- `vendor/bin/pint --dirty`

## Production

- Configure a PostgreSQL database and persistent private storage for post media.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and a persistent `APP_KEY`.
- Run `php artisan config:cache`, `route:cache`, and `view:cache`.
- Run `php artisan migrate --force`.
- Build assets with `npm run build`.
- Run a database queue worker, such as `php artisan queue:work --tries=3`.
