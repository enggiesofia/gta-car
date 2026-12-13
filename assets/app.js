/*
 * GTACAR - animasi halaman
 *  - Lenis                 : smooth scroll
 *  - GSAP + ScrollTrigger  : judul muncul per kata, gambar mobil muncul satu per satu
 *  - Motion                : animasi masuk + hover untuk card
 *  - Navbar floating pill  : mengecil jadi logo saat scroll, melebar lagi saat di-hover
 *
 * Kalau library gagal dimuat (offline / CDN diblokir), class "js" dicabut dari <html>
 * dan semua konten tampil normal tanpa animasi.
 */
(() => {
    'use strict';

    const root = document.documentElement;
    const G = window.gsap;
    const ST = window.ScrollTrigger;
    const M = window.Motion;
    const LenisCls = window.Lenis;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || !G || !ST) {
        root.classList.remove('js');
        window.__appReady = true;
        return;
    }

    window.__appReady = true;
    G.registerPlugin(ST);
    ST.config({ ignoreMobileResize: true });


    /* ---------------------------------------------------------------
       1. Lenis - smooth scroll
       --------------------------------------------------------------- */
    let lenis = null;

    if (LenisCls) {
        lenis = new LenisCls({
            duration: 1.15,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true
        });

        // sinkronkan Lenis dengan ScrollTrigger
        lenis.on('scroll', ST.update);
        G.ticker.add((time) => lenis.raf(time * 1000));
        G.ticker.lagSmoothing(0);

        // area yang punya scroll sendiri jangan diambil alih Lenis
        document.querySelectorAll('.modal, textarea').forEach((el) => {
            el.setAttribute('data-lenis-prevent', '');
        });
        document.addEventListener('show.bs.modal', () => lenis.stop());
        document.addEventListener('hidden.bs.modal', () => lenis.start());

        // link anchor (#id) ikut scroll halus
        document.addEventListener('click', (e) => {
            const a = e.target.closest && e.target.closest('a[href^="#"]');
            if (!a) return;
            const id = a.getAttribute('href');
            if (id.length < 2) return;
            const target = document.querySelector(id);
            if (!target) return;
            e.preventDefault();
            lenis.scrollTo(target, { offset: -90 });
        });
    }


    /* ---------------------------------------------------------------
       2. Navbar floating pill
       --------------------------------------------------------------- */
    function initNav() {
        const nav = document.querySelector('.site-nav');
        if (!nav) return;

        const container = nav.querySelector('.container');
        const brand = nav.querySelector('.navbar-brand');
        const collapseEl = nav.querySelector('.navbar-collapse');
        const fades = nav.querySelectorAll('.navbar-collapse, .navbar-toggler');
        const THRESHOLD = 80;

        let compact = false;
        let scrolled = false;
        let hovered = false;
        let focused = false;
        let menuOpen = false;
        let pinned = false;      // dibuka lewat tap (layar sentuh)
        let pinY = 0;
        let lastType = 'mouse';
        let wFull = 0;
        let wMini = 0;
        let tl = null;
        let leaveTimer = null;

        const measure = () => {
            G.set(nav, { clearProps: 'width' });
            wFull = nav.getBoundingClientRect().width;
            const cs = getComputedStyle(container);
            wMini = Math.ceil(
                brand.offsetWidth +
                parseFloat(cs.paddingLeft) + parseFloat(cs.paddingRight) + 2
            );
            if (compact) G.set(nav, { width: wMini });
        };

        const shouldCompact = () => scrolled && !hovered && !focused && !menuOpen && !pinned;

        const apply = (instant) => {
            const next = shouldCompact();
            if (next === compact && !instant) return;
            compact = next;
            nav.classList.toggle('is-compact', compact);
            if (tl) tl.kill();

            if (instant) {
                G.set(nav, compact ? { width: wMini } : { clearProps: 'width' });
                G.set(fades, { autoAlpha: compact ? 0 : 1 });
                return;
            }

            tl = G.timeline();
            if (compact) {
                tl.to(fades, { autoAlpha: 0, duration: 0.22, ease: 'power2.out' })
                  .to(nav, { width: wMini, duration: 0.75, ease: 'expo.inOut' }, 0.04);
            } else {
                tl.to(nav, { width: wFull, duration: 0.8, ease: 'expo.out' })
                  .to(fades, { autoAlpha: 1, duration: 0.35, ease: 'power2.out' }, 0.2)
                  .add(() => G.set(nav, { clearProps: 'width' }));
            }
        };

        // scroll
        const onScroll = () => {
            const y = window.scrollY;
            scrolled = y > THRESHOLD;
            if (pinned && Math.abs(y - pinY) > 40) pinned = false;
            apply();
        };
        window.addEventListener('scroll', onScroll, { passive: true });

        // hover (mouse / pen). Layar sentuh: tap untuk melebarkan
        nav.addEventListener('pointerenter', (e) => {
            lastType = e.pointerType;
            if (e.pointerType === 'touch') return;
            clearTimeout(leaveTimer);
            hovered = true;
            apply();
        });
        nav.addEventListener('pointerleave', (e) => {
            if (e.pointerType === 'touch') return;
            clearTimeout(leaveTimer);
            leaveTimer = setTimeout(() => { hovered = false; apply(); }, 260);
        });
        nav.addEventListener('pointerdown', (e) => { lastType = e.pointerType; }, true);
        nav.addEventListener('click', (e) => {
            if (compact && lastType === 'touch') {
                e.preventDefault();
                e.stopPropagation();
                pinned = true;
                pinY = window.scrollY;
                apply();
            }
        }, true);

        // keyboard
        nav.addEventListener('focusin', (e) => {
            if (e.target.matches && e.target.matches(':focus-visible')) {
                focused = true;
                apply();
            }
        });
        nav.addEventListener('focusout', (e) => {
            if (!nav.contains(e.relatedTarget)) {
                focused = false;
                apply();
            }
        });

        // menu mobile terbuka -> navbar jangan mengecil
        if (collapseEl) {
            collapseEl.addEventListener('show.bs.collapse', () => {
                menuOpen = true;
                nav.classList.add('menu-open');
                apply();
            });
            collapseEl.addEventListener('hidden.bs.collapse', () => {
                menuOpen = false;
                nav.classList.remove('menu-open');
                apply();
            });
        }

        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => { measure(); apply(true); }, 120);
        });

        measure();
        onScroll();
        apply(true);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => { measure(); apply(true); });
        }

        // masuk dari atas saat halaman dibuka
        G.from(nav, {
            y: -44,
            autoAlpha: 0,
            duration: 0.9,
            ease: 'expo.out',
            delay: 0.1,
            clearProps: 'transform,opacity,visibility'
        });

        initLiquid(nav);
    }


    /* ---------------------------------------------------------------
       3. Liquid glass di menu navbar (blob kaca yang ikut hover / tekan)
       --------------------------------------------------------------- */
    function initLiquid(nav) {
        const list = nav.querySelector('.navbar-nav');
        if (!list) return;

        const links = Array.from(list.querySelectorAll('.nav-link'));
        if (!links.length) return;

        // tandai halaman aktif
        const here = location.pathname.replace(/\/index\.php$/, '/').replace(/\/$/, '') || '/';
        links.forEach((a) => {
            let p = '';
            try { p = new URL(a.href, location.href).pathname; } catch (e) { return; }
            p = p.replace(/\/index\.php$/, '/').replace(/\/$/, '') || '/';
            if (p === here) {
                a.classList.add('is-current');
                a.setAttribute('aria-current', 'page');
            }
        });

        const blob = document.createElement('span');
        blob.className = 'nav-liquid';
        blob.setAttribute('aria-hidden', 'true');
        list.prepend(blob);
        G.set(blob, { autoAlpha: 0, scale: 0.8, transformOrigin: '50% 50%' });

        let visible = false;

        const moveTo = (el) => {
            const lr = list.getBoundingClientRect();
            const r = el.getBoundingClientRect();
            const pos = { x: r.left - lr.left, y: r.top - lr.top, width: r.width, height: r.height };

            if (!visible) {
                G.set(blob, pos);
                visible = true;
                G.to(blob, { autoAlpha: 1, scale: 1, duration: 0.45, ease: 'back.out(2.4)', overwrite: 'auto' });
            } else {
                G.to(blob, { ...pos, duration: 0.9, ease: 'elastic.out(1, 0.72)', overwrite: 'auto' });
            }
        };

        const hide = () => {
            visible = false;
            G.to(blob, { autoAlpha: 0, scale: 0.85, scaleX: 0.85, scaleY: 0.85, duration: 0.3, ease: 'power2.out', overwrite: 'auto' });
        };

        const squish = () => G.to(blob, { scaleX: 1.12, scaleY: 0.84, duration: 0.18, ease: 'power2.out', overwrite: 'auto' });
        const release = () => G.to(blob, { scaleX: 1, scaleY: 1, duration: 1, ease: 'elastic.out(1.1, 0.35)', overwrite: 'auto' });

        list.addEventListener('pointerover', (e) => {
            const a = e.target.closest('.nav-link');
            if (a) moveTo(a);
        });
        list.addEventListener('pointerleave', hide);

        list.addEventListener('pointerdown', (e) => {
            const a = e.target.closest('.nav-link');
            if (!a) return;
            if (!visible) moveTo(a);
            squish();
        });
        ['pointerup', 'pointercancel'].forEach((ev) => {
            list.addEventListener(ev, () => { if (visible) release(); });
        });

        // keyboard
        list.addEventListener('focusin', (e) => {
            const a = e.target.closest('.nav-link');
            if (a && a.matches(':focus-visible')) moveTo(a);
        });
        list.addEventListener('focusout', (e) => {
            if (!list.contains(e.relatedTarget)) hide();
        });
    }


    /* ---------------------------------------------------------------
       4. Hero - teks masuk saat halaman dibuka
       --------------------------------------------------------------- */
    function initHero() {
        const hero = document.querySelector('.hero');
        if (!hero) return;

        const rise = hero.querySelectorAll('.badge, p');
        const btn = hero.querySelectorAll('.btn');

        G.fromTo(rise,
            { y: 22, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.9, ease: 'expo.out', stagger: 0.12, delay: 0.65, clearProps: 'transform' }
        );
        // tombol cuma fade (transform-nya dipakai efek tekan di CSS)
        G.fromTo(btn,
            { opacity: 0 },
            { opacity: 1, duration: 0.9, ease: 'power2.out', delay: 0.95 }
        );
    }


    /* ---------------------------------------------------------------
       5. GSAP + ScrollTrigger - judul muncul per kata
       --------------------------------------------------------------- */
    function splitWords(el) {
        const label = el.textContent.replace(/\s+/g, ' ').trim();
        const words = [];

        const walk = (node) => {
            Array.from(node.childNodes).forEach((n) => {
                if (n.nodeType === 3) {
                    const frag = document.createDocumentFragment();
                    n.textContent.split(/(\s+)/).forEach((part) => {
                        if (!part) return;
                        if (/^\s+$/.test(part)) {
                            frag.appendChild(document.createTextNode(' '));
                            return;
                        }
                        const outer = document.createElement('span');
                        outer.className = 'w';
                        outer.setAttribute('aria-hidden', 'true');
                        const inner = document.createElement('span');
                        inner.className = 'w-in';
                        inner.textContent = part;
                        outer.appendChild(inner);
                        frag.appendChild(outer);
                        words.push(inner);
                    });
                    n.replaceWith(frag);
                } else if (n.nodeType === 1 && n.tagName !== 'BR') {
                    walk(n);
                }
            });
        };

        walk(el);
        el.setAttribute('aria-label', label);
        return words;
    }

    function initHeadings() {
        const heads = document.querySelectorAll('main h1, main h2, .admin-title');

        heads.forEach((h) => {
            if (h.hasAttribute('data-no-split')) {
                h.classList.add('is-split');
                return;
            }
            const words = splitWords(h);
            if (!words.length) {
                h.classList.add('is-split');
                return;
            }

            G.set(words, { yPercent: 118, rotate: 5, transformOrigin: '0% 100%' });
            h.classList.add('is-split');

            const inHero = !!h.closest('.hero');

            G.to(words, {
                yPercent: 0,
                rotate: 0,
                duration: 1,
                ease: 'expo.out',
                stagger: 0.08,
                delay: inHero ? 0.25 : 0,
                scrollTrigger: {
                    trigger: h,
                    start: 'top 90%',
                    once: true
                }
            });
        });
    }


    /* ---------------------------------------------------------------
       6. GSAP + ScrollTrigger - gambar mobil muncul satu per satu
       --------------------------------------------------------------- */
    function initImages() {
        const imgs = Array.from(document.querySelectorAll('main .car-card img, main img.rounded-4'));
        if (!imgs.length) return;

        const done = (img) => img.classList.add('is-revealed');

        ST.batch(imgs, {
            start: 'top 92%',
            once: true,
            interval: 0.12,
            batchMax: 3,
            onEnter: (batch) => {
                G.fromTo(batch,
                    { clipPath: 'inset(0% 0% 100% 0%)', filter: 'blur(14px) brightness(1.5)' },
                    {
                        clipPath: 'inset(0% 0% 0% 0%)',
                        filter: 'blur(0px) brightness(1)',
                        duration: 1.15,
                        ease: 'expo.out',
                        stagger: 0.14,
                        delay: 0.1,
                        onComplete: function () {
                            batch.forEach(done);
                            G.set(batch, { clearProps: 'clipPath,filter' });
                        }
                    }
                );
            }
        });
    }


    /* ---------------------------------------------------------------
       7. Motion - card masuk + hover
       --------------------------------------------------------------- */
    function initCards() {
        const cards = Array.from(document.querySelectorAll('main .card, main .stat'));
        if (!cards.length) return;

        if (!M || !M.animate || !M.inView) {
            cards.forEach((c) => c.classList.add('is-in'));
            return;
        }

        const { animate, inView, hover } = M;

        // card yang muncul bersamaan diberi jeda bertahap
        let queue = 0;
        let queueTimer = null;

        inView(cards, (el) => {
            const delay = queue * 0.09;
            queue += 1;
            clearTimeout(queueTimer);
            queueTimer = setTimeout(() => { queue = 0; }, 140);

            const a = animate(
                el,
                { opacity: [0, 1], y: [56, 0], scale: [0.94, 1] },
                { duration: 0.85, delay, ease: [0.22, 1, 0.36, 1] }
            );
            Promise.resolve(a.finished || a).then(() => el.classList.add('is-in'));
            // tidak mengembalikan fungsi -> hanya sekali jalan
        }, { amount: 0.15 });

        // hover: card terangkat sedikit, gambar zoom halus
        if (hover) {
            const hoverable = cards.filter((c) => c.matches('.car-card, .stat-card'));
            hoverable.forEach((card) => {
                const img = card.querySelector('img');

                hover(card, () => {
                    animate(card, { y: -10, scale: 1.02 }, { type: 'spring', stiffness: 320, damping: 20 });
                    if (img) animate(img, { scale: 1.09 }, { duration: 0.8, ease: [0.22, 1, 0.36, 1] });

                    return () => {
                        animate(card, { y: 0, scale: 1 }, { type: 'spring', stiffness: 240, damping: 24 });
                        if (img) animate(img, { scale: 1 }, { duration: 0.7, ease: [0.22, 1, 0.36, 1] });
                    };
                });
            });
        }
    }


    /* ---------------------------------------------------------------
       8. Efek kilau yang mengikuti pointer di tombol
       --------------------------------------------------------------- */
    document.addEventListener('pointermove', (e) => {
        const b = e.target.closest && e.target.closest('.btn');
        if (!b) return;
        const r = b.getBoundingClientRect();
        b.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        b.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, { passive: true });


    /* ---------------------------------------------------------------
       Jalankan
       --------------------------------------------------------------- */
    initNav();
    initHero();
    initHeadings();
    initImages();
    initCards();

    window.addEventListener('load', () => ST.refresh());
})();
