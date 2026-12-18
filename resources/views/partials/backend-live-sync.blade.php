@php
    $isEn = app()->getLocale() === 'en';
    $idleMinutes = app(\App\Services\ReservationSettings::class)->idleTimeoutMinutes();
    $loginIdleUrl = route('login', ['idle' => 1]);
    $liveSeenList = array_values(array_unique(array_filter(
        isset($liveSeenChannels) && is_array($liveSeenChannels)
            ? array_merge([$liveActiveChannel ?? ''], $liveSeenChannels)
            : [$liveActiveChannel ?? '']
    )));
    $justCompletedAction = session()->has('success') || session()->has('checkin_scan_success');
@endphp

<style>
    .live-topbar-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
        font-size: 11px;
        font-weight: 600;
        line-height: 1;
        white-space: nowrap;
    }
    .live-topbar-dot {
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background: #10b981;
        flex-shrink: 0;
    }
    .live-nav-dot {
        margin-left: auto;
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #ef4444;
        flex-shrink: 0;
    }
    .live-nav-dot[hidden] { display: none !important; }
    .live-sync-toast {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 75;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        border-radius: 12px;
        background: #1e2256;
        color: #fff;
        font-size: 12.5px;
        font-weight: 600;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .24);
        transition: opacity .2s ease, transform .2s ease;
    }
    .live-sync-toast[hidden] { display: none !important; }
</style>

<div id="live-sync-toast" class="live-sync-toast" hidden role="status" aria-live="polite">
    <span class="live-topbar-dot" aria-hidden="true"></span>
    <span id="live-sync-toast-text">{{ $isEn ? 'New data in this section' : 'Ada data baru di bagian ini' }}</span>
</div>

