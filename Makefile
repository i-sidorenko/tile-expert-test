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


.PHONY: up down reset migrate migrate-prev
