<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Итерация 1 рефакторинга схемы: набор колонок тот же, исправлены типы, ограничения, ключи и индексы.
 * Что и почему — docs/DATABASE.md.
 */
final class Version20261001090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Improve orders / orders_article: types, constraints, FK, indexes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('UPDATE orders SET
            address_equal = COALESCE(address_equal, 1),
            bank_transfer_requested = COALESCE(bank_transfer_requested, 0),
            accept_pay = COALESCE(accept_pay, 0),
            product_review = COALESCE(product_review, 0),
            process = COALESCE(process, 0),
            payment_euro = COALESCE(payment_euro, 0),
            spec_price = COALESCE(spec_price, 0),
            show_msg = COALESCE(show_msg, 0),
            delivery_type = COALESCE(delivery_type, 0),
            delivery_calculate_type = COALESCE(delivery_calculate_type, 0),
            cur_rate = COALESCE(cur_rate, 1)');

        $this->addSql("UPDATE orders SET warehouse_data = JSON_OBJECT('raw', warehouse_data)
            WHERE warehouse_data IS NOT NULL AND JSON_VALID(warehouse_data) = 0");


        $this->addSql('DELETE oa FROM orders_article oa LEFT JOIN orders o ON o.id = oa.orders_id WHERE o.id IS NULL');

        $this->addSql('ALTER TABLE orders DROP INDEX IDX_1, DROP INDEX IDX_2, DROP INDEX IDX_3, DROP INDEX IDX_4, DROP INDEX IDX_5');
        $this->addSql('ALTER TABLE orders_article DROP INDEX IDX_318C0B7C7294869C, DROP INDEX IDX_318C0B7C7FC358ED');

        $this->addSql('ALTER TABLE orders ENGINE = InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, AVG_ROW_LENGTH = 0');
        $this->addSql("ALTER TABLE orders
            MODIFY id INT UNSIGNED AUTO_INCREMENT NOT NULL,
            MODIFY hash CHAR(32) NOT NULL COMMENT 'hash заказа',
            MODIFY user_id INT UNSIGNED DEFAULT NULL COMMENT 'ID пользователя (users.id)',
            MODIFY token VARCHAR(64) NOT NULL COMMENT 'уникальный хеш пользователя',
            MODIFY number VARCHAR(10) DEFAULT NULL COMMENT 'Номер заказа',
            MODIFY status SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Статус заказа',
            MODIFY email VARCHAR(254) DEFAULT NULL COMMENT 'контактный E-mail',
            MODIFY vat_type SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Частное лицо или плательщик НДС',
            MODIFY vat_number VARCHAR(100) DEFAULT NULL COMMENT 'НДС-номер',
            MODIFY tax_number VARCHAR(50) DEFAULT NULL COMMENT 'Индивидуальный налоговый номер налогоплательщика',
            MODIFY discount SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Процент скидки (0..100)',
            MODIFY delivery NUMERIC(12, 2) DEFAULT NULL COMMENT 'Стоимость доставки',
            MODIFY delivery_type SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Тип доставки: 0 - адрес клиента, 1 - адрес склада',
            MODIFY delivery_time_min DATE DEFAULT NULL COMMENT 'Минимальный срок доставки',
            MODIFY delivery_time_max DATE DEFAULT NULL COMMENT 'Максимальный срок доставки',
            MODIFY delivery_time_confirm_min DATE DEFAULT NULL COMMENT 'Минимальный срок доставки подтверждённый производителем',
            MODIFY delivery_time_confirm_max DATE DEFAULT NULL COMMENT 'Максимальный срок доставки подтверждённый производителем',
            MODIFY delivery_time_fast_pay_min DATE DEFAULT NULL COMMENT 'Минимальный срок доставки при быстрой оплате',
            MODIFY delivery_time_fast_pay_max DATE DEFAULT NULL COMMENT 'Максимальный срок доставки при быстрой оплате',
            MODIFY delivery_old_time_min DATE DEFAULT NULL COMMENT 'Прошлый минимальный срок доставки',
            MODIFY delivery_old_time_max DATE DEFAULT NULL COMMENT 'Прошлый максимальный срок доставки',
            MODIFY delivery_index VARCHAR(20) DEFAULT NULL COMMENT 'Почтовый индекс доставки',
            MODIFY delivery_country INT UNSIGNED DEFAULT NULL COMMENT 'ID страны доставки',
            MODIFY delivery_region VARCHAR(50) DEFAULT NULL COMMENT 'Регион доставки',
            MODIFY delivery_city VARCHAR(200) DEFAULT NULL COMMENT 'Город доставки',
            MODIFY delivery_address VARCHAR(300) DEFAULT NULL COMMENT 'Адрес доставки',
            MODIFY delivery_building VARCHAR(200) DEFAULT NULL COMMENT 'Дом/строение',
            MODIFY delivery_phone_code VARCHAR(20) DEFAULT NULL COMMENT 'Телефонный код страны',
            MODIFY delivery_phone VARCHAR(20) DEFAULT NULL COMMENT 'Телефон получателя',
            MODIFY sex SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Пол клиента',
            MODIFY client_name VARCHAR(255) DEFAULT NULL COMMENT 'Имя клиента',
            MODIFY client_surname VARCHAR(255) DEFAULT NULL COMMENT 'Фамилия клиента',
            MODIFY company_name VARCHAR(255) DEFAULT NULL COMMENT 'Название компании',
            MODIFY pay_type SMALLINT UNSIGNED NOT NULL COMMENT 'Выбранный тип оплаты',
            MODIFY pay_date_execution DATETIME DEFAULT NULL COMMENT 'Дата до которой действует текущая цена заказа',
            MODIFY offset_date DATETIME DEFAULT NULL COMMENT 'Дата сдвига предполагаемого расчета доставки',
            MODIFY offset_reason SMALLINT UNSIGNED DEFAULT NULL COMMENT 'тип причина сдвига сроков 1 - каникулы на фабрике, 2 - фабрика уточняет сроки пр-ва, 3 - другое',
            MODIFY proposed_date DATETIME DEFAULT NULL COMMENT 'Предполагаемая дата поставки',
            MODIFY ship_date DATETIME DEFAULT NULL COMMENT 'Предполагаемая дата отгрузки',
            MODIFY tracking_number VARCHAR(50) DEFAULT NULL COMMENT 'Номер треккинга',
            MODIFY manager_name VARCHAR(100) DEFAULT NULL COMMENT 'Имя менеджера сопровождающего заказ',
            MODIFY manager_email VARCHAR(254) DEFAULT NULL COMMENT 'Email менеджера сопровождающего заказ',
            MODIFY manager_phone VARCHAR(20) DEFAULT NULL COMMENT 'Телефон менеджера сопровождающего заказ',
            MODIFY carrier_name VARCHAR(50) DEFAULT NULL COMMENT 'Название транспортной компании',
            MODIFY carrier_contact_data VARCHAR(255) DEFAULT NULL COMMENT 'Контактные данные транспортной компании',
            MODIFY locale VARCHAR(5) NOT NULL COMMENT 'локаль из которой был оформлен заказ',
            MODIFY cur_rate NUMERIC(12, 6) NOT NULL DEFAULT '1.000000' COMMENT 'курс на момент оплаты',
            MODIFY currency CHAR(3) NOT NULL DEFAULT 'EUR' COMMENT 'валюта при которой был оформлен заказ (ISO 4217)',
            MODIFY measure VARCHAR(3) NOT NULL DEFAULT 'm' COMMENT 'ед. изм. в которой был оформлен заказ',
            MODIFY name VARCHAR(200) NOT NULL COMMENT 'Название заказа',
            MODIFY description VARCHAR(1000) DEFAULT NULL COMMENT 'Дополнительная информация',
            MODIFY create_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Дата создания',
            MODIFY update_date DATETIME DEFAULT NULL COMMENT 'Дата изменения',
            MODIFY warehouse_data JSON DEFAULT NULL COMMENT 'Данные склада: адрес, название, часы работы',
            MODIFY step SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Шаг оформления заказа',
            MODIFY address_equal TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Адреса плательщика и получателя совпадают',
            MODIFY bank_transfer_requested TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Запрашивался ли счет на банковский перевод',
            MODIFY accept_pay TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Если true то заказ отправлен в работу',
            MODIFY cancel_date DATETIME DEFAULT NULL COMMENT 'Конечная дата согласования сроков поставки',
            MODIFY weight_gross NUMERIC(12, 3) DEFAULT NULL COMMENT 'Общий вес брутто заказа, кг',
            MODIFY product_review TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Оставлен отзыв по коллекциям в заказе',
            MODIFY mirror SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Метка зеркала на котором создается заказ',
            MODIFY process TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'метка массовой обработки',
            MODIFY fact_date DATETIME DEFAULT NULL COMMENT 'Фактическая дата поставки',
            MODIFY entrance_review SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Фиксирует вход клиента на страницу отзыва и последующие клики',
            MODIFY payment_euro TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Если true, то оплату посчитать в евро',
            MODIFY spec_price TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'установлена спец цена по заказу',
            MODIFY show_msg TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Показывать спец. сообщение',
            MODIFY delivery_price_euro NUMERIC(12, 2) DEFAULT NULL COMMENT 'Стоимость доставки в евро',
            MODIFY address_payer INT UNSIGNED DEFAULT NULL COMMENT 'ID адреса плательщика',
            MODIFY sending_date DATETIME DEFAULT NULL COMMENT 'Расчетная дата поставки',
            MODIFY delivery_calculate_type SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Тип расчета: 0 - ручной, 1 - автоматический',
            MODIFY full_payment_date DATE DEFAULT NULL COMMENT 'Дата полной оплаты заказа',
            MODIFY bank_details LONGTEXT DEFAULT NULL COMMENT 'Реквизиты банка для возврата средств',
            MODIFY delivery_apartment_office VARCHAR(30) DEFAULT NULL COMMENT 'Квартира/офис'");
        $this->addSql('ALTER TABLE orders
            ADD UNIQUE INDEX uniq_orders_hash (hash),
            ADD UNIQUE INDEX uniq_orders_number (number),
            ADD INDEX idx_orders_user (user_id),
            ADD INDEX idx_orders_token (token),
            ADD INDEX idx_orders_email (email),
            ADD INDEX idx_orders_delivery_country (delivery_country),
            ADD INDEX idx_orders_create_date_status (create_date, status),
            ADD CONSTRAINT chk_orders_discount CHECK (discount IS NULL OR discount <= 100),
            ADD CONSTRAINT chk_orders_cur_rate CHECK (cur_rate > 0)');

        $this->addSql('ALTER TABLE orders_article ENGINE = InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, AVG_ROW_LENGTH = 0');
        $this->addSql("ALTER TABLE orders_article
            MODIFY id INT UNSIGNED AUTO_INCREMENT NOT NULL,
            MODIFY orders_id INT UNSIGNED NOT NULL,
            MODIFY article_id INT UNSIGNED NOT NULL COMMENT 'ID артикула',
            MODIFY amount NUMERIC(12, 3) NOT NULL COMMENT 'количество артикулов в ед. измерения',
            MODIFY price NUMERIC(12, 2) NOT NULL COMMENT 'Цена на момент оплаты заказа',
            MODIFY price_eur NUMERIC(12, 2) DEFAULT NULL COMMENT 'Цена в Евро по заказу',
            MODIFY currency CHAR(3) DEFAULT NULL COMMENT 'Валюта для которой установлена цена',
            MODIFY measure VARCHAR(3) DEFAULT NULL COMMENT 'Ед. изм. для которой установлена цена',
            MODIFY delivery_time_min DATE DEFAULT NULL COMMENT 'Минимальный срок доставки',
            MODIFY delivery_time_max DATE DEFAULT NULL COMMENT 'Максимальный срок доставки',
            MODIFY weight NUMERIC(12, 3) NOT NULL COMMENT 'вес упаковки, кг',
            MODIFY multiple_pallet SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Кратность палете, 1 - кратно упаковке, 2 - кратно палете, 3 - не меньше палеты',
            MODIFY packaging_count NUMERIC(12, 3) NOT NULL COMMENT 'Количество кратно которому можно добавлять товар в заказ',
            MODIFY pallet NUMERIC(12, 3) NOT NULL COMMENT 'количество в палете на момент заказа',
            MODIFY packaging NUMERIC(12, 3) NOT NULL COMMENT 'количество в упаковке',
            MODIFY swimming_pool TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Плитка специально для бассейна'");
        $this->addSql('ALTER TABLE orders_article
            ADD INDEX idx_orders_article_order (orders_id),
            ADD INDEX idx_orders_article_article (article_id),
            ADD CONSTRAINT fk_orders_article_order FOREIGN KEY (orders_id) REFERENCES orders (id) ON DELETE CASCADE,
            ADD CONSTRAINT chk_orders_article_amount CHECK (amount > 0),
            ADD CONSTRAINT chk_orders_article_price CHECK (price >= 0)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE orders_article DROP FOREIGN KEY fk_orders_article_order');
        $this->addSql('ALTER TABLE orders_article
            DROP CHECK chk_orders_article_amount,
            DROP CHECK chk_orders_article_price,
            DROP INDEX idx_orders_article_order,
            DROP INDEX idx_orders_article_article');
        $this->addSql('ALTER TABLE orders
            DROP CHECK chk_orders_discount,
            DROP CHECK chk_orders_cur_rate,
            DROP INDEX uniq_orders_hash,
            DROP INDEX uniq_orders_number,
            DROP INDEX idx_orders_user,
            DROP INDEX idx_orders_token,
            DROP INDEX idx_orders_email,
            DROP INDEX idx_orders_delivery_country,
            DROP INDEX idx_orders_create_date_status');

        $this->addSql("ALTER TABLE orders
            MODIFY id int auto_increment,
            MODIFY hash varchar(32) not null comment 'hash заказа',
            MODIFY user_id int null,
            MODIFY token varchar(64) not null comment 'уникальный хеш пользователя',
            MODIFY number varchar(10) null comment 'Номер заказа',
            MODIFY status int default 1 not null comment 'Статус заказа',
            MODIFY email varchar(100) null comment 'контактный E-mail',
            MODIFY vat_type int default 0 not null comment 'Частное лицо или плательщик НДС',
            MODIFY vat_number varchar(100) null comment 'НДС-номер',
            MODIFY tax_number varchar(50) null comment 'Индивидуальный налоговый номер налогоплательщика',
            MODIFY discount smallint null comment 'Процент скидки',
            MODIFY delivery double null comment 'Стоимость доставки',
            MODIFY delivery_type smallint default 0 null comment 'Тип доставки: 0 - адрес клинта, 1 - адрес склада',
            MODIFY delivery_time_min date null comment 'Минимальный срок доставки',
            MODIFY delivery_time_max date null comment 'Максимальный срок доставки',
            MODIFY delivery_time_confirm_min date null comment 'Минимальный срок доставки подтверждённый производителем',
            MODIFY delivery_time_confirm_max date null comment 'Максимальный срок доставки подтверждённый производителем',
            MODIFY delivery_time_fast_pay_min date null comment 'Минимальный срок доставки',
            MODIFY delivery_time_fast_pay_max date null comment 'Максимальный срок доставки',
            MODIFY delivery_old_time_min date null comment 'Прошлый минимальный срок доставки',
            MODIFY delivery_old_time_max date null comment 'Прошлый максимальный срок доставки',
            MODIFY delivery_index varchar(20) null,
            MODIFY delivery_country int null,
            MODIFY delivery_region varchar(50) null,
            MODIFY delivery_city varchar(200) null,
            MODIFY delivery_address varchar(300) null,
            MODIFY delivery_building varchar(200) null,
            MODIFY delivery_phone_code varchar(20) null,
            MODIFY delivery_phone varchar(20) null,
            MODIFY sex smallint null comment 'Пол клиента',
            MODIFY client_name varchar(255) null comment 'Имя клиента',
            MODIFY client_surname varchar(255) null comment 'Фамилия клиента',
            MODIFY company_name varchar(255) null comment 'Название компании',
            MODIFY pay_type smallint not null comment 'Выбранный тип оплаты',
            MODIFY pay_date_execution datetime null comment 'Дата до которой действует текущая цена заказа',
            MODIFY offset_date datetime null comment 'Дата сдвига предполагаемого расчета доставки',
            MODIFY offset_reason smallint null comment 'тип причина сдвига сроков 1 - каникулы на фабрике, 2 - фабрика уточняет сроки пр-ва, 3 - другое',
            MODIFY proposed_date datetime null comment 'Предполагаемая дата поставки',
            MODIFY ship_date datetime null comment 'Предполагаемая дата отгрузки',
            MODIFY tracking_number varchar(50) null comment 'Номер треккинга',
            MODIFY manager_name varchar(20) null comment 'Имя менеджера сопровождающего заказ',
            MODIFY manager_email varchar(30) null comment 'Email менеджера сопровождающего заказ',
            MODIFY manager_phone varchar(20) null comment 'Телефон менеджера сопровождающего заказ',
            MODIFY carrier_name varchar(50) null comment 'Название транспортной компании',
            MODIFY carrier_contact_data varchar(255) null comment 'Контактные данные транспортной компании',
            MODIFY locale varchar(5) not null comment 'локаль из которой был оформлен заказ',
            MODIFY cur_rate double default 1 null comment 'курс на момент оплаты',
            MODIFY currency varchar(3) default 'EUR' not null comment 'валюта при которой был оформлен заказ',
            MODIFY measure varchar(3) default 'm' not null comment 'ед. изм. в которой был оформлен заказ',
            MODIFY name varchar(200) not null comment 'Название заказа',
            MODIFY description varchar(1000) null comment 'Дополнительная информация',
            MODIFY create_date datetime not null comment 'Дата создания',
            MODIFY update_date datetime null comment 'Дата изменения',
            MODIFY warehouse_data longtext null comment 'Данные склада: адрес, название, часы работы',
            MODIFY step smallint default 1 not null comment 'если true то заказ не будет сброшен в следствии изменений',
            MODIFY address_equal tinyint(1) default 1 null comment 'Адреса плательщика и получателя совпадают (false - разные, true - одинаковые )',
            MODIFY bank_transfer_requested tinyint(1) null comment 'Запрашивался ли счет на банковский перевод',
            MODIFY accept_pay tinyint(1) null comment 'Если true то заказ отправлен в работу',
            MODIFY cancel_date datetime null comment 'Конечная дата согласования сроков поставки',
            MODIFY weight_gross double null comment 'Общий вес брутто заказа',
            MODIFY product_review tinyint(1) null comment 'Оставлен отзыв по коллекциям в заказе',
            MODIFY mirror smallint null comment 'Метка зеркала на котором создается заказ',
            MODIFY process tinyint(1) null comment 'метка массовой обработки',
            MODIFY fact_date datetime null comment 'Фактическая дата поставки',
            MODIFY entrance_review smallint null comment 'Фиксирует вход клиента на страницу отзыва и последующие клики',
            MODIFY payment_euro tinyint(1) default 0 null comment 'Если true, то оплату посчитать в евро',
            MODIFY spec_price tinyint(1) null comment 'установлена спец цена по заказу',
            MODIFY show_msg tinyint(1) null comment 'Показывать спец. сообщение',
            MODIFY delivery_price_euro double null comment 'Стоимость доставки в евро',
            MODIFY address_payer int null,
            MODIFY sending_date datetime null comment 'Расчетная дата поставки',
            MODIFY delivery_calculate_type smallint default 0 null comment 'Тип расчета: 0 - ручной, 1 - автоматический',
            MODIFY full_payment_date date null comment 'Дата полной оплаты заказа',
            MODIFY bank_details longtext null comment 'Реквизиты банка для возврата средств',
            MODIFY delivery_apartment_office varchar(30) null comment 'Квартира/офис',
            COMMENT = 'Хранит информацию о заказах', AVG_ROW_LENGTH = 2209");
        $this->addSql("ALTER TABLE orders_article
            MODIFY id int auto_increment,
            MODIFY orders_id int null,
            MODIFY article_id int null comment 'ID коллекции',
            MODIFY amount double not null comment 'количество артикулов в ед. измерения',
            MODIFY price double not null comment 'Цена на момент оплаты заказа',
            MODIFY price_eur double null comment 'Цена в Евро по заказу',
            MODIFY currency varchar(3) null comment 'Валюта для которой установлена цена',
            MODIFY measure varchar(2) null comment 'Ед. изм. для которой установлена цена',
            MODIFY delivery_time_min date null comment 'Минимальный срок доставки',
            MODIFY delivery_time_max date null comment 'Максимальный срок доставки',
            MODIFY weight double not null comment 'вес упаковки',
            MODIFY multiple_pallet smallint null comment 'Кратность палете, 1 - кратно упаковке, 2 - кратно палете, 3 - не меньше палеты',
            MODIFY packaging_count double not null comment 'Количество кратно которому можно добавлять товар в заказ',
            MODIFY pallet double not null comment 'количество в палете на момент заказа',
            MODIFY packaging double not null comment 'количество в упаковке',
            MODIFY swimming_pool tinyint(1) default 0 not null comment 'Плитка специально для бассейна',
            COMMENT = 'Хранит информацию об артикулах заказа', AVG_ROW_LENGTH = 121");

        $this->addSql('CREATE INDEX IDX_1 ON orders (delivery_country)');
        $this->addSql('CREATE INDEX IDX_2 ON orders (user_id)');
        $this->addSql('CREATE INDEX IDX_3 ON orders (create_date)');
        $this->addSql('CREATE INDEX IDX_4 ON orders (create_date, status)');
        $this->addSql('CREATE INDEX IDX_5 ON orders (hash)');
        $this->addSql('CREATE INDEX IDX_318C0B7C7294869C ON orders_article (article_id)');
        $this->addSql('CREATE INDEX IDX_318C0B7C7FC358ED ON orders_article (orders_id)');
    }
}
