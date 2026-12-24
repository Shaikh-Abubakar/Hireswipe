/* PDF inputs: <input type="file" data-max-bytes>. Checks type and size and shows
   the file name and size. The server checks again. */
(() => {
  const size = bytes => bytes < 1048576
    ? `${Math.max(1, Math.round(bytes / 1024))} KB`
    : `${(bytes / 1048576).toFixed(1)} MB`;

  document.querySelectorAll('input[type="file"][data-max-bytes]').forEach(input => {
    const slot = input.form.querySelector(`[data-error-for="${input.name}"]`);
    const info = input.closest('[data-ticket]').querySelector('[data-info]');
    const previous = info.textContent;

    input.addEventListener('change', () => {
      const file = input.files[0];
      let error = '';
      if (file && !/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') error = input.dataset.typeError;
      else if (file && file.size > Number(input.dataset.maxBytes)) error = input.dataset.sizeError;
      if (error) input.value = '';
      slot.textContent = error;
      info.textContent = input.files.length ? `${file.name} · ${size(file.size)}` : previous;
    });
  });
})();
