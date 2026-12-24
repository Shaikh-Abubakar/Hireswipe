(() => {
  document.querySelectorAll('form[data-delayed-submit]').forEach(form => {
    const input = form.querySelector('input[type="search"]');
    if (!input) return;

    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => form.requestSubmit(), 500);
    });
  });
})();
