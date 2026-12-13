(function (Drupal, once) {
  Drupal.behaviors.achprSearchMore = {
    attach(context) {
      once('achpr-more', '.achpr-more', context).forEach((b) => {
        b.addEventListener('click', () => {
          const open = b.closest('.achpr-facet').classList.toggle('open');
          b.setAttribute('aria-expanded', String(open));
        });
      });
    },
  };
})(Drupal, once);
