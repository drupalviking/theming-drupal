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
 * - With more routes, the list under the map picks one out (pickRoute()).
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

    // One marker for each starting point, however many hikes start there:
    // markers on top of each other hide all but one. Its popup lists them.
    const starts = new Map();
    routes.forEach((route) => {
      const key = `${route.lat},${route.lon}`;
      starts.set(key, [...(starts.get(key) ?? []), route]);
    });
    const link = (route) => (route.url
      ? `<a href="${Drupal.checkPlain(route.url)}">${Drupal.checkPlain(route.title)}</a>`
      : Drupal.checkPlain(route.title));
    const bounds = L.latLngBounds([]);
    starts.forEach((here) => {
      const start = [here[0].lat, here[0].lon];
      const title = box.dataset.start.replace('@title', here.map((route) => route.title).join(', '));
      L.marker(start, { icon, title, alt: title, keyboard: true }).addTo(map)
        .bindPopup(here.length === 1 ? link(here[0]) : `<ul>${here.map((route) => `<li>${link(route)}</li>`).join('')}</ul>`);
      bounds.extend(start);
    });

    // The routes, kept by their place in the list, for pickRoute().
    const lines = await Promise.all(routes.map(async (route, index) => {
      if (!route.gpx) {
        return null;
      }
      const points = await readRoute(route.gpx);
      points.forEach((point) => bounds.extend(point));
      return L.polyline(points, { className: `route-map__line route-map__line--${(index % 6) + 1}`, interactive: false }).addTo(map);
    }));
    box.routeLines = lines;
    map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15, animate });
    element.focus();
    return map;
  }

  // Picks one route out on the map, or none (index null): the others fade
  // (route-map.css), and the picked one comes to the top.
  function pickRoute(box, index) {
    const lines = box.routeLines ?? [];
    box.classList.toggle('route-map--picking', index !== null && Boolean(lines[index]));
    lines.forEach((line, i) => {
      line?.getElement().classList.toggle('is-picked', i === index);
    });
    if (index !== null) {
      lines[index]?.bringToFront();
    }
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
        // The list under the map: the pointer on a hike, or the keyboard's
        // focus on its link, picks its route out. Before the map is shown,
        // there's nothing to pick.
        box.querySelectorAll('.route-map__item').forEach((item) => {
          const index = Number(item.dataset.route);
          item.addEventListener('pointerenter', () => pickRoute(box, index));
          item.addEventListener('pointerleave', () => pickRoute(box, null));
          item.addEventListener('focusin', () => pickRoute(box, index));
          item.addEventListener('focusout', () => pickRoute(box, null));
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
