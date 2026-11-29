describe('RebelWebVitals', function () {
    this.fixture = 'Piwik\\Plugins\\RebelWebVitals\\tests\\Fixtures\\SiteWithVitals';

    before(function () {
        testEnvironment.pluginsToLoad = ['RebelWebVitals'];
        testEnvironment.save();
    });

    async function open(idSite, selector, subcategory = 'General_Overview') {
        const params = `idSite=${idSite}&period=day&date=2024-03-05`;
        await page.goto('about:blank');
        await page.goto(`?module=CoreHome&action=index&${params}#?${params}&category=RebelWebVitals_WebVitals&subcategory=${subcategory}`);
        await page.waitForSelector(selector);
        await page.waitForNetworkIdle();
    }

    function texts(selector) {
        return page.evaluate((one) => [...document.querySelectorAll(one)]
            .map((element) => element.innerText.replace(/\s+/g, ' ').trim()), selector);
    }

    it('should be in the menu with the icon of the plugin', async function () {
        await open(1, '.rwvPages tbody tr');

        const menu = await page.evaluate(() => {
            const category = document.querySelector('#secondNavBar .rebelWebVitalsIcon').closest('li');
            // The first link is the one that opens the category for screen readers.
            return [...category.querySelectorAll('ul a')].map((link) => link.textContent.trim()).slice(1);
        });

        expect(menu).to.deep.equal(['Overview', 'Pages', 'Devices', 'Browsers']);
    });

    it('should say whether the website passes and which vitals are over their limit', async function () {
        expect(await texts('.rwvVerdict')).to.deep.equal(['The website does not pass the Core Web Vitals Over its limit: LCP, INP, CLS. 0 of 3 good']);
    });

    it('should have a tile for each vital with its value and how its page views are split', async function () {
        const tiles = await texts('.rwvCore .rwvTile');

        expect(tiles.length).to.equal(3);
        expect(tiles[0]).to.equal('LCP largest paint 5 s good within 2.5 s · 8 page views 50% good 38% poor');
        expect(await texts('.rwvCore .rwvValue.rwvPoor')).to.deep.equal(['5 s', '0.3']);
        expect((await texts('.rwvMore .rwvTile')).slice(0, 2).map((tile) => tile.split(' ')[0])).to.deep.equal(['FCP', 'TTFB']);
        expect((await texts('.rwvDevices'))[0]).to.contain('LCP by kind of device Desktop 5 s');
    });

    it('should have the graph of Matomo for the vitals over time, with LCP drawn and the other values to pick', async function () {
        await page.waitForSelector('.dataTableVizEvolution .jqplot-target');

        const graph = await page.evaluate(() => {
            const props = JSON.parse(document.querySelector('.dataTableVizEvolution').getAttribute('data-params'));
            return [props.module, props.action, props.columns];
        });
        expect(graph.slice(0, 2)).to.deep.equal(['RebelWebVitals', 'getEvolutionGraph']);
        expect(String(graph[2])).to.equal('lcp_p75');
    });

    it('should list the pages that fail a vital, and tell what is behind the picked value of the picked page', async function () {
        const rows = await texts('.rwvPages:not(.rwvElements) tbody tr');

        expect(rows.length).to.equal(1);
        expect(rows[0]).to.match(/^http:\/\/example\.org\/slow 4 .* LCP, INP, CLS$/);
        expect(await texts('.rwvRowPicked td:first-child')).to.deep.equal(['http://example.org/slow']);
        expect(await texts('.rwvDetailTitle')).to.deep.equal(['LCP on http://example.org/slow']);
        expect(await texts('.rwvDetailValue')).to.deep.equal(['6 s is the value three in four page views of this page are within. Good is within 2.5 s, poor is over 4 s.']);
        expect(await texts('.rwvDetailOf, .rwvDetailSplit span')).to.deep.equal(['Its 4 measured page views:', '0 good (0%)', '1 need improvement (25%)', '3 poor (75%)']);
        await page.waitForSelector('.rwvElements tbody tr');
        expect(await texts('.rwvElementsTitle')).to.deep.equal(['The largest text or picture on this page']);
        expect(await texts('.rwvElements tbody tr')).to.deep.equal(['#main img.hero 3 9 s', 'h1 1 2.9 s']);

        await page.click('.rwvPages:not(.rwvElements) tbody tr td:nth-child(5) button');
        await page.waitForNetworkIdle();

        expect(await texts('.rwvDetailTitle')).to.deep.equal(['CLS on http://example.org/slow']);
        expect(await texts('.rwvElementsTitle')).to.deep.equal(['What moved on this page']);
        expect((await texts('.rwvElements tbody tr')).map((row) => row.split(' 4 ')[0])).to.deep.equal(['#main div.banner']);

        await page.click('.rwvPages:not(.rwvElements) tbody tr .rwvPageName');
        await page.waitForNetworkIdle();

        expect(await texts('.rwvDetailTitle')).to.deep.equal(['LCP on http://example.org/slow']);
    });

    it('should have the pages as a table of Matomo', async function () {
        await open(1, 'table.dataTable tbody tr', 'RebelWebVitals_Pages');

        expect(await texts('table.dataTable thead th')).to.deep.equal(['Page', 'Measured page views', 'LCP', 'INP', 'CLS', 'FCP', 'TTFB']);
        expect((await texts('table.dataTable tbody tr')).length).to.equal(2);
    });

    it('should say how to get data when a website has none', async function () {
        await open(2, '.rwvHint');

        expect((await texts('.rwvHint'))[0]).to.contain('No web vitals have come in for this period.');
        expect(await page.evaluate(() => document.querySelector('.rwvReport').offsetParent)).to.equal(null);
    });
});
