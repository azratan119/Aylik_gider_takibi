<?php
require 'functions.php';

$error = '';

$username = isset($_COOKIE['last_user']) ? $_COOKIE['last_user'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($username == '' || $password == '') {
        $error = 'Kullanıcı adı ve parola boş bırakılamaz.';
    } else {
        list($users, $readError) = read_json(USERS_FILE);
        if ($readError != '') {
            $error = $readError;
        } else {
            $error = 'Kullanıcı adı veya parola hatalı.';
            foreach ($users as $user) {
                if ($user['username'] == $username && password_verify($password, $user['password_hash'])) {
                    $_SESSION['user'] = ['id' => $user['id'], 'display_name' => $user['display_name']];
                    setcookie('last_user', $username, time() + 60 * 60 * 24 * 30);
                    header('Location: index.php');
                    exit;
                }
            }
        }
    }
}
require 'header.php';
?>
<div class="row justify-content-center mt-4">
    <div class="col-md-5">
        <div class="card login-card">
            <div class="login-icon">💳</div>
            <h3 class="mb-1 text-center">Giriş Yap</h3>
            <p class="text-center text-muted mb-4">Abonelik ve Gider Takip Sistemi</p>
            <?php if ($error != '') { ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php } ?>
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Kullanıcı adı</label>
                    <input type="text" name="username" class="form-control" value="<?= h($username) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Parola</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100">Giriş</button>
            </form>
            <p class="text-muted mt-3 mb-0">Demo: <b>demo</b> / <b>Demo1234!</b></p>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>
