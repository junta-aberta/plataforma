// The submenus of the main menu (templates/http/layout.tpl, junta-aberta.js):
// the disclosure pattern with the keyboard, Escape, one open at a time, no
// opening on hover, axe-core with a submenu open, the links to the pages of
// the sections without JavaScript, the menu of the phone at 200% and 400% zoom
// and the seven top entries in one line at 1024 px.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const SECTIONS = ['A Freguesia', 'A Junta', 'Serviços'];
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

/**
 * A violation of axe in one line: the rule and the elements.
 */
function summary(violation) {
    return `${violation.id}: ${violation.nodes.map((node) => node.target.join(' ')).join(', ')}`;
}

/**
 * Presses Tab until an element matching the test has the focus.
 */
async function tabUntil(page, matches) {
    for (let step = 0; step < 60; step++) {
        if (await page.evaluate(`(${matches.toString()})(document.activeElement)`)) {
            return;
        }
        await page.keyboard.press('Tab');
    }
    throw new Error('The element never got the focus.');
}

/**
 * Presses Tab until the button of a section has the focus (only the keyboard).
 */
async function tabTo(page, label) {
    for (let step = 0; step < 60; step++) {
        const focused = await page.evaluate(() => {
            const element = document.activeElement;
            return element && element.tagName === 'BUTTON' && element.closest('#main-menu') ? element.textContent.trim() : null;
        });
        if (focused === label) {
            return;
        }
        await page.keyboard.press('Tab');
    }
    throw new Error(`The button «${label}» never got the focus.`);
}

