(() => {
  const dialog = document.querySelector('dialog.match');
  if (dialog && dialog.showModal) { dialog.close(); dialog.showModal(); }
  const form = document.querySelector('.swipe-actions');
  const card = document.querySelector('#deck .stack > .swipe-card, #deck > .swipe-card');
  if (!form || !card) return;
  const [no, yes] = form.querySelectorAll('button[name=action]');
  const status = document.getElementById('swipe-status');
  const stamps = card.querySelectorAll('.stamp');
  let start = null, dx = 0, busy = false;

  const move = x => {
    card.style.transform = x ? `translateX(${x}px) rotate(${x / 25}deg)` : '';
    if (stamps[0]) stamps[0].style.opacity = Math.max(0, Math.min(1, x / 90));
    if (stamps[1]) stamps[1].style.opacity = Math.max(0, Math.min(1, -x / 90));
  };
  form.addEventListener('submit', e => {
    if (busy) return e.preventDefault();
    if (!navigator.onLine) {
      e.preventDefault();
      move(0);
      status.textContent = 'You are offline. Check your connection, then try again.';
      return;
    }
    busy = true;
    status.textContent = 'Saving…';
    // Disable after the browser has read the clicked button's value.
    setTimeout(() => { no.disabled = yes.disabled = true; });
  });
  const decide = liked => {
    if (busy) return;
    move((liked ? 1 : -1) * window.innerWidth);
    setTimeout(() => form.requestSubmit(liked ? yes : no), 180);
  };
  card.addEventListener('pointerdown', e => {
    if (busy || e.button || e.target.closest('summary, a, .details')) return;
    start = e.clientX; dx = 0;
    card.setPointerCapture(e.pointerId);
    card.classList.add('dragging');
  });
  card.addEventListener('pointermove', e => { if (start !== null) move(dx = e.clientX - start); });
  const end = cancelled => {
    if (start === null) return;
    start = null;
    card.classList.remove('dragging');
    if (!cancelled && Math.abs(dx) > 100) decide(dx > 0); else move(0);
  };
  card.addEventListener('pointerup', () => end(false));
  card.addEventListener('pointercancel', () => end(true));
  document.addEventListener('keydown', e => {
    if (e.repeat || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey || (dialog && dialog.open)) return;
    if (e.target.closest('input, textarea, select')) return;
    if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); decide(e.key === 'ArrowRight'); }
  });
  // Coming back with the browser's Back button must not leave a stuck card.
  window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
})();
