<?php

declare(strict_types=1);

const SITE_NAME = 'Black Service';
const SITE_DESCRIPTION = 'Black Service в Донском: диагностика перед ремонтом, согласование работ и запись на ремонт двигателя, КПП, тормозов, подвески, антикор и шиномонтаж.';
const LEADS_EMAIL = 'CHANGE_ME@example.com';
const PHONE = '+7 (953) 182-71-60';
const PHONE_TEL = '+79531827160';
const ADDRESS = 'Тульская область, Донской, Советская улица, 2А';
const WORKING_HOURS = 'Ежедневно 10:00–21:00';
const YANDEX_MAPS_URL = 'https://yandex.ru/maps/org/black_service/202409767598/';
const VK_URL = '';
const LEADS_CSV_PATH = __DIR__ . '/storage/leads.csv';
const RATE_LIMIT_SECONDS = 15;

function is_email_configured(): bool
{
    return LEADS_EMAIL !== '' && !str_starts_with(LEADS_EMAIL, 'CHANGE_ME');
}
