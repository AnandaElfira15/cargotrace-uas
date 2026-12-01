/* CargoTrace front-end helpers: Leaflet route maps + small UI utilities (vanilla JS). */
(function () {
  var COLORS = { origin: '#2f6b4f', dest: '#e0a030', exc: '#c8553d', point: '#4f9a74' };

  window.CargoMap = {
    create: function (el) {
      var map = L.map(el, { scrollWheelZoom: false }).setView([20, 0], 2);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
      }).addTo(map);
      return map;
    },
    esc: function (s) {
      return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    },
    dot: function (map, ll, color, html, r) {
      return L.circleMarker(ll, { radius: r || 7, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 }).addTo(map).bindPopup(html);
    },
    /** Draw one shipment: origin, destination, planned (dashed) + travelled (solid) route and tracking points. */
    draw: function (map, s, bounds) {
      var e = this.esc, o = [s.origin.lat, s.origin.lng], d = [s.destination.lat, s.destination.lng];
      L.polyline([o, d], { color: COLORS.point, weight: 2, dashArray: '6 6', opacity: .7 }).addTo(map);
      this.dot(map, o, COLORS.origin, '<b>' + e(s.number) + '</b><br>Origin: ' + e(s.origin.name));
      this.dot(map, d, COLORS.dest, '<b>' + e(s.number) + '</b><br>Destination: ' + e(s.destination.name));
      bounds.push(o, d);
      var path = [o];
      (s.points || []).forEach(function (p, i, arr) {
        var ll = [p.lat, p.lng], last = i === arr.length - 1;
        path.push(ll); bounds.push(ll);
        if (p.exception) {
          CargoMap.dot(map, ll, COLORS.exc, '<b>' + e(s.number) + '</b><br>EXCEPTION<br>' + e(p.location) + '<br>' + e(p.time), 8);
        } else if (last) {
          CargoMap.dot(map, ll, '#17261f', '<b>' + e(s.number) + '</b><br>Status: ' + e(s.status) + '<br>' + e(p.type) + ' - ' + e(p.location) + '<br>' + e(p.time), 9);
        } else {
          CargoMap.dot(map, ll, COLORS.point, e(p.type) + '<br>' + e(p.location) + '<br>' + e(p.time), 4);
        }
      });
      path.push(d);
      if (path.length > 1) L.polyline(path, { color: COLORS.origin, weight: 3 }).addTo(map);
    },
    fit: function (map, bounds) {
      if (bounds.length) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 5 });
    }
  };

  document.addEventListener('DOMContentLoaded', function () {
    var t = document.getElementById('menu-toggle'), s = document.querySelector('.sidebar');
    if (t && s) t.addEventListener('click', function () { s.classList.toggle('open'); });
  });
})();
