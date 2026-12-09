const fs = require('fs');
const src = fs.readFileSync('./blade.js', 'utf8').replace('127.0.0.1:8000', '127.0.0.1:8011');
fs.writeFileSync('./blade1.js', src);
const { start, as } = require('./blade1');

(async () => {
    const b = await start();
    const count = (db) => Number(require('child_process').execFileSync('C:/xampp/mysql/bin/mysql.exe', ['-uroot', '-N', '-e', `select count(*) from ${db}.sessions`]).toString());
    const before = [count('mems_db'), count('mems_test')];
    await as(b, 'f.ali');
    const after = [count('mems_db'), count('mems_test')];
    if (after[0] !== before[0] || after[1] <= before[1]) throw new Error('Not on the test database');
    console.log('on mems_test');
    const text = (g, s) => g.$eval(s, (e) => e.textContent.trim().replace(/\s+/g, ' ')).catch(() => null);
    const press = (g, label) => Promise.all([g.waitForNavigation({ waitUntil: 'networkidle0' }), g.evaluate((l) => {
        const x = [...document.querySelectorAll('main button, main a')].filter((e) => e.textContent.trim() === l && !e.classList.contains('d-none')).at(-1);
        if (!x) throw new Error('No button ' + l);
        x.click();
        setTimeout(() => document.querySelector('dialog[open] [value=yes]')?.click(), 250);
    }, label)]);
    const pick = async (g, s, part) => g.select(s, await g.$$eval(s + ' option', (o, p) => o.find((x) => x.text.includes(p)).value, part));
    const say = async (g, what) => console.log(what.padEnd(34), '|', await text(g, '.toast-note') ?? await text(g, 'main > .message'), '|', await g.$$eval('.problem', (p) => p.map((e) => e.textContent.trim()).filter(Boolean).join(' / ')));
    const noNative = (g) => g.$$eval('form', (f) => f.forEach((x) => { x.noValidate = true; }));

    // Staff reports a fault
    const f = await as(b, 'f.ali');
    await f.open('requests/create');
    await noNative(f); await press(f, 'Send request'); await say(f, 'empty report');
    await pick(f, '#equipment_id', 'EQ-0012');
    console.log('already reported notice:', await f.$eval('#already-reported', (e) => !e.hidden && e.textContent));
    await pick(f, '#equipment_id', 'EQ-0013');
    console.log('hidden for free device:', await f.$eval('#already-reported', (e) => getComputedStyle(e).display));
    await f.type('#description', '<b>No image</b> on the screen');
    await f.click('#device_unusable');
    await (await f.$('#photos')).uploadFile('m/admin-users.png', 'blade.js');
    await f.waitForSelector('.photos figure');
    console.log('photo check:', await text(f, '[data-photo-error]'), '| previews', (await f.$$('.photos figure')).length);
    await press(f, 'Send request'); await say(f, 'report sent');
    const no = await text(f, 'h1 + p');
    console.log(no, await text(f, '.heading .status'), '| photo shown', await f.$eval('.photos img', (i) => i.naturalWidth > 0), '| tags escaped', await f.$eval('dl', (d, x) => document.querySelectorAll('.lead-text b').length, 0));

    // Officer asks, staff answers, officer assigns
    const o = await as(b, 'officer');
    await o.open('requests');
    await Promise.all([o.waitForNavigation({ waitUntil: 'networkidle0' }), o.click('table.linked tbody tr:first-child td:nth-child(2)')]);
    console.log('row click opens', await text(o, 'h1'));
    await press(o, 'Start review');
    await noNative(o); await press(o, 'Assign'); await say(o, 'empty assignment');
    await o.type('#note', 'Any error code?'); await press(o, 'Request information'); await say(o, 'information asked');
    await f.open('requests/' + no); await f.type('#answer', 'E7'); await press(f, 'Send answer'); await say(f, 'answered');
    await o.open('requests/' + no); await press(o, 'Start review');
    await o.select('#service_impact', 'Critical');
    console.log('suggested:', await text(o, '#suggested-priority'), '| filled in', await o.$eval('#priority', (e) => e.value));
    await pick(o, '#technician_id', 'A. Salem');
    await o.type('#instructions', 'Check the cable'); await press(o, 'Assign'); await say(o, 'assigned');

    // Technician repairs
    const t = await as(b, 'a.salem');
    await t.open('notifications'); await t.shot('s-notifications');
    await Promise.all([t.waitForNavigation({ waitUntil: 'networkidle0' }), t.click('table.linked tbody tr:first-child td:last-child')]);
    console.log('notification opens', await text(t, 'h1'));
    await press(t, 'Start repair'); await say(t, 'started');
    await t.type('#diagnosis', 'Broken cable');
    await pick(t, '#spare_part_id', 'HC-2'); await t.$eval('#quantity', (e) => { e.value = 99; });
    await press(t, 'Add part'); await say(t, '99 parts'); await t.shot('s-error');
    console.log('diagnosis kept:', await t.$eval('#diagnosis', (e) => e.value));
    await t.$eval('#quantity', (e) => { e.value = 1; }); await press(t, 'Add part'); await say(t, '1 part');
    await press(t, 'Repair complete'); await say(t, 'complete without test');
    await t.type('#work_performed', 'Replaced it'); await t.type('#test_result', 'Image is clear');
    await press(t, 'Repair complete'); await say(t, 'complete');
    await t.open('schedules'); await Promise.all([t.waitForNavigation({ waitUntil: 'networkidle0' }), t.click('table.linked tbody a')]);
    await t.type('#work_performed', 'Checked'); await t.type('#test_result', 'Passed'); await press(t, 'Mark as done'); await say(t, 'preventive done');

    // Staff closes
    await f.open('requests/' + no); await press(f, 'Confirm and close request'); await say(f, 'closed'); await f.shot('s-closed');

    // Officer: device, schedule, part
    await o.open('equipment/create'); await noNative(o); await press(o, 'Save'); await say(o, 'empty device');
    await o.type('#asset_code', 'EQ-9001'); await o.type('#name', 'Test Pump'); await pick(o, '#department_id', 'ICU'); await o.select('#importance', 'Low');
    await (await o.$('#photo')).uploadFile('m/admin-users.png'); await press(o, 'Save'); await say(o, 'device saved');
    console.log('device photo', await o.$eval('.device-photo', (i) => i.naturalWidth > 0));
    await o.open('schedules/create'); await pick(o, '#equipment_id', 'EQ-9001'); await o.type('#title', 'Yearly check');
    await o.$eval('#next_due_date', (e) => { e.value = '2027-01-10'; }); await pick(o, '#assigned_technician_id', 'M. Omar'); await press(o, 'Save'); await say(o, 'schedule saved');
    await o.open('schedules'); await Promise.all([o.waitForNavigation({ waitUntil: 'networkidle0' }), o.evaluate(() => [...document.querySelectorAll('td')].find((x) => x.textContent.includes('Yearly check')).click())]); await press(o, 'End schedule'); await say(o, 'schedule ended');
    await o.open('parts/create'); await o.type('#part_number', 'ZZ-77'); await o.type('#name', 'Test part'); await press(o, 'Save'); await say(o, 'part saved');
    await o.open('parts?q=ZZ-77'); await Promise.all([o.waitForNavigation({ waitUntil: 'networkidle0' }), o.click('table.linked tbody a')]);
    await o.type('#change', '-5'); await o.type('#reason', 'Count'); await press(o, 'Change stock'); await say(o, 'below zero');
    await o.$eval('#change', (e) => { e.value = 5; }); await press(o, 'Change stock'); await say(o, 'stock changed');

    // Admin
    const a = await as(b, 'admin');
    await a.open('users/create'); await a.type('#full_name', 'New Person'); await a.type('#email', 'new@mems.test'); await a.select('#role', 'Technician');
    await a.type('#password', 'first-pass-1'); await a.type('#password_confirmation', 'first-pass-1'); await press(a, 'Create account'); await say(a, 'user created');
    await a.open('users?q=New+Person'); await Promise.all([a.waitForNavigation({ waitUntil: 'networkidle0' }), a.click('table.linked tbody a')]);
    await press(a, 'Deactivate'); await say(a, 'deactivated');
    await a.open('departments'); await a.type('#name', 'Archive'); await press(a, 'Add department'); await say(a, 'department added');
    await press(a, 'Delete'); await say(a, 'department deleted');

    // Management
    const m = await as(b, 'management');
    for (const type of ['RepairTime', 'Downtime', 'PartsUsage', 'MaintenanceCost']) {
        const r = await m.open('reports?type=' + type + '&from=2026-06-08&to=2026-12-08&department=&equipment=');
        if (r.status() !== 200) console.log(type, r.status());
    }
    await m.evaluateOnNewDocument(() => { window.print = () => { window.printed = true; }; });
    await m.open('reports/print?type=Downtime&from=2026-06-08&to=2026-12-08'); console.log('print window opened', await m.evaluate(() => window.printed)); await m.shot('s-print');
    for (const g of [f, o, t, a, m]) if (g.errs.length) console.log('ERRORS', g.errs);
    await b.close();
})().catch((e) => { console.error('STOPPED', e.message); process.exit(1); });
