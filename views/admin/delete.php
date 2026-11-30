<section class="form-page"><h1>Remove <?= e(
    $product['name'],
) ?>?</h1><p class="lead">This drink will leave the cabinet and customers will no longer be able to purchase it.</p><p class="quiet">Past receipts will keep their original details.</p><form method="post" action="/admin/products/<?= $product[
    'id'
] ?>/delete"><?= csrf() ?><div class="form-actions"><button class="button danger" type="submit">Remove product</button><a href="/admin/products">Keep it</a></div></form></section>
