(() => {
  const toast = document.getElementById('toast');
  let toastTimer;
  function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  }

  // Quick feedback only. The server repeats every check.
  const phoneOk = value => /^\+?[0-9]{10,15}$/.test(value.replace(/[\s()-]/g, ''));
  const emailOk = value => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
  const rules = {
    required: value => value.trim() !== '',
    email: value => emailOk(value.trim()),
    phone: value => phoneOk(value.trim()),
    identity: value => {
      const v = value.trim();
      return v.includes('@') ? emailOk(v) : phoneOk(v);
    },
    // Same rule as password_is_strong() in PHP.
    'new-password': value => value.length >= 8 && /[A-Za-z]/.test(value) && /[0-9]|[^A-Za-z0-9_]/.test(value),
    confirm: (value, form) => value !== '' && value === form.elements.password.value,
    otp: value => /^\d{6}$/.test(value.trim()),

    // Wizard rules. Each has a matching check in PHP.
    name: (value, form, input) => {
      const v = value.trim();
      return [...v].length <= 255 && new RegExp(`^(?:${input.dataset.pattern})$`, 'u').test(v);
    },
    text: (value, form, input) => value.trim() !== '' && value.length <= Number(input.dataset.max),
    money: value => /^\d{1,10}(\.\d{1,2})?$/.test(value.trim()) && Number(value) > 0,
    // Job form. amount allows thousand separators.
    amount: value => {
      const n = value.trim().replace(/,/g, '');
      return /^\d{1,10}(\.\d{1,2})?$/.test(n) && Number(n) > 0;
    },
    whole: value => /^\d{1,3}$/.test(value.trim()) && Number(value) <= 255,
    choice: (value, form, input) => form.elements[input.name].value !== '',
    upload: (value, form, input) => input.files.length > 0 || input.dataset.saved === '1',
    photo: (value, form, input) => input.dataset.pending !== '1' && (input.files.length > 0 || input.dataset.saved === '1'),
    age: value => /^\d{1,3}$/.test(value.trim()) && Number(value) >= 16 && Number(value) <= 100,
    experience: (value, form, input) => /^\d{1,3}$/.test(value.trim()) && Number(value) < Number(input.dataset.age),
    checked: (value, form, input) => form.querySelector(`[name="${input.name}"]:checked`) !== null,
    ticket: (value, form, input) => {
      // Edit profile: a row ticked "Remove this ticket" counts as empty.
      const removed = row => row.querySelector('[data-delete]')?.checked === true;
      const own = input.closest('[data-ticket]');
      if (value.trim() && !removed(own)) return true;
      const hasPdf = row => {
        if (removed(row) || row.querySelector('[data-remove]')?.checked) return false;
        return row.querySelector('[type="file"]').files.length > 0 || row.dataset.saved === '1';
      };
      if (hasPdf(own)) return false;
      // The first box also reports "no tickets at all".
      return !input.dataset.first || [...form.querySelectorAll('[data-ticket]')].some(row =>
        !removed(row) && (row.querySelector('[data-rule="ticket"]').value.trim() !== '' || hasPdf(row)));
    }
  };

  function messageFor(input) {
    const value = input.value.trim();
    if (input.dataset.rule === 'experience' && /^\d{1,3}$/.test(value)) return input.dataset.errorAge;
    if (input.dataset.rule === 'ticket') {
      const row = input.closest('[data-ticket]');
      const hasPdf = !row.querySelector('[data-delete]:checked, [data-remove]:checked')
        && (row.querySelector('[type="file"]').files.length > 0 || row.dataset.saved === '1');
      return hasPdf ? input.dataset.errorPdf : input.dataset.error;
    }
    if (input.dataset.rule === 'photo' && input.dataset.pending === '1') return input.dataset.errorPending;
    const looksLikePhone = /^\+?[0-9\s()-]+$/.test(value);
    return input.dataset.rule === 'identity' && looksLikePhone ? input.dataset.errorPhone : input.dataset.error;
  }

  function check(input) {
    const ok = rules[input.dataset.rule](input.value, input.form, input);
    const slot = input.form.querySelector(`[data-error-for="${input.name}"]`);
    if (slot) slot.textContent = ok ? '' : messageFor(input);
    if (ok) input.removeAttribute('aria-invalid');
    else input.setAttribute('aria-invalid', 'true');
    return ok;
  }

  document.querySelectorAll('form[data-validate]').forEach(form => {
    const inputs = [...form.querySelectorAll('[data-rule]')];
    form.addEventListener('submit', event => {
      // Back keeps what was typed without checking it.
      if (event.submitter && event.submitter.value === 'back') return;
      const bad = inputs.filter(input => !check(input));
      if (bad.length) { event.preventDefault(); bad[0].focus(); }
    });
    // Once a field shows an error, clear it as soon as the value is fixed.
    form.addEventListener('input', () => {
      inputs.filter(input => input.hasAttribute('aria-invalid')).forEach(check);
    });
  });

  // Show 30000 as 30,000 when the field loses focus.
  document.querySelectorAll('input[data-amount]').forEach(input => {
    input.addEventListener('blur', () => {
      const n = input.value.trim().replace(/,/g, '');
      if (!/^\d+(\.\d{0,2})?$/.test(n)) return;
      const [whole, part] = n.split('.');
      input.value = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + (part ? `.${part}` : '');
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  document.querySelectorAll('button[data-wait]').forEach(button => {
    let left = Number(button.dataset.wait);
    if (!left) return;
    const timer = setInterval(() => {
      left -= 1;
      button.textContent = left > 0 ? `Resend code (${left}s)` : 'Resend code';
      if (left <= 0) { button.disabled = false; clearInterval(timer); }
    }, 1000);
  });
})();
