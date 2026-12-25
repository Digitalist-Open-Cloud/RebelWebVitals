# Changelog

## [6.0.0] - 2025-12-25

### Changed

- Requires Matomo 6.

## [5.0.1] - 2026-11-30

### Added

- The web vitals LCP, INP, CLS, FCP and TTFB are measured in the browser of each visitor and sent when the page is hidden.
- "Web vitals" in the reporting menu, with the page "Overview": whether the website passes the Core Web Vitals, each vital with its value and split, the vitals over time as a graph of Matomo, and the pages that need work.
- The reports "Pages", "Devices" and "Browsers" under "Web vitals": the 75th percentile of each vital for each page, each kind of device, each browser and each version of a browser.
- The element behind LCP, INP and CLS is told with the value, by its tag, ID and classes, and shown for the picked page with the value of each element.
- The segment "Had a page view with a poor Core Web Vital" (`webVitalsPoor`).
- The segments `webVitalsLcp`, `webVitalsInp` and `webVitalsCls`: the visits with a page view whose vital is over or under a value.
- The API methods `RebelWebVitals.get`, `RebelWebVitals.getPages`, `RebelWebVitals.getDevices`, `RebelWebVitals.getBrowsers`, `RebelWebVitals.getBrowserVersions` and `RebelWebVitals.getElements`, with the 75th percentile and the shares of good and poor page views of each vital.
