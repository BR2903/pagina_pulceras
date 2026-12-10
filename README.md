# Yoliloop — Bracelet Store

An e-commerce catalog for handmade bracelets, built with PHP and MySQL. Visitors browse the catalog, registered users add products to a cart and place orders, and an admin panel manages products, categories and materials.

Personal project. Live site: [yoliloop.site](https://yoliloop.site). Hosting migrated from DigitalOcean to Heroku with JawsDB MySQL.

<!-- TODO: add a screenshot of the catalog and the admin panel, e.g. img/screenshots/catalog.png -->

## Features

- **Public catalog** with product images, categories and materials
- **User accounts:** registration and login with `password_hash` / `password_verify`; the session id is regenerated on login
- **Shopping cart** stored in the session
- **Checkout** inside a database transaction: creates the order, stores each line in `detalle_pedidos` and decrements stock only if there is enough (`stock >= quantity`)
- **Admin panel** (`/admin/`): create, edit and delete products (with image upload), categories and materials. Access is controlled by the `es_admin` column in `usuarios`.
- Prepared statements (`mysqli`) for every query with user input; output escaped with `htmlspecialchars`
- Responsive layout with Bootstrap 5

## Tech stack

PHP · MySQL / MariaDB (`mysqli`) · Bootstrap 5 · HTML/CSS · Heroku + JawsDB

## Run locally (XAMPP)

1. Clone the repository into XAMPP's `htdocs/` folder.
2. Create a database `pulseras_db` in phpMyAdmin with the tables `usuarios`, `productos`, `categorias`, `materiales`, `pedidos` and `detalle_pedidos`, then run the migrations in `sql/`.
3. Check the connection settings in `conection/db.php` (default: `localhost`, user `root`, empty password).
4. Register an account, then make it an admin:
   ```sql
   UPDATE usuarios SET es_admin = 1 WHERE email = 'your-email@example.com';
   ```
5. Open `http://localhost/<folder-name>/`.

## Project structure

```
admin/          admin panel: CRUD for products, categories and materials
conection/      database connection
css/            styles
img/            product images and logo
sql/            database migrations
templates/      shared header and footer
index.php       home page
catalogo.php    catalog
productos.php   product listing
carrito.php     cart
checkout.php    order creation
login.php / register.php / logout.php
```

## Next steps

- Add the full database schema (`sql/schema.sql`) so the project can be set up from scratch
- Read the database credentials from environment variables (JawsDB on Heroku) instead of `conection/db.php`
- Add `composer.json` and a `Procfile` for the Heroku deployment
- Create the `contacto.php` page linked in the header
- Order management for the admin (order list and status changes)
