<section class="form-page error-page"><span class="error-code"><?= e(
    $status,
) ?></span><h1><?= $status === 404
    ? 'Page not found'
    : 'Request unavailable' ?></h1><p class="lead"><?= e(
    $message,
) ?></p><a href="/products" class="button">Back to the cabinet</a></section>
