<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

session_start();

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    return str_contains($accept, 'application/json') || strtolower($requestedWith) === 'xmlhttprequest';
}

function clean_text(string $value, int $maxLength = 500): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    return mb_substr($value, 0, $maxLength);
}

function normalize_phone(string $phone): string
{
    return preg_replace('/[^\d+]/', '', $phone) ?? '';
}

function field_error(array $errors, string $field): string
{
    return $errors[$field] ?? '';
}

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);

    if (wants_json()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if (($payload['ok'] ?? false) === true) {
        $_SESSION['form_success'] = $payload['message'] ?? 'Заявка принята. Мастер свяжется с вами, уточнит симптомы и предложит время визита.';
    } else {
        $_SESSION['form_errors'] = $payload['errors'] ?? ['form' => 'Проверьте данные и попробуйте еще раз.'];
        $_SESSION['form_old'] = $payload['old'] ?? [];
    }

    header('Location: /#request', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respond([
        'ok' => false,
        'errors' => ['form' => 'Отправьте заявку через форму на сайте или позвоните по телефону ' . PHONE . '.'],
        'old' => [],
    ], 405);
}

$name = clean_text((string)($_POST['name'] ?? ''), 120);
$phone = clean_text((string)($_POST['phone'] ?? ''), 40);
$service = clean_text((string)($_POST['service'] ?? ''), 160);
$message = clean_text((string)($_POST['message'] ?? ''), 700);
$website = trim((string)($_POST['website'] ?? ''));
$consent = isset($_POST['consent']);
$csrf = (string)($_POST['csrf_token'] ?? '');

$old = [
    'name' => $name,
    'phone' => $phone,
    'service' => $service,
    'message' => $message,
    'consent' => $consent ? '1' : '',
];

$errors = [];

if ($website !== '') {
    $errors['form'] = 'Заявка не прошла антиспам-проверку. Попробуйте отправить форму ещё раз или позвоните нам.';
}

if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrf)) {
    $errors['form'] = 'Страница была открыта слишком давно. Обновите её и отправьте заявку ещё раз.';
}

$lastSubmit = (int)($_SESSION['last_submit_time'] ?? 0);
if ($lastSubmit > 0 && time() - $lastSubmit < RATE_LIMIT_SECONDS) {
    $errors['form'] = 'Заявка уже отправлена. Если нужно срочно добавить детали, позвоните по телефону ' . PHONE . '.';
}

if ($name === '') {
    $errors['name'] = 'Укажите имя, чтобы мастер понял, как к вам обращаться.';
}

$normalizedPhone = normalize_phone($phone);
$digitsOnly = preg_replace('/\D/', '', $normalizedPhone) ?? '';
if (mb_strlen($digitsOnly) < 10) {
    $errors['phone'] = 'Укажите телефон, по которому можно уточнить симптомы и время визита.';
}

if (!$consent) {
    $errors['consent'] = 'Нужно согласие, чтобы мы могли использовать телефон только для связи по этой заявке.';
}

if ($errors !== []) {
    respond([
        'ok' => false,
        'errors' => $errors,
        'old' => $old,
    ], 422);
}

$createdAt = date('c');
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
$userAgent = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

$lead = [
    'created_at' => $createdAt,
    'name' => $name,
    'phone' => $phone,
    'service' => $service !== '' ? $service : 'Не выбрана',
    'message' => $message,
    'ip' => $clientIp,
    'user_agent' => $userAgent,
];

$storageDir = dirname(LEADS_CSV_PATH);
if (!is_dir($storageDir)) {
    mkdir($storageDir, 0755, true);
}

$csvExists = file_exists(LEADS_CSV_PATH);
$csvHandle = fopen(LEADS_CSV_PATH, 'ab');
if ($csvHandle === false) {
    respond([
        'ok' => false,
        'errors' => ['form' => 'Заявку не удалось сохранить. Позвоните нам по телефону ' . PHONE . ', чтобы записаться напрямую.'],
        'old' => $old,
    ], 500);
}

if (!$csvExists) {
    fputcsv($csvHandle, array_keys($lead), ',', '"', '', "\n");
}
fputcsv($csvHandle, $lead, ',', '"', '', "\n");
fclose($csvHandle);

$mailSent = false;
if (is_email_configured()) {
    $subject = 'Новая заявка с сайта ' . SITE_NAME;
    $body = "Новая заявка с лендинга:\n\n"
        . "Имя: {$name}\n"
        . "Телефон: {$phone}\n"
        . "Услуга: {$lead['service']}\n"
        . "Комментарий: " . ($message !== '' ? $message : 'Не указан') . "\n"
        . "Дата: {$createdAt}\n"
        . "IP: {$clientIp}\n";
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . SITE_NAME . ' <no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '>',
    ];

    $mailSent = mail(LEADS_EMAIL, $subject, $body, implode("\r\n", $headers));
}

$_SESSION['last_submit_time'] = time();
unset($_SESSION['form_old'], $_SESSION['form_errors']);

respond([
    'ok' => true,
    'message' => 'Заявка принята. Мастер свяжется с вами, уточнит симптомы и предложит время визита.',
    'mail_sent' => $mailSent,
]);
