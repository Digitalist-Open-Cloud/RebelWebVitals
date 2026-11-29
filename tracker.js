/**
 * Matomo - free/libre analytics platform
 *
 * Measures the web vitals of the page and sends them when the page is hidden.
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

(function () {
  var Observer = window.PerformanceObserver;
  if (!Observer || !Observer.supportedEntryTypes || !window.performance || !document.addEventListener) {
      return;
  }

  // The shifts of a page are counted in windows: one ends after a second without a shift, or
  // when it is five seconds long. The page has the score of its worst window.
  var CLS_GAP_MS = 1000;
  var CLS_WINDOW_MS = 5000;
  // A response faster than this is not told by the browser. The first response always is.
  var INP_THRESHOLD_MS = 40;
  // The slowest responses that are kept, and how many responses one of them is left out for:
  // a page with many responses is not judged by its single worst.
  var INP_KEPT = 10;
  var INP_PER_SKIPPED = 50;
  var MAX_ADDRESS = 500;
  var MAX_ELEMENT = 100;
  var MAX_CLASSES = 2;

  var navigation = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
  // A page that was loaded ahead of time counts from when the visitor came to it.
  var start = (navigation && navigation.activationStart) || 0;
  // The page as it was loaded. A page that changes its address without loading is another by
  // the time this is sent.
  var address = String(window.location.href).split(/[?#]/)[0].substring(0, MAX_ADDRESS);

  // A page that is loaded in the background paints when it is shown, which says nothing about
  // how fast it is. Paints after the page was first hidden are left out.
  var firstHidden = document.visibilityState === 'hidden' ? 0 : Infinity;

  var vitals = {};
  var sent = '';
  var elements = {};
  var shift = { score: 0, first: 0, last: 0, largest: 0 };
  var responses = [];
  var responseCount = 0;

  // A failure here must never break the page.
  function safely(run) {
      return function () {
          try {
              return run.apply(this, arguments);
          } catch (e) {
              return undefined;
          }
      };
  }

  // A name that is safe to send: a plain one without four digits in a row, which can be the
  // number of a person or a case.
  function plain(name) {
      return typeof name === 'string' && /^[A-Za-z_][A-Za-z0-9_-]*$/.test(name) && !/\d{4}/.test(name);
  }

  function nameOf(element) {
      var name = String(element.tagName).toLowerCase();
      if (plain(element.id)) {
          return name + '#' + element.id;
      }
      // The class of a drawing is not a text.
      var classes = String((element.getAttribute && element.getAttribute('class')) || '').split(/\s+/);
      for (var i = 0, kept = 0; i < classes.length && kept < MAX_CLASSES; i++) {
          if (plain(classes[i])) {
              name += '.' + classes[i];
              kept++;
          }
      }
      return name;
  }

  // An element by its tag, ID and classes, after the nearest part of the page that has an ID:
  // "#main img.hero". Never its text.
  function describe(node) {
      while (node && node.nodeType !== 1) {
          node = node.parentNode;
      }
      if (!node || !/^[A-Za-z0-9-]+$/.test(String(node.tagName))) {
          return '';
      }
      var name = nameOf(node);
      for (var parent = node.parentNode; name.indexOf('#') === -1 && parent && parent.nodeType === 1; parent = parent.parentNode) {
          if (plain(parent.id)) {
              name = '#' + parent.id + ' ' + name;
          }
      }
      return name.length > MAX_ELEMENT ? '' : name;
  }

  function observe(type, each, options) {
      if (Observer.supportedEntryTypes.indexOf(type) === -1) {
          return;
      }
      var settings = { type: type, buffered: true };
      for (var name in options || {}) {
          settings[name] = options[name];
      }
      safely(function () {
          new Observer(safely(function (list) {
              var entries = list.getEntries();
              for (var i = 0; i < entries.length; i++) {
                  each(entries[i]);
              }
          })).observe(settings);
      })();
  }

  function onPaint(entry) {
      if (entry.name === 'first-contentful-paint' && entry.startTime < firstHidden) {
          vitals.fcp = Math.max(0, entry.startTime - start);
      }
  }

  // The browser tells a larger paint each time there is one, until the visitor does something.
  function onLargestPaint(entry) {
      if (entry.startTime < firstHidden) {
          vitals.lcp = Math.max(0, entry.startTime - start);
          elements.lcp = describe(entry.element);
      }
  }

  function onShift(entry) {
      // What moves right after the visitor did something is expected.
      if (entry.hadRecentInput) {
          return;
      }
      if (shift.score && entry.startTime - shift.last < CLS_GAP_MS && entry.startTime - shift.first < CLS_WINDOW_MS) {
          shift.score += entry.value;
      } else {
          shift.score = entry.value;
          shift.first = entry.startTime;
      }
      shift.last = entry.startTime;
      vitals.cls = Math.max(vitals.cls || 0, shift.score);
      // ponytail: the element of the largest single shift, which is not always in the worst window.
      if (entry.value > shift.largest && entry.sources && entry.sources[0]) {
          shift.largest = entry.value;
          elements.cls = describe(entry.sources[0].node);
      }
  }

  // A click is several events with one ID. The response to it is as slow as its slowest event.
  function onResponse(entry) {
      var id = entry.interactionId || (entry.entryType === 'first-input' ? -1 : 0);
      if (!id) {
          return;
      }
      for (var i = 0; i < responses.length; i++) {
          if (responses[i].id === id) {
              if (entry.duration > responses[i].duration) {
                  responses[i].duration = entry.duration;
                  responses[i].element = describe(entry.target) || responses[i].element;
              }
              return;
          }
      }
      // The first response is told twice, once with an ID and once without.
      if (id === -1 && responses.length) {
          return;
      }
      responseCount++;
      responses.push({ id: id, duration: entry.duration, element: describe(entry.target) });
      responses.sort(function (a, b) {
          return b.duration - a.duration;
      });
      responses.length = Math.min(responses.length, INP_KEPT);
  }

  function responsiveness() {
      if (!responses.length) {
          return undefined;
      }
      // The browser counts every response, also the fast ones it does not tell.
      var count = Math.max(responseCount, performance.interactionCount || 0);
      return responses[Math.min(responses.length - 1, Math.floor(count / INP_PER_SKIPPED))];
  }

  function request() {
      // No shift is a score of 0, in a browser that can measure shifts.
      if (vitals.cls === undefined && Observer.supportedEntryTypes.indexOf('layout-shift') !== -1) {
          vitals.cls = 0;
      }
      if (vitals.ttfb === undefined && navigation && navigation.responseStart > 0) {
          vitals.ttfb = Math.max(0, navigation.responseStart - start);
      }
      var response = responsiveness();
      vitals.inp = response && response.duration;
      elements.inp = response && response.element;

      var parts = '';
      var names = ['lcp', 'inp', 'cls', 'fcp', 'ttfb'];
      for (var i = 0; i < names.length; i++) {
          var value = vitals[names[i]];
          if (typeof value === 'number' && isFinite(value)) {
              parts += '&rwv_' + names[i] + '=' + Math.round(names[i] === 'cls' ? value * 1000 : value);
              if (elements[names[i]]) {
                  parts += '&rwv_' + names[i] + '_e=' + encodeURIComponent(elements[names[i]]);
              }
          }
      }
      return parts ? 'ca=1&rwv=1' + parts + '&rwv_u=' + encodeURIComponent(address) : '';
  }

  // Sent each time the page is hidden, as that can be the last that is heard of it. The server
  // keeps one row for the page view.
  function send() {
      var what = request();
      var trackers = window.Matomo && window.Matomo.getAsyncTrackers ? window.Matomo.getAsyncTrackers() : [];
      if (!what || what === sent) {
          return;
      }
      for (var i = 0; i < trackers.length; i++) {
          if (trackers[i].getSiteId() && trackers[i].getTrackerUrl()) {
              trackers[i].trackRequest(what);
              sent = what;
          }
      }
  }

  observe('paint', onPaint);
  observe('largest-contentful-paint', onLargestPaint);
  observe('layout-shift', onShift);
  observe('event', onResponse, { durationThreshold: INP_THRESHOLD_MS });
  observe('first-input', onResponse);

  document.addEventListener('visibilitychange', safely(function (event) {
      if (document.visibilityState === 'hidden') {
          firstHidden = Math.min(firstHidden, event.timeStamp || 0);
          send();
      }
  }));
  window.addEventListener('pagehide', safely(send));
})();
