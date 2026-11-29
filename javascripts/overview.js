/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

(function () {
    var MAX_PAGES = 10;
    var MAX_DEVICES = 3;
    var MAX_ELEMENTS = 8;

    function el(tag, className, text) {
        var element = document.createElement(tag);
        element.className = className || '';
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

    // Asks the API. An answer that comes after the widget was taken away is dropped.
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

    // What the picked value of the picked page was measured on.
    function drawElements(root, elements) {
        var state = root.rebelWebVitals;
        var metric = state.picked.metric;
        root.querySelector('.rwvElementsBox').hidden = !elements.length;
        root.querySelector('.rwvElementsTitle').textContent = state.texts['elements' + metric.charAt(0).toUpperCase() + metric.substring(1)];
        root.querySelector('.rwvElementsHelp').textContent = state.texts.elementsHelp.replace('%s', state.texts[metric]);
        var table = root.querySelector('.rwvElements');
        table.textContent = '';
        var head = table.appendChild(el('thead')).appendChild(el('tr'));
        [state.texts.element, state.texts.measured, state.texts[metric]].forEach(function (text) {
            head.appendChild(el('th', '', text));
        });
        var body = table.appendChild(el('tbody'));
        elements.forEach(function (row) {
            var counted = value(row, metric);
            var tr = body.appendChild(el('tr'));
            tr.appendChild(el('td')).appendChild(el('code', '', String(row.label)));
            tr.appendChild(el('td', '', number(row.nb_vitals_pageviews)));
            tr.appendChild(el('td')).appendChild(el('b', counted === null ? '' : 'rwvCell rwvCell' + rating(root, metric, counted), counted === null ? '' : pretty(metric, counted)));
        });
    }

    // The picked value of the picked page: what it means, how many of the page views of the page
    // were good and poor, and what it was measured on.
    function drawDetail(root) {
        var state = root.rebelWebVitals;
        var picked = state.picked;
        var box = root.querySelector('.rwvDetail');
        box.hidden = !picked;
        if (!picked) {
            return;
        }
        var metric = picked.metric;
        var limits = state.metrics[metric];
        var counts = { Good: 0, Mid: 0, Poor: 0 };
        for (var step = 0; step <= limits.steps.length; step++) {
            var upper = step < limits.steps.length ? limits.steps[step] : Infinity;
            counts[upper <= limits.good ? 'Good' : upper > limits.poor ? 'Poor' : 'Mid'] += picked.row['nb_' + metric + '_' + step] || 0;
        }
        var all = counts.Good + counts.Mid + counts.Poor || 1;
        var counted = value(picked.row, metric);

        root.querySelector('.rwvDetailTitle').textContent = state.texts.detailTitle.replace('%1$s', state.texts[metric]).replace('%2$s', picked.row.label);
        var say = root.querySelector('.rwvDetailValue');
        say.textContent = '';
        say.appendChild(el('b', 'rwv' + rating(root, metric, counted), pretty(metric, counted)));
        say.appendChild(document.createTextNode(' ' + state.texts.detailValue.replace('%1$s', pretty(metric, limits.good)).replace('%2$s', pretty(metric, limits.poor))));

        root.querySelector('.rwvDetailOf').textContent = state.texts.detailOf.replace('%s', number(all));
        var bar = root.querySelector('.rwvDetail .rwvSplit');
        bar.textContent = '';
        var labels = root.querySelector('.rwvDetailSplit');
        labels.textContent = '';
        [['Good', state.texts.splitGood], ['Mid', state.texts.splitMid], ['Poor', state.texts.splitPoor]].forEach(function (part) {
            bar.appendChild(el('i', 'rwvBar' + part[0])).style.width = 100 * counts[part[0]] / all + '%';
            var label = labels.appendChild(el('span'));
            label.appendChild(el('i', 'rwvBar' + part[0]));
            label.appendChild(el('b', '', number(counts[part[0]])));
            label.appendChild(document.createTextNode(' ' + part[1].replace('%s', percent(counts[part[0]] / all))));
        });

        drawElements(root, []);
        ask(root, 'getElements', { page: picked.row.label, metric: metric, filter_limit: MAX_ELEMENTS }, function (elements) {
            if (state.picked === picked) {
                drawElements(root, elements);
            }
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
            var buttons = {};
            function pick(metric) {
                state.picked = { row: row, metric: metric };
                table.querySelectorAll('.rwvCellPicked, .rwvRowPicked').forEach(function (one) { one.classList.remove('rwvCellPicked', 'rwvRowPicked'); });
                buttons[metric].classList.add('rwvCellPicked');
                tr.classList.add('rwvRowPicked');
            }
            var name = tr.appendChild(el('td')).appendChild(el('button', 'rwvPageName', row.label));
            name.type = 'button';
            tr.appendChild(el('td', '', number(row.nb_vitals_pageviews)));
            state.core.forEach(function (metric) {
                var counted = value(row, metric);
                var cell = tr.appendChild(el('td'));
                if (counted === null) {
                    return;
                }
                buttons[metric] = cell.appendChild(el('button', 'rwvCell rwvCell' + rating(root, metric, counted), pretty(metric, counted)));
                buttons[metric].type = 'button';
                buttons[metric].setAttribute('data-metric', metric);
            });
            // A click on a value picks that value. A click elsewhere in the row picks the page.
            tr.addEventListener('click', function (event) {
                var button = event.target.closest('[data-metric]');
                pick(button ? button.getAttribute('data-metric') : failed[0]);
                drawDetail(root);
            });
            if (!state.picked) {
                pick(failed[0]);
            }
            tr.appendChild(el('td', '', failed.map(function (metric) { return texts[metric]; }).join(', ')));
        });
        drawDetail(root);
    }

    function start(root) {
        var state = root.rebelWebVitals = {
            texts: JSON.parse(root.getAttribute('data-texts')),
            metrics: JSON.parse(root.getAttribute('data-metrics')),
            core: JSON.parse(root.getAttribute('data-core')),
            picked: null
        };

        if (root.getAttribute('data-part') === 'pages') {
            ask(root, 'getPages', { filter_limit: 200 }, function (pages) {
                drawPages(root, pages);
            });
            return;
        }
        ask(root, 'get', {}, function (rows) {
            var site = Array.isArray(rows) ? rows[0] : null;
            root.querySelector('.rwvReport').hidden = !site;
            if (!site) {
                root.appendChild(el('p', 'rwvHint', state.texts.noData));
                return;
            }
            drawScore(root, site);
            ask(root, 'getDevices', {}, function (devices) {
                drawDevices(root, site, devices);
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
