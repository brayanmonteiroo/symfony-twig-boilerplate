#!/bin/sh
set -e

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console messenger:setup-transports
php bin/console app:permissions:sync
php bin/console app:identity:encrypt-totp-secrets
