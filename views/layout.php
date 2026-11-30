<?php $isCabinet = in_array($template, ['login', 'products/index', 'products/show', 'receipts/index', 'receipts/show'], true); ?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $isCabinet ? 'Cabinet' : e($title ?? 'Management') . ' | Cabinet' ?></title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/fonts.css">
<?php if ($isCabinet): ?>
<link rel="stylesheet" href="/assets/cabinet.css"><script src="/assets/cabinet.js" defer></script>
<?php else: ?>
<link rel="stylesheet" href="/assets/app.css"><link rel="stylesheet" href="/assets/admin.css"><script src="/assets/app.js" defer></script>
<?php endif; ?></head>
<body class="<?= $isCabinet ? 'cabinet-app' : 'admin-app' ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?php if (!$isCabinet): ?>
<aside class="admin-sidebar">
<a class="admin-brand" href="/admin/products">cabinet<span>.</span></a>
<span class="workspace-label">MANAGEMENT</span>
<nav aria-label="Management"><a href="/admin/products" aria-current="page">Inventory</a></nav>
<div class="admin-sidebar-bottom"><a href="/products">Open machine &#8599;</a>
<?php if (isset($_SESSION['user'])): ?><form action="/logout" method="post"><?= csrf() ?><button type="submit">Sign out</button></form><?php else: ?><a href="/login">Sign in</a><?php endif; ?></div>
</aside>
<?php endif; ?>
<main id="main">
<?php if (!$isCabinet && isset($_SESSION['flash'])): ?><div class="flash" role="status"><?= e($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<?= $content ?></main></body></html>
