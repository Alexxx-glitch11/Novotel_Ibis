document.addEventListener('DOMContentLoaded', () => {
        /* ===== Menu hamburger (HP) ===== */
    const navToggle = document.getElementById('nav-toggle');
    const mainNav = document.getElementById('main-nav');
    if (navToggle && mainNav) {
        const setNav = (open) => {
            mainNav.classList.toggle('hidden', !open);
            mainNav.classList.toggle('flex', open);
            navToggle.setAttribute('aria-expanded', String(open));
        };
        navToggle.addEventListener('click', () => {
            setNav(navToggle.getAttribute('aria-expanded') !== 'true');
        });
        // tutup menu setelah salah satu link diklik
        mainNav.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => setNav(false)));
    }
        /* ===== Dropdown bahasa ===== */
    const langToggle = document.getElementById('lang-toggle');
    const langMenu = document.getElementById('lang-menu');
    if (langToggle && langMenu) {
        const setLang = (open) => {
            langMenu.classList.toggle('hidden', !open);
            langToggle.setAttribute('aria-expanded', String(open));
        };
        langToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            setLang(langToggle.getAttribute('aria-expanded') !== 'true');
        });
        document.addEventListener('click', (e) => {
            if (!langMenu.contains(e.target)) setLang(false);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') setLang(false);
        });
    }
    /* ===== Hidden Trigger 3x klik logo beranda -> masuk backend (/login) ===== */
    const staffTrigger = document.querySelector('[data-staff-login-trigger]');
    if (staffTrigger) {
        let clickCount = 0;
        let resetTimer = null;
        let singleNavTimer = null;

        staffTrigger.addEventListener('click', (e) => {
            // Biarkan Ctrl/Cmd/Shift-click atau middle-click tetap berjalan normal.
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            e.preventDefault();

            clickCount += 1;
            clearTimeout(resetTimer);
            clearTimeout(singleNavTimer);

            if (clickCount >= 3) {
                clickCount = 0;
                const loginUrl = staffTrigger.getAttribute('data-login-url') || '/login';
                window.location.href = loginUrl;
                return;
            }

            if (clickCount === 1) {
                singleNavTimer = window.setTimeout(() => {
                    if (clickCount === 1) {
                        clickCount = 0;
                        if (staffTrigger.getAttribute('data-is-home') === '1') {
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            setActiveNav('home');
                        } else {
                            window.location.href = staffTrigger.getAttribute('href') || '/';
                        }
                    }
                }, 420);
            }

            resetTimer = window.setTimeout(() => {
                clickCount = 0;
            }, 1200);
        });
    }

    /* ===== Underline aktif pada navbar pelanggan ===== */
    const navItems = Array.from(document.querySelectorAll('#main-nav [data-nav-key]'));
    const setActiveNav = (activeKey) => {
        navItems.forEach((link) => {
            const isActive = link.getAttribute('data-nav-key') === activeKey;
            link.classList.toggle('text-neutral-900', isActive);
            link.classList.toggle('after:scale-x-100', isActive);
            link.classList.toggle('after:scale-x-0', !isActive);
        });
    };

    const heroSection = document.getElementById('hero');
    const outletSection = document.getElementById('pilih-restoran');
    const isHomePage = Boolean(heroSection && outletSection);
    let autoScrollCancelled = false;

    if (isHomePage) {
        const homeNav = document.querySelector('#main-nav [data-nav-key="home"]');
        const restNav = document.querySelector('#main-nav [data-nav-key="restaurant"]');

        if (window.location.hash === '#pilih-restoran') {
            setActiveNav('restaurant');
        }

        homeNav?.addEventListener('click', (e) => {
            e.preventDefault();
            autoScrollCancelled = true;
            setActiveNav('home');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            if (window.location.hash) {
                history.replaceState(null, '', window.location.pathname);
            }
        });

        restNav?.addEventListener('click', (e) => {
            e.preventDefault();
            autoScrollCancelled = true;
            setActiveNav('restaurant');
            outletSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            history.replaceState(null, '', '#pilih-restoran');
        });

        let navScrollRaf = null;
        const syncNavUnderline = () => {
            navScrollRaf = null;
            const rect = outletSection.getBoundingClientRect();
            const threshold = window.innerHeight * 0.45;
            if (rect.top <= threshold) {
                setActiveNav('restaurant');
            } else {
                setActiveNav('home');
            }
        };
        window.addEventListener('scroll', () => {
            if (!navScrollRaf) {
                navScrollRaf = requestAnimationFrame(syncNavUnderline);
            }
        }, { passive: true });
    }

    /* ===== Tombol "Reservasi Sekarang" -> slide ke outlet ===== */
    const btn = document.getElementById('btn-reservasi');

    const scrollToOutlets = (smooth = true) => {
        if (!outletSection) return;
        outletSection.scrollIntoView({
            behavior: smooth && !window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'auto',
            block: 'start',
        });
        setActiveNav('restaurant');
        outletSection.classList.remove('pulse');
        void outletSection.offsetWidth;
        outletSection.classList.add('pulse');
    };

    if (btn) {
        btn.addEventListener('click', () => {
            autoScrollCancelled = true;
            const target = document.querySelector(btn.dataset.target);
            if (!target) return;
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setActiveNav('restaurant');
            target.classList.remove('pulse');
            void target.offsetWidth;
            target.classList.add('pulse');
        });
    }

    /* ===== Auto-scroll (Ghost Scroll) saat masuk atau refresh beranda ===== */
    if (outletSection && !window.location.hash) {
        const cancelAutoScroll = () => {
            autoScrollCancelled = true;
            window.removeEventListener('wheel', cancelAutoScroll);
            window.removeEventListener('touchstart', cancelAutoScroll);
            window.removeEventListener('keydown', onKeyCancel);
        };
        const onKeyCancel = (e) => {
            if (['ArrowDown', 'ArrowUp', 'PageDown', 'PageUp', 'Space', ' '].includes(e.key)) {
                cancelAutoScroll();
            }
        };

        window.addEventListener('wheel', cancelAutoScroll, { passive: true, once: true });
        window.addEventListener('touchstart', cancelAutoScroll, { passive: true, once: true });
        window.addEventListener('keydown', onKeyCancel, { passive: true });

        window.setTimeout(() => {
            window.removeEventListener('wheel', cancelAutoScroll);
            window.removeEventListener('touchstart', cancelAutoScroll);
            window.removeEventListener('keydown', onKeyCancel);

            if (autoScrollCancelled || window.scrollY > 40) return;

            scrollToOutlets(true);
        }, 900);
    }

    /* ===== Slider hero ===== */
    const hero  = document.getElementById('hero');
    const track = hero ? hero.querySelector('.hero-track') : null;
    const dotsBox = hero ? hero.querySelector('.hero-dots') : null;
    if (!track) return;

    function syncHeroVideos() {
        track.querySelectorAll('video').forEach((v) => {
            v.muted = true;
            if (v.paused) {
                v.play().catch(() => {});
            }
        });
    }

    syncHeroVideos();

    const count = track.children.length;
    if (count < 2) return;

    // duplikat slide pertama di akhir supaya putaran dari terakhir ke pertama mulus
    track.appendChild(track.children[0].cloneNode(true));
    syncHeroVideos();

    // Pastikan gambar slide berikutnya sudah di-decode penuh sebelum perpindahan slide
    Array.from(track.querySelectorAll('img')).forEach((img) => {
        if (img.decode) {
            img.decode().catch(() => {});
        }
    });

    const interval = parseInt(hero.dataset.interval, 10) || 5000;
    let index = 0;
    let timer = null;

    // titik penanda
    const dots = [];
    for (let n = 0; n < count; n++) {
        const d = document.createElement('button');
        d.type = 'button';
        d.setAttribute('aria-label', 'Gambar ' + (n + 1));
        d.addEventListener('click', () => { go(n); restart(); });
        dotsBox.appendChild(d);
        dots.push(d);
    }

    function updateDots() {
        dots.forEach((d, n) => d.classList.toggle('active', n === index % count));
    }

    function go(n) {
        index = n;
        track.style.transition = 'transform .9s ease';
        track.style.transform = 'translateX(-' + (index * 100) + '%)';
        updateDots();
        syncHeroVideos();
    }

    // setelah sampai slide duplikat, loncat diam-diam ke slide pertama
    track.addEventListener('transitionend', () => {
        if (index === count) {
            track.style.transition = 'none';
            index = 0;
            track.style.transform = 'translateX(0)';
            updateDots();
        }
    });

    function next() { go(index + 1); }
    function start() { timer = setInterval(next, interval); }
    function stop()  { clearInterval(timer); }
    function restart() { stop(); start(); }

    updateDots();

    // pengguna yang mematikan animasi: slider tidak jalan otomatis
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    start();
    hero.addEventListener('mouseenter', stop);   // berhenti saat kursor di hero
    hero.addEventListener('mouseleave', start);
});

