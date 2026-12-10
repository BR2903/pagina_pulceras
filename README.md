# Yoliloop — Bracelet Store

An e-commerce catalog for handmade bracelets, built with PHP and MySQL. Visitors browse the catalog, registered users add products to a cart and place orders, and an admin panel manages products, categories and materials.

Personal project. Live site: [yoliloop.site](https://yoliloop.site). Hosting migrated from DigitalOcean to Heroku with JawsDB MySQL.

<!-- TODO: add a screenshot of the catalog and the admin panel, e.g. img/screenshots/catalog.png -->

## Features

- **Public catalog** filtered by category and material; products can belong to several categories and materials and have multiple photos
- **Product reviews** with star ratings from registered users
- **User accounts:** registration and login with `password_hash` / `password_verify`, session id regenerated on login, CSRF tokens on every form
- **Shopping cart and checkout** inside a database transaction that only decrements stock when there is enough
- **Admin panel** (`/admin/`): products (with multiple photos), categories, materials, reviews moderation and user suspension. Access is controlled by the `es_admin` column in `usuarios`.
- **Contact page** and a mobile navigation menu
- **Image hosting on Cloudinary** (signed uploads), with a local fallback in development
- **Security headers** and blocked access to backup/config files (`.htaccess`), canonical-host redirect in production
- Prepared statements (`mysqli`) for every query with user input; output escaped with `htmlspecialchars`

## Tech stack

PHP 8.2 · MySQL (`mysqli`) · Bootstrap 5 · HTML/CSS/JavaScript · Cloudinary · Heroku + JawsDB

## Configuration

| Variable | Where | Purpose |
|---|---|---|
| `JAWSDB_URL` | Heroku (set by the JawsDB add-on) | Database connection |
| `CLOUDINARY_URL` | Heroku | Image uploads |
| `APP_URL` | Heroku | Canonical domain, e.g. `https://yoliloop.site` |

Locally (XAMPP) the app uses `localhost` / `root` / no password. To use other credentials, create `conection/db_local.php` (ignored by git) that sets `$host`, `$user`, `$pass`, `$db` and `$port`.

## Run locally (XAMPP)

1. Clone the repository into XAMPP's `htdocs/` folder.
2. Create the `pulseras_db` database and its tables, then run the migrations in `sql/`.
3. Register an account and make it an admin:
   ```sql
   UPDATE usuarios SET es_admin = 1 WHERE email = 'your-email@example.com';
   ```
4. Open `http://localhost/<folder-name>/`.

## Deploy (Heroku)

```sh
heroku addons:create jawsdb
heroku config:set APP_URL=https://your-domain CLOUDINARY_URL=cloudinary://...
git push heroku master
```

## Project structure

```
admin/            admin panel (products, photos, categories, materials, reviews, users)
conection/        database connection
css/ img/         styles and images
templates/        shared header and footer
sql/              database migrations
cloudinary.php    signed uploads to Cloudinary
csrf.php          CSRF token helpers
session_init.php  session setup and canonical-host redirect
index.php, catalogo.php, productos.php, carrito.php, checkout.php, contacto.php
login.php, register.php, logout.php, resena_guardar.php
```

## Next steps

- Add the full database schema (`sql/schema.sql`) so the project can be set up from scratch
- Order management for the admin (order list and status changes)
- Use the `failed_attempts` / `lockout_until` columns to rate-limit login attempts
