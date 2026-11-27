<?php
/** @var array $data  Provided by Controller::view(); $data['section'] = 'bookings' | 'menu' */
$section = $data['section'] ?? '';
?>
<header class="admin-bar">
    <div class="admin-container admin-bar-inner">
        <a class="logo" href="<?= URLROOT ?>/admin"><?= SITENAME ?> <span class="admin-tag">Admin</span></a>

        <nav class="admin-nav" aria-label="Back-office">
            <a href="<?= URLROOT ?>/admin" <?= $section === 'bookings' ? 'aria-current="page"' : '' ?>>Bookings</a>
            <a href="<?= URLROOT ?>/dishes" <?= $section === 'menu' ? 'aria-current="page"' : '' ?>>Menu</a>
            <a href="<?= URLROOT ?>/" target="_blank" rel="noopener">View site &#8599;</a>
        </nav>

        <div class="admin-user">
            <span>Hello, <strong><?= e($_SESSION['admin_username']) ?></strong></span>
            <form method="post" action="<?= URLROOT ?>/admin/logout">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--small">Log out</button>
            </form>
        </div>
    </div>
</header>

<?php if (!empty($data['flash'])) : ?>
    <div class="admin-container admin-flash">
        <div class="form-status form-status--<?= $data['flash']['type'] === 'success' ? 'success' : 'error' ?>" role="status">
            <?= e($data['flash']['message']) ?>
        </div>
    </div>
<?php endif; ?>
