<?php

class Config
{
    // Ваш секретный ключ (из настроек проекта в личном кабинете unitpay.ru )
    const SECRET_KEY = '';
    // Стоимость товара в руб.
    const ITEM_PRICE = 10;
    // Разрешать записывать тестовые платежи в БД
    const ALLOW_TEST_PAYMENTS = false;

    // Таблица начисления товара, например `users`
    const TABLE_ACCOUNT = '';
    // Название поля из таблицы начисления товара по которому производится поиск аккаунта/счета, например `email`
    const TABLE_ACCOUNT_NAME = '';
    // Название поля из таблицы начисления товара которое будет увеличено на количество оплаченого товара, например `sum`, `donate`
    const TABLE_ACCOUNT_DONATE= '';

    // Параметры соединения с БД
    // Хост
    const DB_HOST = 'localhost';
    // Имя пользователя
    const DB_USER = 'homestead';
    // Пароль
    const DB_PASS = 'secret';
    // Название базы
    const DB_NAME = 'base_modul';
    // Номер порта (необязательно)
    const DB_PORT = '';

}