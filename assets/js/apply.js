// Shared by seeker Apply and employer Search (markup from includes/list.php).
(() => {
  const root = document.getElementById('apply');
  if (!root) return;
  const items = document.getElementById('apply-items');
  const empty = document.getElementById('apply-empty');
  const moreButton = document.getElementById('apply-more');
  const filters = document.getElementById('apply-filters');
  const dialog = document.getElementById('invite-dialog');
  const messageBox = document.getElementById('apply-message');
  let next = root.dataset.next;
  let query = {};
  let inviteId = '';
  let latest = 0; // number of the newest list request; older replies are ignored
  let timer;

  // textContent only, so messages are never read as HTML.
  const show = (text, good) => {
    messageBox.textContent = text;
    messageBox.className = 'alert ' + (good ? 'alert-success' : 'alert-error');
    messageBox.hidden = !text;
    if (text) messageBox.scrollIntoView({ block: 'nearest' });
  };
  const refresh = () => {
    empty.textContent = Object.values(query).some(Boolean) ? root.dataset.nodata : root.dataset.empty;
    empty.hidden = items.children.length > 0 || !!next;
    moreButton.hidden = !next;
  };

  async function post(fields) {
    let response;
    try {
      response = await fetch(root.dataset.action, {
        method: 'POST',
        body: new URLSearchParams({ csrf: root.dataset.csrf, ...fields }),
        signal: AbortSignal.timeout(15000)
      });
      if (response.redirected) { location.reload(); return new Promise(() => {}); }
      if (response.ok) return await response.json();
    } catch { /* network, timeout or bad JSON: handled below */ }
    throw new Error(response?.status === 403 ? root.dataset.session : root.dataset.error);
  }

  // append = "Load more"; otherwise the list is replaced (a new search).
  async function load(append) {
    const number = ++latest;
    moreButton.disabled = true;
    try {
      const data = await post({ action: 'list', list: root.dataset.list, ...query, cursor: append ? next : '' });
      if (number !== latest) return;
      if (!append) items.textContent = '';
      items.insertAdjacentHTML('beforeend', data.html); // built and escaped in PHP
      next = data.next || '';
      show('');
      refresh();
    } catch (error) {
      if (number === latest) show(error.message);
    } finally {
      if (number === latest) moreButton.disabled = false;
    }
  }

  moreButton.addEventListener('click', () => load(true));

  const readFilters = () => Object.fromEntries(
    [...filters.querySelectorAll('[name]')].map(field => [field.name, field.value.trim()]));
  filters?.addEventListener('input', () => {
    clearTimeout(timer);
    latest++; // anything still on its way is now out of date
    next = '';
    moreButton.hidden = true;
    timer = setTimeout(() => { query = readFilters(); load(false); }, 400);
  });

  // Invite: pick a job in the dialog, then send.
  dialog?.addEventListener('click', async event => {
    const choice = event.target.closest('button[data-job]');
    if (!choice) return;
    dialog.close();
    try {
      const data = await post({ action: 'invite', id: inviteId, job: choice.dataset.job });
      show(data.message, data.success);
    } catch (error) {
      show(error.message);
    }
  });

  items.addEventListener('click', async event => {
    const button = event.target.closest('button[data-act]');
    if (!button) return;
    const item = button.closest('.apply-item');
    if (button.dataset.act === 'invite') {
      inviteId = item.dataset.id;
      show('');
      dialog.showModal();
      return;
    }
    const buttons = item.querySelectorAll('button');
    buttons.forEach(b => { b.disabled = true; });
    show('');
    try {
      const data = await post({ action: button.dataset.act, id: item.dataset.id });
      show(data.message, data.success);
      // The list may have been redrawn while waiting, so find the item again.
      const current = items.querySelector(`[data-id="${item.dataset.id}"]`);
      if (current && data.remove) {
        current.remove();
        if (!items.children.length && next) load(true);
        else refresh();
      } else if (current && data.done) {
        const done = document.createElement('span');
        done.className = 'status';
        done.textContent = data.done;
        current.querySelector('[data-act="interest"]')?.replaceWith(done);
      } else if (current) {
        current.querySelector('.job-actions')?.remove();
        if (data.status) current.querySelector('.status').textContent = data.status;
        else location.reload(); // answered elsewhere: show the real status
      }
    } catch (error) {
      show(error.message);
      buttons.forEach(b => { b.disabled = false; });
    }
  });
})();
