<?php

session_start();
date_default_timezone_set('Europe/Istanbul');

define('SUBS_FILE', __DIR__ . '/data/subscriptions.json');
define('USERS_FILE', __DIR__ . '/data/users.json');

const PERIODS = ['monthly' => 'Aylık', 'yearly' => 'Yıllık'];
const CURRENCIES = ['TRY', 'USD', 'EUR'];
const CATEGORIES = ['Eğlence', 'Konut', 'Fatura', 'Yazılım', 'Sağlık', 'Eğitim', 'Diğer'];
// Demo kurları: 1 birim kaç TRY
const RATES = ['TRY' => 1, 'USD' => 40, 'EUR' => 44];

function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Giriş yapılmamışsa login sayfasına gönder
function check_login()
{
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function set_message($type, $text)
{
    $_SESSION['message'] = ['type' => $type, 'text' => $text];
}


function read_json($file)
{
    if (!file_exists($file)) {
        return [null, 'Dosya bulunamadı: ' . basename($file)];
    }
    $data = json_decode(file_get_contents($file), true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        return [null, 'JSON dosyası bozuk: ' . basename($file) . ' (' . json_last_error_msg() . ')'];
    }
    return [$data, ''];
}

function save_json($file, $data)
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($file, $json, LOCK_EX) !== false;
}


function find_index($list, $id)
{
    foreach ($list as $index => $item) {
        if ($item['id'] === $id) {
            return $index;
        }
    }
    return -1;
}

function days_left($date)
{
    $today = new DateTime('today');
    $target = new DateTime($date);
    return (int) $today->diff($target)->format('%r%a');
}


function add_period($date, $period)
{
    $d = new DateTime($date);
    $day = (int) $d->format('j');
    $d->modify('first day of this month');
    $d->modify($period == 'yearly' ? '+1 year' : '+1 month');
    if ($day > (int) $d->format('t')) { 
        $day = (int) $d->format('t');
    }
    $d->setDate((int) $d->format('Y'), (int) $d->format('n'), $day);
    return $d->format('Y-m-d');
}

function days_text($left)
{
    if ($left < 0) {
        return abs($left) . ' gün gecikti';
    }
    return $left == 0 ? 'Bugün' : $left . ' gün kaldı';
}


function validate_subscription($data)
{
    $errors = [];

    
    if (!preg_match('/^[\p{L}0-9 .\-()&+]{2,60}$/u', trim($data['name']))) {
        $errors['name'] = 'Ad 2-60 karakter olmalı ve özel karakter içermemelidir.';
    }
    if (!in_array($data['category'], CATEGORIES)) {
        $errors['category'] = 'Geçerli bir kategori seçin.';
    }
    $amount = str_replace(',', '.', trim($data['amount']));
    if ($amount === '') {
        $errors['amount'] = 'Tutar boş bırakılamaz.';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $errors['amount'] = 'Tutar sıfırdan büyük bir sayı olmalıdır.';
    }
    if (!in_array($data['currency'], CURRENCIES)) {
        $errors['currency'] = 'Geçerli bir para birimi seçin (TRY, USD, EUR).';
    }
    if (!array_key_exists($data['period'], PERIODS)) {
        $errors['period'] = 'Periyot Aylık veya Yıllık olmalıdır.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $data['next_payment_date']);
    if ($data['next_payment_date'] === '') {
        $errors['next_payment_date'] = 'Ödeme tarihi boş bırakılamaz.';
    } elseif (!$d || $d->format('Y-m-d') !== $data['next_payment_date']) {
        $errors['next_payment_date'] = 'Geçerli bir tarih girin.';
    }
    if (!ctype_digit($data['remind_days']) || (int) $data['remind_days'] > 60) {
        $errors['remind_days'] = 'Hatırlatma günü 0 ile 60 arasında bir tam sayı olmalıdır.';
    }
    return $errors;
}
