# Rebel Web Vitals

[![PHPCS check](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/phpcs.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/phpcs.yaml)
[![Semgrep OSS scan](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/semgrep.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/semgrep.yaml)
[![Test plugin with Matomo](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/matomo.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/matomo.yaml)
[![PHPStan check](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/phpstan.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelWebVitals/actions/workflows/phpstan.yaml)

A Matomo plugin that shows how fast a website is for its real visitors. It measures the web
vitals in the browser of each visitor and reports them for the website, for each page and for
each kind of device:

| Vital | What it tells | Good | Poor |
|---|---|---|---|
| LCP, Largest Contentful Paint | How long until the largest text or picture in view was drawn | within 2.5 s | over 4 s |
| INP, Interaction to Next Paint | How long the page took to show a response to a click, tap or key | within 200 ms | over 500 ms |
| CLS, Cumulative Layout Shift | How much the content moved around unexpectedly | within 0.1 | over 0.25 |
| FCP, First Contentful Paint | How long until the first text or picture was drawn | within 1.8 s | over 3 s |
| TTFB, Time to First Byte | How long until the first of the page arrived from the server | within 0.8 s | over 1.8 s |

LCP, INP and CLS are the Core Web Vitals.

## Requirements

- Matomo 5.14.1 or newer, PHP 8.3 or newer.
- The website is tracked with Matomo's JavaScript tracker, `matomo.js`.

## Installation

1. Put the plugin in `plugins/RebelWebVitals` and activate it:

   ```sh
   ./console plugin:activate RebelWebVitals
   ```

2. Add the measuring code to the tracker:

   ```sh
   ./console custom-matomo-js:update
   ```

   The website needs no change. A website that loads the tracker through Matomo Tag Manager gets
   the code when its container is published again.

## What is measured

The browser of the visitor measures the vitals while the page is open. The tracker sends them
when the page is hidden: when the visitor leaves, changes tab or puts the browser away. That is
one request for most page views, and it is not counted as a page view or an event.

- A browser sends the vitals it can measure. Not every browser measures every vital, so a vital
  can have fewer page views behind it than another.
- A page that is loaded in a background tab tells no LCP and no FCP: it is painted when it is
  shown, which says nothing about how fast it is.
- A website that changes pages without loading a new one is measured when it is loaded, on the
  page it was loaded on.
- The address of the page is stored without what follows `?` and `#`.
- With LCP, INP and CLS comes the element behind the value: the largest text or picture, what was
  clicked, what moved. It is described by its tag, ID and at most two classes, after the nearest
  part of the page that has an ID, as `#main img.hero`. Never its text. A name with four digits
  in a row is left out, in the browser and again on the server, as it can be the number of a
  person or a case.

Nothing is stored on the device of the visitor, and the measurements belong to the visit: they
follow its consent and opt-out, and are deleted with it.

## Reading the numbers

Every value is the 75th percentile: three in four page views were as fast as this or faster. It
is the measure Google uses for the Core Web Vitals.

A percentile can not be added up over days or pages, so the plugin counts the page views in
steps of each vital, thirteen for each, and works the value out from the counts. A value is
therefore right to within its step. The limits of good and poor are limits of steps, so the
shares of good and poor page views are exact.

## The reports

"Web vitals" in the reporting menu has:

- **Overview**: whether the website passes the Core Web Vitals and which of them are over their
  limit, each vital with its value and how its page views are split in good and poor, the vital
  that holds the website back for each kind of device, the vitals over time as a graph of Matomo, where a point opens its period,
  and the pages that fail a Core Web Vital with the busiest first. Pick a page or one of its values to see
  how many of its page views were good and poor, and the parts of that page behind the value
  with the value of each.
- **Pages**: a row for each page with its measured page views and the five vitals.
- **Devices**: the same for each kind of device.
- **Browsers**: the same for each browser, and for each version of each browser. Browsers do not
  measure the same vitals, so a browser can lack a value.

"Pages", "Devices" and "Browsers" are reports of Matomo's own kind: they can be exported, put in an emailed report, narrowed
by a segment, and a row can be followed over time.

## Segments

Use them on any report of Matomo to see whether slow pages cost visits, goals or revenue. A
segment picks visits: a visit is in it when one of its page views matches. A visit that told no
web vitals is in none of them.

| Segment | Picks the visits with a page view |
|---|---|
| `webVitalsPoor==1` | that had a poor LCP, INP or CLS |
| `webVitalsPoor==0` | that had none of them poor |
| `webVitalsLcp>4000` | whose LCP was over 4000 ms |
| `webVitalsInp>500` | whose INP was over 500 ms |
| `webVitalsCls>0.25` | whose CLS was over 0.25 |

The three with a value take any limit, and `<`, `<=` and `>=` too.

## API

`RebelWebVitals.get` gives the website as one row, `RebelWebVitals.getPages` a row for each page
`RebelWebVitals.getDevices` a row for each kind of device, `RebelWebVitals.getBrowsers` a row for each
browser and `RebelWebVitals.getBrowserVersions` a row for each version of each browser.

```
?module=API&method=RebelWebVitals.getPages&idSite=1&period=month&date=today&format=json&format_metrics=0
```

Each row has `nb_vitals_pageviews` and, for each of `lcp`, `inp`, `cls`, `fcp` and `ttfb`:

- `lcp_p75`: the 75th percentile, in seconds, and for `cls` its score.
- `lcp_good_rate` and `lcp_poor_rate`: the share of the page views that were good and poor.
- `nb_lcp_0` to `nb_lcp_12`: the page views in each step.

`RebelWebVitals.getElements` gives the elements behind a Core Web Vital of a page, with `page`
(the label of the row of `getPages`) and `metric` (`lcp`, `inp` or `cls`).

A vital that no page view told has no `_p75` and no rates. Without `format_metrics=0` the values
come as texts, such as `2.38 s` and `66.67%`.

## Development

From the root of a Matomo development environment:

```sh
./console tests:run RebelWebVitals
(cd plugins/RebelWebVitals && deno test --allow-read tests/js)
```
