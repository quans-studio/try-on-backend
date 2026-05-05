include .env

init:
	make check-dotenv;
	make fix-permissions-local;
	make build;
	make up;
	make optimize;
	make key-generate;
	make storage-link;
	make fix-permissions-local;

# ========================================
# DEPLOY AUTOMATIONS
# ========================================
build:
	make check-dotenv;
	docker compose build

up:
	make check-dotenv;
	docker compose up -d

down:
	make check-dotenv;
	docker compose down

# ========================================
# UTILITY AUTOMATIONS
# ========================================

fix-permissions:
	make git-config;
	chown -R www-data:www-data ./ && chmod -R 775 ./

fix-permissions-local:
	make git-config;
	sudo chown -R ${USER}:${USER} ./ && sudo chmod -R 777 ./

git-config:
	git config core.fileMode false

optimize:
	make check-dotenv;
	docker compose exec -it fpm bash -c "composer install"
	docker compose exec -it fpm bash -c "composer du"
	docker compose exec -it fpm bash -c "php artisan migrate"
	docker compose exec -it fpm bash -c "php artisan optimize:clear"

key-generate:
	make check-dotenv;
	docker compose exec -it fpm bash -c "php artisan key:generate"

storage-link:
	make check-dotenv;
	docker compose exec -it fpm bash -c "php artisan storage:link"

check-dotenv:
	@test -e .env || (echo "[ ERROR ] - .env file not found!"; exit 1)

ide:
	php artisan ide-helper:generate
	php artisan ide-helper:eloquent
	php artisan ide-helper:models
	php artisan ide-helper:meta

fpm-terminal:
	docker compose exec -it fpm bash

fpm-terminal-root:
	docker compose exec -u 0 -it fpm bash

# ========================================
# LINTER AUTOMATIONS
# ========================================
pint:
	./vendor/bin/pint

pint-d:
	./vendor/bin/pint --dirty

# ========================================
# TESTS
# ========================================
test:
	clear
	php artisan optimize:clear
	./vendor/bin/pest

# ========================================
# PHPSTAN
# ========================================
phpstan:
	clear
	./vendor/bin/phpstan clear-result-cache
	./vendor/bin/phpstan analyse app --memory-limit=-1
