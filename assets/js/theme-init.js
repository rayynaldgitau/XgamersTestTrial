(function () {
    'use strict';
    var mq = window.matchMedia('(prefers-color-scheme: dark)');
    function sync(e) {
        document.documentElement.setAttribute('data-bs-theme', e.matches ? 'dark' : 'light');
    }
    sync(mq);
    if (mq.addEventListener) {
        mq.addEventListener('change', sync);
    } else if (mq.addListener) {
        mq.addListener(sync);
    }
})();
