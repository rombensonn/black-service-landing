<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$formErrors = $_SESSION['form_errors'] ?? [];
$formOld = $_SESSION['form_old'] ?? [];
$formSuccess = $_SESSION['form_success'] ?? '';
unset($_SESSION['form_errors'], $_SESSION['form_old'], $_SESSION['form_success']);

$services = [
    [
        'name' => 'Компьютерная диагностика',
        'price' => 'от 600 ₽',
        'summary' => 'Считываем ошибки и проверяем электронные системы, чтобы не менять детали наугад.',
        'situations' => 'Горит Check Engine, машина теряет тягу, плавают обороты, появились ошибки после ремонта или покупки.',
        'why' => 'Получите понятное объяснение: что сломалось, чем это грозит и с чего лучше начать.',
    ],
    [
        'name' => 'Эндоскопия двигателя',
        'price' => 'от 400 ₽',
        'summary' => 'Смотрим состояние цилиндров изнутри без разборки двигателя.',
        'situations' => 'Перед покупкой авто, при расходе масла, стуках, перегреве или подозрении на износ.',
        'why' => 'Помогает понять, стоит ли разбирать мотор и какие риски есть до крупных затрат.',
    ],
    [
        'name' => 'Проверка компрессии',
        'price' => 'от 350 ₽',
        'summary' => 'Измеряем компрессию на бензиновых и дизельных авто и связываем результат с симптомами.',
        'situations' => 'Плохой запуск, дым, потеря мощности, неровная работа двигателя.',
        'why' => 'Станет понятнее, искать проблему в моторе, топливной системе или зажигании.',
    ],
    [
        'name' => 'Ремонт тормозной системы',
        'price' => 'от 1 000 ₽',
        'summary' => 'Диагностика, замена колодок и дисков, обслуживание суппортов, прокачка системы.',
        'situations' => 'Скрип, вибрация, длинный ход педали, неравномерное торможение или перегрев.',
        'why' => 'Перед работами покажем, что изношено, и согласуем замену без неожиданных доплат.',
    ],
    [
        'name' => 'Диагностика и ремонт подвески',
        'price' => 'от 800 ₽',
        'summary' => 'Ищем стуки, люфты и износ ходовой, чтобы отделить срочный ремонт от планового.',
        'situations' => 'Стук после зимы, увод автомобиля, вибрации, неравномерный износ резины.',
        'why' => 'Вы понимаете, какие детали менять сейчас, а какие можно оставить под наблюдением.',
    ],
    [
        'name' => 'Капитальный ремонт двигателя',
        'price' => 'от 45 000 ₽',
        'summary' => 'Разборка, дефектовка, ремонт ГБЦ и восстановление мотора после серьезных неисправностей.',
        'situations' => 'Мотор перегревался, ест масло, потерял компрессию, загнуло клапана или был обрыв ГРМ.',
        'why' => 'Начинаем с дефектовки: так понятнее, ремонтировать двигатель или искать другой вариант.',
    ],
    [
        'name' => 'Переборка МКПП',
        'price' => 'от 8 000 ₽',
        'summary' => 'Дефектовка и ремонт механической коробки передач.',
        'situations' => 'Передачи включаются с хрустом, вылетают, появился шум или течь масла.',
        'why' => 'После дефектовки понятно, какие элементы требуют замены и из чего складывается цена.',
    ],
    [
        'name' => 'Антикоррозийная обработка',
        'price' => 'от 15 000 ₽',
        'summary' => 'Обработка днища и скрытых полостей, где коррозия чаще появляется незаметно.',
        'situations' => 'После покупки автомобиля, перед зимой, после кузовного ремонта или для машин с пробегом.',
        'why' => 'Перед работами можно обсудить зоны риска и объём обработки под состояние автомобиля.',
    ],
    [
        'name' => 'Шиномонтаж',
        'price' => 'от 300 ₽',
        'summary' => 'Сезонная переобувка, проверка колес и установка без лишнего ожидания по записи.',
        'situations' => 'Смена сезона, прокол, вибрация на скорости, подготовка к поездке.',
        'why' => 'Удобно заехать вечером: сервис открыт ежедневно до 21:00.',
    ],
    [
        'name' => 'Сварочные работы',
        'price' => 'от 1 600 ₽',
        'summary' => 'Мелкие и нестандартные сварочные работы, ремонт выхлопной системы.',
        'situations' => 'Прогорела труба, нужен ремонт креплений, нестандартная доработка или восстановление узла.',
        'why' => 'Оценим, можно ли восстановить узел, когда полная замена выглядит слишком дорогой.',
    ],
];

