/* Officer dashboard: map, distances, petrol estimate */
(function() {
    if (typeof window.OFFICER_DATA === 'undefined' || !window.OFFICER_DATA.tasks.length) return;

    var tasks = window.OFFICER_DATA.tasks;
    var apiKey = window.OFFICER_DATA.apiKey;
    var petrolPerKm = window.OFFICER_DATA.petrolPerKm || 0.08;
    var costPerKm = window.OFFICER_DATA.costPerKm || 0.15;

    function initMap() {
        if (typeof google === 'undefined' || !google.maps) {
            document.getElementById('total-distance').textContent = 'Map unavailable (check API key)';
            return;
        }

        var mapEl = document.getElementById('map');
        if (!mapEl) return;

        var hasAny = tasks.some(function(t) { return t.latitude && t.longitude; });
        var center = { lat: 6.5244, lng: 3.3792 };
        if (hasAny) {
            var first = tasks.find(function(t) { return t.latitude && t.longitude; });
            center = { lat: parseFloat(first.latitude), lng: parseFloat(first.longitude) };
        }

        var map = new google.maps.Map(mapEl, {
            zoom: 12,
            center: center
        });

        var bounds = new google.maps.LatLngBounds();
        var markers = [];
        tasks.forEach(function(t, i) {
            if (t.latitude && t.longitude) {
                var pos = { lat: parseFloat(t.latitude), lng: parseFloat(t.longitude) };
                bounds.extend(pos);
                var m = new google.maps.Marker({
                    position: pos,
                    map: map,
                    title: t.institution_name + ' - ' + t.certificate_ref,
                    label: (i + 1).toString()
                });
                markers.push(m);
            }
        });
        if (bounds.getNorthEast().lat() !== bounds.getSouthWest().lat() || bounds.getNorthEast().lng() !== bounds.getSouthWest().lng()) {
            map.fitBounds(bounds, 40);
        }

        // Distance matrix (optional: use Directions API or Distance Matrix for real routes)
        // For simplicity we use straight-line distance via Geometry
        if (tasks.length >= 2 && google.maps.geometry) {
            var totalKm = 0;
            var distanceService = new google.maps.DistanceMatrixService();
            var origins = [];
            var dests = [];
            tasks.forEach(function(t) {
                if (t.latitude && t.longitude) {
                    origins.push(new google.maps.LatLng(parseFloat(t.latitude), parseFloat(t.longitude)));
                    dests.push(new google.maps.LatLng(parseFloat(t.latitude), parseFloat(t.longitude)));
                }
            });

            if (origins.length >= 2) {
                // Sum approximate distances between consecutive points (route-like)
                for (var j = 0; j < origins.length - 1; j++) {
                    var d = google.maps.geometry.spherical.computeDistanceBetween(origins[j], origins[j + 1]);
                    totalKm += d / 1000;
                }
                totalKm = Math.round(totalKm * 10) / 10;
                document.getElementById('total-distance').textContent = totalKm;
                document.getElementById('total-petrol').textContent = (Math.round(totalKm * petrolPerKm * 10) / 10).toFixed(1);
                document.getElementById('total-cost').textContent = '₦' + (Math.round(totalKm * costPerKm * 100) / 100).toFixed(2);

                var rows = document.querySelectorAll('.distance-cell');
                var perStop = rows.length ? totalKm / rows.length : 0;
                for (var k = 0; k < rows.length; k++) {
                    rows[k].textContent = (Math.round(perStop * 10) / 10) + ' km';
                }
            } else if (origins.length === 1) {
                document.getElementById('total-distance').textContent = '0';
                document.getElementById('total-petrol').textContent = '0';
                document.getElementById('total-cost').textContent = '₦0';
                if (document.querySelector('.distance-cell')) document.querySelector('.distance-cell').textContent = '0 km';
            }
        } else if (tasks.length === 1 && tasks[0].latitude && tasks[0].longitude) {
            document.getElementById('total-distance').textContent = '—';
            document.getElementById('total-petrol').textContent = '—';
            document.getElementById('total-cost').textContent = '—';
            var cell = document.querySelector('.distance-cell');
            if (cell) cell.textContent = 'Single visit';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMap);
    } else {
        // Google Maps loads async; wait for it
        function waitGoogle() {
            if (typeof google !== 'undefined' && google.maps) {
                initMap();
            } else {
                setTimeout(waitGoogle, 200);
            }
        }
        waitGoogle();
    }

    // Day selector redirect
    var daySelect = document.getElementById('day');
    if (daySelect) {
        daySelect.addEventListener('change', function() {
            var url = new URL(window.location.href);
            url.searchParams.set('date', this.value);
            window.location.href = url.toString();
        });
    }
})();
