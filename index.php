<?php
require 'functions.php';
check_login();

list($subs, $error) = read_json(SUBS_FILE);

$monthly_total = 0;
$active_count = 0;
$paused_count = 0;
$alerts = [];

if ($error == '') {
    foreach ($subs as $key => $s) {
        $left = days_left($s['next_payment_date']);
        $try = $s['amount'] * RATES[$s['currency']]; // TRY karşılığı
        $subs[$key]['left'] = $left;
        $subs[$key]['try'] = $try;

        if ($s['status'] == 'active') {
            $active_count++;
            $monthly_total += ($s['period'] == 'yearly') ? $try / 12 : $try;
            if ($left <= $s['remind_days']) { // yaklaşan veya geçmiş ödeme
                $alerts[] = $subs[$key];
            }
        } else {
            $paused_count++;
        }
    }
    // Ödeme tarihine göre sırala
    usort($subs, function ($a, $b) {
        return strcmp($a['next_payment_date'], $b['next_payment_date']);
    });
}

function show_try($value)
{
    return number_format($value, 2, ',', '.') . ' TRY';
}

require 'header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div><h2 class="page-title">Panel</h2><p class="page-sub">Abonelik ve düzenli giderlerinize genel bakış</p></div>
    <div class="d-flex gap-2 align-items-center">
        <select id="currencySelect" class="form-select form-select-sm w-auto">
            <?php foreach (CURRENCIES as $c) { ?><option><?= $c ?></option><?php } ?>
        </select>
        <button type="button" class="btn btn-outline-primary btn-sm btn-view" data-view="card">▦ Kart</button>
        <button type="button" class="btn btn-outline-primary btn-sm btn-view" data-view="list">☰ Liste</button>
        <a href="form.php" class="btn btn-primary btn-sm">+ Yeni Kayıt</a>
    </div>
</div>

<?php if ($error != '') { ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php } else { ?>

<div class="row mb-4">
    <div class="col-md-3 col-6 mb-3"><div class="card stat-card stat-blue">
        <span class="stat-icon">📆</span><div class="stat-label">Aylık gider</div>
        <div class="stat-value money" data-try="<?= round($monthly_total, 2) ?>"><?= show_try($monthly_total) ?></div></div></div>
    <div class="col-md-3 col-6 mb-3"><div class="card stat-card stat-purple">
        <span class="stat-icon">📈</span><div class="stat-label">Yıllık gider</div>
        <div class="stat-value money" data-try="<?= round($monthly_total * 12, 2) ?>"><?= show_try($monthly_total * 12) ?></div></div></div>
    <div class="col-md-3 col-6 mb-3"><div class="card stat-card stat-green">
        <span class="stat-icon">✅</span><div class="stat-label">Aktif / Duraklatılmış</div>
        <div class="stat-value"><?= $active_count ?> / <?= $paused_count ?></div></div></div>
    <div class="col-md-3 col-6 mb-3"><div class="card stat-card stat-orange">
        <span class="stat-icon">⚠️</span><div class="stat-label">Uyarı sayısı</div>
        <div class="stat-value"><?= count($alerts) ?></div></div></div>
</div>

<?php if (count($alerts) > 0) { ?>
    <h4 class="mb-3">⚠️ Uyarılar</h4>
    <?php foreach ($alerts as $a) { ?>
        <div class="alert alert-item shadow-sm <?= $a['left'] < 0 ? 'alert-danger' : 'alert-warning' ?>">
            <b><?= h($a['name']) ?></b> - <?= days_text($a['left']) ?> (<?= h($a['next_payment_date']) ?>) -
            <span class="money" data-try="<?= round($a['try'], 2) ?>"><?= show_try($a['try']) ?></span>
        </div>
    <?php } ?>
<?php } ?>

<h4 class="mt-4 mb-3">📋 Tüm Kayıtlar</h4>
<?php if (count($subs) == 0) { ?>
    <div class="empty-box">📭<br>Henüz kayıt eklenmedi.</div>
<?php } else { ?>
<div id="items" class="row">
    <?php foreach ($subs as $s) {
        if ($s['status'] == 'paused') { $cls = 'item-paused'; $dcls = ''; }
        elseif ($s['left'] < 0) { $cls = 'item-overdue'; $dcls = 'days-overdue'; }
        elseif ($s['left'] <= $s['remind_days']) { $cls = 'item-soon'; $dcls = 'days-soon'; }
        else { $cls = 'item-ok'; $dcls = 'days-ok'; }
        ?>
        <div class="col-md-4 mb-3 item-col">
            <div class="card item-card p-3 <?= $cls ?>">
                <h5><?= h($s['name']) ?> <span class="badge badge-cat"><?= h($s['category']) ?></span></h5>
                <p class="mb-1">
                    <span class="item-price money" data-try="<?= round($s['try'], 2) ?>"><?= show_try($s['try']) ?></span>
                    / <?= PERIODS[$s['period']] ?>
                    <small class="text-muted">(<?= h(number_format($s['amount'], 2, ',', '.') . ' ' . $s['currency']) ?>)</small>
                </p>
                <p class="mb-2">
                    📅 Sonraki ödeme: <?= h($s['next_payment_date']) ?><br>
                    <?php if ($s['status'] == 'paused') { ?>
                        <span class="text-muted">Duraklatıldı</span>
                    <?php } else { ?>
                        <span class="<?= $dcls ?>"><?= days_text($s['left']) ?></span>
                    <?php } ?>
                </p>
                <div class="d-flex flex-wrap gap-1">
                    <form method="post" action="actions.php">
                        <input type="hidden" name="action" value="paid">
                        <input type="hidden" name="id" value="<?= h($s['id']) ?>">
                        <button class="btn btn-success btn-sm" <?= $s['status'] == 'paused' ? 'disabled' : '' ?>>✔ Ödendi</button>
                    </form>
                    <form method="post" action="actions.php">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= h($s['id']) ?>">
                        <button class="btn btn-outline-warning btn-sm"><?= $s['status'] == 'paused' ? '▶ Aktif Yap' : '⏸ Duraklat' ?></button>
                    </form>
                    <a href="form.php?id=<?= urlencode($s['id']) ?>" class="btn btn-outline-primary btn-sm">✏️ Düzenle</a>
                    <form method="post" action="actions.php" onsubmit="return confirm('Silmek istediğinize emin misiniz?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= h($s['id']) ?>">
                        <button class="btn btn-outline-danger btn-sm">🗑 Sil</button>
                    </form>
                </div>
            </div>
        </div>
    <?php } ?>
</div>
<?php } ?>
<?php } ?>

<script>var rates = <?= json_encode(RATES) ?>;</script>
<script src="js/script.js"></script>
<?php require 'footer.php'; ?>
