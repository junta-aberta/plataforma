/**
 * Junta Aberta: the freguesia in numbers (/censos).
 *
 * The page works without this script: the population, the tables by sex and
 * by age and the households are written by the server. This script draws the
 * same numbers (from the JSON in #census-data) as one view with a year filter
 * on top (each census, or both compared): tiles with the population, the
 * households, the people per household and the dwellings; the age groups as
 * horizontal bars (compared: a dumbbell, the earlier census in grey); the
 * sexes as one segmented bar. Every mark shows its numbers on hover and on
 * keyboard focus, and every table stays one button away ("Ver como tabela").
 * Text is set with textContent; colours are the freguesia's (CSS).
 *
 * @license EUPL-1.2
 */

const root = document.querySelector('[data-census]');
const source = document.getElementById('census-data');

if (root && source) {
    start(JSON.parse(source.textContent));
}

/**
 * Builds the view and draws the first selection (the latest census).
 *
 * @param {{years: Array<{year: number, values: Object<string, number>}>, labels: Object<string, string>, parts: Object<string, string[]>}} data
 */
function start(data) {
    const years = data.years;
    const byYear = new Map(years.map((entry) => [entry.year, entry.values]));
    const headline = root.querySelector('[data-census-headline]');
    const homes = root.querySelector('[data-census-homes]');
    const tooltip = element('div', 'census-tooltip');
    tooltip.id = 'census-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    tooltip.hidden = true;
    document.body.append(tooltip);

    const view = element('div', 'census-view');
    const filter = element('div', 'census-filter');
    filter.setAttribute('role', 'group');
    filter.setAttribute('aria-label', 'Censos a mostrar');
    const status = element('p', 'sr-only');
    status.setAttribute('aria-live', 'polite');
    const choices = years.map((entry) => ({key: String(entry.year), label: String(entry.year)}));
    if (years.length > 1) {
        choices.push({key: 'compare', label: `Comparar ${years[years.length - 1].year} e ${years[0].year}`});
    }
    const buttons = choices.map((choice) => {
        const button = element('button', 'census-filter-button', choice.label);
        button.type = 'button';
        button.dataset.choice = choice.key;
        button.addEventListener('click', () => select(choice.key));
        filter.append(button);
        return button;
    });
    const tiles = element('div', 'census-tiles');
    view.append(filter, status, tiles);

    // The households table moves under the tiles, which say the same.
    if (homes) {
        const wrapper = homes.querySelector('.overflow-x-auto');
        if (wrapper) {
            view.append(tableToggle(wrapper, tiles, 'census-homes-table'));
        }
        homes.hidden = true;
    }
    headline.replaceWith(view);

    // Each chart goes above its table, which is hidden behind the button.
    const charts = [...root.querySelectorAll('[data-census-chart]')].map((section) => {
        const kind = section.dataset.censusChart;
        const wrapper = section.querySelector('.overflow-x-auto');
        const chart = element('div', `census-chart census-chart-${kind}`);
        wrapper.before(chart);
        section.append(tableToggle(wrapper, chart, `census-${kind}-table`));
        return {kind, chart};
    });

    select(String(years[0].year));

    /**
     * Shows one census, or both compared.
     *
     * @param {string} key A year, or "compare".
     */
    function select(key) {
        buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.choice === key)));
        const shown = key === 'compare' ? [years[years.length - 1].year, years[0].year] : [Number(key)];
        status.textContent = key === 'compare' ? `A comparar os Censos de ${shown[0]} e ${shown[1]}.` : `A mostrar os Censos de ${shown[0]}.`;
        drawTiles(shown);
        charts.forEach(({kind, chart}) => drawParts(chart, kind, shown));
    }

    /**
     * The tiles: the latest shown census, with the change since the census
     * before it (when there is one).
     *
     * @param {number[]} shown Years, the earlier first.
     */
    function drawTiles(shown) {
        const year = shown[shown.length - 1];
        const values = byYear.get(year);
        const index = years.findIndex((entry) => entry.year === year);
        const before = years[index + 1] ? years[index + 1] : null;
        const size = (entry) => (entry.households ? entry.population / entry.households : null);
        const tilesData = [
            {label: `População residente em ${year}`, value: values.population, previous: before?.values.population, format: number, hero: true},
            {label: 'Famílias', value: values.households, previous: before?.values.households, format: number},
            {label: 'Pessoas por família', value: size(values), previous: before ? size(before.values) : null, format: decimal},
            {label: 'Alojamentos familiares', value: values.dwellings, previous: before?.values.dwellings, format: number},
        ];
        tiles.replaceChildren(...tilesData.filter((tile) => tile.value !== undefined && tile.value !== null).map((tile) => {
            const box = element('div', tile.hero ? 'census-tile census-tile-hero' : 'census-tile');
            box.append(element('p', 'census-tile-label', tile.label), element('p', 'census-tile-value', tile.format(tile.value)));
            if (before && tile.previous) {
                box.append(element('p', 'census-tile-change', change(tile.value, tile.previous, before.year, tile.format)));
            }
            return box;
        }));
    }

    /**
     * The parts of the population (by sex or by age) of the shown years that
     * have them all.
     *
     * @param {HTMLElement} chart Container.
     * @param {string} kind "sex" or "age".
     * @param {number[]} shown Years, the earlier first.
     */
    function drawParts(chart, kind, shown) {
        const parts = data.parts[kind];
        const complete = shown.filter((year) => parts.every((part) => byYear.get(year)[part] !== undefined));
        chart.replaceChildren();
        if (complete.length === 0) {
            chart.append(element('p', 'census-chart-empty', `Sem estes números nos Censos de ${shown.join(' e ')}.`));
            return;
        }
        if (complete.length < shown.length) {
            const missing = shown.filter((year) => !complete.includes(year));
            chart.append(element('p', 'census-chart-note', `Os Censos de ${missing.join(' e ')} não têm estes números.`));
        }
        if (kind === 'sex') {
            drawSexes(chart, parts, complete);
        } else if (complete.length > 1) {
            drawDumbbells(chart, parts, complete);
        } else {
            drawBars(chart, parts, complete[0]);
        }
    }

    /**
     * One segmented bar per year: each sex with its share written inside and
     * the numbers in the legend.
     *
     * @param {HTMLElement} chart Container.
     * @param {string[]} parts Indicators.
     * @param {number[]} shown Years.
     */
    function drawSexes(chart, parts, shown) {
        const legend = element('ul', 'census-legend');
        parts.forEach((part, position) => {
            const item = element('li', '');
            item.append(element('span', `census-swatch census-swatch-${position}`), document.createTextNode(data.labels[part]));
            legend.append(item);
        });
        chart.append(legend);
        shown.forEach((year) => {
            const values = byYear.get(year);
            const row = element('div', 'census-stack-row');
            if (shown.length > 1) {
                row.append(element('span', 'census-row-year', String(year)));
            }
            const stack = element('div', 'census-stack');
            parts.forEach((part, position) => {
                const share = values[part] / values.population;
                const segment = element('div', `census-segment census-swatch-${position}`);
                segment.style.flexGrow = String(share);
                segment.append(element('span', 'census-segment-text', `${data.labels[part]} ${percent(share)}`));
                hover(segment, `${data.labels[part]} em ${year}`, `${number(values[part])} pessoas · ${percent(share)} da população`);
                stack.append(segment);
            });
            row.append(stack);
            chart.append(row);
        });
    }

    /**
     * One horizontal bar per age group, in the order of the ages, with the
     * share and the number at its end.
     *
     * @param {HTMLElement} chart Container.
     * @param {string[]} parts Indicators.
     * @param {number} year Year.
     */
    function drawBars(chart, parts, year) {
        const values = byYear.get(year);
        const shares = parts.map((part) => values[part] / values.population);
        const scale = niceMax(Math.max(...shares));
        const list = element('div', 'census-bars');
        parts.forEach((part, position) => {
            const row = element('div', 'census-bar-row');
            const track = element('div', 'census-track');
            const bar = element('span', 'census-bar-mark');
            bar.style.setProperty('--share', String(shares[position] / scale));
            track.append(bar, element('span', 'census-bar-value', `${percent(shares[position])} · ${number(values[part])}`));
            row.append(element('span', 'census-row-label', data.labels[part]), track);
            hover(row, `${data.labels[part]} em ${year}`, `${number(values[part])} pessoas · ${percent(shares[position])} da população`);
            list.append(row);
        });
        chart.append(list);
    }

    /**
     * One dumbbell per age group: the share in the earlier census (grey) and
     * in the later one (the freguesia's colour), joined by a line.
     *
     * @param {HTMLElement} chart Container.
     * @param {string[]} parts Indicators.
     * @param {number[]} shown Years, the earlier first.
     */
    function drawDumbbells(chart, parts, shown) {
        const [earlier, later] = shown.map((year) => byYear.get(year));
        const shareOf = (values, part) => values[part] / values.population;
        const scale = niceMax(Math.max(...parts.flatMap((part) => [shareOf(earlier, part), shareOf(later, part)])));
        const legend = element('ul', 'census-legend');
        shown.forEach((year, position) => {
            const item = element('li', '');
            item.append(element('span', `census-dot-key census-dot-${position ? 'later' : 'earlier'}`), document.createTextNode(`Censos ${year}`));
            legend.append(item);
        });
        const list = element('div', 'census-bars');
        parts.forEach((part) => {
            const from = shareOf(earlier, part);
            const to = shareOf(later, part);
            const row = element('div', 'census-bar-row');
            const track = element('div', 'census-track census-track-dumbbell');
            const line = element('span', 'census-dumbbell-line');
            line.style.left = `${(Math.min(from, to) / scale) * 100}%`;
            line.style.width = `${(Math.abs(to - from) / scale) * 100}%`;
            const dotEarlier = element('span', 'census-dot census-dot-earlier');
            dotEarlier.style.left = `${(from / scale) * 100}%`;
            const dotLater = element('span', 'census-dot census-dot-later');
            dotLater.style.left = `${(to / scale) * 100}%`;
            track.append(line, dotEarlier, dotLater);
            const points = (to - from) * 100;
            const difference = Math.abs(points) < 0.05 ? 'igual' : `${points > 0 ? '+' : '−'}${decimal(Math.abs(points))} p.p.`;
            row.append(element('span', 'census-row-label', data.labels[part]), track, element('span', 'census-dumbbell-value', `${percent(from)} → ${percent(to)}`));
            hover(row, data.labels[part], `${shown[0]}: ${number(earlier[part])} pessoas (${percent(from)}) · ${shown[1]}: ${number(later[part])} pessoas (${percent(to)}) · ${difference}`);
            list.append(row);
        });
        // A recessive axis under the dumbbells: the positions are shares.
        const axis = element('div', 'census-bar-row census-axis');
        axis.setAttribute('aria-hidden', 'true');
        const ticks = element('div', 'census-track census-track-dumbbell');
        const step = scale > 0.5 ? 0.2 : 0.1;
        for (let tick = 0; tick <= scale + 0.0001; tick += step) {
            const label = element('span', 'census-tick', `${Math.round(tick * 100)}%`);
            label.style.left = `${(tick / scale) * 100}%`;
            ticks.append(label);
        }
        axis.append(element('span', 'census-row-label', ''), ticks, element('span', 'census-dumbbell-value', ''));
        list.append(axis);
        chart.append(legend, list);
    }

    /**
     * Shows the numbers of a mark on hover and on keyboard focus.
     *
     * @param {HTMLElement} mark The mark (or its row, a bigger target).
     * @param {string} title What it is.
     * @param {string} text Its numbers.
     */
    function hover(mark, title, text) {
        mark.tabIndex = 0;
        mark.setAttribute('role', 'img');
        mark.classList.add('census-hoverable');
        mark.setAttribute('aria-label', `${title}: ${text}`);
        const show = () => {
            tooltip.replaceChildren(element('strong', '', text), element('span', '', title));
            tooltip.hidden = false;
            const box = mark.getBoundingClientRect();
            const width = tooltip.offsetWidth;
            const left = Math.min(Math.max(8, box.left + box.width / 2 - width / 2), document.documentElement.clientWidth - width - 8);
            tooltip.style.left = `${left + window.scrollX}px`;
            tooltip.style.top = `${box.top + window.scrollY - tooltip.offsetHeight - 8}px`;
        };
        const hide = () => {
            tooltip.hidden = true;
        };
        mark.addEventListener('mouseenter', show);
        mark.addEventListener('focus', show);
        mark.addEventListener('mouseleave', hide);
        mark.addEventListener('blur', hide);
        mark.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                hide();
            }
        });
    }
}

