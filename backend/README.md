# Muamalah AI backend

Laravel 12 REST foundation. PHP 8.3+, Composer 2 and MySQL are required for local use with the deployment database. No Docker or Node tooling is required for this backend.

1. Run composer install in this directory.
2. Copy .env.example to .env and set credentials for a dedicated local MySQL database. Never point local setup at production.
3. Run php artisan key:generate, php artisan migrate, then php artisan serve.
4. Run php artisan test for the isolated test suite (in-memory SQLite, not a substitute for MySQL integration testing).

Health: GET /up. To use browser sessions, fetch GET /sanctum/csrf-cookie first and send X-XSRF-TOKEN on subsequent writes. Register at POST /api/v1/register (no automatic login), then use POST /api/v1/login, GET /api/v1/me and POST /api/v1/logout. Registration grants no privileges or enrollment. The backend currently returns Laravel validation errors; the complete Phase 0 REST envelope and other routes remain planned.

No application frontend has been implemented. See the [design approval workflow](../docs/design/04-figma-workflow.md) for that scope.

## Course access

Course membership is explicitly assigned by a trusted operator. Registration never enrolls or grants roles. After running migrations, seed the starter course on a local database with `php artisan db:seed --class=StarterCourseSeeder`. Assign a registered account with `php artisan courses:assign dasar-fiqh-muamalah student@example.test`; append `--role=lecturer` to assign lecturer access to that course instead. Repeating the command updates the same course membership rather than adding a duplicate. Use the same database environment as the running preview.

The same starter seeder also creates the first published lesson, Mengenali unsur akad, with an original illustrative exercise. Existing local environments can run the new migration and rerun the seeder without replacing the course or its assignments. Reading completion is independent of diagnostic attempts and mastery. The approved Course Lessons and Lesson Reader screens consume these endpoints.

## Local reference seed

After migrating and seeding the starter course, run `php artisan db:seed --class=StarterReferenceSeeder` on the local database to add a clearly labeled original practice reference. Rerunning it does not replace existing records or undo a withdrawal. The authenticated course reference API exposes published metadata and only permitted excerpts. No external academic data or model provider is configured by this seeder.
