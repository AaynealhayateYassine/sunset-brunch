<?php
/** @var array $data  Provided by Controller::view() */
require APPROOT . '/views/inc/header.php';
require APPROOT . '/views/inc/admin_bar.php';

$dish = $data['dish'];
$errors = $data['errors'];
$existing = $data['existing'];

// Prints the error under a field (escaped)
$error = fn(string $field) => isset($errors[$field])
    ? '<p class="field-error" id="err-' . $field . '">' . e($errors[$field]) . '</p>'
    : '';
$invalid = fn(string $field) => isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . $field . '"' : '';
?>

<main class="admin-container admin-main admin-main--narrow">
    <p class="back-link"><a href="<?= URLROOT ?>/dishes">&larr; Back to the menu</a></p>
    <h1><?= e($data['heading']) ?></h1>

    <?php if ($errors) : ?>
        <div class="form-status form-status--error" role="alert">
            Please check the highlighted fields.
            <?php if (!$existing && !isset($errors['image'])) : ?>
                For security reasons the image must be selected again.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form class="dish-form" method="post" action="<?= e($data['action']) ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
            <label for="name">Name</label>
            <input id="name" name="name" type="text" maxlength="80" required value="<?= e($dish['name']) ?>" <?= $invalid('name') ?>>
            <?= $error('name') ?>
        </div>

        <div class="field <?= isset($errors['description']) ? 'has-error' : '' ?>">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3" maxlength="255" required <?= $invalid('description') ?>><?= e($dish['description']) ?></textarea>
            <p class="field-hint">One or two short sentences shown on the menu card (255 characters max).</p>
            <?= $error('description') ?>
        </div>

        <div class="dish-form-row">
            <div class="field <?= isset($errors['price']) ? 'has-error' : '' ?>">
                <label for="price">Price (MAD)</label>
                <input id="price" name="price" type="text" inputmode="decimal" required placeholder="75"
                    value="<?= e(preg_replace('/\.00$/', '', (string) $dish['price'])) ?>" <?= $invalid('price') ?>>
                <?= $error('price') ?>
            </div>

            <div class="field <?= isset($errors['sort_order']) ? 'has-error' : '' ?>">
                <label for="sort_order">Position</label>
                <input id="sort_order" name="sort_order" type="number" min="0" max="9999" step="1" required
                    value="<?= e($dish['sort_order']) ?>" <?= $invalid('sort_order') ?>>
                <p class="field-hint">Lower numbers appear first.</p>
                <?= $error('sort_order') ?>
            </div>
        </div>

        <div class="field <?= isset($errors['image']) ? 'has-error' : '' ?>">
            <label for="image">Photo <?= $existing ? '<span class="optional">(leave empty to keep the current one)</span>' : '' ?></label>
            <?php if ($existing) : ?>
                <img class="dish-form-preview" id="image-preview" src="<?= URLROOT ?>/public/img/menu/<?= e($existing->image) ?>" alt="Current photo" width="300" height="225">
            <?php else : ?>
                <img class="dish-form-preview" id="image-preview" alt="" width="300" height="225" hidden>
            <?php endif; ?>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $existing ? '' : 'required' ?> <?= $invalid('image') ?>>
            <p class="field-hint">JPG, PNG or WebP, 3 MB max. It will be cropped to 4:3 and optimised automatically.</p>
            <?= $error('image') ?>
        </div>

        <label class="checkbox">
            <input type="checkbox" name="is_active" value="1" <?= $dish['is_active'] ? 'checked' : '' ?>>
            <span>Show this dish on the website</span>
        </label>

        <div class="dish-form-actions">
            <button type="submit" class="btn btn--primary"><?= $existing ? 'Save changes' : 'Add to the menu' ?></button>
            <a class="btn btn--ghost-dark" href="<?= URLROOT ?>/dishes">Cancel</a>
        </div>
    </form>
</main>

<script src="<?= URLROOT ?>/public/js/admin.js" defer></script>
<?php require APPROOT . '/views/inc/scripts.php'; ?>