test.describe('computador', () => {
    test.use({ viewport: { width: 1280, height: 900 } });

    test('cada secção é um botão disclosure, sem papéis de menu', async ({ page }) => {
        await page.goto('/');
        for (const label of SECTIONS) {
            const button = page.locator('#main-menu').getByRole('button', { name: label, exact: true });
            await expect(button).toHaveAttribute('aria-expanded', 'false');
            const list = page.locator('#' + await button.getAttribute('aria-controls'));
            await expect(list).toBeHidden();
            await expect(button.locator('.site-menu-arrow')).toHaveAttribute('aria-hidden', 'true');
        }
        await expect(page.locator('#main-menu [role="menu"], #main-menu [role="menuitem"], #main-menu [aria-haspopup]')).toHaveCount(0);
    });

    test('só com o teclado pelos três submenus', async ({ page }) => {
        await page.goto('/');
        for (const [index, label] of SECTIONS.entries()) {
            await tabTo(page, label);
            const button = page.locator('#main-menu').getByRole('button', { name: label, exact: true });
            const list = page.locator('#' + await button.getAttribute('aria-controls'));
            await page.keyboard.press(index === 1 ? ' ' : 'Enter');
            await expect(button).toHaveAttribute('aria-expanded', 'true');
            await expect(list).toBeVisible();

            // Tab goes through the open links, in order.
            const links = await list.locator('a').allTextContents();
            for (const text of links) {
                await page.keyboard.press('Tab');
                await expect(page.locator(':focus')).toHaveText(text);
            }
            if (index === 0) {
                // Out of the submenu: it closes (focusout).
                await page.keyboard.press('Tab');
                await expect(button).toHaveAttribute('aria-expanded', 'false');
                await expect(list).toBeHidden();
            } else {
                // Escape closes it and gives the focus back to the button.
                await page.keyboard.press('Escape');
                await expect(button).toHaveAttribute('aria-expanded', 'false');
                await expect(button).toBeFocused();
                await page.keyboard.press('Enter');
                await expect(button).toHaveAttribute('aria-expanded', 'true');
                await page.keyboard.press('Enter');
                await expect(button).toHaveAttribute('aria-expanded', 'false');
            }
        }
    });

    test('um aberto de cada vez, fecha com um clique fora e nunca abre por hover', async ({ page }) => {
        await page.goto('/');
        const menu = page.locator('#main-menu');
        const freguesia = menu.getByRole('button', { name: 'A Freguesia', exact: true });
        const services = menu.getByRole('button', { name: 'Serviços', exact: true });
        await freguesia.hover();
        await expect(freguesia).toHaveAttribute('aria-expanded', 'false');
        await freguesia.click();
        await services.click();
        await expect(freguesia).toHaveAttribute('aria-expanded', 'false');
        await expect(services).toHaveAttribute('aria-expanded', 'true');
        await page.locator('main').click({ position: { x: 5, y: 400 } });
        await expect(services).toHaveAttribute('aria-expanded', 'false');
    });

    for (const [url, label, entry] of [['/tempo', 'A Freguesia', 'Tempo e avisos'], ['/reunioes', 'A Junta', 'Reuniões e sessões'], ['/hortas', 'Serviços', 'Hortas comunitárias']]) {
        test(`a página atual está marcada: «${entry}»`, async ({ page }) => {
            await page.goto(url);
            const button = page.locator('#main-menu').getByRole('button', { name: label, exact: true });
            // The section of the page: underlined in white.
            await expect(button).toHaveClass(/is-current/);
            expect(await button.evaluate((element) => getComputedStyle(element).boxShadow)).toContain('inset');
            await button.click();
            const list = page.locator('#' + await button.getAttribute('aria-controls'));
            await expect(list.locator('a[aria-current="page"]')).toHaveCount(1);
            await expect(list.locator('a[aria-current="page"]')).toHaveText(entry);
        });
    }

    test('axe sem violações com o menu fechado', async ({ page }) => {
        await page.goto('/');
        const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
        expect(results.violations.map(summary)).toEqual([]);
    });

    for (const label of SECTIONS) {
        test(`axe sem violações com «${label}» aberto`, async ({ page }) => {
            await page.goto('/');
            await page.locator('#main-menu').getByRole('button', { name: label, exact: true }).click();
            // The open panel covers the bar «agora» under it (checked above,
            // with the menu closed): axe would count its links as too small.
            const results = await new AxeBuilder({ page }).withTags(TAGS).exclude('.now-bar').analyze();
            expect(results.violations.map(summary)).toEqual([]);
        });
    }

    test('as sete entradas cabem numa linha a 1024 px', async ({ page }) => {
        await page.setViewportSize({ width: 1024, height: 800 });
        await page.goto('/');
        const tops = await page.locator('.site-menu > li').evaluateAll((items) => items.map((item) => Math.round(item.getBoundingClientRect().top)));
        expect(tops.length).toBe(7);
        expect(new Set(tops).size).toBe(1);
    });
});

