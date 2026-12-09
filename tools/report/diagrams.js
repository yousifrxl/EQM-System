// Draws the updated use case and class diagrams as SVG and saves them as PNG.
const fs = require('fs');
const p = require('puppeteer-core');
const INK = '#1d2b3a', LINE = '#4a5a6b', FILL = '#f4f7fb', NEW = '#e3eefc', NEWLINE = '#1f5fbf';
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const text = (x, y, s, o = {}) => `<text x="${x}" y="${y}" font-size="${o.size || 14}" font-weight="${o.weight || 400}" text-anchor="${o.anchor || 'start'}" fill="${o.fill || INK}" ${o.italic ? 'font-style="italic"' : ''}>${esc(s)}</text>`;

/* ---------- Use case diagram ---------- */
function useCase() {
    const W = 1500, cases = [
        'Report maintenance request', 'Attach fault photos', 'Track request status', 'Confirm and close request',
        'Receive maintenance notifications', 'Manage equipment records', 'Assess priority and assign technician',
        'Schedule preventive maintenance', 'Manage spare parts', 'Update repair task status', 'Record repair and spare parts',
        'View dashboard', 'View maintenance reports', 'Manage users and roles', 'Manage departments', 'View audit log',
    ];
    const added = new Set(['Confirm and close request', 'Manage spare parts', 'View dashboard', 'Manage departments', 'View audit log']);
    const top = 120, step = 64, cx = 750, rx = 215, ry = 24;
    const cy = (i) => top + 40 + i * step;
    const H = cy(cases.length - 1) + 110;
    const actors = {
        staff: { x: 150, y: cy(2), name: 'Department Staff' },
        officer: { x: 150, y: cy(8), name: 'Maintenance Officer' },
        admin: { x: 150, y: cy(14), name: 'System Administrator' },
        tech: { x: 1350, y: cy(9), name: 'Technician' },
        mgmt: { x: 1350, y: cy(12.5), name: 'Hospital Management' },
    };
    const links = {
        staff: [0, 1, 2, 3, 4], officer: [3, 4, 5, 6, 7, 8, 11, 12], admin: [13, 14, 15], tech: [4, 9, 10], mgmt: [11, 12],
    };
    const actor = ({ x, y, name }) => `<g stroke="${INK}" stroke-width="2.2" fill="none"><circle cx="${x}" cy="${y - 46}" r="15"/><path d="M${x} ${y - 31}v40M${x - 26} ${y - 16}h52M${x} ${y + 9}l-22 32M${x} ${y + 9}l22 32"/></g>${text(x, y + 66, name, { anchor: 'middle', size: 17 })}`;
    let s = `<rect x="${cx - 300}" y="${top - 50}" width="600" height="${H - top}" rx="14" fill="#fbfcfe" stroke="${INK}" stroke-width="2"/>`;
    s += text(cx, top - 14, 'Medical Equipment Maintenance System', { anchor: 'middle', size: 19, weight: 600 });
    for (const [key, list] of Object.entries(links)) {
        const a = actors[key], fromX = a.x < cx ? a.x + 34 : a.x - 34;
        for (const i of list) s += `<line x1="${fromX}" y1="${a.y - 12}" x2="${a.x < cx ? cx - rx : cx + rx}" y2="${cy(i)}" stroke="${LINE}" stroke-width="1.2"/>`;
    }
    cases.forEach((c, i) => {
        const isNew = added.has(c);
        s += `<ellipse cx="${cx}" cy="${cy(i)}" rx="${rx}" ry="${ry}" fill="${isNew ? NEW : FILL}" stroke="${isNew ? NEWLINE : INK}" stroke-width="${isNew ? 2 : 1.4}"/>`;
        s += text(cx, cy(i) + 5, c, { anchor: 'middle', size: 15 });
    });
    for (const a of Object.values(actors)) s += actor(a);
    s += `<rect x="${cx - 290}" y="${H - 44}" width="22" height="14" rx="7" fill="${NEW}" stroke="${NEWLINE}" stroke-width="2"/>` + text(cx - 260, H - 32, 'Added during implementation', { size: 13 });
    return { svg: `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" font-family="Arial">${s}</svg>`, W, H };
}