/**
 * Hides a table behind a button that shows it instead of the chart.
 *
 * @param {HTMLElement} wrapper The table's wrapper.
 * @param {HTMLElement} chart What the table replaces when shown.
 * @param {string} id Id for the wrapper.
 * @returns {HTMLElement} The button with the table after it.
 */
function tableToggle(wrapper, chart, id) {
    const container = element('div', 'census-table');
    wrapper.id = id;
    wrapper.hidden = true;
    const button = element('button', 'census-table-toggle', 'Ver como tabela');
    button.type = 'button';
    button.setAttribute('aria-controls', id);
    button.setAttribute('aria-expanded', 'false');
    button.addEventListener('click', () => {
        const showTable = wrapper.hidden;
        wrapper.hidden = !showTable;
        chart.hidden = showTable;
        button.setAttribute('aria-expanded', String(showTable));
        button.textContent = showTable ? 'Ver como gráfico' : 'Ver como tabela';
    });
    container.append(button, wrapper);
    return container;
}

/**
 * The change since the census before, in words.
 *
 * @param {number} value Now.
 * @param {number} previous Before.
 * @param {number} year Year of before.
 * @param {function(number): string} format Formatter.
 * @returns {string}
 */
function change(value, previous, year, format) {
    const difference = value - previous;
    if (Math.abs(difference) < 0.05) {
        return `Igual a ${year}`;
    }
    const share = ` (${difference > 0 ? '+' : '−'}${decimal(Math.abs(difference / previous) * 100)}%)`;
    return `${difference > 0 ? '+' : '−'}${format(Math.abs(difference))}${format === number ? share : ''} desde ${year}`;
}

/**
 * The top of the scale: the largest share rounded up to 10 points.
 *
 * @param {number} share Largest share (0 to 1).
 * @returns {number}
 */
function niceMax(share) {
    return Math.min(1, Math.ceil(share * 10 + 0.0001) / 10);
}

/**
 * A whole number as written in Portugal (1 234).
 *
 * @param {number} value Number.
 * @returns {string}
 */
function number(value) {
    return String(Math.round(value)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

/**
 * A number with one decimal place and a comma (2,5).
 *
 * @param {number} value Number.
 * @returns {string}
 */
function decimal(value) {
    return value.toFixed(1).replace('.', ',');
}

/**
 * A share as a percentage with one decimal place (52,8%).
 *
 * @param {number} share Share (0 to 1).
 * @returns {string}
 */
function percent(share) {
    return `${decimal(share * 100)}%`;
}

/**
 * An element with a class and, optionally, its text.
 *
 * @param {string} name Tag.
 * @param {string} className Classes.
 * @param {string} [text] Text.
 * @returns {HTMLElement}
 */
function element(name, className, text) {
    const node = document.createElement(name);
    if (className) {
        node.className = className;
    }
    if (text !== undefined) {
        node.textContent = text;
    }
    return node;
}
