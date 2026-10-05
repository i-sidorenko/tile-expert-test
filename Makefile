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

dump-schema: ## Снять дамп схемы orders / orders_article в db/dump.improved.sql
	{ printf -- '-- Улучшенная схема orders / orders_article (MySQL 8.4).\n-- Получена через mysqldump --no-data после миграций; обоснование — docs/DATABASE.md.\n\n'; \
	  $(DC) exec -T mysql sh -c 'mysqldump -uroot -p"$$MYSQL_ROOT_PASSWORD" --no-data --skip-comments --compact $$MYSQL_DATABASE orders orders_article 2>/dev/null' \
	  | sed 's/ AUTO_INCREMENT=[0-9]*//'; } > db/dump.improved.sql

seed:
	$(PHP) php bin/console app:orders:seed --count=$(or $(COUNT),1000) --no-debug

test:
	$(PHP_TEST) php bin/console doctrine:database:create --if-not-exists -n
	$(PHP_TEST) php bin/console doctrine:migrations:migrate -n
	$(PHP_TEST) php bin/phpunit
create-test:
	$(PHP) php bin/console make:test

.PHONY: up down reset migrate migrate-prev seed test dump-schema create-test
