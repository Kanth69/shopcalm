@props([
    'endpoint' => route('seller.live-notifications'),
])

<div id="sellerLivePollerConfig" data-endpoint="{{ $endpoint }}" style="display: none;"></div>

<script>
(function () {
    const configEl = document.getElementById('sellerLivePollerConfig');
    if (!configEl) return;

    const endpoint = configEl.getAttribute('data-endpoint');
    let lastFulId = 0;
    let lastRejId = 0;
    let lastRepId = 0;
    let lastPayId = 0;
    let lastApprovedTs = 0;
    let isInitial = true;
    let soundEnabled = localStorage.getItem('seller_sound_notifications') !== 'false';
    let audioCtx = null;

    function getAudioCtx() {
        if (!audioCtx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (Ctx) audioCtx = new Ctx();
        }
        if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
        return audioCtx;
    }

    document.addEventListener('click', getAudioCtx, { passive: true });

    function playSellerChime() {
        if (!soundEnabled) return;
        try {
            const ctx = getAudioCtx();
            if (!ctx) return;
            const playTone = (freq, start, dur, vol) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
                gain.gain.setValueAtTime(0.001, ctx.currentTime + start);
                gain.gain.exponentialRampToValueAtTime(vol, ctx.currentTime + start + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + dur);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + start);
                osc.stop(ctx.currentTime + start + dur);
            };
            playTone(783.99, 0.00, 0.18, 0.45);
            playTone(1046.50, 0.16, 0.30, 0.55);
        } catch (e) {
            console.debug('Seller audio chime skipped:', e);
        }
    }

    function syncSoundBtnUi() {
        document.querySelectorAll('.seller-sound-toggle-btn').forEach(btn => {
            btn.innerHTML = soundEnabled
                ? '<i class="bi bi-volume-up-fill text-success"></i> <span class="d-none d-xl-inline small fw-semibold text-success ms-1">Alerts ON</span>'
                : '<i class="bi bi-volume-mute-fill text-muted"></i> <span class="d-none d-xl-inline small fw-semibold text-muted ms-1">Muted</span>';
        });
    }

    window.toggleSellerSound = function () {
        soundEnabled = !soundEnabled;
        localStorage.setItem('seller_sound_notifications', soundEnabled);
        syncSoundBtnUi();
        if (soundEnabled) playSellerChime();
    };

    document.addEventListener('DOMContentLoaded', syncSoundBtnUi);

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    function renderBellFeed(feed, counts) {
        const bellBadge = document.getElementById('sellerNotifBellBadge');
        const headerBadge = document.getElementById('sellerNotifHeaderBadge');
        const feedBox = document.getElementById('sellerNotifFeedContainer');
        const packBadge = document.getElementById('sidebarPendingPackBadge');
        const repBadge = document.getElementById('sidebarOpenRepsBadge');
        const total = counts?.total_alerts ?? 0;

        if (bellBadge) {
            bellBadge.textContent = total;
            bellBadge.classList.toggle('d-none', total <= 0);
        }
        if (headerBadge) {
            headerBadge.textContent = total > 0 ? `${total} Action Needed` : 'All Caught Up';
            headerBadge.className = `badge rounded-pill px-2.5 py-1 ${total > 0 ? 'bg-danger' : 'bg-success'}`;
        }
        if (packBadge && counts?.pending_pack !== undefined) {
            packBadge.textContent = counts.pending_pack;
            packBadge.classList.toggle('d-none', counts.pending_pack <= 0);
        }
        if (repBadge && counts?.open_replacements !== undefined) {
            repBadge.textContent = counts.open_replacements;
            repBadge.classList.toggle('d-none', counts.open_replacements <= 0);
        }
        if (!feedBox) return;

        if (!feed || feed.length === 0) {
            feedBox.innerHTML = `
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-check-circle fs-3 text-success d-block mb-1"></i>
                    No pending pack orders or alerts right now.
                </div>`;
            return;
        }

        const iconMap = {
            order: { cls: 'text-primary bg-primary bg-opacity-10', icon: 'bi-bag-check-fill' },
            rejected: { cls: 'text-danger bg-danger bg-opacity-10', icon: 'bi-exclamation-octagon-fill' },
            replacement: { cls: 'text-warning bg-warning bg-opacity-10', icon: 'bi-arrow-repeat' },
        };

        feedBox.innerHTML = feed.map(item => {
            const meta = iconMap[item.kind] || iconMap.order;
            return `
                <a href="${escapeHtml(item.url)}" class="d-flex align-items-start gap-2.5 p-2 rounded-3 text-decoration-none hover-bg-light border mb-1.5">
                    <div class="rounded-2 p-2 flex-shrink-0 ${meta.cls}"><i class="bi ${meta.icon}"></i></div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold text-dark small text-truncate">${escapeHtml(item.title)}</div>
                        <div class="text-muted text-truncate" style="font-size: 0.72rem;">${escapeHtml(item.sub)}</div>
                        <div class="text-muted" style="font-size: 0.68rem;">${escapeHtml(item.time)}</div>
                    </div>
                </a>`;
        }).join('');
    }

    function showToast(icon, title, html, timer = 8000) {
        if (!window.Swal) return;
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon,
            title: title,
            html: html,
            showConfirmButton: false,
            timer: timer,
            timerProgressBar: true
        });
    }

    async function pollSellerNotifications() {
        try {
            const url = `${endpoint}?since_fulfillment_id=${lastFulId}&since_rejected_id=${lastRejId}&since_replacement_id=${lastRepId}&since_paid_settlement_id=${lastPayId}&since_approved_ts=${lastApprovedTs}`;
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();

            renderBellFeed(data.feed, data.counts);

            if (isInitial) {
                lastFulId = data.latest_fulfillment_id || 0;
                lastRejId = data.latest_rejected_id || 0;
                lastRepId = data.latest_replacement_id || 0;
                lastPayId = data.latest_paid_settlement_id || 0;
                lastApprovedTs = data.latest_approved_ts || 0;
                isInitial = false;
                return;
            }

            if (data.new_orders?.length) {
                lastFulId = data.latest_fulfillment_id;
                playSellerChime();
                data.new_orders.forEach(o => {
                    showToast('info', `New Shipment ${escapeHtml(o.sub_order_number)}`,
                        `<strong>${escapeHtml(o.customer_name)}</strong> (${escapeHtml(o.city)}) &bull; ${escapeHtml(o.subtotal_fmt)}<br><a href="${escapeHtml(o.url)}" class="btn btn-sm btn-primary rounded-pill px-3 py-1 mt-2 text-white fw-bold" style="font-size: 0.75rem;">Pack Order &rarr;</a>`, 10000);
                });
            }

            if (data.new_rejections?.length) {
                lastRejId = data.latest_rejected_id;
                playSellerChime();
                data.new_rejections.forEach(p => {
                    showToast('warning', `Product Needs Fix`,
                        `<strong>${escapeHtml(p.name)}</strong>: ${escapeHtml(p.reason)}<br><a href="${escapeHtml(p.url)}" class="btn btn-sm btn-warning text-dark rounded-pill px-3 py-1 mt-2 fw-bold" style="font-size: 0.75rem;">Edit & Resubmit &rarr;</a>`, 10000);
                });
            }

            if (data.new_replacements?.length) {
                lastRepId = data.latest_replacement_id;
                playSellerChime();
                data.new_replacements.forEach(r => {
                    showToast('warning', `New Replacement Request`,
                        `<strong>${escapeHtml(r.product_name)}</strong><br><a href="${escapeHtml(r.url)}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 mt-2 fw-bold" style="font-size: 0.75rem;">View Replacements &rarr;</a>`);
                });
            }

            if (data.new_approvals?.length) {
                lastApprovedTs = data.latest_approved_ts;
                playSellerChime();
                data.new_approvals.forEach(p => {
                    showToast('success', `Product Approved & Live!`,
                        `<strong>${escapeHtml(p.name)}</strong> (${escapeHtml(p.sku)}) is now live on ShopCalm!<br><a href="${escapeHtml(p.url)}" class="btn btn-sm btn-success rounded-pill px-3 py-1 mt-2 text-white fw-bold" style="font-size: 0.75rem;">View Product &rarr;</a>`, 9000);
                });
            }

            if (data.new_payouts?.length) {
                lastPayId = data.latest_paid_settlement_id;
                playSellerChime();
                data.new_payouts.forEach(pay => {
                    showToast('success', `Bank Payout Settled (${escapeHtml(pay.net_payable_fmt)})`,
                        `UTR: <strong>${escapeHtml(pay.utr)}</strong><br><a href="${escapeHtml(pay.url)}" class="btn btn-sm btn-success rounded-pill px-3 py-1 mt-2 text-white fw-bold" style="font-size: 0.75rem;">View Settlements &rarr;</a>`);
                });
            }
        } catch (e) {
            console.debug('Seller notification poll error:', e);
        }
    }

    let intervalMs = 10000;
    let timerId = null;
    function restartPollTimer() {
        if (timerId) clearInterval(timerId);
        timerId = setInterval(pollSellerNotifications, intervalMs);
    }

    document.addEventListener('visibilitychange', () => {
        intervalMs = document.hidden ? 30000 : 10000;
        restartPollTimer();
    });

    pollSellerNotifications();
    restartPollTimer();
})();
</script>
