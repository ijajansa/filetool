if ('IntersectionObserver' in window && navigator.globalPrivacyControl !== true && navigator.doNotTrack !== '1') {
    const states = new Map();

    function updateTimer(placement) {
        const state = states.get(placement);
        if (!state) return;

        clearTimeout(state.timer);
        const ad = placement.querySelector('.adsbygoogle');
        if (!state.visible || document.visibilityState !== 'visible' || (ad && ad.dataset.adStatus !== 'filled')) {
            return;
        }

        state.timer = setTimeout(async () => {
            observer.unobserve(placement);
            state.adChanges?.disconnect();
            states.delete(placement);
            await fetch(placement.dataset.impressionUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': placement.closest('[data-campaign-csrf]').dataset.campaignCsrf },
                keepalive: true,
            }).catch(() => {});
        }, 1000);
    }

    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            const state = states.get(entry.target);
            if (!state) continue;
            state.visible = entry.intersectionRatio >= .5;
            updateTimer(entry.target);
        }
    }, { threshold: [.5] });

    for (const placement of document.querySelectorAll('[data-impression-url]')) {
        const state = { visible: false };
        const ad = placement.querySelector('.adsbygoogle');
        if (ad) {
            state.adChanges = new MutationObserver(() => updateTimer(placement));
            state.adChanges.observe(ad, { attributes: true, attributeFilter: ['data-ad-status'] });
        }
        states.set(placement, state);
        observer.observe(placement);
    }

    document.addEventListener('visibilitychange', () => {
        for (const placement of states.keys()) updateTimer(placement);
    });
}
