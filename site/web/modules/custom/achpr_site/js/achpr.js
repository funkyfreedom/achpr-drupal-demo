/**
 * Opens a cited paragraph or article in a preview instead of leaving the page.
 * Without JavaScript the link still goes to the paragraph on its own page.
 */
(function (Drupal, once) {
  Drupal.behaviors.achprPreview = {
    attach(context) {
      once('achpr-preview', 'a[data-preview]', context).forEach((a) => {
        a.addEventListener('click', async (e) => {
          const dlg = document.querySelector('.achpr-preview');
          if (!dlg || typeof dlg.showModal !== 'function') return;
          e.preventDefault();
          dlg.querySelector('.achpr-preview-h').textContent = Drupal.t('Loading…');
          dlg.querySelector('blockquote').textContent = '';
          dlg.querySelector('.achpr-preview-actions a').href = a.href;
          dlg.showModal();
          try {
            const r = await fetch(a.dataset.preview, { headers: { Accept: 'application/json' } });
            const d = await r.json();
            dlg.querySelector('.achpr-preview-h').textContent = d.title;
            dlg.querySelector('blockquote').textContent = d.found ? d.text : Drupal.t('This paragraph could not be found.');
            dlg.querySelector('.achpr-preview-actions a').href = d.url;
          } catch (err) {
            window.location = a.href;
          }
        });
      });
      once('achpr-preview-close', '.achpr-preview [data-close]', context).forEach((b) => {
        b.addEventListener('click', () => b.closest('dialog').close());
      });
    },
  };
})(Drupal, once);
