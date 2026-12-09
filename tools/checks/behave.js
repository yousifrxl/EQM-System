const { execFileSync } = require('child_process');
const { start, as } = require('./blade1'); // port 8001, test database
const sql = (q) => execFileSync('C:/xampp/mysql/bin/mysql.exe', ['-uroot', '-N', 'mems_test', '-e', q]).toString().trim();
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

(async () => {
    const b = await start();
    const before = Number(sql('select count(*) from sessions'));
    const o = await as(b, 'officer');
    if (Number(sql('select count(*) from sessions')) <= before) throw new Error('Not on the test database');

    // Confirm window
    await o.open('equipment/3');
    const retire = async () => { await o.evaluate(() => [...document.querySelectorAll('.right button')].find((x) => x.textContent.trim() === 'Retire').focus()); await o.keyboard.press('Enter'); await wait(300); };
    await retire();
    console.log('dialog:', await o.$eval('dialog', (d) => [d.open, d.querySelector('p').textContent, d.querySelector('[value=yes]').textContent].join(' | ')));
    console.log('focus inside:', await o.evaluate(() => document.activeElement.closest('dialog') !== null && document.activeElement.textContent));
    await o.screenshot({ path: 'm/b-confirm.png' });
    await o.keyboard.press('Escape'); await wait(200);
    console.log('after Escape:', await o.$eval('dialog', (d) => d.open), sql('select status from equipment where id=3'), '| focus back on', await o.evaluate(() => document.activeElement.textContent.trim()));
    await retire(); await o.keyboard.press('Enter'); await wait(400); // Cancel has the focus
    console.log('after Cancel:', sql('select status from equipment where id=3'));
    await retire(); await o.keyboard.press('Tab');
    await Promise.all([o.waitForNavigation({ waitUntil: 'networkidle0' }), o.keyboard.press('Enter')]);
    console.log('after Retire:', sql('select status from equipment where id=3'), '|', await o.$eval('.toast-note', (e) => e.textContent.trim()));
    await o.screenshot({ path: 'm/b-toast.png' });
    await wait(6800);
    console.log('message gone:', (await o.$('.toast-note')) === null);

    // Double click sends once
    const f = await as(b, 'f.ali');
    await f.open('requests/create');
    await f.select('#equipment_id', await f.$$eval('#equipment_id option', (x) => x.find((y) => y.text.includes('EQ-0013')).value));
    await f.type('#description', 'Double click test');
    await Promise.all([f.waitForNavigation({ waitUntil: 'networkidle0' }), f.evaluate(() => { const x = document.querySelector('main button.main'); x.click(); x.click(); x.click(); window.name = x.className; })]);
    console.log('requests sent by three clicks:', sql("select count(*) from maintenance_requests where description='Double click test'"), '| button was', await f.evaluate(() => window.name));
    // Back to the form: it can be used again
    await f.goBack({ waitUntil: 'networkidle0' });
    console.log('after Back, usable:', await f.evaluate(() => !document.querySelector('form[data-sent]') && !document.querySelector('.busy')));

    // Errors stay
    await f.open('requests/create');
    await f.evaluate(() => { document.querySelector('main form').noValidate = true; });
    await Promise.all([f.waitForNavigation({ waitUntil: 'networkidle0' }), f.click('main button.main')]);
    await wait(6800);
    console.log('error still there:', (await f.$('.message.error')) !== null);
    await f.screenshot({ path: 'm/b-error.png' });

    // Search and clear
    await o.open('dashboard'); await o.type('.search input', 'REQ-2026-0023');
    await Promise.all([o.waitForNavigation({ waitUntil: 'networkidle0' }), o.keyboard.press('Enter')]);
    console.log('search:', (await o.$$('tbody tr')).length, 'row | clear link', (await o.$('.clear')) !== null);

    // Keyboard order and visible focus
    await o.open('requests');
    const path = [];
    for (let i = 0; i < 16; i++) {
        await o.keyboard.press('Tab');
        path.push(await o.evaluate(() => { const e = document.activeElement, s = getComputedStyle(e); return (e.ariaLabel || e.labels?.[0]?.textContent || e.textContent).trim().replace(/\s+/g, ' ').slice(0, 22) + ((s.outlineStyle !== 'none' && s.outlineWidth !== '0px') || s.boxShadow !== 'none' ? '' : ' (NO FOCUS MARK)'); }));
    }
    console.log('tab order:', path.join(' > '));

    // Tablet menu by keyboard
    const t = await as(b, 'officer', 820, 1000);
    await t.focus('.menu-button'); await t.keyboard.press('Enter'); await wait(500);
    console.log('menu open:', await t.$eval('#menu', (m) => m.classList.contains('show')));
    await t.keyboard.press('Escape'); await wait(500);
    console.log('menu closed:', await t.$eval('#menu', (m) => !m.classList.contains('show')), '| focus on', await t.evaluate(() => document.activeElement.ariaLabel));
    for (const g of [o, f, t]) if (g.errs.length) console.log('ERRORS', g.errs);
    await b.close();
})().catch((e) => { console.error('STOPPED', e.message); process.exit(1); });
