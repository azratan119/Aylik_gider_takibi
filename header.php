<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Abonelik Takip</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark navbar-custom mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">💳 Abonelik ve Gider Takip</a>
        <?php if (isset($_SESSION['user'])) { ?>
            <span class="text-white">
                👤 <?= h($_SESSION['user']['display_name']) ?>
                <a href="logout.php" class="btn btn-light btn-sm ms-2">Çıkış</a>
            </span>
        <?php } ?>
    </div>
</nav>
<div class="container">
<?php
if (isset($_SESSION['message'])) {
    echo '<div class="alert alert-' . h($_SESSION['message']['type']) . ' shadow-sm">' . h($_SESSION['message']['text']) . '</div>';
    unset($_SESSION['message']);
}
