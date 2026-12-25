// The store works without JavaScript; this only saves a few clicks.
document.querySelectorAll('[data-nojs]').forEach((el) => { el.hidden = true; });
document.querySelectorAll('[data-submit]').forEach((el) => el.addEventListener('change', () => el.form.requestSubmit()));
document.querySelector('form[data-auto]')?.submit();
