// Renders every page of the PDF with pdf.js in Edge and saves contact sheets of 6 pages.
const p = require('puppeteer-core'), fs = require('fs'), path = require('path');
const url = (f) => 'file:///' + path.resolve(f).replace(/\\/g, '/');
(async () => {
    fs.mkdirSync('pages', { recursive: true });
    const b = await p.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true, args: ['--edge-skip-compat-layer-relaunch', '--allow-file-access-from-files'] });
    const g = await b.newPage();
    await g.setViewport({ width: 1400, height: 1000 });
    const lib = url('node_modules/pdfjs-dist/build');
    fs.writeFileSync('view.html', `<html><body style="margin:0;background:#888"><div id="out" style="display:flex;flex-wrap:wrap;gap:8px;padding:8px"></div><script type="module">
import * as pdfjs from '${lib}/pdf.mjs';
pdfjs.GlobalWorkerOptions.workerSrc = '${lib}/pdf.worker.mjs';
const data = await (await fetch('MEMS_Final_Report.pdf')).arrayBuffer();
const doc = await pdfjs.getDocument({ data }).promise;
for (let i = 1; i <= doc.numPages; i++) {
  const pg = await doc.getPage(i), v = pg.getViewport({ scale: 0.55 }), c = document.createElement('canvas');
  c.width = v.width; c.height = v.height; document.getElementById('out').append(c);
  await pg.render({ canvasContext: c.getContext('2d'), viewport: v }).promise;
}
document.title = 'done ' + doc.numPages;
</script></body></html>`);
    await g.goto(url('view.html'));
    await g.waitForFunction(() => document.title.startsWith('done'), { timeout: 120000 });
    const cs = await g.$$('canvas');
    for (let i = 0; i < cs.length; i += 6) {
        const first = await cs[i].boundingBox(), last = await cs[Math.min(i + 5, cs.length - 1)].boundingBox();
        await g.screenshot({ path: `pages/sheet${i / 6 + 1}.png`, clip: { x: 0, y: first.y - 4, width: 1400, height: last.y + last.height - first.y + 8 } });
    }
    console.log(cs.length, 'pages');
    await b.close();
})();
