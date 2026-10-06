# Acme Admin

Laravel 13 admin console UI, rebuilt from the static HTML prototype. Screens, theme, and in-browser interactions are in place. There is no authentication or CRUD API yet.

## Stack

- Laravel 13, PHP 8.5, PostgreSQL 18
- Vue 3 and Vue Router 5, built with Vite 8
- Docker: PHP-FPM, nginx, PostgreSQL

## Run

```bash
docker compose up --build
npm install
npm run dev
```

Open [http://localhost:8080](http://localhost:8080).

Sign in with any password. `lin.cheng` is the super administrator. A viewer account is listed on the sign-in card. **View as** in the top bar redraws the console for another role.

`npm run build` writes production assets into `public/build` so the Docker site works without the Vite dev server.

PostgreSQL is published on `localhost:5433` (`admin` / `secret`, database `admin`) so it does not collide with a Postgres already using 5432. Inside Docker the app uses host `db` on port 5432. Laravel’s default tables are migrated on container start. The admin screens themselves keep their demo data in the browser.