$faqs = [
    [
        'question' => 'Можно ли узнать точную цену по телефону?',
        'answer' => 'По телефону можно сориентировать по базовой услуге и записи. Точную стоимость ремонта называем после осмотра или диагностики, потому что одна и та же жалоба может иметь разные причины.',
    ],
    [
        'question' => 'Что происходит после заявки?',
        'answer' => 'Мастер-приемщик связывается с вами, уточняет симптомы, подбирает удобное время и подсказывает, с какой проверки лучше начать.',
    ],
    [
        'question' => 'Если после диагностики ремонт окажется дорогим?',
        'answer' => 'Сначала обсуждаем найденную причину, объём работ и варианты. Вы принимаете решение до начала ремонта.',
    ],
    [
        'question' => 'Можно приехать только на проверку перед покупкой авто?',
        'answer' => 'Да. Для этого подходят компьютерная диагностика, эндоскопия двигателя и проверка компрессии.',
    ],
    [
        'question' => 'Что подготовить перед визитом?',
        'answer' => 'Достаточно описать симптомы: когда начались, при какой скорости или температуре проявляются, были ли недавние ремонты или ошибки на панели.',
    ],
];

$galleryPhotos = [
    [
        'src' => 'assets/img/gallery/workshop-gallery-01.webp',
        'width' => 1280,
        'height' => 960,
        'alt' => 'Въезд и рабочая зона автосервиса Black Service',
    ],
    [
        'src' => 'assets/img/gallery/workshop-gallery-02.webp',
        'width' => 960,
        'height' => 1280,
        'alt' => 'Фото автомобиля и зоны обслуживания Black Service',
    ],
    [
        'src' => 'assets/img/gallery/workshop-gallery-03.webp',
        'width' => 1280,
        'height' => 960,
        'alt' => 'Фото ремонтной зоны Black Service в Донском',
    ],
    [
        'src' => 'assets/img/gallery/workshop-gallery-04.webp',
        'width' => 960,
        'height' => 1280,
        'alt' => 'Фото оборудования и рабочего места автосервиса Black Service',
    ],
    [
        'src' => 'assets/img/gallery/workshop-gallery-05.webp',
        'width' => 1280,
        'height' => 960,
        'alt' => 'Фото автомобиля в автосервисе Black Service',
    ],
    [
        'src' => 'assets/img/gallery/workshop-gallery-06.webp',
        'width' => 960,
        'height' => 1280,
        'alt' => 'Зона ремонта Black Service с подъемниками',
    ],
    [
        'src' => 'assets/img/gallery/workshop-gallery-07.webp',
        'width' => 1280,
        'height' => 960,
        'alt' => 'Фото сервиса Black Service на Советской улице в Донском',
    ],
    [
        'src' => 'assets/img/gallery/workshop-gallery-08.webp',
        'width' => 1280,
        'height' => 960,
        'alt' => 'Территория автосервиса Black Service зимой',
    ],
];

$serviceNames = array_map(static fn (array $service): string => $service['name'], $services);

