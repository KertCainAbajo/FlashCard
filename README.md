# ACADECARDS

ACADECARDS is a flashcard study app built with Laravel 13, Livewire 4 (official Livewire starter kit), Flux UI, Alpine.js, Tailwind CSS 4 and SQLite (Postgres on Supabase in production). Tests use Pest.

To put the site online (Render + Supabase), follow [DEPLOY.md](DEPLOY.md).

## Requirements

- PHP 8.4+ with the `pdo_sqlite` extension
- Composer
- Node.js 22+ and npm

## Setup

```bash
composer install
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build
```

The SQLite database file is `database/database.sqlite`. It is created automatically by `migrate` if it is missing.

## Running the app

```bash
composer run dev
```

This starts the Laravel server, the queue worker, the log viewer and the Vite dev server together. Open http://localhost:8000.

To run without Vite hot reload, use `npm run build` once and then `php artisan serve`.

## Sign in with Google

The only way to log in is **Continue with Google**. There are no passwords. The first time someone continues with Google, their account is created automatically.

1. In the [Google Cloud console](https://console.cloud.google.com/apis/credentials), create an **OAuth client ID** (application type: *Web application*).
2. Under **Authorized redirect URIs**, add `APP_URL` followed by `/auth/google/callback`, for example `http://localhost:8000/auth/google/callback`. Add the production URL too when you deploy.
3. Put the client ID and secret in `.env` (never commit the secret):
   ```
   GOOGLE_CLIENT_ID=...
   GOOGLE_CLIENT_SECRET=...
   ```

While the OAuth consent screen is in *Testing* mode, only the Google accounts you add as test users can sign in.

## Demo login

`php artisan migrate:fresh --seed` creates a demo account with three decks of 10 cards each (Spanish Basics, World Capitals, Laravel Fundamentals). It belongs to the email in `DEMO_USER_EMAIL` (default `demo@example.com`). Set that to your own Google email before seeding, then **Continue with Google** with that account to open the demo.

For local development only. Never run the seeder against a production database.

## AI card generator (optional)

On a deck page, **Generate with AI** turns uploaded PDFs, photos (JPG/PNG/WEBP), TXT or DOCX files into flashcards using Google Gemini. You can add up to 10 files (10 MB each); they are sent together and turned into one set of cards. Large photos are scaled down (max 2048 px, JPEG) before sending so several fit in one request (about 15 MB of files in total; change with `GEMINI_MAX_REQUEST_MB`). You review and edit the cards before anything is saved.

1. Create a free API key at https://aistudio.google.com/apikey.
2. Put it in `.env` (never commit it):
   ```
   GEMINI_API_KEY=your-key-here
   GEMINI_MODEL=            # empty = gemini-3.8-flash
   ```
3. Run `php artisan config:clear`.

There is no limit on how many generations a user can run. To add a per-user daily limit (for example to protect a free-tier Gemini quota shared by many users), set `AI_GENERATIONS_PER_DAY=10` in `.env`; `0` or empty means unlimited. Google's own free-tier limits still apply either way.

If Google's model is overloaded (HTTP 503 "high demand", common at busy times), the app retries once and then switches to `GEMINI_FALLBACK_MODEL` (default `gemini-3.6-flash`). If both are overloaded, the user sees a message (and, if a daily limit is set, the attempt does not count toward it).

**Local upload limit:** PHP's default `upload_max_filesize` is 2 MB and `post_max_size` 8 MB, so bigger files fail to upload. Files picked together are uploaded in one request, so `post_max_size` must cover all of them. Set these in your `php.ini` (find it with `php --ini`) and restart the server:
```
upload_max_filesize = 12M
post_max_size = 128M
memory_limit = 512M
```
Shrinking photos needs PHP's `gd` extension (`php -m` lists it); without it photos are sent as they are.

Files are sent to Google to generate the cards and are deleted from the server immediately afterwards. On the free tier Google may use the content to improve its products, so the upload form warns users not to upload private or sensitive documents.

## Tests

```bash
php artisan test          # Pest test suite
composer test             # Pint style check + PHPStan + the test suite (what CI runs)
```

## Features (Phase 1)

- Log in with Google only (the first sign-in creates the account), log out, change your name, delete your account
- Dashboard listing your decks with card counts; create, edit and delete decks (delete asks for confirmation)
- Deck page with inline add / edit / delete of cards
- Study mode at `/decks/{deck}/study` with spaced repetition (simplified SM-2):
  - a session contains every due card plus up to 20 new cards
  - click the card or press <kbd>Space</kbd> to flip it, then rate it **Again / Hard / Good / Easy** (keys <kbd>1</kbd>–<kbd>4</kbd>)
  - "Again" cards come back later in the same session
  - an end-of-session summary shows cards reviewed, the count per rating and the next due date
- Dashboard shows "X due" / "Y new" per deck and a **Study now** button
- Users can only see and change their own decks (`App\Policies\DeckPolicy`)
- **Trash**: deleting a deck or card moves it to the Trash (soft delete) instead of removing it. On the Trash page you can restore items or delete them permanently, one by one or all at once (`App\Services\Trash`)

The scheduling rules live in `app/Services/SpacedRepetition.php`; the session queue in `app/Services/StudySession.php`.
In the demo data, *World Capitals* has some review history, so it starts with cards due.

## Project layout

| Path | What it is |
|------|------------|
| `app/Models/{Deck,Card,Review}.php` | Eloquent models |
| `app/Policies/DeckPolicy.php` | Ownership rules for decks and their cards |
| `app/Livewire/Forms/{DeckForm,CardForm}.php` | Validation rules and save logic for the forms |
| `resources/views/pages/⚡dashboard.blade.php` | Deck list (dashboard) |
| `resources/views/pages/decks/⚡*.blade.php` | Deck create / edit / show / study page components |
| `routes/web.php` | Routes; deck routes use route model binding plus `can:` middleware |
| `database/seeders/DatabaseSeeder.php` | Demo user and decks |
| `tests/Feature/Decks/` | Feature tests for decks, cards, authorization and study |

## Privacy, terms and security

- **Privacy Policy** (`/privacy`) and **Terms of Use** (`/terms`), written for this app and the Philippine Data Privacy Act of 2012. They list only what the app really collects, its only cookies (session, `XSRF-TOKEN`, "Remember me") and the one third party that receives data (Google Gemini, only when the AI generator is used). Update them whenever that changes.
- Before going live, set who runs the site and a contact email in `.env`; they appear on both pages:
  ```
  APP_OPERATOR="Your name or organization"
  APP_CONTACT_EMAIL=privacy@your-domain
  APP_LEGAL_UPDATED=2026-12-05   # change when you edit the policies
  ```
- Sign-up requires ticking "I agree to the Terms of Use and the Privacy Policy" (checked on the server too).
- Every page sends basic security headers (`App\Http\Middleware\SecurityHeaders`): no framing by other sites, no content sniffing, a strict referrer policy and camera/microphone/location turned off.
- No analytics or tracking is used, so no cookie banner is needed. If you ever add analytics, add a consent banner and update the Privacy Policy first.
- The policies are a solid starting point, not legal advice: have them checked before a large public launch.

## Eye comfort (for long study sessions)

Settings → Appearance → **Eye comfort** (saved per device in `localStorage`, applied before the page paints by `partials/head.blade.php`; logic in `resources/js/app.js`):

- **Warm screen tint**: a soft amber overlay that cuts blue light (like night mode).
- **Calm mode**: turns off all animations and click effects (also automatic when the device asks for reduced motion).
- **Text size**: Normal / Large / Larger (scales the whole interface).
- **Break reminders** (on by default, every 20/25/30/45 minutes): on the study page, a reminder to follow the 20-20-20 rule, with a 20-second "Rest my eyes" countdown. Only time with a study page open and visible counts.