document.addEventListener('DOMContentLoaded', () => {
    const carousel = document.getElementById('event-carousel');
    if (!carousel) return;

    const track = carousel.querySelector('.ev-track');
    const prevBtn = carousel.querySelector('[data-ev-prev]');
    const nextBtn = carousel.querySelector('[data-ev-next]');
    const dotsBox = carousel.querySelector('.ev-dots');
    const cards = Array.from(carousel.querySelectorAll('.ev-card'));
    if (!track || !cards.length) return;

    const gapPx = 20;
    let dots = [];
    let rafId = null;

    function metrics() {
        const cardWidth = cards[0].getBoundingClientRect().width || 300;
        const step = cardWidth + gapPx;
        const visibleCount = Math.max(1, Math.round((track.clientWidth + gapPx) / step));
        const maxStep = Math.max(0, cards.length - visibleCount);
        const canScroll = track.scrollWidth > track.clientWidth + 4;
        return { step, maxStep, canScroll };
    }

    function buildDots(maxStep, canScroll) {
        if (!dotsBox) return;
        const count = canScroll ? maxStep + 1 : 0;
        if (dots.length === count) return;
        dotsBox.innerHTML = '';
        dots = [];
        if (count <= 1) {
            dotsBox.hidden = true;
            return;
        }
        for (let i = 0; i < count; i++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('aria-label', 'Slide event ' + (i + 1));
            btn.addEventListener('click', () => {
                const { step } = metrics();
                const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
                const targetLeft = i === count - 1 ? maxScroll : Math.min(maxScroll, i * step);
                track.scrollTo({ left: targetLeft, behavior: 'smooth' });
            });
            dotsBox.appendChild(btn);
            dots.push(btn);
        }
        dotsBox.hidden = false;
    }

    function syncControls() {
        const { step, maxStep, canScroll } = metrics();
        track.classList.toggle('ev-centered', !canScroll);
        if (prevBtn) prevBtn.hidden = !canScroll;
        if (nextBtn) nextBtn.hidden = !canScroll;

        buildDots(maxStep, canScroll);

        const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        if (prevBtn) prevBtn.disabled = track.scrollLeft <= 4;
        if (nextBtn) nextBtn.disabled = track.scrollLeft >= maxScroll - 4;

        if (dots.length > 0) {
            const active = track.scrollLeft >= maxScroll - 8
                ? dots.length - 1
                : Math.min(dots.length - 1, Math.max(0, Math.round(track.scrollLeft / step)));
            dots.forEach((dot, idx) => dot.classList.toggle('active', idx === active));
        }
    }

    prevBtn?.addEventListener('click', () => {
        const { step } = metrics();
        track.scrollBy({ left: -step, behavior: 'smooth' });
    });

    nextBtn?.addEventListener('click', () => {
        const { step } = metrics();
        track.scrollBy({ left: step, behavior: 'smooth' });
    });

    track.addEventListener('scroll', () => {
        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(syncControls);
    }, { passive: true });

    // Dukungan geser pakai mouse di desktop tanpa mengganggu klik tautan
    let dragging = false;
    let dragged = false;
    let startX = 0;
    let startScroll = 0;

    track.addEventListener('pointerdown', (e) => {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        if (e.target.closest('a, button')) return;
        dragging = true;
        dragged = false;
        startX = e.clientX;
        startScroll = track.scrollLeft;
        track.classList.add('ev-dragging');
    });

    window.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        const dx = e.clientX - startX;
        if (Math.abs(dx) > 6) dragged = true;
        track.scrollLeft = startScroll - dx;
    });

    const stopDrag = () => {
        if (!dragging) return;
        dragging = false;
        track.classList.remove('ev-dragging');
    };
    window.addEventListener('pointerup', stopDrag);
    window.addEventListener('pointercancel', stopDrag);

    track.addEventListener('click', (e) => {
        if (dragged) {
            e.preventDefault();
            dragged = false;
        }
    }, true);

    window.addEventListener('resize', syncControls);
    syncControls();
});