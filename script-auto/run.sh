#!/bin/sh
# Run at every start of the "php" container by the entrypoint of australproject/php (SCRIPT_AUTO=1, the default),
# as www-data. Set SCRIPT_AUTO=0 on the other services built from the same image (worker, cron): replicas would
# each run it.
set -eu

cd "$(dirname "$0")/.."

# Database schema: the migrations of the project (none yet on a new project)
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# Cache of the environment of the container (APP_ENV, APP_DEBUG)
php bin/console cache:warmup
