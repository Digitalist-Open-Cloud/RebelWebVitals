# Plan

What is left to do in RebelWebVitals, in the order it is worth doing.

## Before a first release

- Try it on a real website, in the browsers its visitors use, and compare the values with what
  the Chrome User Experience Report says of the same website.
- Note how long archiving takes on a website with much traffic.
- Decide on the menu icon.

## Known limits

- The tracker measures by itself and does not use Google's `web-vitals` library. It leaves out
  what that library does for a page that is restored from the back and forward cache.
- A website that changes pages without loading a new one is measured once, when it is loaded.
- A value over the last step of a vital is reported as that limit: 12 s for LCP.
- An emailed report shows the values as seconds without a unit.

## Next features

Pick by what the first users run into.

- The element of the shifts is the one of the largest single shift, which is not always in the
  worst window.
- Segments on the value of a vital, such as LCP over four seconds.
- Settings for the fixed limits: 500 page views stored for a visit
  (`ActionVitals::MAX_PAGE_VIEWS_PER_VISIT`).
