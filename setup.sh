#!/usr/bin/env bash
# Installe FoodLoop (Symfony 7) : crée le squelette, installe les bundles, copie le code, prépare la base.
# Prérequis : PHP >= 8.2 (ext. pdo_mysql, intl, gd ou imagick), Composer, MySQL/MariaDB (phpMyAdmin).
set -euo pipefail

SYMFONY_VERSION="${SYMFONY_VERSION:-7.4.*}"
SRC="$(cd "$(dirname "$0")" && pwd)"
TARGET="${1:-foodloop-api}"

composer create-project "symfony/skeleton:${SYMFONY_VERSION}" "$TARGET" --no-interaction
cd "$TARGET"

composer config extra.symfony.require "${SYMFONY_VERSION}"
composer require --no-interaction \
  symfony/orm-pack symfony/security-bundle symfony/validator symfony/serializer-pack \
  symfony/mailer symfony/messenger symfony/doctrine-messenger symfony/scheduler \
  symfony/http-client symfony/monolog-bundle symfony/rate-limiter symfony/uid symfony/mime \
  lexik/jwt-authentication-bundle nelmio/cors-bundle "endroid/qr-code:^6.0"
composer require --no-interaction --dev \
  symfony/maker-bundle doctrine/doctrine-fixtures-bundle symfony/test-pack

# Code applicatif + configuration
rm -f src/Controller/.gitignore
cp -R "$SRC/src/." src/
cp -R "$SRC/tests/." tests/
cp "$SRC/config/services.yaml" config/services.yaml
cp "$SRC/config/packages/"*.yaml config/packages/
mkdir -p public/uploads var/uploads
cp "$SRC/docker-compose.yml" .
cp -R "$SRC/docs" .
cp -R "$SRC/public/." public/
cp -R "$SRC/docker" "$SRC/.github" .
cp "$SRC/docker-compose.prod.yml" "$SRC/.env.prod.example" "$SRC/.dockerignore" "$SRC/Makefile" "$SRC/phpstan.neon" "$SRC/.php-cs-fixer.dist.php" .
composer require --no-interaction --dev phpstan/phpstan friendsofphp/php-cs-fixer

# Variables d'environnement (si pas déjà présentes)
if ! grep -q "FoodLoop" .env.local 2>/dev/null; then
  { echo "# FoodLoop"; grep -v '^#' "$SRC/env.foodloop"; } >> .env.local
fi
printf '\n/public/uploads/*\n!/public/uploads/.gitkeep\n/var/uploads/\n/config/jwt/*.pem\n' >> .gitignore
touch public/uploads/.gitkeep

php bin/console lexik:jwt:generate-keypair --skip-if-exists

echo
echo "✔ Projet installé dans $(pwd)"
echo "Étapes suivantes :"
echo "  1. Vérifiez DATABASE_URL dans .env.local (serverVersion MariaDB/MySQL)"
echo "  2. php bin/console doctrine:database:create"
echo "  3. php bin/console make:migration && php bin/console doctrine:migrations:migrate -n   (ou : make db)"
echo "  4. php bin/console doctrine:fixtures:load -n        # données de démo"
echo "  5. symfony serve   (ou php -S 0.0.0.0:8000 -t public)"
echo "  6. php bin/console messenger:consume scheduler_default async -vv   # emails, push, expirations"
