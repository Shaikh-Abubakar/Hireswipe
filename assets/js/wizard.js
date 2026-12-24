/* Character counters: <textarea maxlength="1000" data-counter="#id" data-full="message">. */
(() => {
  document.querySelectorAll('[data-counter]').forEach(field => {
    const output = document.querySelector(field.dataset.counter);
    const update = () => {
      const full = field.value.length >= field.maxLength;
      output.textContent = `${field.value.length} / ${field.maxLength}` + (full ? ` · ${field.dataset.full}` : '');
      output.classList.toggle('is-full', full);
    };
    field.addEventListener('input', update);
    update();
  });
})();
