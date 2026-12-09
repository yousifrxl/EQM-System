// 1) Opens every page as every role in Google Chrome at three widths (NFR-10).
// 2) Takes the screenshots for the report. Reads pages only; nothing is saved.
const fs = require('fs');
const p = require('puppeteer-core');
const B = 'http://127.0.0.1:8000/';
const pw = fs.readFileSync('C:/xampp/htdocs/EQM-System/.env', 'utf8').match(/^DEMO_PASSWORD=(.*)$/m)[1].trim().replace(/^"|"$/g, '');
const browsers = { chrome: 'C:/Program Files/Google/Chrome/Application/chrome.exe', edge: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe' };

async function as(br, who, w, h, scale = 1) {
    const c = await br.createBrowserContext(), g = await c.newPage();
    await g.setViewport({ width: w, height: h, deviceScaleFactor: scale });
    g.errs = [];
    g.on('pageerror', (e) => g.errs.push(g.url() + ' JS ' + e.message));
    g.on('console', (m) => m.type() === 'error' && g.errs.push(g.url() + ' ' + m.text()));
    await g.goto(B + 'login', { waitUntil: 'networkidle0' });
    await g.type('#email', who + '@mems.test'); await g.type('#password', pw);
    await Promise.all([g.waitForNavigation({ waitUntil: 'networkidle0' }), g.click('button.main')]);
    g.open = (u) => g.goto(B + u, { waitUntil: 'networkidle0' });
    return g;
}

(async () => {
    // 1) Chrome check (skip with SHOTS_ONLY=1)
    if (!process.env.SHOTS_ONLY) {
    const chrome = await p.launch({ executablePath: browsers.chrome, headless: true });
    console.log('Chrome', await chrome.version());
    const found = new Set(); let n = 0;
    for (const w of [1280, 768, 390]) for (const who of ['admin', 'officer', 'management', 'f.ali', 'a.salem']) {
        const g = await as(chrome, who, w, 900);
        const todo = [g.url().replace(B, '')], seen = new Set();
        while (todo.length) {
            const u = todo.shift(), key = u.replace(/\d+/g, '#').replace(/\?.*/, '');
            if (seen.has(key)) continue; seen.add(key);
            const r = await g.open(u); n++;
            if (r.status() >= 400) found.add(`status ${r.status()} ${who} ${u}`);
            const i = await g.evaluate(() => ({ sw: document.documentElement.scrollWidth, cw: document.documentElement.clientWidth, links: [...document.querySelectorAll('a[href]')].map((a) => a.href) }));
            if (i.sw > i.cw) found.add(`sideways scroll ${who} ${w} ${key}`);
            for (const l of i.links) if (l.startsWith(B) && !/csv|print|photo/.test(l)) todo.push(l.replace(B, '').replace(/#.*/, ''));
        }
        g.errs.forEach((e) => found.add(e));
    }
    console.log(n, 'page views in Chrome;', [...found].join(' | ') || 'no problems');
    await chrome.close();
    }

    // 2) Screenshots
    const OUT = process.env.OUT || 'shots';
    fs.mkdirSync(OUT, { recursive: true });
    const edge = await p.launch({ executablePath: browsers.edge, headless: true, args: ['--edge-skip-compat-layer-relaunch'] });
    const shot = async (g, name, full) => g.screenshot({ path: `${OUT}/${name}.png`, fullPage: !!full });
    const l = await (await edge.createBrowserContext()).newPage();
    await l.setViewport({ width: 1280, height: 720, deviceScaleFactor: 1.5 });
    await l.goto(B + 'login', { waitUntil: 'networkidle0' }); await shot(l, '01-login');
    const o = await as(edge, 'officer', 1280, 820, 1.5);
    for (const [name, u] of [['02-today', 'dashboard'], ['03-requests', 'requests'], ['05-review', 'requests/REQ-2026-0024/review'], ['06-request', 'requests/REQ-2026-0021'], ['08-equipment', 'equipment/1'], ['09-preventive', 'schedules'], ['10-parts', 'parts'], ['11-reports', 'reports']]) { await o.open(u); await shot(o, name); }
    const f = await as(edge, 'f.ali', 1280, 720, 1.5);
    await f.open('requests/create'); await shot(f, '04-report-fault');
    const t = await as(edge, 'a.salem', 1280, 900, 1.5);
    await t.open('tasks/23'); await shot(t, '07-repair');
    const a = await as(edge, 'admin', 1280, 720, 1.5);
    await a.open('users'); await shot(a, '12-users');
    const m = await as(edge, 'management', 1280, 820, 1.5);
    await m.open('dashboard'); await shot(m, '13-overview');
    await edge.close();
    console.log(fs.readdirSync(OUT).join(' '));
})().catch((e) => { console.error('STOPPED', e.message); process.exit(1); });
