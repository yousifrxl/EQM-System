// Screenshots of the design samples in docs/ui-polish/samples at desktop and phone width.
const p = require('puppeteer-core'), fs = require('fs'), path = require('path');
const dir = path.resolve(__dirname, '../../docs/ui-polish/samples');
(async () => {
    const b = await p.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true, args: ['--edge-skip-compat-layer-relaunch', '--allow-file-access-from-files'] });
    fs.mkdirSync(path.join(dir, 'shots'), { recursive: true });
    for (const f of fs.readdirSync(dir).filter((x) => x.endsWith('.html'))) {
        for (const [w, h, tag] of [[1280, 860, 'desktop'], [390, 844, 'phone']]) {
            const g = await b.newPage();
            await g.setViewport({ width: w, height: h, deviceScaleFactor: tag === 'phone' ? 2 : 1.25 });
            await g.goto('file:///' + path.join(dir, f).replace(/\\/g, '/'), { waitUntil: 'networkidle0' });
            await g.evaluate(() => document.fonts.ready);
            const info = await g.evaluate(() => ({ sw: document.documentElement.scrollWidth, cw: document.documentElement.clientWidth, fonts: [...document.fonts].filter((x) => x.status === 'loaded').length }));
            await g.screenshot({ path: path.join(dir, 'shots', `${f.replace('.html', '')}-${tag}.png`), fullPage: true });
            console.log(f, tag, info.sw > info.cw ? 'SIDEWAYS SCROLL' : 'fits', info.fonts, 'fonts loaded');
            await g.close();
        }
    }
    await b.close();
})();
