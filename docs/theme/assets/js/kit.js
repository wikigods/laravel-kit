"use strict";

/* position: sticky for the sidebar (https://github.com/wilddeer/stickyfill) */
Stickyfill.add(document.querySelectorAll('.sticky'));

/* Scrollspy only on the sections of the current page (https://github.com/cferdinandi/gumshoe) */
if (document.querySelector('#doc-nav .doc-sub-menu a')) {
    new Gumshoe('#doc-nav .doc-sub-menu a', { offset: 0 });
}
