DC       = docker compose
PHP      = $(DC) exec php
PHP_TEST = $(DC) exec -e APP_ENV=test php

.DEFAULT_GOAL := help

help: ## Список команд
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-13s\033[0m %s\n", $$1, $$2}'

up: ## Собрать и запустить (миграции, индекс и демо-данные — в entrypoint)
	$(DC) up -d --build --wait

down: ## Остановить
	$(DC) down

reset: ## Остановить и удалить volumes (БД и индекс Manticore)
	$(DC) down -v

logs: ## Логи приложения
	$(DC) logs -f php

sh: ## Shell в контейнере приложения
	$(PHP) bash

migrate: ## Накатить миграции
	$(PHP) php bin/console doctrine:migrations:migrate -n

migrate-prev: ## Откатить последнюю миграцию
	$(PHP) php bin/console doctrine:migrations:migrate prev -n

seed: ## Добавить демо-заказы (make seed COUNT=5000)
	$(PHP) php bin/console app:orders:seed --count=$(or $(COUNT),1000) --no-debug

reindex: ## Пересоздать индекс Manticore и проиндексировать все заказы
	$(PHP) php bin/console app:search:reindex --recreate --no-debug

dump-schema: ## Снять дамп схемы orders / orders_article в db/dump.improved.sql
	{ printf -- '-- Улучшенная схема orders / orders_article (MySQL 8.4).\n-- Получена через mysqldump --no-data после миграций; обоснование — docs/DATABASE.md.\n\n'; \
	  $(DC) exec -T mysql sh -c 'mysqldump -uroot -p"$$MYSQL_ROOT_PASSWORD" --no-data --skip-comments --compact $$MYSQL_DATABASE orders orders_article 2>/dev/null' \
	  | sed 's/ AUTO_INCREMENT=[0-9]*//'; } > db/dump.improved.sql


test: ## Тесты (создаёт тестовую БД app_test и накатывает миграции)
	$(PHP_TEST) php bin/console doctrine:database:create --if-not-exists -n
	$(PHP_TEST) php bin/console doctrine:migrations:migrate -n
	$(PHP_TEST) php bin/phpunit

phpstan: ## Статический анализ
	$(PHP) vendor/bin/phpstan analyse --memory-limit=512M

create-test: ## Сгенерировать каркас теста (make:test)
	$(PHP) php bin/console make:test

.PHONY: help up down reset logs sh migrate migrate-prev seed reindex dump-schema test phpstan create-test
