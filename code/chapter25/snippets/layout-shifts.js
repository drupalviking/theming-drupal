// Paste into the browser's console, then reload the page with the console
// open: each layout shift is logged with the elements that moved, and the
// total is the page's CLS so far. (Lighthouse and the Performance panel give
// the same number; this shows the moment and the cause.)
let cls = 0;
new PerformanceObserver((list) => {
  for (const shift of list.getEntries()) {
    if (shift.hadRecentInput) continue;
    cls += shift.value;
    console.log(shift.value.toFixed(3), 'total', cls.toFixed(3),
      shift.sources.map((source) => source.node));
  }
}).observe({ type: 'layout-shift', buffered: true });
