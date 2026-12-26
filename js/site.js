(function () {
    'use strict';
    var still = matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Copy buttons on giving details
    document.querySelectorAll('[data-copy]').forEach(function (b) {
        b.addEventListener('click', function () {
            var done = function (text) { b.textContent = text; setTimeout(function () { b.textContent = 'Copy'; }, 2500); };
            var select = function () {
                // No clipboard access (for example without HTTPS): select it so the visitor can copy by hand.
                getSelection().selectAllChildren(b.previousElementSibling);
                done('Selected');
            };
            if (!navigator.clipboard) return select();
            navigator.clipboard.writeText(b.dataset.copy).then(function () { done('Copied'); }, select);
        });
    });

    // Home banners
    var hero = document.querySelector('[data-banners]');
    if (hero) {
        var slides = hero.querySelectorAll('.hero__slide'), at = 0, timer = null;
        var play = hero.querySelector('[data-play]');
        var show = function (i) {
            at = (i + slides.length) % slides.length;
            slides.forEach(function (s, n) { s.classList.toggle('is-on', n === at); s.inert = n !== at; });
        };
        var run = function (on) {
            clearInterval(timer);
            timer = on ? setInterval(function () { show(at + 1); }, 7000) : null;
            play.textContent = on ? 'Pause' : 'Play';
        };
        hero.querySelectorAll('[data-go]').forEach(function (b) {
            b.addEventListener('click', function () { show(at + Number(b.dataset.go)); run(false); });
        });
        play.addEventListener('click', function () { run(!timer); });
        show(0);
        run(!still);
    }

    // Gallery: open photos over the page
    var album = document.querySelector('[data-lightbox]');
    if (album && window.HTMLDialogElement) {
        var links = [].slice.call(album.querySelectorAll('a')), now = 0;
        var box = document.createElement('dialog');
        box.className = 'lightbox';
        box.setAttribute('aria-label', 'Photo');
        box.innerHTML = '<img alt=""><div><button type="button" class="btn" data-n="-1">Previous</button><button type="button" class="btn" data-n="1">Next</button><button type="button" class="btn" data-x>Close</button></div>';
        document.body.append(box);
        var open = function (i) {
            now = (i + links.length) % links.length;
            var img = box.querySelector('img');
            img.src = links[now].href;
            img.alt = links[now].querySelector('img').alt;
        };
        links.forEach(function (a, i) { a.addEventListener('click', function (e) { e.preventDefault(); open(i); box.showModal(); }); });
        box.addEventListener('click', function (e) {
            if (e.target.dataset.n) open(now + Number(e.target.dataset.n));
            else if (e.target === box || 'x' in e.target.dataset) box.close();
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') open(now + 1);
            if (e.key === 'ArrowLeft') open(now - 1);
        });
    }
})();
