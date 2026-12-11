<?php
// Sil / duraklat-aktif yap / ödendi işlemleri (sadece POST ve giriş şart)
require 'functions.php';
check_login();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit('Bu sayfaya doğrudan girilemez.');
}

$action = $_POST['action'];
$id = $_POST['id'];

list($subs, $error) = read_json(SUBS_FILE);
if ($error != '') {
    set_message('danger', $error);
    header('Location: index.php');
    exit;
}

$index = find_index($subs, $id);
if ($index == -1) { // kayıt yoksa hiçbir şey değiştirme
    set_message('danger', 'Kayıt bulunamadı, veri değiştirilmedi.');
    header('Location: index.php');
    exit;
}

$name = $subs[$index]['name'];

if ($action == 'delete') {
    array_splice($subs, $index, 1);
    $text = $name . ' silindi.';
} elseif ($action == 'toggle') {
    if ($subs[$index]['status'] == 'active') {
        $subs[$index]['status'] = 'paused';
        $text = $name . ' duraklatıldı.';
    } else {
        $subs[$index]['status'] = 'active';
        $text = $name . ' tekrar aktif yapıldı.';
    }
} elseif ($action == 'paid') {
    if ($subs[$index]['status'] != 'active') {
        set_message('danger', 'Duraklatılmış kayıt için ödeme işlenemez.');
        header('Location: index.php');
        exit;
    }
    $subs[$index]['next_payment_date'] = add_period($subs[$index]['next_payment_date'], $subs[$index]['period']);
    $text = $name . ' ödendi. Yeni tarih: ' . $subs[$index]['next_payment_date'];
} else {
    set_message('danger', 'Geçersiz işlem.');
    header('Location: index.php');
    exit;
}

if (save_json(SUBS_FILE, $subs)) {
    set_message('success', $text);
} else {
    set_message('danger', 'Dosyaya yazılamadı. data klasörünün yazma iznini kontrol edin.');
}
header('Location: index.php');
exit;
