import { assertEquals } from "jsr:@std/assert@1";

// Runs tracker.js in a faked browser. Returns what to tell the observers with and the requests sent.
function load({ supported = ["paint", "largest-contentful-paint", "layout-shift", "event", "first-input"], hidden = false, navigation = { responseStart: 180, activationStart: 0 }, siteId = 1 } = {}) {
  const observers = {};
  const listeners = {};
  const requests = [];
  class PerformanceObserver {
    static supportedEntryTypes = supported;
    constructor(callback) { this.callback = callback; }
    observe(settings) { observers[settings.type] = { callback: this.callback, settings }; }
  }
  const tracker = {
    getSiteId: () => siteId,
    getTrackerUrl: () => "https://m.example/matomo.php",
    trackRequest: (request) => requests.push(Object.fromEntries(new URLSearchParams(request))),
  };
  const performance = { getEntriesByType: () => (navigation ? [navigation] : []) };
  const document = { visibilityState: hidden ? "hidden" : "visible", addEventListener: (type, listener) => { listeners[type] = listener; } };
  const window = {
    PerformanceObserver, performance, Matomo: { getAsyncTrackers: () => [tracker] },
    location: { href: "https://example.org/page?email=a@example.org#top" },
    addEventListener: (type, listener) => { listeners[type] = listener; },
  };
  const src = Deno.readTextFileSync(new URL("../../tracker.js", import.meta.url));
  new Function("window", "document", "performance", src)(window, document, performance);
  return {
    requests, observers, window, performance,
    tell: (type, ...entries) => observers[type].callback({ getEntries: () => entries }),
    hide: (at = 60000) => { document.visibilityState = "hidden"; listeners.visibilitychange({ timeStamp: at }); },
    show: () => { document.visibilityState = "visible"; listeners.visibilitychange({ timeStamp: 0 }); },
    leave: () => listeners.pagehide({}),
    last: () => requests[requests.length - 1],
  };
}

Deno.test("the vitals of a page are sent when it is hidden, with the page as it was loaded", () => {
  const env = load();
  env.tell("paint", { name: "first-paint", startTime: 700 }, { name: "first-contentful-paint", startTime: 812.4 });
  env.tell("largest-contentful-paint", { startTime: 900 }, { startTime: 2143.6 });
  env.tell("layout-shift", { value: 0.05, startTime: 1000, hadRecentInput: false });
  env.tell("event", { interactionId: 7, duration: 96 });
  assertEquals(env.requests.length, 0);

  env.hide();

  assertEquals(env.requests, [{ ca: "1", rwv: "1", rwv_lcp: "2144", rwv_inp: "96", rwv_cls: "50", rwv_fcp: "812", rwv_ttfb: "180", rwv_u: "https://example.org/page" }]);
});

Deno.test("the same vitals are not sent twice, and changed ones are sent again", () => {
  const env = load();
  env.tell("largest-contentful-paint", { startTime: 1500 });
  env.hide();
  env.leave();
  assertEquals(env.requests.length, 1);

  env.show();
  env.tell("layout-shift", { value: 0.2, startTime: 70000, hadRecentInput: false });
  env.hide();

  assertEquals([env.requests.length, env.last().rwv_cls], [2, "200"]);
});

Deno.test("shifts close in time are one window, and the page has the score of its worst window", () => {
  const env = load();
  env.tell("layout-shift",
    { value: 0.1, startTime: 1000, hadRecentInput: false },
    { value: 0.1, startTime: 1500, hadRecentInput: false },
    // Expected: the visitor did something.
    { value: 0.9, startTime: 1600, hadRecentInput: true },
    // More than a second later: a new window.
    { value: 0.15, startTime: 4000, hadRecentInput: false });
  // A window ends when it is five seconds long.
  for (let at = 10000; at <= 16000; at += 900) {
    env.tell("layout-shift", { value: 0.03, startTime: at, hadRecentInput: false });
  }

  env.hide();

  assertEquals(env.last().rwv_cls, "200");
});

Deno.test("a page without shifts has a score of 0, and none in a browser that can not measure them", () => {
  const measured = load();
  measured.tell("largest-contentful-paint", { startTime: 1500 });
  measured.hide();
  assertEquals(measured.last().rwv_cls, "0");

  const unmeasured = load({ supported: ["paint", "largest-contentful-paint"] });
  unmeasured.tell("largest-contentful-paint", { startTime: 1500 });
  unmeasured.hide();
  assertEquals("rwv_cls" in unmeasured.last(), false);
  assertEquals("rwv_inp" in unmeasured.last(), false);
});

Deno.test("the response of a page is its slowest, and with many responses the slowest are left out", () => {
  const env = load();
  // One click is several events.
  env.tell("event", { interactionId: 1, duration: 48 }, { interactionId: 1, duration: 120 }, { interactionId: 0, duration: 900 });
  env.tell("first-input", { entryType: "first-input", duration: 16 });
  env.tell("event", { interactionId: 2, duration: 300 });
  env.hide();
  assertEquals(env.last().rwv_inp, "300");

  env.show();
  env.performance.interactionCount = 120;
  env.hide(70000);
  // Two of the slowest are left out for 120 responses, and there are two.
  assertEquals(env.last().rwv_inp, "120");
});

Deno.test("a fast first response counts when it is the only one", () => {
  const env = load();
  env.tell("first-input", { entryType: "first-input", duration: 16 });
  env.hide();

  assertEquals(env.last().rwv_inp, "16");
});

Deno.test("a page that was loaded in the background tells no paints", () => {
  const env = load({ hidden: true });
  env.tell("paint", { name: "first-contentful-paint", startTime: 30000 });
  env.tell("largest-contentful-paint", { startTime: 30500 });
  env.leave();

  assertEquals(env.requests, [{ ca: "1", rwv: "1", rwv_cls: "0", rwv_ttfb: "180", rwv_u: "https://example.org/page" }]);
});

Deno.test("a paint after the page was hidden is not counted", () => {
  const env = load();
  env.tell("largest-contentful-paint", { startTime: 1500 });
  env.hide(2000);
  env.show();
  env.tell("largest-contentful-paint", { startTime: 9000 });
  env.hide(10000);

  assertEquals(env.last().rwv_lcp, "1500");
});

Deno.test("a page that was loaded ahead of time counts from when the visitor came to it", () => {
  const env = load({ navigation: { responseStart: 300, activationStart: 1000 } });
  env.tell("paint", { name: "first-contentful-paint", startTime: 1400 });
  env.tell("largest-contentful-paint", { startTime: 800 });
  env.hide();

  assertEquals([env.last().rwv_fcp, env.last().rwv_lcp, env.last().rwv_ttfb], ["400", "0", "0"]);
});

Deno.test("nothing is sent without a tracker that knows its website, or in a browser without the measurements", () => {
  const env = load({ siteId: 0 });
  env.tell("largest-contentful-paint", { startTime: 1500 });
  env.hide();
  assertEquals(env.requests.length, 0);

  const src = Deno.readTextFileSync(new URL("../../tracker.js", import.meta.url));
  new Function("window", "document", "performance", src)({}, {}, undefined);
});
