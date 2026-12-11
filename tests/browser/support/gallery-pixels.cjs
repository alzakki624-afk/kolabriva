const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');

async function checkPixels({page, modal, tile, item, base, admin, replacement}) {
    const canvas = modal.locator('.ad-photo-stage canvas');
    const ratio = modal.getByRole('combobox',{name:'Rasio pangkas tengah'});
    const rotate = modal.getByRole('button',{name:'Putar 90° ke kanan'});
    const save = modal.getByRole('button',{name:'Simpan foto'});
    const open = () => tile.getByRole('button',{name:'Pangkas dan putar'}).click();
    const dimensions = () => canvas.evaluate(node=>[node.width,node.height]);
    const pixelHash = () => canvas.evaluate(async node=>{
        const bytes=node.getContext('2d').getImageData(0,0,node.width,node.height).data;
        const hash=await crypto.subtle.digest('SHA-256',bytes);
        return Array.from(new Uint8Array(hash),n=>n.toString(16).padStart(2,'0')).join('');
    });
    const endpoint = '/api/admin/media/'+item.public_id+'/image';
    const fileUrl = new URL(item.image_url,base).href;
    let failLoad = true;
    await page.route(fileUrl, async route => {
        if (route.request().resourceType()==='fetch' && failLoad) {
            failLoad=false;
            await route.fulfill({status:503,body:'Unavailable'});
        } else await route.continue();
    });
    await open();
    await modal.getByText(/Foto belum dapat dimuat/).waitFor();
    assert.ok(await save.isDisabled());
    await modal.getByRole('button',{name:'Muat ulang gambar'}).click();
    await canvas.waitFor();
    assert.deepEqual(await dimensions(),[item.width,item.height]);
    assert.notEqual(item.width,item.height,'Gunakan foto persegi panjang agar rotasi dapat dibedakan.');
    await rotate.click();
    assert.deepEqual(await dimensions(),[item.height,item.width]);
    await ratio.selectOption('square');
    assert.deepEqual(await dimensions(),[Math.min(item.height,item.width),Math.min(item.height,item.width)]);
    await modal.getByRole('button',{name:'Batal'}).click();
    assert.equal((await (await admin.call('GET',endpoint.replace(/\/image$/,''))).json()).image_url,item.image_url);
    await open(); await canvas.waitFor();
    assert.ok(await save.isDisabled());
    await ratio.selectOption('square');
    await page.route('**/assets/admin-photo-axe.js',route=>route.fulfill({
        path:require.resolve('axe-core/axe.min.js'),contentType:'application/javascript',
    }));
    await page.addScriptTag({url:'/assets/admin-photo-axe.js'});
    for (const [view,width,height] of [['compact',320,568],['mobile',390,844],['desktop',1440,900]]) {
        await page.setViewportSize({width,height});
        const box = await save.boundingBox();
        assert.ok(box && box.y+box.height<=height && box.x>=0 && box.x+box.width<=width);
        assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),width);
        if (process.env.ADMIN_PREVIEW_DIR && view==='mobile') {
            await page.mouse.move(1,1);
            await page.screenshot({path:path.join(process.env.ADMIN_PREVIEW_DIR,'editor-foto-mobile.png'),animations:'disabled'});
        }
        if (view!=='compact') {
            await page.evaluate(theme=>{
                const style=window.KolabrivaAppearance;
                style.paint(style.normalized({theme,reducedMotion:true}));
            },view==='desktop'?'dark':'light');
            const violations=await page.evaluate(async()=>(await axe.run(document.querySelector('#shared-dialog'),{
                runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa','best-practice']},
            })).violations.map(v=>({id:v.id,targets:v.nodes.map(n=>n.target)})));
            assert.deepEqual(violations,[]);
        }
    }
    await rotate.click();
    await ratio.selectOption('landscape');
    const height = Math.round(item.height*9/16);
    assert.deepEqual(await dimensions(),[item.height,height]);
    // Independently map selected rotated/cropped pixels back into the input file.
    const original = await tile.locator('img').elementHandle();
    const largestDelta = await canvas.evaluate((out,img)=>{
        const natural = document.createElement('canvas');
        natural.width=img.naturalWidth; natural.height=img.naturalHeight;
        const src=natural.getContext('2d'); src.drawImage(img,0,0);
        const dest=out.getContext('2d');
        const start=Math.floor((natural.width-out.height)/2);
        let largest=0;
        for(const fraction of [.1,.3,.5,.7,.9]) {
            const x=Math.floor(out.width*fraction), y=Math.floor(out.height*(1-fraction));
            const a=dest.getImageData(x,y,1,1).data;
            const b=src.getImageData(y+start,natural.height-1-x,1,1).data;
            for(let n=0;n<3;n++) largest=Math.max(largest,Math.abs(a[n]-b[n]));
        }
        return largest;
    },original);
    assert.ok(largestDelta<=1,'Piksel pratinjau mengikuti rotasi dan pangkas tengah.');

    const csrf=(await admin.session.storageState()).cookies.find(c=>c.name==='XSRF-TOKEN');
    const replaced=await admin.session.post(endpoint,{headers:{'X-XSRF-TOKEN':decodeURIComponent(csrf.value)},multipart:{
        expected_version:new URL(item.image_url,base).searchParams.get('v'),
        image:{name:'foto-baru.webp',mimeType:'image/webp',buffer:await fs.readFile(replacement)},
    }});
    assert.equal(replaced.status(),200);
    const current=await replaced.json();
    const stale = page.waitForResponse(r=>new URL(r.url()).pathname===endpoint && r.request().method()==='POST');
    const retained=await pixelHash();
    await save.click();
    assert.equal((await stale).status(),409);
    const latest=modal.getByRole('button',{name:'Buka versi terbaru dan mulai ulang'});
    await latest.waitFor();
    assert.equal(await pixelHash(),retained,'Suntingan tetap ada setelah konflik versi.');
    const newUrl = new URL(current.image_url,base).href;
    await page.route(newUrl,route=>route.fulfill({status:503,body:'Unavailable'}),{times:1});
    await latest.click();
    await modal.getByText(/Foto belum dapat dimuat/).waitFor();
    assert.equal(await pixelHash(),retained,'Gagal memuat versi baru tetap mempertahankan piksel sebelumnya.');
    await latest.click();
    await page.waitForFunction(()=>document.querySelector('.ad-photo-controls select')?.value==='original');
    assert.deepEqual(await dimensions(),[current.width,current.height]);
    assert.ok(await save.isDisabled());
    await rotate.click();
    await ratio.selectOption('landscape');
    await save.click(); await modal.waitFor({state:'hidden'});
    const stored=await (await admin.call('GET',endpoint.replace(/\/image$/,''))).json();
    assert.deepEqual([stored.width,stored.height],[current.height,Math.round(current.height*9/16)]);
    assert.notEqual(stored.image_url,current.image_url);
}
module.exports = {checkPixels};