/* ---------- Class diagram ---------- */
function classes() {
    const BW = 262, LH = 18, PAD = 8, X = (c) => 40 + c * (BW + 150);
    const C = {
        Department: { c: 0, attrs: ['id : int', 'name : string', 'location : string'] },
        User: { c: 1, attrs: ['id : int', 'fullName : string', 'email : string', 'passwordHash : string', 'role : Role', 'specialization : string', 'isActive : bool'], ops: ['login()', 'logout()', 'changePassword()'] },
        Notification: { c: 2, attrs: ['id : int', 'type : NotificationType', 'message : string', 'createdAt : datetime', 'readAt : datetime'], ops: ['markAsRead()'] },
        AuditLog: { c: 3, isNew: true, attrs: ['id : int', 'action : string', 'entityType : string', 'entityId : int', 'oldValues : json', 'newValues : json', 'occurredAt : datetime'] },
        Equipment: { c: 0, attrs: ['id : int', 'assetCode : string', 'name : string', 'model : string', 'serialNumber : string', 'manufacturer : string', 'location : string', 'importance : ImportanceLevel', 'status : EquipmentStatus', 'purchaseDate : date', 'warrantyExpiry : date', '+photoPath : string'], ops: ['updateStatus()', 'getHistory()'] },
        MaintenanceRequest: { c: 1, attrs: ['id : int', 'requestNo : string', 'description : string', 'reportedAt : datetime', '+serviceImpact : ImportanceLevel', 'priority : Priority', 'status : RequestStatus', '+downtimeStart : datetime', '+downtimeEnd : datetime', 'closedAt : datetime'], ops: ['setPriority()', 'changeStatus()', 'close()'] },
        Attachment: { c: 2, attrs: ['id : int', 'filePath : string', 'fileType : string', 'uploadedAt : datetime'] },
        RequestStatusLog: { c: 2, isNew: true, attrs: ['id : int', 'oldStatus : RequestStatus', 'newStatus : RequestStatus', 'changedAt : datetime', 'note : string'] },
        PreventiveSchedule: { c: 0, attrs: ['id : int', 'title : string', 'intervalDays : int', 'lastDoneDate : date', 'nextDueDate : date', 'status : ScheduleStatus', '+isActive : bool'], ops: ['isOverdue()', 'markDone()'] },
        MaintenanceTask: { c: 1, attrs: ['id : int', 'assignedAt : datetime', '+targetCompletionDate : date', '+instructions : string', 'startedAt : datetime', 'endedAt : datetime', 'diagnosis : string', 'workPerformed : string', '+testResult : string', '+laborCost : decimal', 'status : TaskStatus'], ops: ['start()', 'complete()'] },
        PartUsage: { c: 2, attrs: ['quantityUsed : int', 'costAtUse : decimal', '+usedAt : datetime'] },
        SparePart: { c: 3, attrs: ['id : int', 'partNumber : string', 'name : string', 'quantityInStock : int', 'reorderLevel : int', 'unitCost : decimal'], ops: ['deductStock()', 'isLowStock()'] },
        PreventiveMaintenanceLog: { c: 0, isNew: true, attrs: ['id : int', 'completedAt : datetime', 'workPerformed : string', 'testResult : string', 'nextDueDate : date'] },
    };
    for (const k in C) {
        const b = C[k];
        b.h = 30 + PAD + b.attrs.length * LH + PAD + (b.ops ? PAD + b.ops.length * LH + PAD : 0);
        b.x = X(b.c);
    }
    // Rows
    let y = 40;
    const row1 = ['Department', 'User', 'Notification', 'AuditLog'];
    row1.forEach((k) => { C[k].y = y; });
    y += Math.max(...row1.map((k) => C[k].h)) + 70;
    C.Equipment.y = y; C.MaintenanceRequest.y = y; C.Attachment.y = y; C.RequestStatusLog.y = y + C.Attachment.h + 40;
    y = Math.max(C.Equipment.y + C.Equipment.h, C.MaintenanceRequest.y + C.MaintenanceRequest.h, C.RequestStatusLog.y + C.RequestStatusLog.h) + 70;
    ['PreventiveSchedule', 'MaintenanceTask', 'PartUsage', 'SparePart'].forEach((k) => { C[k].y = y; });
    C.PartUsage.y = y + 60;
    C.PreventiveMaintenanceLog.y = C.PreventiveSchedule.y + C.PreventiveSchedule.h + 70;
    const H = Math.max(C.PreventiveMaintenanceLog.y + C.PreventiveMaintenanceLog.h, C.MaintenanceTask.y + C.MaintenanceTask.h) + 70;
    const W = X(3) + BW + 40;

    const box = (k) => {
        const b = C[k], stroke = b.isNew ? NEWLINE : INK, fill = b.isNew ? NEW : FILL;
        let s = `<rect x="${b.x}" y="${b.y}" width="${BW}" height="${b.h}" fill="${fill}" stroke="${stroke}" stroke-width="${b.isNew ? 2 : 1.4}"/>`;
        s += text(b.x + BW / 2, b.y + 21, k, { anchor: 'middle', size: 15, weight: 600 });
        let yy = b.y + 30;
        s += `<line x1="${b.x}" y1="${yy}" x2="${b.x + BW}" y2="${yy}" stroke="${stroke}"/>`;
        yy += PAD;
        for (const a of b.attrs) {
            const added = a.startsWith('+');
            s += text(b.x + 10, yy + 13, '- ' + a.replace(/^\+/, ''), { size: 13, fill: added ? NEWLINE : INK, weight: added ? 600 : 400 });
            yy += LH;
        }
        if (b.ops) {
            yy += PAD;
            s += `<line x1="${b.x}" y1="${yy}" x2="${b.x + BW}" y2="${yy}" stroke="${stroke}"/>`;
            yy += PAD;
            for (const o of b.ops) { s += text(b.x + 10, yy + 13, '+ ' + o, { size: 13 }); yy += LH; }
        }
        return s;
    };
    const R = (k) => C[k].x + BW, L = (k) => C[k].x, T = (k) => C[k].y, B = (k) => C[k].y + C[k].h, MX = (k) => C[k].x + BW / 2;
    const arrow = `<marker id="open" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="11" markerHeight="11" orient="auto-start-reverse"><path d="M1 1L11 6L1 11" fill="none" stroke="${LINE}" stroke-width="1.5"/></marker><marker id="diamond" viewBox="0 0 20 12" refX="19" refY="6" markerWidth="18" markerHeight="11" orient="auto-start-reverse"><path d="M1 6L10 1L19 6L10 11z" fill="${LINE}"/></marker>`;
    const link = (pts, { from, to, label, lx, ly, start }) => {
        let s = `<polyline points="${pts.map((q) => q.join(',')).join(' ')}" fill="none" stroke="${LINE}" stroke-width="1.4" marker-end="url(#open)" ${start ? 'marker-start="url(#diamond)"' : ''}/>`;
        const [a, b] = [pts[0], pts.at(-1)], [a2, b2] = [pts[1], pts.at(-2)];
        const off = (p1, p2) => (p1[0] === p2[0] ? [p1[0] + 8, p1[1] + (p2[1] > p1[1] ? 18 : -8)] : [p1[0] + (p2[0] > p1[0] ? 10 : -34), p1[1] - 7]);
        const f = off(a, a2), t = off(b, b2);
        s += text(f[0], f[1], from, { size: 13 }) + text(t[0], t[1], to, { size: 13 });
        if (label) { const flat = pts.length === 2 && a[1] === b[1]; s += flat ? text((a[0] + b[0]) / 2, a[1] + 19, label, { anchor: 'middle', size: 13, italic: true, fill: '#3b4a5a' }) : text(lx, ly, label, { size: 13, italic: true, fill: '#3b4a5a' }); }
        return s;
    };
    const gap12 = R('User') + 48, gap01 = R('Department') + 48;
    let s = `<defs>${arrow}</defs>`;
    s += link([[R('Department'), T('Department') + 40], [L('User'), T('Department') + 40]], { from: '1', to: '0..*', label: 'employs', lx: R('Department') + 22, ly: T('Department') + 32 });
    s += link([[MX('Department'), B('Department')], [MX('Department'), T('Equipment')]], { from: '1', to: '0..*', label: 'holds', lx: MX('Department') + 10, ly: (B('Department') + T('Equipment')) / 2 + 4 });
    s += link([[R('User'), T('User') + 40], [L('Notification'), T('User') + 40]], { from: '1', to: '0..*', label: 'receives', lx: R('User') + 16, ly: T('User') + 32 });
    s += link([[MX('User') + 60, T('User')], [MX('User') + 60, 18], [MX('AuditLog'), 18], [MX('AuditLog'), T('AuditLog')]], { from: '1', to: '0..*', label: 'performs (audited actions)', lx: MX('Notification') - 90, ly: 13 });
    s += link([[MX('User'), B('User')], [MX('User'), T('MaintenanceRequest')]], { from: '1', to: '0..*', label: 'reports', lx: MX('User') + 10, ly: (B('User') + T('MaintenanceRequest')) / 2 + 4 });
    s += link([[R('Equipment'), T('Equipment') + 50], [L('MaintenanceRequest'), T('Equipment') + 50]], { from: '1', to: '0..*', label: 'subject of', lx: R('Equipment') + 14, ly: T('Equipment') + 42 });
    s += link([[R('MaintenanceRequest'), T('Attachment') + 40], [L('Attachment'), T('Attachment') + 40]], { from: '1', to: '0..*', label: 'has', lx: R('MaintenanceRequest') + 30, ly: T('Attachment') + 32, start: true });
    s += link([[R('MaintenanceRequest'), T('RequestStatusLog') + 40], [L('RequestStatusLog'), T('RequestStatusLog') + 40]], { from: '1', to: '1..*', label: 'logs', lx: R('MaintenanceRequest') + 30, ly: T('RequestStatusLog') + 32, start: true });
    s += link([[MX('MaintenanceRequest'), B('MaintenanceRequest')], [MX('MaintenanceRequest'), T('MaintenanceTask')]], { from: '1', to: '0..*', label: 'resolved by', lx: MX('MaintenanceRequest') + 10, ly: (B('MaintenanceRequest') + T('MaintenanceTask')) / 2 + 4 });
    s += link([[R('User'), B('User') - 30], [gap12, B('User') - 30], [gap12, T('MaintenanceTask') + 40], [R('MaintenanceTask'), T('MaintenanceTask') + 40]], { from: '1', to: '0..*', label: 'performs', lx: gap12 + 6, ly: T('MaintenanceTask') - 14 });
    s += link([[L('User'), B('User') - 30], [gap01, B('User') - 30], [gap01, T('PreventiveSchedule') + 40], [R('PreventiveSchedule'), T('PreventiveSchedule') + 40]], { from: '1', to: '0..*', label: 'carries out', lx: gap01 - 82, ly: T('PreventiveSchedule') - 14 });
    s += link([[MX('Equipment'), B('Equipment')], [MX('Equipment'), T('PreventiveSchedule')]], { from: '1', to: '0..*', label: 'has', lx: MX('Equipment') + 10, ly: (B('Equipment') + T('PreventiveSchedule')) / 2 + 4 });
    s += link([[MX('PreventiveSchedule'), B('PreventiveSchedule')], [MX('PreventiveSchedule'), T('PreventiveMaintenanceLog')]], { from: '1', to: '0..*', label: 'records', lx: MX('PreventiveSchedule') + 10, ly: (B('PreventiveSchedule') + T('PreventiveMaintenanceLog')) / 2 + 4, start: true });
    s += link([[R('MaintenanceTask'), T('PartUsage') + 40], [L('PartUsage'), T('PartUsage') + 40]], { from: '1', to: '0..*', label: 'consumes', lx: R('MaintenanceTask') + 20, ly: T('PartUsage') + 32 });
    s += link([[L('SparePart'), T('PartUsage') + 40], [R('PartUsage'), T('PartUsage') + 40]], { from: '1', to: '0..*', label: 'used in', lx: R('PartUsage') + 22, ly: T('PartUsage') + 32 });
    for (const k in C) s += box(k);
    s += `<rect x="${X(2)}" y="${H - 52}" width="22" height="14" fill="${NEW}" stroke="${NEWLINE}" stroke-width="2"/>` + text(X(2) + 30, H - 40, 'Class added during implementation', { size: 13 });
    s += text(X(2), H - 18, 'Blue bold attribute = added during implementation', { size: 13, fill: NEWLINE, weight: 600 });
    return { svg: `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" font-family="Arial">${s}</svg>`, W, H };
}

(async () => {
    const b = await p.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true, args: ['--edge-skip-compat-layer-relaunch'] });
    for (const [name, d] of [['use-case', useCase()], ['class', classes()]]) {
        const g = await b.newPage();
        await g.setViewport({ width: d.W, height: d.H, deviceScaleFactor: 2 });
        await g.setContent(`<html><body style="margin:0;background:#fff">${d.svg}</body></html>`);
        await g.screenshot({ path: `${name}.png`, clip: { x: 0, y: 0, width: d.W, height: d.H } });
        fs.writeFileSync(`${name}.json`, JSON.stringify({ W: d.W, H: d.H }));
        console.log(name, d.W, d.H);
    }
    await b.close();
})();
