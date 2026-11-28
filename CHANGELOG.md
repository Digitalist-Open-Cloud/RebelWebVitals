# Changelog

## Unreleased

### Added

- The web vitals LCP, INP, CLS, FCP and TTFB are measured in the browser of each visitor and sent when the page is hidden.
- "Web vitals" in the reporting menu, with the page "Overview": whether the website passes the Core Web Vitals, each vital with its value and split, a vital over time, and the pages that need work.
- The reports "Pages" and "Devices" under "Web vitals": the 75th percentile of each vital for each page and each kind of device.
- The API methods `RebelWebVitals.get`, `RebelWebVitals.getPages` and `RebelWebVitals.getDevices`, with the 75th percentile and the shares of good and poor page views of each vital.
