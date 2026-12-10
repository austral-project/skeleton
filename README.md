# Austral Skeleton

[![Version](https://img.shields.io/packagist/v/austral/skeleton?label=version)](https://packagist.org/packages/austral/skeleton)
[![CI](https://github.com/austral-project/skeleton/actions/workflows/ci.yml/badge.svg?branch=4.x)](https://github.com/austral-project/skeleton/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/austral/skeleton/php?version=4.x-dev)](https://packagist.org/packages/austral/skeleton)
[![Symfony](https://img.shields.io/badge/symfony-7.4-black)](https://symfony.com/releases/7.4)
[![License](https://img.shields.io/github/license/austral-project/skeleton)](LICENSE)

Starter project for a new Austral application: back office, website and Docker setup, ready to run.

> **Work in progress.** This skeleton is being built for Austral 4.0 and has not been released yet: it installs the
> `4.x-dev` branches of the bundles. It replaces the former [sandbox](https://github.com/austral-project/sandbox)
> project.

> This project is part of [Austral](https://github.com/austral-project), a modular back office and CMS for Symfony.

## What it provides

- A Symfony 7.4 application with the Austral back office: `admin-bundle`, `security-bundle`, `design-bundle`, and
  `log-bundle`, `email-bundle`, `cache-bundle`, `domain-bundle`. Their configuration, entities, `package.json` and
  `webpack.config.mjs` are written by the [Austral recipes](https://github.com/austral-project/recipes) (Symfony
  Flex) when the project is created.
- The firewall of the back office (`config/packages/security.yaml`): login form with CSRF, login throttling,
  "remember me" and logout.
- A Docker setup on the Austral images ([docker-php](https://github.com/austral-project/docker-php),
  [docker-nginx](https://github.com/austral-project/docker-nginx)): `Dockerfile`, `compose.yaml` with MariaDB. It
  also lets you work without PHP installed on your machine.

The website (`website-bundle`, `seo-bundle`, `content-block-bundle`) will be added when these bundles are migrated
to 4.0.

## Requirements

Two ways to work, pick one:

- **With PHP on your machine**: PHP 8.4 or higher, [Composer](https://getcomposer.org), Node.js 22.18 / 24.11 or
  higher, and a database supported by Doctrine (MariaDB / MySQL or PostgreSQL).
- **With Docker only**: Docker with Compose v2. PHP, Composer, Node.js and MariaDB run in containers
  ([australproject/php](https://github.com/austral-project/docker-php) has Composer).

## Install with PHP

```bash
composer create-project austral/skeleton my-project 4.x-dev
cd my-project
```

Symfony Flex runs the [Austral recipes](https://github.com/austral-project/recipes): configuration in `config/`,
entities in `src/Entity/`, `package.json` and `webpack.config.mjs`. Each recipe lists its next steps at the end of
the installation.

1. Set the database in `.env.local` (never committed):

   ```dotenv
   DATABASE_URL="mysql://user:password@127.0.0.1:3306/my_project?serverVersion=11.4.0-MariaDB&charset=utf8mb4"
   ```

2. Create the tables, with a first migration of the project (commit it):

   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:diff
   php bin/console doctrine:migrations:migrate
   ```

3. Build the styles and scripts of the back office:

   ```bash
   npm install
   npm run build        # npm run watch while developing
   ```

4. Create the first administrator:

   ```bash
   php bin/console austral:security:user --email=you@example.com --root --create
   ```

5. Start a web server on `public/` (for example `symfony serve`) and open `/austral-admin`.

## Install with Docker only

The commands below run PHP and Node.js in containers, on the project folder: the files they write (`vendor/`,
`migrations/`...) belong to your user.

```bash
# PHP and Composer of the Austral image, on the current folder
alias austral-php='docker run --rm -it -u "$(id -u):$(id -g)" -v "$PWD":/work -w /work australproject/php:8.4'

austral-php composer create-project austral/skeleton my-project 4.x-dev
cd my-project
```

1. Write the secrets of `compose.yaml` in `.env.docker.local` (ignored by git and by the Docker build; the defaults
   are in `.env.docker`):

   ```bash
   printf 'APP_SECRET=%s\nDATABASE_PASSWORD=%s\n' "$(openssl rand -hex 16)" "$(openssl rand -hex 12)" > .env.docker.local
   ```

2. Start the database, and point the console of the project to it in `.env.local` (used by the commands run on the
   folder, never by the images):

   ```bash
   E="--env-file .env.docker --env-file .env.docker.local"
   docker compose $E up -d database

   . ./.env.docker.local
   echo "DATABASE_URL=\"mysql://austral:$DATABASE_PASSWORD@database:3306/austral?serverVersion=11.4.0-MariaDB&charset=utf8mb4\"" >> .env.local
   ```

   Do not `export` these variables (nor `set -a`): Docker Compose gives the exported variables of the shell priority
   over the `--env-file` files.

3. Generate the first migration of the project (commit it), with the console on the network of the database
   (`<COMPOSE_PROJECT_NAME>_default`, `austral_default` by default):

   ```bash
   docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/work -w /work --network austral_default \
     australproject/php:8.4 php bin/console doctrine:migrations:diff --no-interaction
   ```

4. Build and start the project: the `php` container applies the migrations at every start
   (`script-auto/run.sh`, run by the entrypoint of `australproject/php`).

   ```bash
   docker compose $E up -d --build
   docker compose $E exec -u www-data php php bin/console austral:security:user --email=you@example.com --root --create
   ```

5. Open http://localhost:8080/austral-admin (`HTTP_PORT` in `.env.docker.local` if the port is taken).

The styles and scripts of the back office are built in the image: `npm` is only needed on the folder to develop them
(`docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/work -w /work node:24-alpine sh -c "npm install && npm run watch"`).

## Docker images and deployment

The `Dockerfile` builds two images from the same build of the project, without the dev packages:

| Target | Image | Content |
|--------|-------|---------|
| `php`   | `australproject/php:8.4`   | PHP-FPM, the code, `vendor/`, the built assets |
| `nginx` | `australproject/nginx:1.28` | the `public/` folder only, PHP requests sent to `php:9900` |

```bash
docker build --target php   -t my-project-php   .
docker build --target nginx -t my-project-nginx .
```

`compose.yaml` runs them with MariaDB; the database, `public/uploads` and `public/thumbnail` are volumes. On a
server:

- copy the project (git) and create `.env.docker.local` there, with its own secrets;
- `docker compose --env-file .env.docker --env-file .env.docker.local up -d --build`;
- set `DEFAULT_URI` to the public URL of the site;
- behind a reverse proxy that terminates TLS (Traefik, Caddy...), set `HTTPS=auto` and trust the proxy in Symfony
  (`framework.trusted_proxies`, `framework.trusted_headers`), so that the URLs of the back office use `https`;
- set `SCRIPT_AUTO=0` on any other service built from the `php` image (worker, cron): replicas would each run the
  migrations.

Each service accepts the variables of its image (PHP and FPM limits, OPcache, Nginx...): see the README of
[docker-php](https://github.com/austral-project/docker-php) and
[docker-nginx](https://github.com/austral-project/docker-nginx).

## Optional bundles

| Bundle | Install |
|--------|---------|
| Notifications and real time (Mercure) | `composer require austral/notify-bundle` |
| Pictograms and graphic library | `composer require austral/graphic-items-bundle` |
| MCP server of the back office | `composer require austral/mcp-bundle` |
| Elasticsearch | `composer require austral/elastic-search-bundle` |

Each recipe writes its configuration and lists its next steps.

## Documentation

The full documentation will be available at https://austral.dev.

## Contributing

Contributions are welcome: see the [contributing guide](https://github.com/austral-project/.github/blob/master/CONTRIBUTING.md). To report a security issue, follow the [security policy](https://github.com/austral-project/.github/blob/master/SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

## Credits

Created by [Matthieu Beurel](https://www.mbeurel.com). Sponsored by [Yipikai Studio](https://yipikai.studio).