test.describe('telemóvel', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    test('só com o teclado pelo acordeão', async ({ page }) => {
        await page.goto('/reunioes');
        await tabUntil(page, (element) => element.classList.contains('menu-toggle'));
        await page.keyboard.press('Enter');
        const toggle = page.locator('.menu-toggle');
        await expect(toggle).toHaveAttribute('aria-expanded', 'true');

        for (const label of SECTIONS) {
            await tabTo(page, label);
            const button = page.locator('#main-menu').getByRole('button', { name: label, exact: true });
            const list = page.locator('#' + await button.getAttribute('aria-controls'));
            await page.keyboard.press(' ');
            await expect(button).toHaveAttribute('aria-expanded', 'true');
            for (const text of await list.locator('a').allTextContents()) {
                await page.keyboard.press('Tab');
                await expect(page.locator(':focus')).toHaveText(text);
            }
            await page.keyboard.press('Escape');
            await expect(button).toHaveAttribute('aria-expanded', 'false');
            await expect(button).toBeFocused();
        }
        await expect(page.locator('#submenu-junta a[aria-current="page"]')).toHaveText('Reuniões e sessões');

        // One group open at a time; Escape with none open closes the menu.
        await page.locator('#main-menu').getByRole('button', { name: 'A Freguesia', exact: true }).click();
        await page.locator('#main-menu').getByRole('button', { name: 'Serviços', exact: true }).click();
        await expect(page.locator('#main-menu button[aria-expanded="true"]')).toHaveCount(1);
        await page.keyboard.press('Escape');
        await page.keyboard.press('Escape');
        await expect(toggle).toHaveAttribute('aria-expanded', 'false');
        await expect(toggle).toBeFocused();
    });

    test('«Menu», «Pesquisar» e a conta na barra de topo, como no Ágora', async ({ page }) => {
        await page.goto('/');
        const bar = page.locator('.site-general-bar');
        await expect(bar.locator('.menu-toggle')).toBeVisible();
        await expect(bar.getByRole('link', { name: 'Pesquisar', exact: true })).toBeVisible();
        await expect(bar.getByRole('link', { name: 'Entrar', exact: true })).toBeVisible();
        await expect(bar.locator('a[href="/entrar"] svg')).toHaveAttribute('aria-hidden', 'true');
        // The menu is inside the header.
        await expect(page.locator('header.site-header nav#main-menu')).toHaveCount(1);
    });

    test('axe sem violações com o acordeão aberto', async ({ page }) => {
        await page.goto('/');
        await page.locator('.menu-toggle').click();
        await page.locator('#main-menu').getByRole('button', { name: 'A Junta', exact: true }).click();
        const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
        expect(results.violations.map(summary)).toEqual([]);
    });
});

test.describe('sem JavaScript', () => {
    test.use({ javaScriptEnabled: false, viewport: { width: 1280, height: 900 } });

    test('as secções são ligações para as páginas das secções, que listam tudo', async ({ page }) => {
        await page.goto('/');
        const expected = {
            'A Freguesia': '/paginas/a-freguesia',
            'A Junta': '/paginas/sobre-a-junta',
            'Serviços': '/servicos',
        };
        for (const [label, url] of Object.entries(expected)) {
            await page.goto('/');
            const link = page.locator('#main-menu a.site-menu-section', { hasText: label });
            await expect(link).toHaveAttribute('href', url);
            const entries = await page.locator(`#${await link.getAttribute('data-submenu')} a`).evaluateAll((links) => links.map((link) => link.getAttribute('href')));
            await page.goto(url);
            const listed = await page.locator('.section-links a').evaluateAll((links) => links.map((link) => link.getAttribute('href')));
            for (const href of entries.filter((href) => href !== url)) {
                expect(listed, `${label}: ${href}`).toContain(href);
            }
        }
    });
});

for (const [zoom, width] of [[200, 640], [400, 320]]) {
    test.describe(`zoom de ${zoom}%`, () => {
        test.use({ viewport: { width, height: 800 }, deviceScaleFactor: zoom / 100 });

        test('o menu passa ao do telemóvel, sem cortar nem sobrepor', async ({ page }) => {
            await page.goto('/');
            const toggle = page.locator('.menu-toggle');
            await expect(toggle).toBeVisible();
            await toggle.click();
            const button = page.locator('#main-menu').getByRole('button', { name: 'A Freguesia', exact: true });
            await button.click();
            await expect(page.locator('#submenu-freguesia')).toBeVisible();
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
            expect(overflow).toBeLessThanOrEqual(0);
            // Every link of the open submenu fits the width, one under the other.
            const boxes = await page.locator('#submenu-freguesia a').evaluateAll((links) => links.map((link) => link.getBoundingClientRect()).map((box) => ({ left: box.left, right: box.right, top: box.top, bottom: box.bottom })));
            for (const [index, box] of boxes.entries()) {
                expect(box.left).toBeGreaterThanOrEqual(0);
                expect(box.right).toBeLessThanOrEqual(width);
                if (index > 0) {
                    expect(box.top).toBeGreaterThanOrEqual(boxes[index - 1].bottom - 1);
                }
            }
        });
    });
}
