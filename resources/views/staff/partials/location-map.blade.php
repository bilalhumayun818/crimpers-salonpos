<div id="attendance-location-map-modal" role="dialog" aria-modal="true" aria-labelledby="attendance-location-map-title" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(15,23,42,.65);align-items:center;justify-content:center;padding:16px;">
    <div style="width:min(680px,100%);max-height:90vh;overflow-y:auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 24px 60px rgba(0,0,0,.25);">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
            <div>
                <h2 id="attendance-location-map-title" style="margin:0;font-size:1.05rem;color:#1e293b;">Employee Location</h2>
                <div id="attendance-location-map-subtitle" style="font-size:.82rem;color:#64748b;margin-top:2px;"></div>
            </div>
            <button type="button" data-close-location-map aria-label="Close map" style="border:0;background:#f1f5f9;border-radius:8px;width:36px;height:36px;font-size:1.2rem;cursor:pointer;">&times;</button>
        </div>

        <div style="border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;background:#f8fafc;">
            <iframe id="attendance-location-map-frame" title="Employee location map pin" style="display:block;width:100%;height:280px;border:0;" loading="lazy"></iframe>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-top:10px;font-size:.78rem;color:#64748b;">
            <span id="attendance-location-map-coords"></span>
            <a id="attendance-location-map-external" href="#" target="_blank" rel="noopener noreferrer" style="color:#a07800;font-weight:700;text-decoration:underline;">Open in Google Maps</a>
        </div>

        <div style="margin-top:16px;border-top:1px solid #f1f5f9;padding-top:12px;">
            <div style="font-size:.8rem;font-weight:700;color:#1e293b;margin-bottom:8px;">Today's Login Location History</div>
            <div id="attendance-location-history-list" style="display:flex;flex-direction:column;gap:6px;"></div>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('attendance-location-map-modal');
    const frame = document.getElementById('attendance-location-map-frame');
    const titleEl = document.getElementById('attendance-location-map-title');
    const subtitleEl = document.getElementById('attendance-location-map-subtitle');
    const coordsEl = document.getElementById('attendance-location-map-coords');
    const externalEl = document.getElementById('attendance-location-map-external');
    const historyEl = document.getElementById('attendance-location-history-list');
    if (!modal || !frame) return;

    function closeMap() {
        modal.style.display = 'none';
        frame.src = 'about:blank';
    }

    function setMapPin(lat, lng, label) {
        const delta = 0.005;
        const bbox = [lng - delta, lat - delta, lng + delta, lat + delta].join(',');
        frame.src = `https://www.openstreetmap.org/export/embed.html?bbox=${encodeURIComponent(bbox)}&layer=mapnik&marker=${encodeURIComponent(lat + ',' + lng)}`;
        coordsEl.textContent = (label ? label + ' · ' : '') + `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
        externalEl.href = `https://www.google.com/maps?q=${encodeURIComponent(lat + ',' + lng)}`;
    }

    document.addEventListener('click', function (event) {
        const closeButton = event.target.closest('[data-close-location-map]');
        if (closeButton || event.target === modal) {
            closeMap();
            return;
        }

        const trigger = event.target.closest('[data-open-location-map]');
        if (!trigger) return;

        const lat = Number(trigger.dataset.lat);
        const lng = Number(trigger.dataset.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const address = trigger.dataset.address || '';
        const updatedAt = trigger.dataset.updatedAt || '';

        titleEl.textContent = (trigger.dataset.staffName || 'Employee') + ' — Current Location';
        subtitleEl.textContent = address + (updatedAt ? ' — ' + updatedAt : '');
        setMapPin(lat, lng, address);

        let history = [];
        try {
            history = JSON.parse(trigger.dataset.history || '[]');
        } catch (e) {
            history = [];
        }

        historyEl.replaceChildren();
        if (!Array.isArray(history) || history.length === 0) {
            const empty = document.createElement('div');
            empty.style.cssText = 'font-size:.78rem;color:#94a3b8;';
            empty.textContent = 'No login location history recorded today.';
            historyEl.appendChild(empty);
        } else {
            history.forEach(function (entry) {
                const row = document.createElement('div');
                row.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;font-size:.78rem;';

                const left = document.createElement('div');
                left.style.cssText = 'color:#1e293b;font-weight:600;';
                left.textContent = entry.place || 'Location Unavailable';

                const right = document.createElement('div');
                right.style.cssText = 'display:flex;align-items:center;gap:8px;flex-shrink:0;color:#64748b;';

                const timeSpan = document.createElement('span');
                timeSpan.textContent = entry.time || '';
                right.appendChild(timeSpan);

                const entryLat = Number(entry.lat);
                const entryLng = Number(entry.lng);
                if (entry.lat !== null && entry.lng !== null && Number.isFinite(entryLat) && Number.isFinite(entryLng)) {
                    const pinBtn = document.createElement('button');
                    pinBtn.type = 'button';
                    pinBtn.textContent = 'Pin';
                    pinBtn.style.cssText = 'border:1px solid #e2e8f0;background:#fff;border-radius:6px;padding:2px 8px;font-size:.72rem;font-weight:700;color:#a07800;cursor:pointer;';
                    pinBtn.addEventListener('click', function () {
                        setMapPin(entryLat, entryLng, entry.place || '');
                    });
                    right.appendChild(pinBtn);
                }

                row.appendChild(left);
                row.appendChild(right);
                historyEl.appendChild(row);
            });
        }

        modal.style.display = 'flex';
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.style.display === 'flex') closeMap();
    });
})();
</script>
