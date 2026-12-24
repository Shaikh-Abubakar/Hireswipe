/* Preview and shrink images before upload. Use: <input type="file" data-resize="MAX_BYTES" data-preview="#img">.
   The server checks type and size again. */
(() => {
  const MAX_SIDE = 1024;

  async function shrink(file, maxBytes) {
    const bitmap = await createImageBitmap(file); // also proves it is a readable image
    if (file.size <= maxBytes) return file;

    const canvas = document.createElement('canvas');
    let scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    let blob;
    do {
      canvas.width = Math.max(1, Math.round(bitmap.width * scale));
      canvas.height = Math.max(1, Math.round(bitmap.height * scale));
      canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      blob = await new Promise(done => canvas.toBlob(done, file.type, 0.85));
      scale *= 0.8;
    } while (blob && blob.size > maxBytes && canvas.width > 1);

    if (!blob || blob.size > maxBytes) throw new Error('too large');
    return new File([blob], file.name, { type: file.type });
  }

  document.querySelectorAll('input[type="file"][data-resize]').forEach(input => {
    const preview = document.querySelector(input.dataset.preview);
    const slot = input.form.querySelector(`[data-error-for="${input.name}"]`);
    const previous = preview.getAttribute('src');

    function show(src) {
      preview.hidden = !src;
      if (src) preview.src = src; else preview.removeAttribute('src');
    }

    input.addEventListener('change', async () => {
      const file = input.files[0];
      slot.textContent = '';
      if (!file) { show(previous); return; }

      const buttons = [...input.form.querySelectorAll('[type="submit"]')];
      buttons.forEach(button => { button.disabled = true; });
      try {
        if (!['image/jpeg', 'image/png'].includes(file.type)) throw new Error('type');
        const transfer = new DataTransfer();
        transfer.items.add(await shrink(file, Number(input.dataset.resize)));
        input.files = transfer.files;
        show(URL.createObjectURL(input.files[0]));
      } catch (error) {
        input.value = '';
        show(previous);
        slot.textContent = input.dataset.error;
      } finally {
        buttons.forEach(button => { button.disabled = false; });
      }
    });
  });
})();
