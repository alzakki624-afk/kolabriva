const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const {chromium, firefox, webkit} = require('playwright-core');
const {loginApi} = require('./support/api-session.cjs');

const base = process.env.BASE_URL || 'http://localhost:8080';
const navigation = {waitUntil:'domcontentloaded',timeout:90000};
const routes = [
    ['/', '.pub-header'],
    ['/login', '.pub-auth-nav'],
    ['/help', '.pub-info-header'],
    ['/karya/80000000-0000-4000-8000-000000000000', '.shared-work-header'],
    ['/app', '.wk-shell', 'member'],
    ['/admin', '.ad-header', 'admin'],
];

async function checkIntro(browser) {
    const page = await browser.newPage({reducedMotion:'no-preference'});
    try {
        await page.addInitScript(() => {
            window.openingSeen = false;
            new MutationObserver(records => {
                if (records.some(record => record.attributeName === 'data-intro' && record.target.dataset.intro)) window.openingSeen = true;
            }).observe(document,{attributes:true,subtree:true,attributeFilter:['data-intro']});
        });
        await page.goto(base,navigation);
        assert.equal(await page.evaluate(() => window.openingSeen),true);
        await page.waitForFunction(() => !document.documentElement.hasAttribute('data-intro'));
        await page.goto(base + '/login',navigation);
        assert.equal(await page.evaluate(() => window.openingSeen),false);
    } finally {
        await page.close();
    }
    const reduced = await browser.newPage({reducedMotion:'reduce'});
    try {
        await reduced.goto(base,navigation);
        assert.equal(await reduced.locator('html').getAttribute('data-intro'),null);
        assert.equal(await reduced.evaluate(() => sessionStorage.getItem('kolabriva.intro.v1')),'seen');
    } finally {
        await reduced.close();
    }
}

// Isolate the fill on a real application screenshot. This catches a missing lip or a straight
// rectangular backdrop even when both would blend into the page's usual light background.
async function measureEdge(page, reader, selector) {
    const header = page.locator(selector).first();
    const box = await header.boundingBox();
    assert.ok(box && box.width > 140);
    assert.equal(await header.evaluate(el => {
        const style = getComputedStyle(el);
        return style.getPropertyValue('backdrop-filter') || style.getPropertyValue('-webkit-backdrop-filter') || 'none';
    }), 'none');
    const marker = await page.addStyleTag({content:
        selector + '::before {background:rgb(3,251,121)!important;backdrop-filter:none!important}' +
        selector + '::after {visibility:hidden!important}',
    });
    try {
        const clip = {x:Math.floor(box.x + box.width / 2) - 75,y:Math.floor(box.y + box.height) - 4,width:150,height:22};
        const shot = await page.screenshot({clip,scale:'css'});
        const depths = await reader.evaluate(async data => {
            const img = new Image();
            img.src = 'data:image/png;base64,' + data;
            await img.decode();
            const canvas = document.createElement('canvas');
            canvas.width = img.width;
            canvas.height = img.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img,0,0);
            const pixels = ctx.getImageData(0,0,img.width,img.height).data;
            return Array.from({length:img.width}, (_,x) => {
                let last = -1;
                for (let y = 0; y < img.height; y++) {
                    const offset = 4 * (y * img.width + x);
                    if (pixels[offset] < 35 && pixels[offset+1] > 225 && Math.abs(pixels[offset+2]-121) < 22) last = y;
                }
                return last;
            });
        },shot.toString('base64'));
        const center = Math.round((depths[74]+depths[75])/2);
        const shoulder = Math.round((depths[0]+depths[149])/2);
        assert.ok(shoulder >= 2 && shoulder <= 5, 'Batas luar ' + shoulder);
        assert.ok(center-shoulder >= 12 && center-shoulder <= 15, 'Kedalaman lengkung ' + (center-shoulder));
        for (let x=1; x<75; x++) {
            assert.ok(Math.abs(depths[x]-depths[149-x]) <= 2, 'Lengkung asimetris di ' + x);
            assert.ok(Math.abs(depths[x]-depths[x-1]) <= 2, 'Tepi terputus di ' + x);
        }
    } finally {
        await marker.evaluate(el => el.remove());
    }
}

async function run() {
    const accounts = JSON.parse(await fs.readFile(process.env.TEST_ADMIN_ACCOUNTS_FILE, 'utf8'));
    assert.ok(accounts.slice(0,3).every(a => /@studio-uji-[a-z0-9]+\.example\.test$/.test(a.email)));
    const accountsByRole = {member:await loginApi(base,accounts[0]), admin:await loginApi(base,accounts[2])};
    const engineName = process.env.NAV_ENGINE || 'chromium';
    const engine = {chromium,firefox,webkit}[engineName];
    assert.ok(engine);
    const executablePath = engine === chromium ? process.env.CHROME_PATH ||
        (process.platform === 'win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome') : undefined;
    const browser = await engine.launch({headless:true,executablePath});
    try {
        await checkIntro(browser);
        const reader = await browser.newPage();
        for (const [url,selector,role] of routes) {
            const page = await browser.newPage({
                reducedMotion:'reduce', storageState:role && await accountsByRole[role].session.storageState(),
            });
            await page.goto(base + url,navigation);
            await page.locator(selector).first().waitFor();
            if (role === 'member') await page.getByRole('link',{name:'Buka Studio AI'}).first().waitFor();
            await page.evaluate(async () => {
                const mask = new Image();
                mask.src = '/assets/shared/navigation-contour.svg';
                await mask.decode();
            });
            for (const width of [320,390,768,1440]) {
                await page.setViewportSize({width,height:width < 700 ? 844 : 900});
                await page.evaluate(async() => {await document.fonts.ready;await new Promise(requestAnimationFrame)});
                await measureEdge(page,reader,selector);
                if (process.env.NAV_PREVIEW_DIR && role === 'member' && [390,1440].includes(width)) {
                    await page.evaluate(() => {
                        const header = document.querySelector('.wk-shell').getBoundingClientRect();
                        const focus = document.querySelector('.wk-focus').getBoundingClientRect();
                        const top = innerWidth < 700 ? focus.top + scrollY - header.height + 6 : 90;
                        window.scrollTo({top,behavior:'instant'});
                    });
                    await page.screenshot({path:path.join(process.env.NAV_PREVIEW_DIR,'navigasi-' + (width === 390 ? 'mobile' : 'desktop') + '.png')});
                    if (width === 390) {
                        await page.evaluate(() => {
                            const appearance = window.KolabrivaAppearance;
                            appearance.paint({...appearance.read(),theme:'dark'});
                        });
                        await page.screenshot({path:path.join(process.env.NAV_PREVIEW_DIR,'navigasi-mobile-gelap.png')});
                        await page.evaluate(() => window.KolabrivaAppearance.paint(window.KolabrivaAppearance.read()));
                    }
                    await page.evaluate(() => window.scrollTo({top:0,behavior:'instant'}));
                }
            }
            await page.close();
            console.log('Kontur utuh dan simetris, ' + url + ' pada empat lebar.');
        }
    } finally {
        await browser.close();
        await Promise.all(Object.values(accountsByRole).map(account=>account.session.dispose()));
    }
}

run().catch(error => {console.error(error);process.exitCode=1});
