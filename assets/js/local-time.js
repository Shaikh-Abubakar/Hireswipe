// Shows <time> values in the visitor's own time zone, including rows added by "Load more".
(() => {
  const list = document.getElementById('apply-items');
  if (!list) return;
  const format = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' });
  const convert = () => list.querySelectorAll('time:not([data-local])').forEach(time => {
    time.textContent = format.format(new Date(time.dateTime));
    time.dataset.local = '1';
  });
  convert();
  new MutationObserver(convert).observe(list, { childList: true });
})();
