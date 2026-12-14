# Muamalah AI frontend

Vue 3 and TypeScript implementation of the [approved Review 01](../docs/design/11-figma-review-01.md). Fiqh Muamalah and Islamic Economics copy mixes Indonesian instructions with English module names. Fonts are bundled locally. The Learning Path now uses the approved [C + D blend](../docs/design/22-jejak-akad-review.md): interactive ceramic stations, one visible context panel and a saved Laravel diagnostic unlock.

## Local development

1. Set up and run the [Laravel backend](../backend/README.md) on 127.0.0.1:8000.
2. In this directory, run npm ci and npm run dev, then open the URL printed by Vite.
3. Run npm run build to type-check and produce dist. For production, serve the static build at the site root on the same HTTPS origin as Laravel, and route /api and /sanctum to Laravel rather than static files. The frontend uses hash routes and requires no server-side page rewrite. This is a build target, not a production deployment.

Registration, login, logout, and account session checks use Laravel. Kelas reads real course assignments. The worked lesson remains demo content. Laravel scores and stores the starter diagnostic, and Learning Path unlocks its first recommendation from that saved account result. No enrollment or competency mastery is written. The worked example is public and does not require an account. System dark mode and reduced motion are respected.

## Verification for Review 01

- Production build and Vue TypeScript checks passed.
- Browser smoke test at 390px with dark mode and reduced motion passed: public lesson reveal, real registration and login, diagnostic retry and success, lesson navigation, session restore after refresh, and logout protection.
- The landing page had no horizontal overflow at 320, 390, 768, 1280, and 1440px in both themes.
- Laravel tests passed and real browser authentication used a disposable SQLite database. MySQL and cPanel deployment were not tested.

### Restart the Windows SQLite preview

If the page is still visible but Vite reports a WebSocket error and requests to port 5173 are refused, both local processes may have stopped. No HMR configuration change is required for the direct loopback preview.

To resume an existing local preview database, open PowerShell in the backend directory:

```powershell
$env:APP_ENV = 'local'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = (Resolve-Path 'database/local-preview.sqlite').Path
$env:DB_URL = ''
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000 --tries=1 --no-reload
```

Use Laragon's PHP executable if PHP is not on PATH. In a second terminal in the frontend directory, run npm run dev -- --host 127.0.0.1 --strictPort. Reload http://127.0.0.1:5173/ after both servers start. The local preview SQLite file is ignored by Git; do not copy test accounts into production.

## Signed-in navigation

Beranda, Kelas and Learning Path are available after sign-in. Desktop uses header navigation; mobile uses a labeled bottom bar. Kelas lists assigned courses only, and direct links are checked by Laravel. To assign access, use the [backend operator instructions](../backend/README.md#course-access). The standalone Learning Path is not an enrollment grant.

## Course lessons

In Kelas, open an assigned course and select a published lesson. Students can mark a reading complete; the index restores the result after reload. Lecturers get a read-only preview. Reading completion is independent of quiz scores, course completion, and diagnostic mastery. See the [approved reader brief](../docs/design/23-lesson-reader-review.md).
