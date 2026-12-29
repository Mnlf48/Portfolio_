# Portfolio Website & CMS (PHP + MySQL)

Personal portfolio for **Andie Entong** featuring a minimalist Bento card grid UI with a Light/Dark theme switch, backed by a built-in **CMS System** for managing Projects, Skills/Tech Stack (grouped by category), Experience, Certifications, Goals, Hero & About Me, Contact Info, Contact Messages, and Admin Profile, plus a REST API ready for Postman and Vercel deployment.

## Features

- **Public Portfolio (`index.php`)**: Bento card layout with light/dark theme toggle, reading projects, grouped tech stack skills, experience timeline, certifications, goals, Hero & About content, footer settings, and contact details directly from MySQL, plus a quick contact modal submitting to `POST /api/contact.php`.
- **CMS System (`/admin/`)**: Sidebar navigation across **Projects**, **Skills**, **Experience & More**, **Messages**, **Hero & About**, **Menu & Footer**, **Contact Info**, and **Profile** (username & password), backed by MySQL `HttpOnly` cookie sessions (`admin_sessions`) with CSRF protection.
- **Projects CRUD (`/api/projects.php`)**: Create, list, update, upload/link project images, publish/draft, and delete projects.
- **Skills CRUD (`/api/skills.php`)**: Create, list, update, categorize (`Frontend`, `Backend`, `Database`, `Mobile`, `Tools`, etc.), sort, show/hide, and delete skills with built-in icons, image upload, URLs, or sanitized `<svg>` markup.
- **Experience, Certifications & Goals CRUD (`/api/bento.php`)**: Create, list, filter by section (`experience`, `certification`, `goal`), update, sort, show/hide, and delete Bento card items.
- **Hero & About (`/api/profile.php`) & Menu & Footer (`/api/settings.php`)**: Update Hero copy, profile photo, About Me paragraphs (`about_bio_1`–`about_bio_3`), and footer/navigation labels.
- **Contact Info & Messages CRUD (`/api/contact.php`)**: Edit public contact info (`?resource=info`) and manage contact form messages.
- **Auth & Health (`/api/auth.php`, `/api/health.php`)**: Session management (`setup`, `login`, `profile`, `password`, logout) and database health check.

## Run Locally with XAMPP

1. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Open the portfolio and CMS directly in your browser (no terminal commands or token environment variables needed):
   - **Portfolio:** `http://localhost/portfolio/`
   - **CMS Admin:** `http://localhost/portfolio/admin/`
3. Sign in at `http://localhost/portfolio/admin/` with your MySQL admin credentials (if `admin_users` is empty on a fresh local database, the **Create Admin Account** screen appears automatically). You can also use **Change password** in the dashboard toolbar anytime.
   - Database tables (`projects`, `skills`, `bento_items`, `site_profile`, `site_settings`, `contact_info`, `contact_messages`, `admin_users`, `admin_sessions`, `portfolio_setup`) are created automatically inside the `portfolio` MySQL database on `127.0.0.1:3306`.

## Test API with Postman

1. Import `Portfolio.postman_collection.json` into Postman.
2. Confirm `base_url` is `http://localhost/portfolio` (or set it to your deployed Vercel URL), and set `admin_username` and `admin_password`.
3. Run **0. Health & Auth → Test MySQL database connection** to verify MySQL connectivity.
4. Run **0. Health & Auth → Login (get Bearer token)**. Its test script automatically saves `admin_token` for all protected requests in **1. Projects CRUD**, **2. Contact Info & Messages CRUD**, **3. Hero & About Profile**, **4. Skills CRUD**, **5. Menu & Footer Settings**, and **6. Experience, Certs & Goals CRUD**.

## Deploy to Vercel with External MySQL

Use a managed MySQL provider (such as Aiven, TiDB Cloud, PlanetScale, or Railway MySQL) since Vercel does not bundle a local MySQL daemon.

Set these Environment Variables in your Vercel project:

- `PORTFOLIO_DB_DSN` — e.g. `mysql:host=HOST;port=PORT;dbname=DBNAME;charset=utf8mb4` (or `MYSQL_URL` / `DATABASE_URL`)
- `PORTFOLIO_DB_USER` — database username
- `PORTFOLIO_DB_PASSWORD` — database password
- `PORTFOLIO_DB_SSL_CA` — path to CA certificate if required by your MySQL host
- `PORTFOLIO_REQUIRE_REMOTE_DB=1` — enforces MySQL in production and disables browser first-run setup
- `PORTFOLIO_ADMIN_USER` — admin username (defaults to `admin` when syncing env credentials)
- `PORTFOLIO_ADMIN_PASSWORD` — initial/managed admin password synced into `admin_users` (preferred for `/admin/` login on Vercel)
- `PORTFOLIO_ADMIN_HINT` — optional sign-in note shown on `/admin/` (e.g. demo/evaluation instructions) without hardcoding credentials in source control
- `PORTFOLIO_ADMIN_TOKEN` — optional static Bearer token for scripts/Postman

> **Note:** `Caddyfile` explicitly routes `/index.php`, `/api/health.php`, `/api/auth.php`, `/api/projects.php`, `/api/contact.php`, `/api/profile.php`, `/api/skills.php`, `/api/bento.php`, `/api/settings.php`, and `/admin/*` for FrankenPHP on Vercel.
