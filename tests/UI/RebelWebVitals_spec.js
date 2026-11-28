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

        expect(menu).to.deep.equal(['Overview', 'Pages', 'Devices']);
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

    it('should draw a vital over the latest periods, and another when its tab is picked', async function () {
        expect(await texts('.rwvTabs .rwvTabOn')).to.deep.equal(['LCP']);
        const dots = () => page.evaluate(() => [...document.querySelectorAll('.rwvTrend circle title')].map((title) => title.textContent));
        expect(await dots()).to.deep.equal(['2024-03-05: 5 s']);

        await page.click('.rwvTabs button:nth-child(3)');

        expect(await dots()).to.deep.equal(['2024-03-05: 0.3']);
    });

    it('should list the pages that fail a vital, and show how the picked value is spread', async function () {
        const rows = await texts('.rwvPages tbody tr');

        expect(rows.length).to.equal(1);
        expect(rows[0]).to.match(/^http:\/\/example\.org\/slow 4 .* LCP, INP, CLS$/);
        expect(await texts('.rwvSpreadTitle')).to.deep.equal(['http://example.org/slow: how its LCP is spread']);
        expect(await page.evaluate(() => document.querySelectorAll('.rwvSpread i').length)).to.equal(13);

        await page.click('.rwvPages tbody tr td:nth-child(5) button');

        expect(await texts('.rwvSpreadTitle')).to.deep.equal(['http://example.org/slow: how its CLS is spread']);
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
