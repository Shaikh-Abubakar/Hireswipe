(() => {
  const feed = document.getElementById('feed');
  if (!feed) return;
  const deck = document.getElementById('deck');
  const actions = document.getElementById('actions');
  const errorBox = document.getElementById('feed-error');
  const dialog = document.getElementById('match');
  const yes = actions.querySelector('[data-yes]').dataset.act; // swipe right
  const START = 10; // px of movement before a gesture counts as anything
  let busy = false, drag = null, ignoreClick = false;

  const card = () => deck.querySelector('.swipe-card');
  const wait = ms => new Promise(done => setTimeout(done, ms));
  const move = (el, x) => {
    el.style.transform = x ? `translateX(${x}px) rotate(${x / 25}deg)` : '';
    el.dataset.hint = x > 40 ? 'yes' : x < -40 ? 'reject' : '';
  };
  const showError = text => { errorBox.textContent = text; errorBox.hidden = !text; };
  const setBusy = value => {
    busy = value;
    actions.querySelectorAll('button').forEach(b => { b.disabled = value; });
  };

  async function post(id, action) {
    const abort = new AbortController();
    const timer = setTimeout(() => abort.abort(), 15000);
    try {
      const response = await fetch(feed.dataset.action, {
        method: 'POST',
        body: new URLSearchParams({ csrf: feed.dataset.csrf, id, action }),
        signal: abort.signal
      });
      // Signed out: the server redirected to another page.
      if (response.redirected) { location.reload(); return new Promise(() => {}); }
      if (response.status === 403) throw new Error(feed.dataset.session);
      if (!response.ok) throw new Error(feed.dataset.error);
      const data = await response.json();
      if (!data.ok && !data.gone) throw new Error(data.message);
      return data;
    } catch (error) {
      // Network, timeout and bad JSON errors have browser text: show ours.
      const ours = [feed.dataset.error, feed.dataset.session].includes(error.message);
      throw new Error(ours ? error.message : feed.dataset.error);
    } finally {
      clearTimeout(timer);
    }
  }

  async function act(action) {
    const current = card();
    if (busy || !current) return;
    setBusy(true);
    showError('');
    current.classList.add('is-moving');
    const way = action === yes ? 1 : -1;
    move(current, way * window.innerWidth);
    current.style.opacity = '0';
    try {
      const [data] = await Promise.all([post(current.dataset.id, action), wait(220)]);
      deck.innerHTML = data.card; // built and escaped in PHP
      actions.hidden = !card();
      showError(data.message);
      if (data.match) {
        document.getElementById('match-text').textContent = data.match;
        dialog.showModal();
      }
    } catch (error) {
      move(current, 0); // keep the card
      current.style.opacity = '';
      showError(error.message);
    } finally {
      setBusy(false);
    }
  }

  function toggleDetails() {
    const button = deck.querySelector('[data-details]');
    const details = document.getElementById('card-details');
    if (!button || !details) return;
    details.hidden = !details.hidden;
    button.setAttribute('aria-expanded', String(!details.hidden));
    button.textContent = details.hidden ? button.dataset.more : button.dataset.less;
  }

  actions.addEventListener('click', event => {
    const button = event.target.closest('[data-act]');
    if (button) act(button.dataset.act);
  });

  deck.addEventListener('click', event => {
    if (ignoreClick) { ignoreClick = false; return; }
    // Links and the open details must not close the card.
    if (event.target.closest('a, .details')) return;
    if (card() && !busy && event.target.closest('.swipe-card')) toggleDetails();
  });

  // Pointer events cover both mouse and touch.
  deck.addEventListener('pointerdown', event => {
    ignoreClick = false;
    const el = event.target.closest('.swipe-card');
    if (!el || busy || drag || !event.isPrimary || event.button !== 0 || event.target.closest('button, a')) return;
    drag = { el, id: event.pointerId, x: event.clientX, y: event.clientY, dx: 0, swiping: false };
  });

  window.addEventListener('pointermove', event => {
    if (!drag || event.pointerId !== drag.id) return;
    const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
    if (!drag.swiping) {
      if (Math.hypot(dx, dy) < START) return;
      if (Math.abs(dx) < Math.abs(dy) * 1.5) { drag = null; ignoreClick = true; return; } // a scroll
      drag.swiping = true;
      drag.el.setPointerCapture(drag.id);
      drag.el.classList.remove('is-moving');
    }
    drag.dx = dx;
    move(drag.el, dx);
  });

  function release(event) {
    if (!drag || event.pointerId !== drag.id) return;
    const { el, dx, swiping } = drag;
    drag = null;
    if (!swiping) return; // a tap: the click handler opens the details
    ignoreClick = true;
    el.classList.add('is-moving');
    const needed = Math.min(120, el.offsetWidth * 0.35);
    if (event.type === 'pointerup' && Math.abs(dx) >= needed) act(dx > 0 ? yes : 'reject');
    else move(el, 0);
  }
  window.addEventListener('pointerup', release);
  window.addEventListener('pointercancel', release);
})();
