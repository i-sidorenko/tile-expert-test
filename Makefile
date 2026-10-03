DC = docker compose
PHP = $(DC) exec php
PHP_TEST = $(DC) exec -e APP_ENV=test php

up:
	$(DC) up -d --build --wait

down:
	$(DC) down

reset:
	$(DC) down -v

migrate:
	$(PHP) php bin/console doctrine:migrations:migrate -n

migrate-prev:
	$(PHP) php bin/console doctrine:migrations:migrate prev -n

seed:
	$(PHP) php bin/console app:orders:seed --count=$(or $(COUNT),1000) --no-debug

test:
	$(PHP_TEST) php bin/console doctrine:database:create --if-not-exists -n
	$(PHP_TEST) php bin/console doctrine:migrations:migrate -n
	$(PHP_TEST) php bin/phpunit

.PHONY: up down reset migrate migrate-prev seed test
