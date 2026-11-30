'use strict';
document.querySelectorAll('[data-purchase]').forEach((form) => {
  const input = form.querySelector('[name="quantity"]');
  const [whole, fraction = ''] = form.dataset.price.split('.');
  const mills = BigInt(whole) * 1000n + BigInt(fraction.padEnd(3, '0'));
  function update() {
    if (!/^\d{1,5}$/.test(input.value)) return;
    const total = mills * BigInt(input.value);
    const decimals = (total % 1000n).toString().padStart(3, '0').replace(/0+$/, '').padEnd(2, '0');
    form.querySelector('[data-total]').textContent =
      '$' + (total / 1000n).toLocaleString('en-US') + '.' + decimals;
  }
  form.querySelectorAll('[data-step]').forEach((button) =>
    button.addEventListener('click', () => {
      const value = Number(input.value) || 1;
      input.value = String(
        Math.min(Number(input.max), Math.max(1, value + Number(button.dataset.step))),
      );
      update();
    }),
  );
  input.addEventListener('input', update);
  form.addEventListener('submit', () => {
    if (form.checkValidity()) {
      const button = form.querySelector('[type="submit"]');
      button.disabled = true;
      button.textContent = 'Preparing your receipt…';
    }
  });
  update();
});
document.querySelectorAll('[data-product-form]').forEach((form) => {
  const name = form.querySelector('[name="name"]');
  const validateName = () =>
    name.setCustomValidity(name.value.trim() ? '' : 'Enter a product name.');
  name.addEventListener('input', validateName);
  name.addEventListener('blur', validateName);
});
window.addEventListener('pageshow', () => {
  document.querySelectorAll('[data-purchase] button[type="submit"]').forEach((button) => {
    button.disabled = false;
    button.textContent = 'Confirm purchase';
  });
});
