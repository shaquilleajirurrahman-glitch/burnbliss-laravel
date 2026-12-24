/*
 * Burn & Bliss — carousel banner Beranda: tab di bawah slide, geser otomatis, jeda saat disentuh/difokus.
 */
$(function () {
    const $root = $('[data-bb-carousel]');
    const $slides = $root.find('[data-slide]');
    const $tabs = $root.find('[data-go]');

    if ($slides.length < 2) {
        return;
    }

    const INTERVAL = 7000;
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = 0;
    let timer = null;
    let userPaused = false;

    function show(index) {
        current = (index + $slides.length) % $slides.length;
        $slides.each(function (i) {
            $(this).prop('hidden', i !== current);
        });
        $tabs.each(function (i) {
            $(this).toggleClass('active', i === current).attr('aria-selected', i === current ? 'true' : 'false');
        });
    }

    function stop() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    function start() {
        stop();
        if (!reduceMotion && !userPaused) {
            timer = setInterval(() => show(current + 1), INTERVAL);
        }
    }

    $tabs.on('click', function () {
        userPaused = true; // pelanggan memilih sendiri: berhenti menggeser otomatis
        stop();
        show(Number($(this).data('go')));
    });

    $root.on('mouseenter focusin', stop).on('mouseleave focusout', start);
    $(document).on('visibilitychange', () => (document.hidden ? stop() : start()));

    start();
});
