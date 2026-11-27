<?php
/** @var array $data  Provided by Controller::view() */
require APPROOT . '/views/inc/header.php';
require APPROOT . '/views/inc/admin_bar.php';

$dishes = $data['dishes'];
?>

<main class="admin-container admin-main">
    <div class="admin-head">
        <h1>Menu</h1>
        <div class="admin-head-actions">
            <p class="admin-count"><?= $data['activeCount'] ?> of <?= count($dishes) ?> shown on the website</p>
            <a class="btn btn--primary btn--small" href="<?= URLROOT ?>/dishes/create">+ Add a dish</a>
        </div>
    </div>

    <?php if (!$dishes) : ?>
        <p class="empty">The menu is empty. <a href="<?= URLROOT ?>/dishes/create">Add the first dish</a>.</p>
    <?php else : ?>
        <ul class="dish-list">
            <?php foreach ($dishes as $dish) : ?>
                <li class="dish-row <?= $dish->is_active ? '' : 'is-hidden' ?>" id="dish-<?= (int) $dish->id ?>">
                    <img src="<?= URLROOT ?>/public/img/menu/<?= e($dish->image) ?>" alt="" width="120" height="90" loading="lazy">

                    <div class="dish-row-info">
                        <div class="dish-row-title">
                            <h2><?= e($dish->name) ?></h2>
                            <span class="badge <?= $dish->is_active ? 'badge--confirmed' : 'badge--cancelled' ?>">
                                <?= $dish->is_active ? 'Visible' : 'Hidden' ?>
                            </span>
                        </div>
                        <p><?= e($dish->description) ?></p>
                        <p class="dish-row-meta">
                            <strong><?= e(format_mad($dish->price)) ?></strong>
                            <span class="muted">· Position <?= (int) $dish->sort_order ?></span>
                        </p>
                    </div>

                    <div class="dish-row-actions">
                        <a class="btn btn--ghost-dark btn--small" href="<?= URLROOT ?>/dishes/edit/<?= (int) $dish->id ?>">Edit</a>

                        <form method="post" action="<?= URLROOT ?>/dishes/toggle/<?= (int) $dish->id ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--ghost-dark btn--small"><?= $dish->is_active ? 'Hide' : 'Show' ?></button>
                        </form>

                        <form method="post" action="<?= URLROOT ?>/dishes/delete/<?= (int) $dish->id ?>"
                            data-confirm="Delete “<?= e($dish->name) ?>” from the menu? This can't be undone.">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--cancel btn--small">Delete</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>

<script src="<?= URLROOT ?>/public/js/admin.js" defer></script>
<?php require APPROOT . '/views/inc/scripts.php'; ?>
