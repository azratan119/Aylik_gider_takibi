<?php

require 'functions.php';
check_login();

list($subs, $readError) = read_json(SUBS_FILE);
$errors = [];
$id = isset($_GET['id']) ? $_GET['id'] : (isset($_POST['id']) ? $_POST['id'] : '');


$v = ['name' => '', 'category' => 'Diğer', 'amount' => '', 'currency' => 'TRY', 'period' => 'monthly',
      'next_payment_date' => date('Y-m-d'), 'remind_days' => '3'];

if ($readError == '' && $id != '') {
    $index = find_index($subs, $id);
    if ($index == -1) {
        set_message('danger', 'Düzenlenecek kayıt bulunamadı.');
        header('Location: index.php');
        exit;
    }
    $v = array_merge($v, $subs[$index]);
}

if ($readError == '' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $v = [
        'name' => trim($_POST['name']), 'category' => $_POST['category'], 'amount' => trim($_POST['amount']),
        'currency' => $_POST['currency'], 'period' => $_POST['period'],
        'next_payment_date' => $_POST['next_payment_date'], 'remind_days' => trim($_POST['remind_days'])
    ];
    $errors = validate_subscription($v);

    if (count($errors) == 0) {
        $v['amount'] = (float) str_replace(',', '.', $v['amount']);
        $v['remind_days'] = (int) $v['remind_days'];

        if ($id == '') { // yeni kayıt
            $v['id'] = 'sub_' . uniqid();
            $v['status'] = 'active';
            $v['created_at'] = date('Y-m-d');
            $subs[] = $v;
            $text = $v['name'] . ' eklendi.';
        } else {         // düzenleme: id ve durum değişmez
            $subs[$index] = array_merge($subs[$index], $v);
            $text = $v['name'] . ' güncellendi.';
        }
        if (save_json(SUBS_FILE, $subs)) {
            set_message('success', $text);
            header('Location: index.php');
            exit;
        }
        $readError = 'Dosyaya yazılamadı. data klasörünün yazma iznini kontrol edin.';
    }
}
require 'header.php';
?>
<h2 class="page-title mb-3"><?= $id == '' ? '➕ Yeni Kayıt' : '✏️ Kaydı Düzenle' ?></h2>
<?php if ($readError != '') { ?>
    <div class="alert alert-danger"><?= h($readError) ?></div>
<?php } else { ?>
<form method="post" class="card p-4 mb-4">
    <input type="hidden" name="id" value="<?= h($id) ?>">
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">Ad</label>
            <input type="text" name="name" class="form-control" required maxlength="60" value="<?= h($v['name']) ?>">
            <?php if (isset($errors['name'])) echo '<div class="text-danger">' . h($errors['name']) . '</div>'; ?>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Kategori</label>
            <select name="category" class="form-select">
                <?php foreach (CATEGORIES as $c) { ?>
                    <option <?= $v['category'] == $c ? 'selected' : '' ?>><?= h($c) ?></option>
                <?php } ?>
            </select>
            <?php if (isset($errors['category'])) echo '<div class="text-danger">' . h($errors['category']) . '</div>'; ?>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Tutar</label>
            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required value="<?= h($v['amount']) ?>">
            <?php if (isset($errors['amount'])) echo '<div class="text-danger">' . h($errors['amount']) . '</div>'; ?>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Para birimi</label>
            <select name="currency" class="form-select">
                <?php foreach (CURRENCIES as $c) { ?>
                    <option <?= $v['currency'] == $c ? 'selected' : '' ?>><?= h($c) ?></option>
                <?php } ?>
            </select>
            <?php if (isset($errors['currency'])) echo '<div class="text-danger">' . h($errors['currency']) . '</div>'; ?>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Periyot</label>
            <select name="period" class="form-select">
                <?php foreach (PERIODS as $key => $label) { ?>
                    <option value="<?= $key ?>" <?= $v['period'] == $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php } ?>
            </select>
            <?php if (isset($errors['period'])) echo '<div class="text-danger">' . h($errors['period']) . '</div>'; ?>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Sonraki ödeme tarihi</label>
            <input type="date" name="next_payment_date" class="form-control" required value="<?= h($v['next_payment_date']) ?>">
            <?php if (isset($errors['next_payment_date'])) echo '<div class="text-danger">' . h($errors['next_payment_date']) . '</div>'; ?>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Kaç gün önce hatırlat</label>
            <input type="number" name="remind_days" class="form-control" min="0" max="60" required value="<?= h($v['remind_days']) ?>">
            <?php if (isset($errors['remind_days'])) echo '<div class="text-danger">' . h($errors['remind_days']) . '</div>'; ?>
        </div>
    </div>
    <div>
        <button class="btn btn-primary px-4">💾 Kaydet</button>
        <a href="index.php" class="btn btn-secondary">Vazgeç</a>
    </div>
</form>
<?php } ?>
<?php require 'footer.php'; ?>
