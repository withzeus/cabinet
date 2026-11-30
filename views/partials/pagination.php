<?php if ($result['pages'] > 1): ?>
<nav class="pagination" aria-label="Product pages">
  <?php if ($result['page'] > 1): ?><a href="<?= e(
    $paginationPath .
        '?' .
        http_build_query([
            'page' => $result['page'] - 1,
            'sort' => $sort,
            'direction' => $direction,
            'q' => $search,
            'per_page' => $result['per_page'],
        ]),
) ?>">Previous</a><?php endif; ?>
  <span>Page <?= $result['page'] ?> of <?= $result['pages'] ?></span>
  <?php if ($result['page'] < $result['pages']): ?><a href="<?= e(
    $paginationPath .
        '?' .
        http_build_query([
            'page' => $result['page'] + 1,
            'sort' => $sort,
            'direction' => $direction,
            'q' => $search,
            'per_page' => $result['per_page'],
        ]),
) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
