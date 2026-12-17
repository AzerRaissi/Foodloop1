.PHONY: help install db test lint stan cs quality up down prod worker
help: ## Liste des commandes
	@grep -E '^[a-z-]+:.*##' Makefile | awk -F':.*## ' '{printf "  make %-10s %s\n", $$1, $$2}'

install: ## Dépendances + clés JWT
	composer install && php bin/console lexik:jwt:generate-keypair --skip-if-exists
db: ## Base + migrations + fixtures de démo
	php bin/console doctrine:database:create --if-not-exists && php bin/console doctrine:migrations:migrate -n && php bin/console doctrine:fixtures:load -n
test: ## Tests unitaires + intégration (base de test)
	APP_ENV=test php bin/console doctrine:database:create --if-not-exists -q && APP_ENV=test php bin/console doctrine:migrations:migrate -n -q && APP_ENV=test php bin/console doctrine:fixtures:load -n -q && php bin/phpunit
lint: ## Validation du conteneur, des YAML et du mapping
	php bin/console lint:container && php bin/console lint:yaml config && php bin/console doctrine:schema:validate --skip-sync
stan: ## Analyse statique (PHPStan niveau 6)
	vendor/bin/phpstan analyse --memory-limit=1G
cs: ## Style de code (corrige)
	vendor/bin/php-cs-fixer fix
quality: lint stan test ## Tout vérifier avant un commit
up: ## Services de dev (MySQL, phpMyAdmin, MailHog)
	docker compose up -d
prod: ## Pile de production (nginx + php-fpm + worker + MySQL)
	docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build
worker: ## Worker Messenger (emails, push, expirations)
	php bin/console messenger:consume scheduler_default async -vv --time-limit=3600
