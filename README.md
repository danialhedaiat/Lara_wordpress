# Lara_wordpress
# Run with Docker

This repository contains the WordPress image source. The main Docker Compose
project is `D:\workspace\Lara\docker-compose.yml`; it builds WordPress from
this folder and connects it to Lara's MySQL service. Uploaded media is kept in
a named Docker volume.

The Boom theme contains ionCube-encoded PHP. The image build downloads the
Linux ionCube Loader for PHP 8.3 from the official distribution site, so the
Docker build needs access to `downloads.ioncube.com`.

1. Install Docker Desktop (or Docker Engine with the Compose plugin).
2. From `D:\workspace\Lara`, start WordPress and its MySQL dependency with
   `docker compose --env-file .\Lara_webhook\.env up -d --build wordpress`.
   Use `up -d --build` without `wordpress` to start the full Lara stack.
3. Open `http://localhost:8080` (or the port set by
   `WORDPRESS_PUBLISHED_PORT`).

WordPress and the Lara webhook use the same MySQL database. WordPress tables
use the `WORDPRESS_TABLE_PREFIX` value (default `wp_`). Set `WP_HOME` and
`WP_SITEURL` in `.env` for the destination URL. Uploaded media is stored in
the `wordpress_uploads` volume and is not included in the repository.

Docker does not use the local `wp-config.php`. `.dockerignore` excludes it from
the image, and the official WordPress image generates its config from the
`WORDPRESS_DB_*` environment values in Compose. Site URLs are added through
`WORDPRESS_CONFIG_EXTRA`.

From `D:\workspace\Lara`, stop just WordPress with
`docker compose --env-file .\Lara_webhook\.env stop wordpress`. The main
Compose project can also manage the other Lara services.