$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'AutoRepair',
    'name' => SITE_NAME,
    'description' => SITE_DESCRIPTION,
    'telephone' => PHONE,
    'url' => YANDEX_MAPS_URL,
    'address' => [
        '@type' => 'PostalAddress',
        'addressCountry' => 'RU',
        'addressRegion' => 'Тульская область',
        'addressLocality' => 'Донской',
        'streetAddress' => 'Советская улица, 2А',
    ],
    'geo' => [
        '@type' => 'GeoCoordinates',
        'latitude' => 53.967224,
        'longitude' => 38.342890,
    ],
    'openingHoursSpecification' => array_map(static fn (string $day): array => [
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => $day,
        'opens' => '10:00',
        'closes' => '21:00',
    ], ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']),
    'aggregateRating' => [
        '@type' => 'AggregateRating',
        'ratingValue' => '5.0',
        'ratingCount' => '229',
        'reviewCount' => '151',
        'bestRating' => '5',
    ],
    'makesOffer' => array_map(static fn (string $service): array => [
        '@type' => 'Offer',
        'itemOffered' => [
            '@type' => 'Service',
            'name' => $service,
        ],
    ], $serviceNames),
];
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Black Service - диагностика и ремонт авто в Донском без ремонта наугад</title>
    <meta name="description" content="Black Service в Донском: сначала диагностика и согласование работ, затем ремонт двигателя, КПП, тормозов, подвески, антикор и шиномонтаж. Рейтинг 5,0, ежедневно 10:00-21:00.">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Black Service - автосервис в Донском">
    <meta property="og:description" content="Диагностика перед ремонтом, согласование объёма работ и запись ежедневно до 21:00.">
    <meta property="og:image" content="assets/img/gallery/workshop-gallery-01.webp">
    <meta name="theme-color" content="#08D9D6">
    <link rel="preload" href="assets/img/gallery/workshop-gallery-01.webp" as="image">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css?v=20260624-8">
    <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?></script>
