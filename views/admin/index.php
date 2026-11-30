<section class="admin-page"><div class="section-heading"><div><h1>Inventory</h1></div><a class="button" href="/admin/products/create">Add a drink</a></div>
<form method="get" action="/admin/products" class="catalog-toolbar"><div class="search-field"><label class="sr-only" for="q">Search inventory</label><input type="search" name="q" id="q" placeholder="Find a product" value="<?= e(
    $search,
) ?>"><button class="search-button" type="submit">Search</button></div><div class="sort-controls"><label for="sort">Sort</label><select id="sort" name="sort"><option value="name" <?= $sort ===
'name'
    ? 'selected'
    : '' ?>>Name</option><option value="price" <?= $sort === 'price'
    ? 'selected'
    : '' ?>>Price</option><option value="quantity_available" <?= $sort === 'quantity_available'
    ? 'selected'
    : '' ?>>Stock</option></select><select name="direction" aria-label="Direction"><option value="asc" <?= $direction ===
'asc'
    ? 'selected'
    : '' ?>>Ascending</option><option value="desc" <?= $direction === 'desc'
    ? 'selected'
    : '' ?>>Descending</option></select><button class="text-button" type="submit">Apply</button></div></form>
<div class="table-wrap"><table><caption class="sr-only">Active products</caption><thead><tr><th>Product</th><th>Price in USD</th><th>Available</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
<?php foreach (
    $result['items']
    as $product
): ?><tr><td><a class="table-product" href="/products/<?= e($product['slug']) ?>"><?= e(
    $product['name'],
) ?></a><small>PRODUCT <?= str_pad(
    (string) $product['id'],
    3,
    '0',
    STR_PAD_LEFT,
) ?></small></td><td><?= money($product['price']) ?></td><td><?= $product[
    'quantity_available'
] ?> units</td><td><span class="status-label <?= $product['quantity_available'] == 0
     ? 'unavailable'
     : '' ?>"><?= $product['quantity_available'] == 0
    ? 'Sold out'
    : 'Available' ?></span></td><td class="table-actions"><a href="/admin/products/<?= $product[
    'id'
] ?>/edit">Edit</a><a href="/admin/products/<?= $product[
    'id'
] ?>/delete" class="danger-link">Remove</a></td></tr><?php endforeach; ?>
<?php if (
    !$result['items']
): ?><tr><td colspan="5">No products match this search.</td></tr><?php endif; ?>
</tbody></table></div><?php
$paginationPath = '/admin/products';
require dirname(__DIR__) . '/partials/pagination.php';
?></section>