<script>
(() => {
    const endpoint = @json($liveEndpoint);
    const role = @json($liveRole);
    const activeChannel = @json($liveActiveChannel ?? '');
    const seenChannels = new Set(@json($liveSeenList));
    const autoRefresh = @json((bool) ($liveAutoRefresh ?? false));
    let syncAllOnFirstPoll = @json($justCompletedAction);

    if (!endpoint) return;

    const currentOutletParam = new URLSearchParams(window.location.search).get('outlet');
    const outletKey = (currentOutletParam && currentOutletParam !== 'all' && /^\d+$/.test(currentOutletParam))
        ? currentOutletParam
        : 'all';
    const storagePrefix = `dinea_seen_${role}_${outletKey}_`;
    const toast = document.getElementById('live-sync-toast');

    let baselineOverall = null;
    let latestChannels = {};
    let pendingSwap = false;
    let isFetching = false;
    let stopped = false;
    let toastTimer = null;

    const buildPollUrl = () => {
        const url = new URL(endpoint, window.location.origin);
        const currentParams = new URLSearchParams(window.location.search);
        const outlet = currentParams.get('outlet');
        if (outlet && outlet !== 'all') {
            url.searchParams.set('outlet', outlet);
        }
        url.searchParams.set('_t', String(Date.now()));
        return url.toString();
    };

    const getSeen = (ch) => {
        try { return window.localStorage.getItem(storagePrefix + ch); }
        catch { return null; }
    };

    const setSeen = (ch, sig) => {
        if (!ch || typeof sig !== 'string') return;
        try { window.localStorage.setItem(storagePrefix + ch, sig); }
        catch { /* ignore storage restrictions */ }
    };

    const showToast = (msg) => {
        if (!toast) return;
        const textEl = document.getElementById('live-sync-toast-text');
        if (textEl && msg) textEl.textContent = msg;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 3500);
    };

    const renderNavIndicators = (channels, forceSyncAll = false) => {
        if (!channels || typeof channels !== 'object') return;

        Object.entries(channels).forEach(([ch, info]) => {
            const sig = String(info?.signature ?? '');

            if (getSeen(ch) === null || seenChannels.has(ch) || (forceSyncAll && ch === activeChannel)) {
                setSeen(ch, sig);
            }

            const hasUnseenUpdate = sig !== '' && getSeen(ch) !== sig && !seenChannels.has(ch);

            document.querySelectorAll(`[data-live-dot="${ch}"]`).forEach((dotEl) => {
                dotEl.hidden = !hasUnseenUpdate;
            });
        });
    };

    const isSafeToSwapMain = () => {
        const main = document.querySelector('main');
        if (!main) return false;

        const active = document.activeElement;
        if (active && main.contains(active)) {
            const tag = active.tagName;
            if (tag === 'TEXTAREA' || tag === 'SELECT') return false;
            if (tag === 'INPUT' && !['button', 'submit', 'reset'].includes((active.type || '').toLowerCase())) {
                return false;
            }
        }

        if (document.querySelector('#cashier-qr-modal[open]')) return false;
        if (document.querySelector('#finance-proof-modal.flex')) return false;
        if (document.querySelector('#ar-camera:not([hidden]), #mr-camera:not([hidden])')) return false;
        if (document.querySelector('#menu-form:not([hidden]), #category-form:not([hidden])')) return false;

        // Protect unsaved user input or active selections in POST forms
        const dirtyInput = Array.from(
            main.querySelectorAll('form[method="post" i] textarea, form[method="post" i] input[name="notes"], form[method="post" i] input[type="password"], form[method="post" i] input[type="file"]')
        ).some(el => String(el.value || '').trim() !== '');
        if (dirtyInput) return false;
        if (main.querySelector('form[method="post" i] input[type="checkbox"]:checked')) return false;

        return true;
    };

    const swapMainDom = async (newChannels) => {
        if (isFetching || stopped) return;
        if (!isSafeToSwapMain()) {
            pendingSwap = true;
            return;
        }

        isFetching = true;
        const targetUrl = window.location.href;
        const startPath = window.location.pathname;

        try {
            const res = await fetch(targetUrl, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'X-Live-Refresh': '1',
                    'Accept': 'text/html',
                },
            });

            if (res.status === 401 || res.status === 403 || res.redirected && res.url.includes('/login')) {
                stopped = true;
                if (res.status === 401) window.location.href = @json($loginIdleUrl);
                return;
            }
            if (!res.ok || window.location.pathname !== startPath) return;

            const html = await res.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const freshMain = parsed.querySelector('main');
            const currentMain = document.querySelector('main');

            if (!freshMain || !currentMain) return;

            const prevScrollY = window.scrollY;
            currentMain.innerHTML = freshMain.innerHTML;
            window.scrollTo({ top: prevScrollY, behavior: 'instant' });

            pendingSwap = false;
            if (activeChannel && newChannels[activeChannel]) {
                setSeen(activeChannel, String(newChannels[activeChannel].signature ?? ''));
            }
            renderNavIndicators(newChannels);
            window.dispatchEvent(new CustomEvent('dinea:live-updated', { detail: { channels: newChannels } }));
        } catch {
            // Transient network glitch: wait for next poll cycle
        } finally {
            isFetching = false;
        }
    };

    const poll = async () => {
        if (stopped || isFetching || document.visibilityState === 'hidden') return;

        try {
            const res = await fetch(buildPollUrl(), {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' },
            });

            if (res.status === 401 || res.status === 403 || (res.redirected && res.url.includes('/login'))) {
                stopped = true;
                if (res.status === 401) window.location.href = @json($loginIdleUrl);
                return;
            }
            if (!res.ok) return;

            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) return;

            const data = await res.json();
            const previousChannels = latestChannels;
            latestChannels = data.channels || {};
            const activeBefore = previousChannels[activeChannel];
            const activeAfter = latestChannels[activeChannel];
            const activeChannelChanged = Boolean(activeChannel && activeBefore && activeAfter
                && String(activeBefore.signature ?? '') !== String(activeAfter.signature ?? ''));
            const isFirstPoll = baselineOverall === null;
            renderNavIndicators(latestChannels, isFirstPoll && syncAllOnFirstPoll);
            if (isFirstPoll) {
                syncAllOnFirstPoll = false;
            }

            if (activeChannelChanged) {
                showToast(document.documentElement.lang === 'en'
                    ? 'New data in this section'
                    : 'Ada data baru di bagian ini');
            }

            const nextOverall = String(data.overall_signature || '');
            if (isFirstPoll) {
                baselineOverall = nextOverall;
                return;
            }

            if (nextOverall !== '') {
                baselineOverall = nextOverall;
            }

            if (activeChannelChanged || pendingSwap) {
                if (autoRefresh) {
                    await swapMainDom(latestChannels);
                } else {
                    pendingSwap = false;
                }
            }
        } catch {
            // Silent retry next interval
        }
    };

    document.addEventListener('click', (e) => {
        const navLink = e.target.closest?.('[data-live-nav]');
        if (!navLink) return;
        const ch = navLink.getAttribute('data-live-nav');
        if (ch && latestChannels[ch]) {
            setSeen(ch, String(latestChannels[ch].signature ?? ''));
            renderNavIndicators(latestChannels);
        }
    });

    document.addEventListener('focusout', () => {
        if (pendingSwap && autoRefresh) {
            setTimeout(() => {
                if (pendingSwap && isSafeToSwapMain()) {
                    swapMainDom(latestChannels);
                }
            }, 250);
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            poll();
        }
    });

    poll();
    window.setInterval(poll, 4500);

    // --- Deteksi Tidak Aktif (Auto-Logout 15-30 menit) ---
    const idleLimitMs = @json($idleMinutes * 60 * 1000);
    const warnBeforeMs = 60 * 1000;
    const activeKey = `dinea_last_active_${role}`;
    let lastRecorded = Date.now();
    let warned = false;
    let loggingOut = false;

    const recordActivity = () => {
        const now = Date.now();
        if (now - lastRecorded < 4000) return;
        lastRecorded = now;
        warned = false;
        try { window.localStorage.setItem(activeKey, String(now)); } catch {}
    };

    try { window.localStorage.setItem(activeKey, String(lastRecorded)); } catch {}

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((ev) => {
        window.addEventListener(ev, recordActivity, { passive: true });
    });

    const getLastActive = () => {
        try {
            const stored = Number(window.localStorage.getItem(activeKey) || 0);
            return Math.max(lastRecorded, stored);
        } catch {
            return lastRecorded;
        }
    };

    const triggerIdleLogout = () => {
        if (loggingOut) return;
        loggingOut = true;
        stopped = true;
        const logoutForm = document.querySelector('header form[action*="logout"]');
        if (logoutForm) {
            const u = new URL(logoutForm.action, window.location.origin);
            u.searchParams.set('idle', '1');
            logoutForm.action = u.toString();
            logoutForm.submit();
            return;
        }
        window.location.href = @json($loginIdleUrl);
    };

    window.setInterval(() => {
        if (loggingOut) return;
        const elapsed = Date.now() - getLastActive();
        if (elapsed >= idleLimitMs) {
            triggerIdleLogout();
        } else if (!warned && idleLimitMs - elapsed <= warnBeforeMs) {
            warned = true;
            showToast(document.documentElement.lang === 'en'
                ? 'Session will sign out in 1 minute due to inactivity.'
                : 'Sesi akan keluar otomatis dalam 1 menit karena tidak ada aktivitas.');
        }
    }, 5000);
})();
</script>
