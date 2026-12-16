/* ACHPR demo theme script (v3, 16 Dec 2026). */
(function (Drupal, once) {
  Drupal.behaviors.achprMenu = {
    attach(context) {
      once('achpr-menu', '.menu-toggle', context).forEach((b) => {
        b.addEventListener('click', () => {
          const open = b.getAttribute('aria-expanded') !== 'true';
          b.setAttribute('aria-expanded', String(open));
          document.documentElement.classList.toggle('nav-open', open);
        });
      });
    },
  };
})(Drupal, once);
