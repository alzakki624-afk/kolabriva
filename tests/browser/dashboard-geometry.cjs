const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');

const {sizes, checkStickyHeader} = require('./workspace-shell.cjs');
const dashboardSections = ['greeting', 'ai', 'agenda', 'focus', 'discover', 'projects', 'activity'];

async function dashboardGeometry(page, size) {
    await page.setViewportSize({width: size.width, height: size.height});
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.evaluate(() => document.fonts.ready);
    return page.evaluate(async names => {
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        return names.map(name => {
            const matches = [...document.querySelectorAll('[data-dashboard-section]')]
                .filter(el => el.dataset.dashboardSection === name && el.getClientRects().length);
            if (matches.length !== 1) throw Error('Jumlah bagian dasbor terlihat untuk ' + name + ' = ' + matches.length);
            const box = matches[0].getBoundingClientRect();
            return {name, top: box.top + scrollY, bottom: box.bottom + scrollY, left: box.left, width: box.width};
        });
    }, dashboardSections);
}

function verifyDashboardGrid(boxes, size, stage) {
    const description = stage + ' ' + size.name + ' ' + size.width + 'px';
    for (const box of boxes) {
        assert.ok(box.width > 0 && box.bottom > box.top, description + ': ' + box.name + ' harus terlihat');
    }
    const [greeting, ai, agenda, focus, discover, projects, activity] = boxes;
    const below = (a, b) => assert.ok(b.top >= a.bottom - 2, description + ': ' + b.name + ' di bawah ' + a.name);
    const rightOf = (a, b) => assert.ok(b.left >= a.left + a.width - 2, description + ': ' + b.name + ' di kanan ' + a.name);
    const aligned = (a, b, property) => assert.ok(Math.abs(a[property] - b[property]) <= 2,
        description + ': ' + a.name + ' dan ' + b.name + ' sejajar pada ' + property);
    below(greeting, ai);
    if (size.name === 'mobile') {
        for (let i = 2; i < boxes.length; i++) {
            below(boxes[i - 1], boxes[i]);
            aligned(ai, boxes[i], 'left');
            aligned(ai, boxes[i], 'width');
        }
        return;
    }
    rightOf(ai, focus);
    aligned(ai, focus, 'top');
    below(focus, agenda);
    if (size.name === 'tablet') {
        below(ai, agenda);
        aligned(ai, agenda, 'left');
        assert.ok(agenda.width >= ai.width + focus.width - 2, description + ': agenda melintasi dua kolom');
        below(agenda, discover);
        rightOf(discover, activity);
        aligned(discover, activity, 'top');
        below(activity, projects);
        below(discover, projects);
        aligned(agenda, projects, 'width');
    } else {
        aligned(focus, agenda, 'left');
        rightOf(ai, agenda);
        rightOf(agenda, activity);
        aligned(agenda, activity, 'top');
        assert.ok(focus.width >= agenda.width + activity.width - 2, description + ': fokus melintasi dua kolom');
        assert.ok(ai.bottom >= Math.min(agenda.bottom, activity.bottom) - 2, description + ': AI membentang dua baris');
        below(ai, discover);
        rightOf(discover, projects);
        aligned(discover, projects, 'top');
        aligned(focus, projects, 'width');
    }
}

async function recordDashboardLoading(page) {
    const snapshots = [];
    for (const size of sizes) {
        const before = await dashboardGeometry(page, size);
        const projectRows = await page.locator('[data-dashboard-section=projects] .wk-recent-item').count();
        verifyDashboardGrid(before, size, 'Kerangka');
        const directory = process.env.LOADING_PREVIEW_DIR || process.env.PREVIEW_DIR;
        if (directory) {
            await fs.mkdir(directory, {recursive: true});
            await page.screenshot({path: path.join(directory, 'dashboard-loading-' + size.name + '.png'), animations: 'disabled'});
        }
        const sticky = await checkStickyHeader(page, size);
        snapshots.push({size, before, projectRows, sticky});
    }
    return snapshots;
}

async function verifyDashboardLoaded(page, snapshots) {
    for (const {size, before, projectRows, sticky} of snapshots) {
        const after = await dashboardGeometry(page, size);
        verifyDashboardGrid(after, size, 'Konten');
        const shifts = after.map((box, i) => ({section: box.name, yBefore: Math.round(before[i].top),
            yAfter: Math.round(box.top), deltaY: Math.round(box.top - before[i].top)}));
        const loadedRows = await page.locator('[data-dashboard-section=projects] .wk-recent-item').count();
        console.log('Posisi dasbor ' + size.width + 'px, proyek ' + projectRows + '/' + loadedRows, JSON.stringify(shifts));
        assert.equal(loadedRows, projectRows, size.width + 'px: jumlah baris proyek harus sama sebelum dan sesudah data dimuat');
        for (const [i, shift] of shifts.entries()) {
            assert.ok(Math.abs(shift.deltaY) <= 24 && Math.abs(after[i].left - before[i].left) <= 2 &&
                Math.abs(after[i].width - before[i].width) <= 2,
                size.width + 'px: perubahan posisi atau lebar ' + shift.section + ' terlalu besar, y ' + shift.yBefore + ' → ' + shift.yAfter);
        }
        const loadedSticky = await checkStickyHeader(page, size, sticky.scroll);
        assert.ok(Math.abs(loadedSticky.top - sticky.top) <= 1,
            'Jangkar header saat digulir tetap sama selama dan setelah loading pada ' + size.width);
        console.log('Header saat loading/konten', size.width, 'scroll=' + sticky.scroll,
            'y=' + sticky.top + '/' + loadedSticky.top);
    }
    await page.evaluate(() => window.scrollTo(0, 0));
}

module.exports = {recordDashboardLoading, verifyDashboardLoaded};
