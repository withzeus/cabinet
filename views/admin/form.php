<section class="form-page"><a class="back-link" href="/admin/products">Back to inventory</a><h1><?= $editing ? 'Edit product' : 'Add product' ?></h1>
<?php if (
    $errors
): ?><div class="error-summary" role="alert">Please correct the highlighted fields.</div><?php endif; ?>
<form method="post" action="<?= $editing
    ? '/admin/products/' . e($product['id']) . '/update'
    : '/admin/products' ?>" data-product-form><?= csrf() ?>
<label for="name">Product name</label><input name="name" id="name" required maxlength="100" value="<?= e(
    $product['name'] ?? '',
) ?>" aria-describedby="name-error"><p id="name-error" class="field-error"><?= e(
    $errors['name'] ?? '',
) ?></p>
<div class="form-columns"><div><label for="price">Price in USD</label><input name="price" id="price" type="number" min="0.001" max="999999.999" step="0.001" required value="<?= e(
    $product['price'] ?? '',
) ?>" aria-describedby="price-hint price-error"><p class="field-hint" id="price-hint">Up to three decimal places.</p><p class="field-error" id="price-error"><?= e(
    $errors['price'] ?? '',
) ?></p></div><div><label for="quantity_available">Available quantity</label><input name="quantity_available" id="quantity_available" type="number" min="0" max="1000000" step="1" required value="<?= e(
    $product['quantity_available'] ?? '',
) ?>" aria-describedby="quantity_available-error"><p id="quantity_available-error" class="field-error"><?= e(
    $errors['quantity_available'] ?? '',
) ?></p></div></div>
<div class="form-actions"><button class="button" type="submit"><?= $editing
    ? 'Save changes'
    : 'Add drink' ?></button><a href="/admin/products">Cancel</a></div></form></section>
