<div id="cabinet-shell" class="cabinet-shell" inert>
  <header class="cabinet-header">
    <a href="/products" class="wordmark" aria-label="Cabinet home">cabinet<span>.</span></a>
    <nav aria-label="Account">
      <a id="admin-link" href="/admin/products" hidden>Management ↗</a>
      <button id="history-button" class="plain-button" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6"/></svg>Receipts</button>
      <button id="logout-button" class="icon-button" type="button" aria-label="Sign out"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4H4v16h5m5-12 4 4-4 4m-6-4h11"/></svg></button>
    </nav>
  </header>
  <section class="machine" aria-label="Vending machine">
    <div class="machine-top"><span class="machine-label" aria-hidden="true"></span><span id="machine-status" class="machine-status"><i></i>Ready</span></div>
    <div class="machine-body">
      <div class="machine-left">
        <div class="glass-display">
          <form id="catalog-filter" class="machine-filter" role="search">
            <label class="search-control"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/></svg><input id="drink-search" type="search" placeholder="Search" aria-label="Search drinks" maxlength="100"></label>
            <select id="drink-sort" aria-label="Sort drinks"><option value="name">Name</option><option value="price">Price</option><option value="quantity_available">Stock</option></select>
          </form>
          <div id="drink-grid" class="drink-grid" aria-label="Drinks" aria-busy="true"></div>
          <p id="catalog-message" class="catalog-message" role="status"></p>
          <div class="machine-pagination"><button id="previous-products" type="button" aria-label="Previous drinks">←</button><span id="product-page">01 / 01</span><button id="next-products" type="button" aria-label="Next drinks">→</button></div>
        </div>
        <div id="pickup" class="pickup" aria-label="Collection tray"><div class="pickup-door"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v12m-5-5 5 5 5-5"/></svg><span id="pickup-label">Collect</span></div></div>
      </div>
      <div class="machine-controls">
        <div class="selection-screen" aria-live="polite"><span id="selection-code" class="screen-code">— —</span><h1 id="selection-name">Select a drink</h1><span id="selection-stock" class="screen-stock"></span><div class="screen-price"><span>Total (USD)</span><strong id="selection-total">$0.00</strong></div></div>
        <form id="dispense-form">
          <label class="control-label" for="quantity">Quantity</label>
          <div class="quantity-controls"><button id="quantity-down" type="button" aria-label="Decrease quantity" disabled>−</button><input id="quantity" name="quantity" type="number" min="1" max="10000" step="1" value="1" required disabled><button id="quantity-up" type="button" aria-label="Increase quantity" disabled>+</button></div>
          <button id="dispense-button" class="dispense-button" type="submit" disabled><span>Dispense</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></button>
          <p id="purchase-error" class="inline-error" role="alert"></p>
        </form>
        <div class="machine-vent" aria-hidden="true"></div>
      </div>
    </div>
    <div class="machine-feet" aria-hidden="true"><i></i><i></i></div>
  </section>
  <p id="app-message" class="app-message" role="status"></p>
</div>

<dialog id="login-dialog" class="modal login-modal" aria-labelledby="login-title">
  <span class="wordmark">cabinet<span>.</span></span>
  <h2 id="login-title">Sign in</h2>
  <form id="login-form" action="/login" method="post">
    <?= csrf() ?>
    <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" maxlength="190" required value="<?= e($email ?? '') ?>" autofocus>
    <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
    <p id="login-error" class="inline-error" role="alert"><?= e(isset($errors) && $errors ? reset($errors) : '') ?></p>
    <button type="submit" class="primary-button">Sign in</button>
  </form>
</dialog>

<dialog id="receipt-dialog" class="modal receipt-modal" aria-labelledby="receipt-title">
  <div class="modal-heading"><h2 id="receipt-title">Receipt</h2><button type="button" class="icon-button" data-close="receipt-dialog" aria-label="Close receipt">×</button></div>
  <div id="receipt-content"></div>
  <button type="button" class="primary-button" data-close="receipt-dialog">Done</button>
</dialog>

<dialog id="history-dialog" class="modal history-modal" aria-labelledby="history-title">
  <div class="modal-heading"><h2 id="history-title">Receipts</h2><button type="button" class="icon-button" data-close="history-dialog" aria-label="Close receipts">×</button></div>
  <div id="history-content" aria-live="polite"></div>
  <div class="history-pagination"><button id="history-previous" class="plain-button" type="button">← Previous</button><span id="history-page"></span><button id="history-next" class="plain-button" type="button">Next →</button></div>
</dialog>
<noscript><p class="noscript">Enable JavaScript to use this vending machine.</p></noscript>
