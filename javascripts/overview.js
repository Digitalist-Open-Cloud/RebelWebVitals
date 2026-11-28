/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

(function () {
    var SVG = 'http://www.w3.org/2000/svg';
    var MAX_PAGES = 10;
    var MAX_DEVICES = 3;

    function el(tag, className, text) {
        var element = document.createElement(tag);
        element.className = className || '';
        if (text !== undefined) {
            element.textContent = text;
        }
        return element;
    }

    function svg(tag, attributes, text) {
        var element = document.createElementNS(SVG, tag);
        Object.keys(attributes).forEach(function (name) {
            element.setAttribute(name, attributes[name]);
        });
        if (text !== undefined) {
            element.textContent = text;
        }
        return element;
    }

    function number(value, decimals) {
        return window.CoreHome.NumberFormatter.formatNumber(value, decimals || 0);
    }

    function percent(share) {
        return number(100 * share) + '%';
    }

    // A value in the unit it is counted in: milliseconds, and for cls thousandths of its score.
    function pretty(metric, counted) {
        if (metric === 'cls') {
            return number(counted / 1000, 2);
        }
        return counted < 1000 ? number(counted) + ' ms' : number(counted / 1000, 1) + ' s';
    }

    // The 75th percentile of a row in the unit it is counted in, or null when it was not measured.
    function value(row, metric) {
        var p75 = row ? row[metric + '_p75'] : undefined;
        return typeof p75 === 'number' ? p75 * 1000 : null;
    }

    function rating(root, metric, counted) {
        var limits = root.rebelWebVitals.metrics[metric];
        return counted <= limits.good ? 'Good' : counted <= limits.poor ? 'Mid' : 'Poor';
    }

    function failing(root, row) {
        return root.rebelWebVitals.core.filter(function (metric) {
            var counted = value(row, metric);
            return counted !== null && rating(root, metric, counted) !== 'Good';
        });
    }

    // Asks the API. An answer that comes after the page was drawn again is dropped.
    function ask(root, method, parameters, callback) {
        var ajax = new window.ajaxHelper();
        parameters.module = 'API';
        parameters.method = 'RebelWebVitals.' + method;
        parameters.format = 'json';
        parameters.format_metrics = 0;
        ajax.addParams(parameters, 'get');
        ajax.setFormat('json');
        ajax.setCallback(function (answer) {
            if (document.body.contains(root) && answer && answer.result !== 'error') {
                callback(answer);
            }
        });
        ajax.send();
    }

    function tile(root, box, metric, row) {
        var state = root.rebelWebVitals;
        var texts = state.texts;
        var counted = value(row, metric);
        var one = box.appendChild(el('div', 'rwvTile'));
        var name = one.appendChild(el('div', 'rwvTileName'));
        name.appendChild(el('b', '', texts[metric]));
        name.appendChild(el('span', '', texts[metric + 'What']));
        one.appendChild(el('div', 'rwvValue' + (counted === null ? '' : ' rwv' + rating(root, metric, counted)), counted === null ? '–' : pretty(metric, counted)));
        var measured = 0;
        for (var step = 0; row && ('nb_' + metric + '_' + step) in row; step++) {
            measured += row['nb_' + metric + '_' + step];
        }
        one.appendChild(el('small', '', texts.goodWithin.replace('%s', pretty(metric, state.metrics[metric].good))
            + (state.core.indexOf(metric) !== -1 ? ' · ' + texts.measuredPageViews.replace('%s', number(measured)) : '')));
        if (state.core.indexOf(metric) === -1 || counted === null) {
            return;
        }
        var good = row[metric + '_good_rate'] || 0;
        var poor = row[metric + '_poor_rate'] || 0;
        var bar = one.appendChild(el('div', 'rwvSplit'));
        [['rwvBarGood', good], ['rwvBarMid', Math.max(0, 1 - good - poor)], ['rwvBarPoor', poor]].forEach(function (part) {
            bar.appendChild(el('i', part[0])).style.width = 100 * part[1] + '%';
        });
        var labels = one.appendChild(el('div', 'rwvSplitLabels'));
        labels.appendChild(el('span', '', texts.shareGood.replace('%s', percent(good))));
        labels.appendChild(el('span', '', texts.sharePoor.replace('%s', percent(poor))));
    }

    function drawScore(root, site) {
        var state = root.rebelWebVitals;
        var texts = state.texts;
        var measured = state.core.filter(function (metric) { return value(site, metric) !== null; });
        var failed = failing(root, site);

        var verdict = root.querySelector('.rwvVerdict');
        verdict.textContent = '';
        verdict.className = 'rwvVerdict ' + (failed.length ? 'rwvVerdictNot' : 'rwvVerdictPass');
        verdict.appendChild(el('strong', '', failed.length ? texts.passesNot : texts.passes));
        if (failed.length) {
            verdict.appendChild(el('span', '', texts.overItsLimit.replace('%s', failed.map(function (metric) { return texts[metric]; }).join(', '))));
        }
        verdict.appendChild(el('span', 'rwvPill', texts.goodOf.replace('%1$s', measured.length - failed.length).replace('%2$s', measured.length)));

        var core = root.querySelector('.rwvCore');
        core.textContent = '';
        state.core.forEach(function (metric) { tile(root, core, metric, site); });
        var more = root.querySelector('.rwvMore');
        more.textContent = '';
        Object.keys(state.metrics).filter(function (metric) { return state.core.indexOf(metric) === -1; }).forEach(function (metric) {
            tile(root, more, metric, site);
        });
    }

    // The vital that is worst for the website, on each kind of device.
    function drawDevices(root, site, devices) {
        var state = root.rebelWebVitals;
        var metric = failing(root, site)[0] || state.core[0];
        var rows = devices.filter(function (row) { return value(row, metric) !== null; }).slice(0, MAX_DEVICES);
        if (!rows.length) {
            return;
        }
        var one = root.querySelector('.rwvMore').appendChild(el('div', 'rwvTile rwvDevices'));
        one.appendChild(el('div', 'rwvTileName')).appendChild(el('b', '', state.texts.byDevice.replace('%s', state.texts[metric])));
        rows.forEach(function (row) {
            var line = one.appendChild(el('div', 'rwvDevice'));
            line.appendChild(el('span', '', window.piwikHelper.htmlDecode(String(row.label))));
            line.appendChild(el('b', 'rwv' + rating(root, metric, value(row, metric)), pretty(metric, value(row, metric))));
        });
    }

    function drawTrend(root) {
        var state = root.rebelWebVitals;
        var metric = state.trend;
        var limits = state.metrics[metric];
        var names = Object.keys(state.periods);
        var values = names.map(function (name) { return value(state.periods[name][0], metric); });

        var tabs = root.querySelector('.rwvTabs');
        tabs.textContent = '';
        Object.keys(state.metrics).forEach(function (one) {
            var tab = tabs.appendChild(el('button', one === metric ? 'rwvTabOn' : '', state.texts[one]));
            tab.type = 'button';
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-selected', one === metric ? 'true' : 'false');
            tab.addEventListener('click', function () {
                state.trend = one;
                drawTrend(root);
            });
        });

        var width = 900;
        var height = 230;
        var left = 56;
        var right = 16;
        var top = 14;
        var bottom = 34;
        var most = Math.max(limits.poor * 1.4, Math.max.apply(null, values.map(function (one) { return one || 0; })) * 1.1);
        var x = function (index) { return left + index * (width - left - right) / Math.max(1, names.length - 1); };
        var y = function (counted) { return top + (height - top - bottom) * (1 - counted / most); };

        var chart = svg('svg', { viewBox: '0 0 ' + width + ' ' + height, role: 'img', 'aria-label': state.texts[metric] });
        [['rwvBandPoor', limits.poor, most], ['rwvBandMid', limits.good, limits.poor], ['rwvBandGood', 0, limits.good]].forEach(function (band) {
            chart.appendChild(svg('rect', { 'class': band[0], x: left, y: y(band[2]), width: width - left - right, height: y(band[1]) - y(band[2]) }));
        });
        [0, limits.good, limits.poor].forEach(function (counted) {
            chart.appendChild(svg('text', { x: left - 6, y: y(counted) + 4, 'text-anchor': 'end' }, pretty(metric, counted)));
        });
        var points = [];
        values.forEach(function (counted, index) {
            if (counted === null) {
                return;
            }
            points.push(x(index) + ',' + y(counted));
            var dot = chart.appendChild(svg('circle', { 'class': 'rwvDot rwv' + rating(root, metric, counted), cx: x(index), cy: y(counted), r: 4 }));
            dot.appendChild(svg('title', {}, state.texts.valueAt.replace('%1$s', names[index].split(',')[0]).replace('%2$s', pretty(metric, counted))));
        });
        chart.insertBefore(svg('polyline', { 'class': 'rwvCurve', points: points.join(' ') }), chart.querySelector('circle'));
        // A week is named by its first and last day: the first tells it apart.
        chart.appendChild(svg('text', { x: left, y: height - 8 }, names[0].split(',')[0]));
        chart.appendChild(svg('text', { x: width - right, y: height - 8, 'text-anchor': 'end' }, names[names.length - 1].split(',')[0]));

        var box = root.querySelector('.rwvTrend');
        box.textContent = '';
        box.appendChild(chart);
    }

    // The page views of the picked page in each step of the picked vital.
    function drawSpread(root) {
        var state = root.rebelWebVitals;
        var picked = state.picked;
        var box = root.querySelector('.rwvSpreadBox');
        box.hidden = !picked;
        if (!picked) {
            return;
        }
        var limits = state.metrics[picked.metric];
        var counts = [];
        for (var step = 0; step <= limits.steps.length; step++) {
            counts.push(picked.row['nb_' + picked.metric + '_' + step] || 0);
        }
        var most = Math.max.apply(null, counts) || 1;

        root.querySelector('.rwvSpreadTitle').textContent = state.texts.spreadOf.replace('%1$s', picked.row.label).replace('%2$s', state.texts[picked.metric]);
        var bars = root.querySelector('.rwvSpread');
        bars.textContent = '';
        counts.forEach(function (count, index) {
            var upper = index < limits.steps.length ? limits.steps[index] : Infinity;
            var bar = bars.appendChild(el('i', upper <= limits.good ? 'rwvBarGood' : upper > limits.poor ? 'rwvBarPoor' : 'rwvBarMid'));
            bar.style.height = Math.max(2, 100 * count / most) + '%';
            var within = index < limits.steps.length ? pretty(picked.metric, limits.steps[index]) : state.texts.over.replace('%s', pretty(picked.metric, limits.steps[index - 1]));
            bar.title = state.texts.valueAt.replace('%1$s', within).replace('%2$s', number(count));
        });
        var labels = root.querySelector('.rwvSpreadLabels');
        labels.textContent = '';
        // The limits of good and poor are written under the steps they end.
        [[0, pretty(picked.metric, 0)], [limits.steps.indexOf(limits.good) + 1, pretty(picked.metric, limits.good)],
            [limits.steps.indexOf(limits.poor) + 1, pretty(picked.metric, limits.poor)],
            [counts.length, state.texts.over.replace('%s', pretty(picked.metric, limits.steps[limits.steps.length - 1]))]].forEach(function (label) {
            var at = labels.appendChild(el('span', label[0] === 0 ? 'rwvFirst' : label[0] === counts.length ? 'rwvLast' : '', label[1]));
            at.style.left = 100 * label[0] / counts.length + '%';
        });
    }

    function drawPages(root, pages) {
        var state = root.rebelWebVitals;
        var texts = state.texts;
        var rows = pages.filter(function (row) { return failing(root, row).length; }).slice(0, MAX_PAGES);
        var table = root.querySelector('.rwvPages');
        table.textContent = '';
        var none = root.querySelector('.rwvAllPass');
        none.hidden = !!rows.length;
        none.textContent = texts.allPagesPass;
        table.hidden = !rows.length;
        state.picked = null;

        var head = table.appendChild(el('thead')).appendChild(el('tr'));
        [texts.page, texts.measured].concat(state.core.map(function (metric) { return texts[metric]; }), [texts.holdsItBack]).forEach(function (text) {
            head.appendChild(el('th', '', text));
        });
        var body = table.appendChild(el('tbody'));
        rows.forEach(function (row) {
            // Matomo stores what the tracker receives encoded for HTML.
            row.label = window.piwikHelper.htmlDecode(String(row.label));
            var failed = failing(root, row);
            var tr = body.appendChild(el('tr'));
            tr.appendChild(el('td', '', row.label));
            tr.appendChild(el('td', '', number(row.nb_vitals_pageviews)));
            state.core.forEach(function (metric) {
                var counted = value(row, metric);
                var cell = tr.appendChild(el('td'));
                if (counted === null) {
                    return;
                }
                var pick = cell.appendChild(el('button', 'rwvCell rwvCell' + rating(root, metric, counted), pretty(metric, counted)));
                pick.type = 'button';
                pick.addEventListener('click', function () {
                    state.picked = { row: row, metric: metric };
                    table.querySelectorAll('.rwvCellPicked').forEach(function (one) { one.classList.remove('rwvCellPicked'); });
                    pick.classList.add('rwvCellPicked');
                    drawSpread(root);
                });
                if (!state.picked && failed[0] === metric) {
                    state.picked = { row: row, metric: metric };
                    pick.classList.add('rwvCellPicked');
                }
            });
            tr.appendChild(el('td', '', failed.map(function (metric) { return texts[metric]; }).join(', ')));
        });
        drawSpread(root);
    }

    function start(root) {
        var state = root.rebelWebVitals = {
            texts: JSON.parse(root.getAttribute('data-texts')),
            metrics: JSON.parse(root.getAttribute('data-metrics')),
            core: JSON.parse(root.getAttribute('data-core')),
            periods: {},
            picked: null
        };
        state.trend = state.core[0];
        var overTime = root.getAttribute('data-over-time');
        root.querySelector('.rwvOverTime').hidden = !overTime;

        ask(root, 'get', {}, function (rows) {
            var site = Array.isArray(rows) ? rows[0] : null;
            root.querySelector('.rwvReport').hidden = !site;
            if (!site) {
                root.appendChild(el('p', 'rwvHint', state.texts.noData));
                return;
            }
            drawScore(root, site);
            state.trend = failing(root, site)[0] || state.trend;
            ask(root, 'getDevices', {}, function (devices) {
                drawDevices(root, site, devices);
            });
            if (overTime) {
                ask(root, 'get', { date: overTime }, function (periods) {
                    state.periods = periods;
                    drawTrend(root);
                });
            }
            ask(root, 'getPages', { filter_limit: 200 }, function (pages) {
                drawPages(root, pages);
            });
        });
    }

    // Matomo puts the widget in the page after it has loaded, and again when the date changes.
    function startAll() {
        document.querySelectorAll('.rebelWebVitals:not([data-started])').forEach(function (root) {
            root.setAttribute('data-started', '1');
            start(root);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        startAll();
        new MutationObserver(startAll).observe(document.body, { childList: true, subtree: true });
    });
})();
