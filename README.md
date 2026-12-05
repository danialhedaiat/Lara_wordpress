# Lara_wordpress
# Run with Docker

This repository includes a Docker setup for the WordPress site. It runs the
tracked WordPress code with MySQL and keeps database data and uploads in
named Docker volumes.

1. Install Docker Desktop (or Docker Engine with the Compose plugin).
2. Copy `.env.example` to `.env` and replace both database passwords with
   strong, different values. `WORDPRESS_PORT` selects the website port, and
   `MYSQL_PORT` selects the host port for MySQL.
3. Start the site with `docker compose up -d --build`.
4. Open `http://localhost:8080` (or the port set by `WORDPRESS_PORT`). MySQL
   is available on `localhost:3306` (or the port set by `MYSQL_PORT`).

The first launch initializes a fresh database. To bring an existing site,
import a database dump into the `db` service and configure `WP_HOME` and
`WP_SITEURL` in `.env` for the destination URL. Uploaded media is stored in
the `wordpress_uploads` volume and is not included in the repository.

Docker does not use the local `wp-config.php`. `.dockerignore` excludes it from
the image, and the official WordPress image generates its config from the
`WORDPRESS_DB_*` environment values in Compose. Site URLs are added through
`WORDPRESS_CONFIG_EXTRA`.

Use `docker compose down` to stop the containers. The named database and upload
volumes remain in place. `docker compose down -v` deletes those volumes and
their data.
