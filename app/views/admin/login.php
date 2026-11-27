<?php
/** @var array $data  Provided by Controller::view() */
require APPROOT . '/views/inc/header.php';
?>

<main class="login-wrap">
    <div class="login-card">
        <p class="logo logo--dark"><?= SITENAME ?></p>
        <h1>Staff login</h1>

        <?php if ($data['error']) : ?>
            <div class="form-status form-status--error" role="alert"><?= e($data['error']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= URLROOT ?>/admin/login" class="login-form">
            <?= csrf_field() ?>

            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" autocomplete="username"
                    value="<?= e($data['username']) ?>" required autofocus>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn--primary btn--block">Log in</button>
        </form>

        <p class="login-back"><a href="<?= URLROOT ?>">&larr; Back to the website</a></p>
    </div>
</main>

<?php require APPROOT . '/views/inc/scripts.php'; ?>
