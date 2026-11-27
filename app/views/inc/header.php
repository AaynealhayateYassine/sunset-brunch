<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($data['title'] ?? SITENAME) ?></title>
    <?php if (!empty($data['description'])) : ?>
        <meta name="description" content="<?= e($data['description']) ?>">
    <?php endif; ?>
    <?php if (!empty($data['noindex'])) : ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <?php if (!empty($data['canonical'])) : ?>
        <link rel="canonical" href="<?= e($data['canonical']) ?>">
    <?php endif; ?>
    <meta name="theme-color" content="#3a1f2b">
    <link rel="icon" href="<?= URLROOT ?>/public/img/favicon.svg" type="image/svg+xml">

    <?php if (!empty($data['og'])) : ?>
        <!-- Open Graph (Facebook, WhatsApp, LinkedIn) + Twitter card -->
        <meta property="og:type" content="<?= e($data['og']['type']) ?>">
        <meta property="og:site_name" content="<?= e(SITENAME) ?>">
        <meta property="og:title" content="<?= e($data['og']['title']) ?>">
        <meta property="og:description" content="<?= e($data['og']['description']) ?>">
        <meta property="og:url" content="<?= e($data['og']['url']) ?>">
        <meta property="og:image" content="<?= e($data['og']['image']) ?>">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:locale" content="en_US">
        <meta name="twitter:card" content="summary_large_image">
    <?php endif; ?>

    <?php if (!empty($data['jsonLd'])) : ?>
        <!-- Structured data for search engines (schema.org) -->
        <script type="application/ld+json">
            <?= json_encode($data['jsonLd'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT) ?>
        </script>
    <?php endif; ?>

    <!-- Self-hosted font, preloaded so headings render with it straight away -->
    <link rel="preload" href="<?= URLROOT ?>/public/fonts/fraunces-600-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= URLROOT ?>/public/css/style.css">
    <?php foreach ($data['styles'] ?? [] as $stylesheet) : ?>
        <link rel="stylesheet" href="<?= URLROOT ?>/public/css/<?= e($stylesheet) ?>">
    <?php endforeach; ?>
</head>

<body<?= !empty($data['bodyClass']) ? ' class="' . e($data['bodyClass']) . '"' : '' ?>>
