# FORME Sport Store

The PHP application in this folder is the browser-facing frontend. It calls the
FORME Node.js API in the sibling `FORME BACKEND` folder for authentication,
products, cart, checkout, orders, and administration. PHP keeps access and
refresh tokens in its server-side session; the browser does not call the Node
API directly.

## Requirements

- Node.js 20 or newer
- PostgreSQL
- PHP 8.0 or newer with the cURL extension enabled

## Local development

1. Configure the backend environment in `FORME BACKEND/.env`. The backend
   requires `DATABASE_URL`, `JWT_ACCESS_SECRET`, and `JWT_REFRESH_SECRET`.
2. On a new local database only, initialize the schema and sample data:

   ```powershell
   cd "C:\path\to\forme Backend\FORME BACKEND"
   npm install
   npm run db:init
   ```

   `db:init` reapplies the demo seed, including sample stock quantities. Do not
   use it to reset an existing or production database.
3. Start the API:

   ```powershell
   npm run dev
   ```

   The API listens on port `3000` by default. Check
   `http://127.0.0.1:3000/health` for `{"status":"ok"}`.
4. In a second terminal, start the PHP frontend:

   ```powershell
   cd "C:\path\to\forme Backend\ProjetAdmin3"
   $env:FORME_API_URL = "http://127.0.0.1:3000"
   php -S 127.0.0.1:8080 router.php
   ```

5. Open `http://127.0.0.1:8080/login.php`, then create an account or sign in.

`FORME_API_URL` is optional when PHP and the API run on the same machine; its
default is `http://127.0.0.1:3000`. If they run in separate containers or
machines, set it to an address reachable from the PHP process. For PHP-FPM,
make sure the service passes this environment variable to its workers.

The PHP frontend does not use MariaDB or `includes/db.php`; its API client is
`includes/api.php`. Keep the Node API and PostgreSQL running while using the
site. The PHP cURL extension is required for server-to-server API requests.

## Project structure

- `*.php`: pages and frontend-to-API handlers
- `includes/api.php`: Node API client and response mapping
- `includes/auth.php`: PHP sessions, CSRF helpers, and current-user access
- `php-app.js`: browser-side cart synchronization through `cart_api.php`
- `assets/`: images used by the PHP pages and seeded catalog products
- `router.php`: PHP development-server router
- `styles.css`, `modern.css`, `navbar.css`: frontend styles
