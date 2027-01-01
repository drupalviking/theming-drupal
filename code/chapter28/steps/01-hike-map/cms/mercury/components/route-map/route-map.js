/**
 * @file
 * The route map: Leaflet, OpenStreetMap's tiles, a marker at each starting
 * point and each route from its GPX file, once the visitor asks for it.
 *
 * - Leaflet itself comes from the Leaflet module, which keeps it up to date.
 *   Its files are loaded here, on the click, not with the page: most visitors
 *   never open the map, and they shouldn't pay for it (Chapter 25).
 * - A GPX file is XML: the route is its track points, <trkpt lat lon>.
 * - The lines and markers are SVG and HTML, so the theme's CSS colors them
 *   (route-map.css), in both color schemes.
 * - The wheel doesn't zoom, so a map in the middle of the page never catches
 *   the page's scrolling; the buttons and the keyboard (+ and -) do.
 * - With reduced motion, nothing glides: no animated zoom or panning.
 */
(function (Drupal, drupalSettings, once) {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let leaflet = null;

  // Leaflet's script and style, once per page, however many maps it has.
  function loadLeaflet() {
    if (!leaflet) {
      const { js, css } = drupalSettings.lensTrail.leaflet;
      // Into the vendor layer, the first of the theme's layers, so the
      // theme's rules win over Leaflet's (css/layers.css).
      const style = document.createElement('style');
      style.textContent = `@import url("${css}") layer(vendor);`;
      document.head.append(style);
      leaflet = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = js;
        script.onload = () => resolve(window.L);
        script.onerror = reject;
        document.head.append(script);
      });
    }
    return leaflet;
  }

  // The route's points from a GPX file, as [lat, lon] pairs.
  async function readRoute(url) {
    const response = await fetch(url);
    const gpx = new DOMParser().parseFromString(await response.text(), 'application/xml');
    return [...gpx.querySelectorAll('trkpt')].map((point) => [
      Number(point.getAttribute('lat')),
      Number(point.getAttribute('lon')),
    ]);
  }

  // Leaflet lays its tiles out in whole pixels from the map's corner. If the
  // map itself starts a fraction of a device pixel into the page (the fluid
  // text above it makes that likely), a high-density screen draws a hairline
  // between the rows of tiles. This moves the map onto whole device pixels,
  // by less than one, and again whenever the page's layout changes.
  // Leaflet's container is position: relative, so top and left move it in
  // the layout; a transform would move the finished drawing, hairlines and
  // all.
  function snapToPixels(element) {
    const snap = () => {
      element.style.top = '';
      element.style.left = '';
      const ratio = window.devicePixelRatio;
      const { top, left } = element.getBoundingClientRect();
      const shift = (value) => (Math.round(value * ratio) - value * ratio) / ratio;
      element.style.top = `${shift(top)}px`;
      element.style.left = `${shift(left)}px`;
    };
    snap();
    new ResizeObserver(snap).observe(document.body);
  }

  async function showMap(box) {
    const L = await loadLeaflet();
    const routes = JSON.parse(box.dataset.routes);
    const element = box.querySelector('.route-map__map');
    const animate = !reducedMotion.matches;
    // The notice gives its place to the map before the map is drawn, so
    // nothing moves the map afterwards.
    box.querySelector('.route-map__notice').remove();
    element.hidden = false;
    snapToPixels(element);

    const map = L.map(element, {
      scrollWheelZoom: false,
      zoomControl: false,
      zoomAnimation: animate,
      fadeAnimation: animate,
      markerZoomAnimation: animate,
    });
    L.control.zoom({ zoomInTitle: box.dataset.zoomIn, zoomOutTitle: box.dataset.zoomOut }).addTo(map);
    map.attributionControl.setPrefix(false);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      // OpenStreetMap's licence asks for this credit, with the link.
      attribution: `© <a href="https://www.openstreetmap.org/copyright">${Drupal.checkPlain(box.dataset.credit)}</a>`,
    }).addTo(map);

    // The club's marker: the same pin on every start, colored by the CSS.
    const icon = L.divIcon({
      className: 'route-map__marker',
      html: '<svg viewBox="0 0 24 32" aria-hidden="true"><path d="M12 0C5.4 0 0 5.2 0 11.7 0 20.5 12 32 12 32s12-11.5 12-20.3C24 5.2 18.6 0 12 0Z"/><circle cx="12" cy="11.5" r="4.5"/></svg>',
      iconSize: [24, 32],
      iconAnchor: [12, 32],
      popupAnchor: [0, -30],
    });

    const bounds = L.latLngBounds([]);
    await Promise.all(routes.map(async (route, index) => {
      const start = [route.lat, route.lon];
      const title = box.dataset.start.replace('@title', route.title);
      L.marker(start, { icon, title, alt: title, keyboard: true }).addTo(map)
        .bindPopup(route.url ? `<a href="${Drupal.checkPlain(route.url)}">${Drupal.checkPlain(route.title)}</a>` : Drupal.checkPlain(route.title));
      bounds.extend(start);
      if (route.gpx) {
        const points = await readRoute(route.gpx);
        L.polyline(points, { className: `route-map__line route-map__line--${(index % 6) + 1}`, interactive: false }).addTo(map);
        points.forEach((point) => bounds.extend(point));
      }
    }));
    map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15, animate });
    element.focus();
    return map;
  }

  Drupal.behaviors.lensTrailRouteMap = {
    attach(context) {
      once('route-map', '.route-map', context).forEach((box) => {
        const button = box.querySelector('.route-map__show');
        box.querySelector('.route-map__frame').hidden = false;
        button.addEventListener('click', () => {
          button.disabled = true;
          showMap(box).catch(() => {
            button.disabled = false;
          });
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
