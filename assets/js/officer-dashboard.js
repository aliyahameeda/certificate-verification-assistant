/* Officer dashboard: distance calc + UI helpers */
(function() {
    if (typeof window.OFFICER_DASH === 'undefined') return;

    function setMsg(cardEl, msg) {
        var msgEl = cardEl.querySelector('[data-msg]');
        if (!msgEl) return;
        msgEl.textContent = msg || '';
    }

    function setMetric(cardEl, distanceKm, petrolUsed, cost) {
        var d = cardEl.querySelector('[data-distance]');
        var p = cardEl.querySelector('[data-petrol]');
        var c = cardEl.querySelector('[data-cost]');
        if (d) d.textContent = (typeof distanceKm === 'number') ? (distanceKm.toFixed(2) + ' km') : '—';
        if (p) p.textContent = (typeof petrolUsed === 'number') ? (petrolUsed.toFixed(2) + ' L') : '—';
        if (c) c.textContent = (typeof cost === 'number') ? ('₹' + cost.toFixed(2)) : '—';
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.js-calc-distance');
        if (!btn) return;

        var taskId = btn.getAttribute('data-task-id');
        if (!taskId) return;

        var card = btn.closest('.task-card');
        if (!card) return;

        btn.disabled = true;
        setMsg(card, 'Calculating distance…');

        var formData = new FormData();
        formData.append('task_id', taskId);

        fetch(window.OFFICER_DASH.calcUrl, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data || !data.ok) {
                setMsg(card, (data && data.message) ? data.message : 'Failed to calculate distance.');
                return;
            }
            setMetric(card, Number(data.distance_km), Number(data.petrol_used), Number(data.cost));
            setMsg(card, 'Saved to travel log.');
        })
        .catch(function() {
            setMsg(card, 'Network error. Please try again.');
        })
        .finally(function() {
            btn.disabled = false;
        });
    });
})();
