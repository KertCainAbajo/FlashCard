# Deploying ACADECARDS

The site runs on **Render** (free plan, Docker) with a **Supabase** Postgres database, both in
the **western US** (Render: Oregon, Supabase: West US (Oregon)). Not Singapore: Gemini refuses requests from
Render's Singapore servers ("User location is not supported for the API use"). Keep the site and the
database in the same region, or every page gets slow. Google is used for sign-in and Gemini for AI cards.
Nothing here costs money as long as you stay on the free plans and do not set up billing on the
Gemini key.

You need: the GitHub repo, a Supabase account, a Render account, and access to the Google Cloud
project that has your Google sign-in (OAuth) client.

Never put real keys or passwords in git. They go only in Render's environment variables.

---

## 1. Create the database (Supabase)

1. Go to <https://supabase.com/dashboard> and click **New project**.
2. Name: `acadecards`. **Region: West US (Oregon)** (`us-west-2`, the same place as Render Oregon) (under "Need a specific region?"). Not Singapore: see the top of this page.
3. Database password: click **Generate a password** or type one using **only letters and numbers**
   (symbols like `@ # /` would have to be encoded in the connection string). Save it somewhere safe.
4. Wait until the project is ready, then click **Connect** at the top.
5. Choose **Session pooler** (not "Direct connection", which Render cannot reach, and not
   "Transaction pooler"). Copy the URI. It looks like:

   ```
   postgresql://postgres.abcdefghijkl:[YOUR-PASSWORD]@aws-0-us-west-2.pooler.supabase.com:5432/postgres
   ```

6. Replace `[YOUR-PASSWORD]` (including the brackets) with your database password.
   This full line is your **`DB_URL`**.

The app creates its own tables on every deploy (`php artisan migrate`). You do not need to create
anything in Supabase by hand.

## 2. Make the app key

On your computer, in the project folder:

```
php artisan key:generate --show
```

It prints a line starting with `base64:`. That whole line is your **`APP_KEY`**.

- Keep it secret. It protects sessions and cookies.
- Never change it after launch: changing it signs every user out.

## 3. Create the website (Render)

1. Go to <https://dashboard.render.com>, click **New** and choose **Blueprint**.
2. Connect your GitHub account and pick the **FlashCard** repository. Render reads `render.yaml`.
3. Render asks for the values marked secret. Fill them in:

   | Name | What to put |
   |---|---|
   | `APP_KEY` | the `base64:...` line from step 2 |
   | `APP_URL` | `https://acadecards.onrender.com` for now (fix it in step 5 if Render gives a different address) |
   | `APP_OPERATOR` | who runs the site, e.g. your name or your group's name |
   | `APP_CONTACT_EMAIL` | an email students can write to about privacy |
   | `DB_URL` | the Supabase line from step 1 |
   | `GOOGLE_CLIENT_ID` | from Google Cloud, **Credentials**, your OAuth client |
   | `GOOGLE_CLIENT_SECRET` | from the same OAuth client |
   | `GEMINI_API_KEY` | your free-tier key from Google AI Studio |

4. Click **Apply**. Render builds the image (about 5 to 10 minutes the first time) and starts it.
   Watch the **Logs** tab. When you see `Apache ... resuming normal operations`, it is up.

## 4. Allow Google sign-in on the new address

In <https://console.cloud.google.com>, open the project with your OAuth client:

1. **APIs & Services → Credentials** → click your OAuth 2.0 client.
2. Under **Authorized redirect URIs**, add (with your real Render address):

   ```
   https://acadecards.onrender.com/auth/google/callback
   ```

3. Save. It can take a few minutes to start working.
4. **APIs & Services → OAuth consent screen** (or **Audience**): if it says **Testing**, click
   **Publish app**. In Testing mode only the test users you listed can sign in.
   The app only asks for name and email, so Google does not need to review it.

## 5. Check the address

Render shows the site's address at the top of the service page. If it is not exactly
`https://acadecards.onrender.com` (for example `https://acadecards-x1y2.onrender.com`):

1. In Render, **Environment**, change `APP_URL` to the real address (no `/` at the end) and save.
   Render redeploys by itself.
2. In Google Cloud, change the redirect URI from step 4 to the real address too.

## 6. Try it

1. Open `https://<your-address>/up`. It should say the application is up.
2. Open the home page, click **Log in**, and continue with Google.
3. Make a reviewer, add a card, and study it.
4. Try **Generate with AI** with a small file.

## Updating the site later

Every push to the `main` branch redeploys automatically. Database changes (migrations) run on
their own during the deploy. GitHub also runs the tests and builds the image on every push
(`.github/workflows/tests.yml`), so check that it is green.

## Good to know (free plans)

- **Render free:** the site sleeps after about 15 minutes without visitors. The next visit takes
  about a minute to wake it up. A paid plan removes this.
- **Supabase free:** a project with no activity for about a week can be paused. Open the Supabase
  dashboard and click **Restore** if that happens. Data is kept.
- **Gemini free tier:** about 20 AI generations per day in total (Google's limit), shared by all
  students. Everything else in the app keeps working when it runs out.
- Never run `php artisan db:seed` against production: it creates the demo account and demo data.

## Optional settings

Add these in Render's **Environment** tab if you need them:

| Name | Default | What it does |
|---|---|---|
| `GEMINI_MODEL` | `gemini-3.8-flash` | Switch the AI model, e.g. a Flash-Lite model for more free requests |
| `AI_GENERATIONS_PER_DAY` | `0` (no limit) | AI generations per student per day |
| `RATE_LIMIT_USER_PER_MINUTE` | `300` | Requests per minute per signed-in user |
| `RATE_LIMIT_GUEST_PER_MINUTE` | `120` | Requests per minute per visitor IP |
| `MAX_REVIEWERS_PER_USER` | `300` | Storage cap per account (the Trash counts) |
| `MAX_CARDS_PER_USER` | `20000` | Storage cap per account (the Trash counts) |

## If something goes wrong

Open the service in Render and check **Logs**.

| What you see | Fix |
|---|---|
| "No application encryption key" or "Unsupported cipher or incorrect key length" | `APP_KEY` is missing or wrong: paste the whole `base64:...` line from step 2, no quotes or spaces |
| "could not translate host name" or "connection refused" | `DB_URL` is wrong: use the **Session pooler** URI and check the password |
| "password authentication failed" | wrong database password in `DB_URL`, or it contains symbols (reset it in Supabase, letters and numbers only) |
| Google says `redirect_uri_mismatch` | the redirect URI in Google Cloud must match `APP_URL` + `/auth/google/callback` exactly |
| Google says "access blocked" or "app not verified" for other users | publish the consent screen (step 4) |
| AI says "could not process this file", log shows `User location is not supported` | the site runs in a region Gemini blocks: use Render **Oregon** (a region cannot be changed, so delete the service and create the Blueprint again) |
| Sign-in works but you are sent back to the login page | `APP_URL` must be the exact https address |
