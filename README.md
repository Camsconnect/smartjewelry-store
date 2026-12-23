# Smartjewelry shop

PHP 8.1+ and MySQL. No build step. A push to `main` deploys to Hostinger.

Kept on the server, never in this repository: `shop-config.php` beside `public_html` (database details and setup key) and `shop-data/` next to it, holding `uploads/` (product photos) and `installed` (setup lock). Back it up together with the database.

- `index.php` handles every page and the order API
- `app/views` storefront pages, `app/admin` dashboard, `app/schema.sql` tables, `app/seed.php` starting catalogue
- `assets` styles, scripts, font and starting photos
