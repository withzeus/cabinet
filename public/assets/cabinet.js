'use strict';
(() => {
  const $ = (id) => document.getElementById(id);
  const state = {
    user: null,
    csrf: '',
    products: [],
    selected: null,
    page: 1,
    pages: 1,
    historyPage: 1,
    busy: false,
    requestKey: null,
    catalogVersion: 0,
    routeVersion: 0,
  };
  const login = $('login-dialog');
  const receiptDialog = $('receipt-dialog');
  const historyDialog = $('history-dialog');
  function node(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
  }
  function money(value, quantity = 1) {
    const [whole, fraction = ''] = String(value).split('.');
    const total = (BigInt(whole) * 1000n + BigInt(fraction.padEnd(3, '0'))) * BigInt(quantity);
    const decimals = (total % 1000n).toString().padStart(3, '0').replace(/0+$/, '').padEnd(2, '0');
    return '$' + (total / 1000n).toLocaleString('en-US') + '.' + decimals;
  }
  function date(value) {
    return new Intl.DateTimeFormat(undefined, {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    }).format(new Date(value.replace(' ', 'T') + 'Z'));
  }
  async function request(url, options = {}) {
    const response = await fetch(url, {
      credentials: 'same-origin',
      ...options,
      headers: { Accept: 'application/json', ...options.headers },
    });
    let body;
    try {
      body = await response.json();
    } catch {
      throw new Error('Could not connect. Please try again.');
    }
    if (!response.ok) {
      const error = new Error(body.error?.message || 'Could not complete the request.');
      error.status = response.status;
      if (response.status === 401) requireLogin();
      if (response.status === 419) {
        const session = await request('/cabinet/session');
        state.csrf = session.csrf;
        state.user = session.user;
        if (!state.user) requireLogin();
      }
      throw error;
    }
    return body;
  }
  function post(url, fields) {
    return request(url, {
      method: 'POST',
      body: new URLSearchParams({ ...fields, _csrf: state.csrf }),
    });
  }
  function requireLogin() {
    state.user = null;
    receiptDialog.close();
    historyDialog.close();
    $('cabinet-shell').inert = true;
    if (!login.open) login.showModal();
  }
  function reveal(user) {
    state.user = user;
    $('admin-link').hidden = user.role !== 'Admin';
    $('cabinet-shell').inert = false;
    login.close();
  }
  function navigate(path, replace = false) {
    if (location.pathname !== path) history[replace ? 'replaceState' : 'pushState']({}, '', path);
  }
  function homePath() {
    return state.selected ? '/products/' + state.selected.slug : '/products';
  }
  function closeModal(dialog) {
    dialog.close();
    navigate(homePath());
  }
  document
    .querySelectorAll('[data-close]')
    .forEach((button) =>
      button.addEventListener('click', () => closeModal($(button.dataset.close))),
    );
  [receiptDialog, historyDialog].forEach((dialog) =>
    dialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      closeModal(dialog);
    }),
  );
  login.addEventListener('cancel', (event) => event.preventDefault());
  document.querySelector('.cabinet-header .wordmark').addEventListener('click', (event) => {
    event.preventDefault();
    if (state.busy) return;
    receiptDialog.close();
    historyDialog.close();
    navigate('/products');
    select(null, false);
  });

  function updateControls() {
    const product = state.selected;
    const available = product ? Math.min(10000, Number(product.quantity_available)) : 0;
    const quantity = Number($('quantity').value);
    const valid = Number.isInteger(quantity) && quantity >= 1 && quantity <= available;
    $('quantity').max = String(Math.max(1, available));
    $('quantity').disabled = !available || state.busy;
    $('quantity-down').disabled = !available || state.busy || quantity <= 1;
    $('quantity-up').disabled = !available || state.busy || quantity >= available;
    $('dispense-button').disabled = !valid || state.busy;
    $('dispense-button').querySelector('span').textContent = state.busy
      ? 'Dispensing…'
      : available || !product
        ? 'Dispense'
        : 'Sold out';
    $('selection-name').textContent = product?.name || 'Select a drink';
    const index = state.products.findIndex((item) => item.id === product?.id);
    $('selection-code').textContent = product
      ? index < 0
        ? 'Selected'
        : 'A' + ((state.page - 1) * 3 + index + 1)
      : '— —';
    $('selection-stock').textContent = product
      ? Number(product.quantity_available)
        ? product.quantity_available + ' available'
        : 'Sold out'
      : '';
    $('selection-total').textContent = product && valid ? money(product.price, quantity) : '$0.00';
    document.querySelectorAll('.slot-button').forEach((button) => {
      const selected = Number(button.dataset.id) === product?.id;
      button.setAttribute('aria-pressed', String(selected));
      button.closest('.drink-slot').classList.toggle('selected', selected);
      button.disabled = state.busy || button.dataset.soldOut === 'true';
    });
    $('logout-button').disabled = state.busy;
    $('history-button').disabled = state.busy;
  }
  function select(product, changeUrl = true) {
    if (state.busy) return;
    state.selected = product;
    state.requestKey = null;
    $('quantity').value = '1';
    $('purchase-error').textContent = '';
    $('pickup').classList.remove('dispensed');
    $('pickup-label').textContent = 'Collect';
    updateControls();
    if (changeUrl) navigate(homePath());
  }
  function renderProducts() {
    const fragment = document.createDocumentFragment();
    state.products.forEach((product, index) => {
      const soldOut = Number(product.quantity_available) === 0;
      const slot = node('article', 'drink-slot' + (soldOut ? ' sold-out' : ''));
      const art = node('div', 'drink-art');
      art.setAttribute('aria-hidden', 'true');
      const style =
        { coke: 'cola', pepsi: 'pepsi', water: 'water' }[product.name.toLowerCase()] || 'original';
      const can = node('div', 'v-can v-' + style);
      can.append(node('span', 'v-label', product.name));
      art.append(can);
      const button = node('button', 'slot-button');
      button.type = 'button';
      button.dataset.id = product.id;
      button.dataset.soldOut = String(soldOut);
      button.setAttribute(
        'aria-label',
        product.name + (soldOut ? ', sold out' : ', ' + money(product.price)),
      );
      button.append(
        node('b', '', 'A' + ((state.page - 1) * 3 + index + 1)),
        node('span', '', product.name),
      );
      button.addEventListener('click', () => select(product));
      slot.append(
        art,
        button,
        node('span', 'slot-price', soldOut ? 'Sold out' : money(product.price)),
      );
      fragment.append(slot);
    });
    $('drink-grid').replaceChildren(fragment);
    $('catalog-message').textContent = state.products.length ? '' : 'No drinks found.';
    $('product-page').textContent =
      String(state.page).padStart(2, '0') + ' / ' + String(state.pages).padStart(2, '0');
    $('previous-products').disabled = state.page <= 1;
    $('next-products').disabled = state.page >= state.pages;
    updateControls();
  }
  async function loadProducts(page = 1) {
    const version = ++state.catalogVersion;
    $('drink-grid').setAttribute('aria-busy', 'true');
    const query = new URLSearchParams({
      q: $('drink-search').value,
      sort: $('drink-sort').value,
      per_page: '3',
      page: String(page),
    });
    try {
      const result = await request('/api/v1/products?' + query);
      if (version !== state.catalogVersion) return;
      state.products = result.data;
      state.page = result.meta.page;
      state.pages = result.meta.pages;
      if (state.selected)
        state.selected =
          state.products.find((item) => item.id === state.selected.id) || state.selected;
      renderProducts();
    } catch (error) {
      if (version === state.catalogVersion) $('catalog-message').textContent = error.message;
    } finally {
      if (version === state.catalogVersion) $('drink-grid').setAttribute('aria-busy', 'false');
    }
  }
  let searchTimer;
  $('drink-search').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadProducts(), 200);
  });
  $('catalog-filter').addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(searchTimer);
    loadProducts();
  });
  $('drink-sort').addEventListener('change', () => loadProducts());
  $('previous-products').addEventListener('click', () => loadProducts(state.page - 1));
  $('next-products').addEventListener('click', () => loadProducts(state.page + 1));
  $('quantity').addEventListener('input', () => {
    state.requestKey = null;
    updateControls();
  });
  for (const [id, step] of [
    ['quantity-down', -1],
    ['quantity-up', 1],
  ]) {
    $(id).addEventListener('click', () => {
      $('quantity').value = String(
        Math.min(Number($('quantity').max), Math.max(1, (Number($('quantity').value) || 1) + step)),
      );
      state.requestKey = null;
      updateControls();
    });
  }

  function showReceipt(record, changeUrl = true) {
    historyDialog.close();
    const fragment = document.createDocumentFragment();
    fragment.append(node('p', 'receipt-date', date(record.created_at)));
    const item = node('div', 'receipt-product');
    const description = node('div');
    description.append(
      node('h3', '', record.product_name),
      node('p', '', record.quantity + ' × ' + money(record.unit_price)),
    );
    item.append(description);
    fragment.append(item);
    const total = node('div', 'receipt-total');
    total.append(node('span', '', 'Total (USD)'), node('strong', '', money(record.total_amount)));
    fragment.append(total);
    fragment.append(
      node('span', 'receipt-reference', record.id),
      node('p', 'receipt-note', 'Simulated purchase · No payment taken'),
    );
    $('receipt-content').replaceChildren(fragment);
    if (!receiptDialog.open) receiptDialog.showModal();
    if (changeUrl) navigate('/receipts/' + record.id);
  }
  async function openReceipt(id, changeUrl = true) {
    try {
      const result = await request('/receipts/' + encodeURIComponent(id));
      showReceipt(result.data, changeUrl);
    } catch (error) {
      $('app-message').textContent = error.message;
    }
  }
  async function openHistory(page = 1, changeUrl = true) {
    receiptDialog.close();
    if (!historyDialog.open) historyDialog.showModal();
    $('history-content').replaceChildren(node('p', 'empty-history', 'Loading…'));
    $('history-previous').disabled = true;
    $('history-next').disabled = true;
    if (changeUrl) navigate('/receipts');
    try {
      const result = await request('/receipts?page=' + page);
      state.historyPage = page;
      const fragment = document.createDocumentFragment();
      result.data.forEach((record) => {
        const button = node('button', 'history-row');
        button.type = 'button';
        const description = node('span');
        description.append(
          node('strong', '', record.product_name),
          node('small', '', date(record.created_at)),
        );
        button.append(description, node('span', '', money(record.total_amount) + ' ↗'));
        button.addEventListener('click', () => openReceipt(record.id));
        fragment.append(button);
      });
      if (!result.data.length) fragment.append(node('p', 'empty-history', 'No receipts yet.'));
      $('history-content').replaceChildren(fragment);
      $('history-page').textContent = String(page);
      $('history-previous').disabled = page <= 1;
      $('history-next').disabled = result.data.length < 20;
    } catch (error) {
      $('history-content').replaceChildren(node('p', 'inline-error', error.message));
    }
  }
  $('history-button').addEventListener('click', () => openHistory());
  $('history-previous').addEventListener('click', () => openHistory(state.historyPage - 1));
  $('history-next').addEventListener('click', () => openHistory(state.historyPage + 1));

  $('dispense-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!state.selected || state.busy || !$('dispense-form').reportValidity()) return;
    state.busy = true;
    state.requestKey ||= crypto.randomUUID();
    const product = state.selected;
    const quantity = $('quantity').value;
    $('purchase-error').textContent = '';
    updateControls();
    try {
      const result = await post('/products/' + product.slug + '/purchase', {
        quantity,
        request_key: state.requestKey,
      });
      state.requestKey = null;
      $('pickup').classList.add('dispensed');
      $('pickup-label').textContent = 'Dispensed';
      showReceipt(result.data);
      await loadProducts(state.page);
    } catch (error) {
      $('purchase-error').textContent = error.message;
      if (error.status === 409 || error.status === 404) await loadProducts(state.page);
    } finally {
      state.busy = false;
      updateControls();
    }
  });
  $('login-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = $('login-form').querySelector('button');
    if (button.disabled) return;
    button.disabled = true;
    $('login-error').textContent = '';
    try {
      const result = await post('/login', {
        email: $('email').value,
        password: $('password').value,
      });
      state.csrf = result.csrf;
      $('password').value = '';
      if (result.user.role === 'Admin') {
        location.assign('/admin/products');
        return;
      }
      reveal(result.user);
      if (location.pathname === '/login' || location.pathname === '/') navigate('/products', true);
      await loadProducts();
      await route();
    } catch (error) {
      $('login-error').textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });
  $('logout-button').addEventListener('click', async () => {
    $('logout-button').disabled = true;
    try {
      const result = await post('/logout', {});
      state.csrf = result.csrf;
      state.selected = null;
      state.requestKey = null;
      $('history-content').replaceChildren();
      $('receipt-content').replaceChildren();
      $('password').value = '';
      $('login-error').textContent = '';
      $('app-message').textContent = '';
      updateControls();
      navigate('/products', true);
      requireLogin();
    } catch (error) {
      $('app-message').textContent = error.message;
    } finally {
      $('logout-button').disabled = false;
    }
  });
  async function route() {
    const version = ++state.routeVersion;
    if (!state.user) return;
    $('app-message').textContent = '';
    receiptDialog.close();
    historyDialog.close();
    const path = location.pathname;
    if (path === '/receipts') {
      await openHistory(1, false);
      return;
    }
    const receipt = path.match(/^\/receipts\/([a-f0-9-]+)$/);
    if (receipt) {
      await openReceipt(receipt[1], false);
      return;
    }
    const product = path.match(/^\/products\/([a-z0-9-]+)(?:\/purchase)?$/);
    if (product) {
      try {
        const result = await request('/products/' + product[1]);
        if (version === state.routeVersion) select(result.data, false);
      } catch (error) {
        $('app-message').textContent = error.message;
      }
    } else select(null, false);
  }
  window.addEventListener('popstate', route);
  async function start() {
    const products = loadProducts();
    try {
      const session = await request('/cabinet/session');
      state.csrf = session.csrf;
      if (session.user) reveal(session.user);
      else requireLogin();
      await products;
      await route();
    } catch (error) {
      requireLogin();
      $('login-error').textContent = error.message;
    }
  }
  start();
})();