</head>
<body>
    <a class="skip-link" href="#main">Перейти к содержимому</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="#top" aria-label="Black Service">
                <span class="brand-mark">BS</span>
                <span>
                    <strong>Black Service</strong>
                    <small>Автосервис в Донском</small>
                </span>
            </a>
            <nav class="main-nav" aria-label="Основная навигация">
                <a href="#services">Услуги</a>
                <a href="#trust">Отзывы</a>
                <a href="#gallery">Фото</a>
                <a href="#faq">Вопросы</a>
                <a href="#contacts">Контакты</a>
            </nav>
            <a class="header-phone" href="#request">Записаться на диагностику</a>
        </div>
    </header>

    <main id="main">
        <section class="hero" id="top">
            <div class="container hero-grid">
                <div class="hero-content">
                    <p class="eyebrow">Для владельцев авто, которым нужна понятная причина поломки</p>
                    <h1>Black Service: диагностика и ремонт авто в Донском без ремонта наугад</h1>
                    <p class="hero-lead">Сначала проверяем симптомы, объясняем причину и согласовываем объём работ. После этого ремонтируем двигатель, КПП, тормоза, подвеску, выхлоп или делаем обслуживание.</p>
                    <div class="hero-actions" aria-label="Основные действия">
                        <a class="btn btn-primary" href="#request">Записаться на диагностику</a>
                        <a class="btn btn-secondary" href="tel:<?= e(PHONE_TEL) ?>">Позвонить мастеру</a>
                    </div>
                </div>
                <figure class="hero-media">
                    <img src="assets/img/gallery/workshop-gallery-01.webp" width="1280" height="960" alt="Рабочая зона автосервиса Black Service с автомобилем на обслуживании">
                    <figcaption>
                        <span>Диагностика перед ремонтом</span>
                        <strong>Ежедневно до 21:00</strong>
                    </figcaption>
                </figure>
                <dl class="hero-stats" aria-label="Факты о сервисе">
                    <div>
                        <dt>5,0</dt>
                        <dd>рейтинг клиентов</dd>
                    </div>
                    <div>
                        <dt>151</dt>
                        <dd>отзыв клиента</dd>
                    </div>
                    <div>
                        <dt>10:00-21:00</dt>
                        <dd>ежедневно</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="services section" id="services" aria-labelledby="services-title">
            <div class="container">
                <div class="section-heading">
                    <p class="eyebrow">Услуги</p>
                    <h2 id="services-title">Выберите, с чем приехать: от проверки ошибки до ремонта двигателя</h2>
                    <p>Если точная причина неизвестна, начните с диагностики. После проверки мастер объяснит, что найдено, какие работы нужны и от чего зависит цена.</p>
                </div>

                <div class="services-grid">
                    <?php foreach ($services as $service): ?>
                        <article class="service-card">
                            <div class="service-card-top">
                                <h3><?= e($service['name']) ?></h3>
                                <span><?= e($service['price']) ?></span>
                            </div>
                            <p><?= e($service['summary']) ?></p>
                            <dl>
                                <div>
                                    <dt>Когда обращаться</dt>
                                    <dd><?= e($service['situations']) ?></dd>
                                </div>
                                <div>
                                    <dt>Что получите</dt>
                                    <dd><?= e($service['why']) ?></dd>
                                </div>
                            </dl>
                            <a href="#request" data-service="<?= e($service['name']) ?>">Оставить заявку</a>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="section-cta">
                    <div>
                        <h3>Не знаете, какую услугу выбрать?</h3>
                        <p>Опишите симптом: ошибка на панели, стук, вибрация, плохой запуск, дым или потеря тяги. Мастер подскажет, с какой проверки начать, чтобы не оплачивать лишние работы.</p>
                    </div>
                    <a class="btn btn-primary" href="#request">Задать вопрос по машине</a>
                </div>
            </div>
        </section>

        <section class="diagnostic section" aria-labelledby="diagnostic-title">
            <div class="container diagnostic-grid">
                <div class="section-heading compact">
                    <p class="eyebrow">Ситуация клиента</p>
                    <h2 id="diagnostic-title">Когда машина ведёт себя странно, сначала важно найти причину</h2>
                    <p>Одинаковый симптом может означать разные неисправности. Поэтому безопаснее начать с проверки, а не с покупки деталей и ремонта «на всякий случай».</p>
                </div>
                <div class="symptom-grid" aria-label="Симптомы для обращения">
                    <article>
                        <span>01</span>
                        <h3>Горит ошибка или пропала тяга</h3>
                        <p>Проверим электронные системы и объясним, какая ошибка критична, а с чем можно ехать дальше.</p>
                    </article>
                    <article>
                        <span>02</span>
                        <h3>Появился стук, скрип или вибрация</h3>
                        <p>Осмотрим подвеску, тормоза и узлы, которые чаще дают похожие симптомы.</p>
                    </article>
                    <article>
                        <span>03</span>
                        <h3>Есть подозрение на мотор или КПП</h3>
                        <p>Начнём с диагностики, компрессии, эндоскопии или дефектовки, чтобы понять масштаб ремонта.</p>
                    </article>
                    <article>
                        <span>04</span>
                        <h3>Нужно понять состояние перед покупкой</h3>
                        <p>Можно приехать на отдельную проверку без ремонта, чтобы оценить риски до сделки.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="trust section" id="trust" aria-labelledby="trust-title">
            <div class="container trust-grid">
                <div>
                    <p class="eyebrow">Доказательства</p>
                    <h2 id="trust-title">Перед визитом понятно, с каким сервисом вы связываетесь</h2>
                    <p>У Black Service есть рабочая зона с подъёмниками, ежедневный график, фотографии мастерской и отзывы клиентов. Перед звонком можно оценить место, услуги и удобство визита.</p>
                    <div class="trust-metrics">
                        <div><strong>5,0</strong><span>рейтинг клиентов</span></div>
                        <div><strong>151</strong><span>отзыв о сервисе</span></div>
                        <div><strong>10:00-21:00</strong><span>каждый день</span></div>
                        <div><strong>2А</strong><span>Советская улица</span></div>
                    </div>
                </div>
                <div class="reviews proof-cards" aria-label="Что подтверждает выбор">
                    <blockquote>
                        <p>На фото видно въезд, подъёмники, рабочие места и автомобили на обслуживании.</p>
                        <cite>Можно заранее оценить место</cite>
                    </blockquote>
                    <blockquote>
                        <p>Указаны категории «автосервис/автотехцентр» и «студия тюнинга», а не только одна узкая услуга.</p>
                        <cite>Подходит для диагностики и ремонта</cite>
                    </blockquote>
                    <blockquote>
                        <p>График каждый день с 10:00 до 21:00 удобен, если машину сложно оставить в рабочее время.</p>
                        <cite>Можно записаться на вечер</cite>
                    </blockquote>
                </div>
            </div>
            <div class="container">
                <div class="section-cta section-cta-tight">
                    <div>
                        <h3>Хотите сначала понять примерный порядок работ?</h3>
                        <p>Оставьте телефон и коротко опишите проблему. Вам подскажут, нужна ли диагностика, осмотр или можно сразу записаться на конкретную услугу.</p>
                    </div>
                    <a class="btn btn-primary" href="#request">Получить следующий шаг</a>
                </div>
            </div>
        </section>

        <section class="benefits section" aria-labelledby="benefits-title">
            <div class="container">
                <div class="section-heading compact">
                    <p class="eyebrow">Что снижает риск для клиента</p>
                    <h2 id="benefits-title">Перед ремонтом становится понятно, что делают и за что вы платите</h2>
                </div>
                <div class="benefit-grid">
                    <article>
                        <h3>Не начинаем с замены деталей</h3>
                        <p>Сначала проверяем симптомы и ищем причину. Это снижает риск оплатить работу, которая не решит проблему.</p>
                    </article>
                    <article>
                        <h3>Можно приехать с непонятной поломкой</h3>
                        <p>Работаем с двигателем, КПП, тормозами, подвеской, выхлопом, карданными валами и дизельными авто.</p>
                    </article>
                    <article>
                        <h3>Есть вечернее окно для визита</h3>
                        <p>Сервис открыт ежедневно с 10:00 до 21:00. Можно записаться и приехать после работы.</p>
                    </article>
                    <article>
                        <h3>Цена обсуждается до ремонта</h3>
                        <p>После осмотра согласуем объём работ. Оплата возможна наличными, картой, переводом или кредитной картой.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="process section" aria-labelledby="process-title">
            <div class="container process-grid">
                <div class="section-heading compact">
                    <p class="eyebrow">Что будет после обращения</p>
                    <h2 id="process-title">Путь без сюрпризов: вопрос, диагностика, согласование, ремонт</h2>
                </div>
                <ol class="steps">
                    <li><strong>Вы описываете симптом</strong><span>Телефон, услуга и короткое описание: стук, ошибка, вибрация, плохой запуск или другая проблема.</span></li>
                    <li><strong>Мастер задаёт 2-3 вопроса</strong><span>Когда проявляется неисправность, что уже ремонтировали, удобно ли приехать на диагностику.</span></li>
                    <li><strong>Причину проверяют на месте</strong><span>После осмотра объясняют, что найдено, какие работы нужны и какие есть варианты.</span></li>
                    <li><strong>Ремонт начинается после согласования</strong><span>Вы понимаете объём, стоимость и следующий шаг до начала работ.</span></li>
                </ol>
            </div>
        </section>

        <section class="gallery section" id="gallery" aria-labelledby="gallery-title">
            <div class="container">
                <div class="section-heading">
                    <p class="eyebrow">Фото и место</p>
                    <h2 id="gallery-title">Посмотрите мастерскую до визита</h2>
                    <p>На фото видно въезд, рабочую зону, подъёмники и автомобили на обслуживании. Так проще понять, куда вы приезжаете и как выглядит сервис.</p>
                </div>
                <div class="gallery-grid">
                    <?php foreach ($galleryPhotos as $photo): ?>
                        <figure class="gallery-item">
                            <img src="<?= e($photo['src']) ?>" width="<?= e((string)$photo['width']) ?>" height="<?= e((string)$photo['height']) ?>" alt="<?= e($photo['alt']) ?>" loading="lazy">
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="faq section" id="faq" aria-labelledby="faq-title">
            <div class="container">
                <div class="section-heading">
                    <p class="eyebrow">Вопросы до записи</p>
                    <h2 id="faq-title">Что важно понять до визита в сервис</h2>
                    <p>Ответы помогают заранее снять главные сомнения: сколько это может стоить, что будет после заявки и можно ли начать только с проверки.</p>
                </div>
                <div class="faq-list">
                    <?php foreach ($faqs as $faq): ?>
                        <details>
                            <summary><?= e($faq['question']) ?></summary>
                            <p><?= e($faq['answer']) ?></p>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="contacts section" id="contacts" aria-labelledby="contacts-title">
            <div class="container contact-grid">
                <div>
                    <p class="eyebrow">Как добраться</p>
                    <h2 id="contacts-title">Запишитесь заранее и приезжайте на Советскую улицу, 2А</h2>
                    <ul class="contact-list">
                        <li><strong>Адрес</strong><span><?= e(ADDRESS) ?></span></li>
                        <li><strong>Телефон</strong><a href="tel:<?= e(PHONE_TEL) ?>"><?= e(PHONE) ?></a></li>
                        <li><strong>График</strong><span><?= e(WORKING_HOURS) ?></span></li>
                        <li><strong>Остановка рядом</strong><span>Площадь, пешком около 380 м</span></li>
                    </ul>
                    <div class="contact-actions">
                        <a class="btn btn-primary" href="#request">Записаться на диагностику</a>
                        <a class="btn btn-secondary" href="<?= e(YANDEX_MAPS_URL) ?>" target="_blank" rel="noopener">Открыть карту</a>
                    </div>
                </div>
                <a class="map-card" href="<?= e(YANDEX_MAPS_URL) ?>" target="_blank" rel="noopener" aria-label="Открыть Black Service на карте">
                    <span>Донской</span>
                    <strong>Советская ул., 2А</strong>
                    <small>Нажмите, чтобы построить маршрут до сервиса</small>
                </a>
            </div>
        </section>

        <section class="request section" id="request" aria-labelledby="request-title">
            <div class="container request-grid">
                <div>
                    <p class="eyebrow">Запись</p>
                    <h2 id="request-title">Оставьте телефон — уточним симптом и предложим следующий шаг</h2>
                    <p>Не нужно заранее знать точную причину. Напишите, что происходит с автомобилем, а мастер подскажет, нужна ли диагностика и когда можно приехать.</p>
                    <a class="phone-large" href="tel:<?= e(PHONE_TEL) ?>"><?= e(PHONE) ?></a>
                </div>

                <form class="lead-form" action="send.php" method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <div class="hidden-field" aria-hidden="true" hidden>
                        <label for="website">Сайт</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off" aria-hidden="true">
                    </div>

                    <div class="form-status" data-form-status aria-live="polite">
                        <?php if ($formSuccess !== ''): ?>
                            <p class="success-message"><?= e((string)$formSuccess) ?></p>
                        <?php elseif (($formErrors['form'] ?? '') !== ''): ?>
                            <p class="error-message"><?= e((string)$formErrors['form']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="name">Как к вам обращаться</label>
                        <input id="name" name="name" type="text" autocomplete="name" value="<?= e((string)($formOld['name'] ?? '')) ?>" required>
                        <p class="field-error" data-error-for="name"><?= e((string)($formErrors['name'] ?? '')) ?></p>
                    </div>

                    <div class="field">
                        <label for="phone">Телефон, на который перезвонить</label>
                        <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="<?= e((string)($formOld['phone'] ?? '')) ?>" required>
                        <p class="field-error" data-error-for="phone"><?= e((string)($formErrors['phone'] ?? '')) ?></p>
                    </div>

                    <div class="field">
                        <label for="service">С чем нужна помощь</label>
                        <select id="service" name="service">
                            <option value="">Не знаю, нужна диагностика</option>
                            <?php foreach ($serviceNames as $serviceName): ?>
                                <option value="<?= e($serviceName) ?>" <?= (($formOld['service'] ?? '') === $serviceName) ? 'selected' : '' ?>><?= e($serviceName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="message">Что происходит с автомобилем</label>
                        <textarea id="message" name="message" rows="4"><?= e((string)($formOld['message'] ?? '')) ?></textarea>
                    </div>

                    <label class="consent">
                        <input name="consent" type="checkbox" value="1" <?= (($formOld['consent'] ?? '') === '1') ? 'checked' : '' ?> required>
                        <span>Согласен на обработку данных для связи по заявке.</span>
                    </label>
                    <p class="field-error" data-error-for="consent"><?= e((string)($formErrors['consent'] ?? '')) ?></p>

                    <button class="btn btn-primary form-submit" type="submit">Записаться на диагностику</button>
                    <p class="form-note">Перезвоним, зададим 2-3 вопроса по симптомам и согласуем удобное время визита.</p>
                </form>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>© <?= date('Y') ?> Black Service. Автосервис в Донском.</p>
            <a href="<?= e(YANDEX_MAPS_URL) ?>" target="_blank" rel="noopener">Построить маршрут</a>
        </div>
    </footer>

    <div class="mobile-cta" aria-label="Быстрые действия">
        <a href="tel:<?= e(PHONE_TEL) ?>">Позвонить</a>
        <a href="#request">Записаться</a>
    </div>

    <script type="module" src="assets/js/main.js?v=20260624-8"></script>
</body>
</html>
