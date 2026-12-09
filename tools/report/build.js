const fs = require('fs');
const {
    Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, Table, TableRow, TableCell, WidthType, ShadingType,
    ImageRun, PageBreak, TableOfContents, Footer, PageNumber, LevelFormat, BorderStyle, TabStopType,
} = require('docx');

const FONT = 'Times New Roman';
const FULL = 9360; // content width in DXA (Letter, 1 inch margins)
const png = (f) => { const b = fs.readFileSync(f); return { data: b, w: b.readUInt32BE(16), h: b.readUInt32BE(20) }; };

/* ---------- building blocks ---------- */
const runs = (text, base = {}) => {
    // **bold** and `code` inside a string
    return text.split(/(\*\*[^*]+\*\*|`[^`]+`)/).filter(Boolean).map((part) => {
        if (part.startsWith('**')) return new TextRun({ text: part.slice(2, -2), bold: true, ...base });
        if (part.startsWith('`')) return new TextRun({ text: part.slice(1, -1), font: 'Consolas', size: 21, ...base });
        return new TextRun({ text: part, ...base });
    });
};
const P = (text, o = {}) => new Paragraph({ children: runs(text), alignment: o.center ? AlignmentType.CENTER : AlignmentType.JUSTIFIED, spacing: { after: 140, line: 300 }, ...o.p });
const H1 = (text) => new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun(text)], pageBreakBefore: true });
const H2 = (text) => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun(text)] });
const bullet = (text) => new Paragraph({ children: runs(text), numbering: { reference: 'dots', level: 0 }, spacing: { after: 80, line: 290 } });
const numbered = (text, ref = 'steps') => new Paragraph({ children: runs(text), numbering: { reference: ref, level: 0 }, spacing: { after: 80, line: 290 } });
// An item that is not complete yet: "#" and the action, highlighted so it is easy to find and remove later.
const todo = (text) => new Paragraph({
    children: [new TextRun({ text: '# ' + text, bold: true, highlight: 'yellow' })],
    spacing: { before: 60, after: 140, line: 290 },
});
let figureNo = 0, tableNo = 0;
const caption = (text) => new Paragraph({ children: [new TextRun({ text, italics: true, size: 21 })], alignment: AlignmentType.CENTER, spacing: { before: 80, after: 240 }, keepLines: true });
const figure = (file, title, width = 620) => {
    const i = png(file);
    figureNo++;
    return [
        new Paragraph({ alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 120 }, children: [new ImageRun({ type: 'png', data: i.data, transformation: { width, height: Math.round(width * i.h / i.w) }, altText: { title, description: title, name: title } })] }),
        caption(`Figure ${figureNo}: ${title}`),
    ];
};
const cell = (text, width, o = {}) => new TableCell({
    width: { size: width, type: WidthType.DXA },
    shading: o.head ? { type: ShadingType.CLEAR, color: 'auto', fill: 'D9E2F0' } : undefined,
    margins: { top: 50, bottom: 50, left: 90, right: 90 },
    children: [new Paragraph({ children: runs(String(text), { size: 20, bold: !!o.head }), spacing: { after: 0, line: 260 } })],
});
const table = (title, widths, head, rows) => {
    tableNo++;
    const total = widths.reduce((a, b) => a + b, 0);
    const scaled = widths.map((w) => Math.round(w * FULL / total));
    scaled[scaled.length - 1] += FULL - scaled.reduce((a, b) => a + b, 0);
    return [
        new Paragraph({ children: [new TextRun({ text: `Table ${tableNo}: ${title}`, italics: true, size: 21 })], keepNext: true, spacing: { before: 160, after: 80 } }),
        new Table({
            width: { size: FULL, type: WidthType.DXA },
            columnWidths: scaled,
            rows: [
                new TableRow({ tableHeader: true, children: head.map((h, i) => cell(h, scaled[i], { head: true })) }),
                ...rows.map((r) => new TableRow({ cantSplit: true, children: r.map((c, i) => cell(c, scaled[i])) })),
            ],
        }),
        new Paragraph({ spacing: { after: 120 }, children: [] }),
    ];
};

/* ---------- content ---------- */
const FR = [
    ['FR-01', 'Sign in with email and password, and sign out.', 'M', 'LoginTest'],
    ['FR-02', 'The System Administrator creates, edits, activates and deactivates user accounts.', 'M', 'AdministrationTest'],
    ['FR-03', 'The System Administrator assigns one of the five roles to each user.', 'M', 'AdministrationTest'],
    ['FR-04', 'Every page and action is restricted to the roles allowed to use it.', 'M', 'PermissionTest'],
    ['FR-05', 'The Administrator resets passwords; users change their own password.', 'S', 'AdministrationTest'],
    ['FR-06', 'The Administrator manages the list of departments.', 'S', 'AdministrationTest'],
    ['FR-07', 'The Maintenance Officer adds equipment with all its details.', 'M', 'EquipmentTest'],
    ['FR-08', 'A duplicate asset code or serial number is rejected.', 'M', 'EquipmentTest'],
    ['FR-09', 'The Maintenance Officer edits equipment details and status.', 'M', 'EquipmentTest'],
    ['FR-10', 'Each device shows its maintenance history.', 'M', 'EquipmentTest'],
    ['FR-11', 'The equipment list can be searched and filtered.', 'M', 'EquipmentTest'],
    ['FR-12', 'Equipment can be retired without deleting its history.', 'S', 'EquipmentTest'],
    ['FR-13', 'Department Staff submit a maintenance request for a registered device.', 'M', 'FaultReportTest'],
    ['FR-14', 'Each request has a unique number and records the reporter and time.', 'M', 'FaultReportTest'],
    ['FR-15', 'Photos can be attached to a request (JPG or PNG, size limit).', 'M', 'FaultReportTest'],
    ['FR-16', 'Department Staff view their requests and the status of each.', 'M', 'FaultReportTest'],
    ['FR-17', 'Requests move through six statuses with a time-stamped log.', 'M', 'WorkflowTest'],
    ['FR-18', 'The department confirms and closes a repaired request, or the officer closes it.', 'S', 'WorkflowTest'],
    ['FR-19', 'The officer sees each new request with importance, history and photos.', 'M', 'WorkflowTest'],
    ['FR-20', 'The officer sets the repair priority; the system suggests one.', 'M', 'WorkflowTest'],
    ['FR-21', 'The officer sees whether a similar device is available.', 'S', 'WorkflowTest'],
    ['FR-22', 'The officer assigns a technician, seeing specialization and open workload.', 'M', 'WorkflowTest'],
    ['FR-23', 'The officer reassigns a task or returns a request for more information.', 'S', 'WorkflowTest'],
    ['FR-24', 'A technician sees assigned tasks with fault details and device history.', 'M', 'WorkflowTest'],
    ['FR-25', 'The technician records diagnosis, work performed, start and finish time.', 'M', 'WorkflowTest'],
    ['FR-26', 'Spare parts used in a repair are deducted from stock automatically.', 'M', 'SparePartsTest'],
    ['FR-27', 'A task can be completed only after a test result is recorded.', 'S', 'WorkflowTest'],
    ['FR-28', 'The officer adds spare parts and adjusts stock; low stock is flagged.', 'M', 'SparePartsTest'],
    ['FR-29', 'Parts used cannot exceed the stock on hand.', 'M', 'SparePartsTest'],
    ['FR-30', 'Parts and labor cost are recorded for reporting only.', 'S', 'ReportTest'],
    ['FR-31', 'The officer creates a preventive maintenance schedule for a device.', 'M', 'PreventiveTest'],
    ['FR-32', 'The next due date is calculated after each completed preventive task.', 'M', 'PreventiveTest'],
    ['FR-33', 'Preventive work that is due soon or overdue is highlighted.', 'M', 'PreventiveTest'],
    ['FR-34', 'The officer is notified of each new request.', 'M', 'WorkflowTest'],
    ['FR-35', 'A technician is notified when a task is assigned.', 'M', 'WorkflowTest'],
    ['FR-36', 'Officer and technician are notified of preventive dates and low stock.', 'M', 'PreventiveTest, SparePartsTest'],
    ['FR-37', 'The reporter is notified when the request status changes.', 'S', 'WorkflowTest'],
    ['FR-38', 'Users view notifications and mark them as read.', 'M', 'PreventiveTest'],
    ['FR-39', 'Hospital Management sees a dashboard of status counts, faults and repair time.', 'M', 'ReportTest'],
    ['FR-40', 'Reports on faults, repair time, downtime, parts and cost, with filters.', 'M', 'ReportTest'],
    ['FR-41', 'Equipment with frequent faults is identified.', 'M', 'ReportTest'],
    ['FR-42', 'Reports can be exported as PDF or Excel (CSV).', 'S', 'ReportTest'],
].map((r) => [r[0], r[1], r[2], 'Met', r[3]]);

const NFR = [
    ['NFR-01', 'Security', 'Sign-in required; hashed passwords; 30-minute idle timeout', 'Met'],
    ['NFR-02', 'Security', 'Server-side authorization; protection against SQL injection, XSS and CSRF', 'Met. Every route is tested against all five roles'],
    ['NFR-03', 'Security', 'Photos checked for type and size, stored outside public paths', 'Met. JPG or PNG, 5 MB each, file content checked'],
    ['NFR-04', 'Auditability', 'Changes logged with user and time; log cannot be edited', 'Met. Read-only audit log page'],
    ['NFR-05', 'Performance', 'Pages under 3 s and searches under 2 s with 5,000 devices, 50,000 requests and 50 users', 'Met. Slowest page 1.6 s; searches 1.2 s or less'],
    ['NFR-06', 'Reliability', 'Daily database backup and documented restore', 'Partly met. Backup command and restore steps exist; daily scheduling pending'],
    ['NFR-07', 'Data integrity', 'Transactions, foreign keys, no hard delete of equipment with history', 'Met'],
    ['NFR-08', 'Usability', 'First fault report in under 3 minutes without training; clear messages', 'Partly met. Timed trial with new users pending'],
    ['NFR-09', 'Usability', 'Status and priority readable without colour', 'Met. Words on every status; marks also differ in shape'],
    ['NFR-10', 'Compatibility', 'Works in Chrome, Firefox and Edge, tablet to desktop', 'Partly met. Chrome and Edge passed; Firefox not yet checked'],
    ['NFR-11', 'Maintainability', 'Laravel MVC, Git with GitHub, migrations', 'Partly met. GitHub upload pending'],
    ['NFR-12', 'Portability', 'PHP 8 and MySQL 8 web server stack, no paid parts', 'Met on XAMPP with MariaDB 10.4 (see Chapter 11)'],
    ['NFR-13', 'Scalability', 'A new department needs data entry only', 'Met'],
    ['NFR-14', 'Data quality', 'Required fields, dates and quantities validated', 'Met'],
    ['NFR-15', 'Safety scope', 'The interface states that the system does not replace qualified inspection', 'Met. Shown at the foot of every page'],
    ['NFR-16', 'Language', 'English interface; Arabic layout optional', 'Met in English. Arabic layout not built (optional)'],
];

const children = [];
const add = (...xs) => xs.flat().forEach((x) => children.push(x));

/* Title page */
const centre = (text, size, o = {}) => new Paragraph({ alignment: AlignmentType.CENTER, spacing: { before: o.before || 0, after: o.after || 120 }, children: [new TextRun({ text, size, bold: !!o.bold, font: FONT })] });
add(
    centre('Libyan International University', 30, { bold: true, before: 600 }),
    centre('Faculty of Information Technology', 26),
    centre('Department of Software Engineering', 26, { after: 1200 }),
    centre('Final Report', 34, { bold: true }),
    centre('Medical Equipment Maintenance and Fault Management System (MEMS)', 40, { bold: true, after: 1400 }),
    centre('Student: Yousef Mohamed Yousef', 24),
    centre('Student ID: 4809', 24),
    centre('Academic Advisor: Bilal Aljabour', 24),
    centre('Graduation Project, Academic Year 2026–2027', 24),
    centre('December 2026', 24),
);

/* Contents */
add(
    new Paragraph({ pageBreakBefore: true, children: [new TextRun({ text: 'Table of Contents', bold: true, size: 32 })], spacing: { after: 200 } }),
    new TableOfContents('Table of Contents', { hyperlink: true, headingStyleRange: '1-2' }),
);

/* 1 Background */
add(
    H1('1. Background'),
    P('The World Health Organization describes the aim of health technology management as ensuring patient safety and the appropriate use of medical devices [1]. Maintenance is therefore more than repairing a device after it fails; it is part of caring for the equipment throughout its working life.'),
    P('There are two main kinds of maintenance. Preventive maintenance is carried out on a schedule, such as regular inspections and servicing. Corrective maintenance takes place after a fault is reported or discovered. Both depend on good equipment records, a service history for each device, maintenance schedules, a named person responsible for each task, and figures on how the equipment performs and what it costs. Recent research stresses that detailed records of the work done and the parts replaced help staff judge the risk of a device and decide when to upgrade or replace it [2].'),
    P('When this information is scattered across paper records and informal conversations, it becomes difficult to say which equipment is available today, which faults are still open, or which services are coming due. A single information system can hold equipment data, fault reports, technician assignments, spare-parts use, preventive schedules and reports together. This approach agrees with ISO 55000, which describes a framework that helps organizations manage their assets over their life cycles [3].'),
    P('This project therefore developed a web-based system for managing medical equipment maintenance and faults in healthcare institutions. Staff use one platform to register equipment with its location and status, report faults and set their priority, assign repairs to technicians, track spare parts and preventive maintenance, and review maintenance reports.'),
);

/* 2 Problem */
add(
    H1('2. Problem Statement'),
    P('Some healthcare institutions struggle to manage medical equipment maintenance in a consistent and traceable way. Fault reports, equipment information, technician assignments, spare-parts records and preventive maintenance dates are often kept separately. As a result, staff find it hard to see the state and urgency of a fault, who is responsible for the repair, whether a scheduled service has been missed, or what has already been done to a device.'),
    P('This fragmentation delays repairs and keeps equipment out of use for longer. Recurring faults are easily overlooked, and managers lack dependable information for planning technicians’ work and the spare parts they will need. The system developed in this project addresses the problem by keeping equipment and maintenance information in one place, following every fault from report to closure, and producing reports that support maintenance planning.'),
);

/* 3 Objectives */
add(
    H1('3. Objectives'),
    P('The aim of the project was to develop a central web-based system for managing medical equipment, faults and maintenance activities in healthcare institutions. Its objectives, and the parts of the finished system that meet them, are listed in Table 1.'),
    table('Project objectives and how they were met', [46, 54], ['Objective', 'How the system meets it'], [
        ['Create a central register of medical equipment with each device’s details, location, status and maintenance history.', 'Equipment pages with search and filters, and a full history of repairs and preventive work for each device.'],
        ['Allow authorized staff to report faults and follow each report until the repair is finished.', 'The Report a fault page and a request page that shows each step with its date and time.'],
        ['Set fault priority from the importance of the equipment and the effect of its downtime on services.', 'The review page suggests a priority from a fixed rule; the maintenance officer confirms or changes it.'],
        ['Assign maintenance tasks to technicians and track their progress.', 'Assignment showing each technician’s specialization and workload, and a repair page for the technician.'],
        ['Record spare parts in stock and used, schedule preventive maintenance, and show close or overdue dates.', 'Spare parts pages, parts recorded on each repair, preventive schedules and automatic alerts.'],
        ['Provide reports and statistics that reveal frequent faults and support maintenance review.', 'A start page for the officer, an overview for management, and five reports with PDF and CSV export.'],
    ]),
);

/* 4 Scope */
add(
    H1('4. Scope'),
    P('The project covered a web-based system with one central database, used by five kinds of users: system administrators, department staff, maintenance officers, technicians and hospital management. Every function listed as in scope was delivered:'),
    bullet('Registering equipment details, locations, statuses and service histories.'),
    bullet('Submitting fault reports with a description of the problem and, optionally, photographs.'),
    bullet('Setting fault priority from equipment importance and the effect of downtime.'),
    bullet('Assigning repair tasks to technicians and tracking their progress.'),
    bullet('Recording the spare-parts inventory and the parts used in repairs.'),
    bullet('Scheduling preventive maintenance and showing upcoming or overdue work.'),
    bullet('A dashboard and reports on equipment status, faults, repair activity, downtime and maintenance costs.'),
    P('The system records maintenance information and manages the workflow only. It does not replace technical inspection, calibration, repair or safety approval, which remain the responsibility of qualified personnel; this statement appears at the foot of every page. The usefulness of the reports depends on the completeness of the data that authorized users enter.'),
    P('**Out of scope:** financial transactions such as payments, invoicing and accounting (maintenance costs are recorded for reporting only), how spare parts are sourced, integration with hospital information systems, live equipment monitoring, fault prediction, QR-code access and a mobile application. These remain possible future extensions.'),
);

/* 5 Use case */
add(
    H1('5. Use Case Diagram'),
    P('Figure 1 shows the five actors and the sixteen use cases of the finished system. Eleven use cases come from the original analysis. Five were added during implementation because the requirements called for them but the first diagram did not show them: confirming and closing a request (FR-18), managing spare parts (FR-28), viewing the dashboard (FR-39), managing departments (FR-06) and viewing the audit log (NFR-04). Department Staff are also linked to notifications, since the reporter is informed of every status change (FR-37). All users can additionally sign in, sign out and change their own password.'),
    figure('use-case.png', 'Use case diagram of the finished system', 560),
);

/* 6 FR */
add(
    H1('6. Functional Requirements'),
    P('The requirements document defined 42 functional requirements: 32 marked Must and 10 marked Should. All of them were implemented, and each is verified by at least one automated test (Table 2).'),
    table('Functional requirements, status and verifying test', [9, 53, 6, 8, 24], ['ID', 'Requirement', 'Pri.', 'Status', 'Verified by'], FR),
    H2('6.1 Rules decided during development'),
    P('The requirements left three rules open. They were settled as follows and are kept in one settings file (`config/mems.php`) so they can be changed without altering the code:'),
    bullet('**Priority suggestion (FR-20):** importance (1 to 4) plus effect on services (1 to 4), plus 1 when no similar device is available. A total of 7 or more suggests Critical, 6 suggests High, 4 to 5 suggests Medium, and anything lower suggests Low. The maintenance officer always makes the final decision.'),
    bullet('**Notifications (FR-38):** shown inside the system only; no email is sent.'),
    bullet('**Frequent faults (FR-41):** a device with 3 or more faults in the last 6 months.'),
    todo('Ask your supervisor to confirm these three rules, then delete this line.'),
);

/* 7 NFR */
add(
    H1('7. Non-functional Requirements'),
    P('Sixteen non-functional requirements set the quality targets. Twelve are fully met and four are partly met, as shown in Table 3. The partly met items need actions outside the code, listed after the table.'),
    table('Non-functional requirements and results', [10, 14, 42, 34], ['ID', 'Category', 'Requirement', 'Result'], NFR),
    todo('NFR-06: schedule the daily backup in Windows Task Scheduler (scripts\\backup.bat, steps in the README), carry out one test restore, and record the result here.'),
    todo('NFR-08: time 3 to 5 first-time users reporting a fault without help, as part of the black-box test in section 12.3, and record whether each finished in under 3 minutes.'),
    todo('NFR-10: open the main pages in Mozilla Firefox and note any problems. Firefox was not installed on the development computer.'),
    todo('NFR-11: create a private GitHub repository and push the project to it.'),
);

/* 8 Class diagram */
add(
    H1('8. Class Diagram'),
    P('Figure 2 shows the class diagram as implemented. It follows the design from the analysis phase, with three classes and several attributes added during implementation; these are marked in blue. Users are stored as one class with a role attribute instead of five subclasses, which keeps the Laravel model simpler while the role still decides what each user can do. Reports are calculated from the stored data each time they are opened, so they are not a stored class.'),
    ...figure('class.png', 'Class diagram as implemented'),
    table('Changes to the class diagram during implementation', [48, 52], ['Change', 'Reason'], [
        ['New class RequestStatusLog', 'FR-17 requires a time-stamped log of every status change.'],
        ['New class PreventiveMaintenanceLog', 'Keeps every completed preventive task, not only the last date.'],
        ['New class AuditLog', 'NFR-04 requires a record of who changed what, and when.'],
        ['MaintenanceRequest: serviceImpact, downtimeStart, downtimeEnd', 'Needed for the priority rule and the downtime report.'],
        ['MaintenanceTask: targetCompletionDate, instructions, testResult; repairCost replaced by laborCost', 'Fields of the review form, FR-27 and FR-30. Parts cost is taken from PartUsage.'],
        ['Equipment: photoPath; PreventiveSchedule: isActive; PartUsage: usedAt; Notification: readAt', 'Equipment photo, ending a schedule while keeping its history, stock reports and read status.'],
    ]),
    table('Enumerations', [24, 76], ['Type', 'Values'], [
        ['Role', 'SystemAdministrator, DepartmentStaff, MaintenanceOfficer, Technician, HospitalManagement'],
        ['Priority, ImportanceLevel', 'Low, Medium, High, Critical'],
        ['RequestStatus', 'Submitted, UnderReview, Assigned, InProgress, Complete, Closed'],
        ['TaskStatus', 'Assigned, InProgress, Complete'],
        ['EquipmentStatus', 'Operational, UnderMaintenance, OutOfService, Retired'],
        ['ScheduleStatus', 'Scheduled, Upcoming, Overdue, Done'],
        ['NotificationType', 'NewRequest, TaskAssigned, StatusChange, PreventiveDue, LowStock'],
        ['ReportType', 'FaultsByEquipment, RepairTime, Downtime, PartsUsage, MaintenanceCost'],
    ]),
);

/* 9 Tools */
add(
    H1('9. Implementation Tools Used'),
    P('The system was built with the technologies chosen in Chapter 1 of the project: PHP and Laravel on the server, MySQL-compatible storage, and HTML, CSS, JavaScript and Bootstrap in the browser. Table 6 lists the tools and versions used in the finished project.'),
    table('Implementation tools', [20, 30, 12, 38], ['Area', 'Tool', 'Version', 'Purpose'], [
        ['Server', 'PHP', '8.2.12', 'Server-side language'],
        ['Server', 'Laravel', '12.75', 'MVC framework, authentication, validation, migrations'],
        ['Database', 'MariaDB (MySQL-compatible), from XAMPP Control Panel 3.3.0', '10.4.32', 'Central database, with a separate copy for tests'],
        ['Interface', 'HTML, CSS, JavaScript and Blade templates', '–', 'Pages and forms'],
        ['Interface', 'Bootstrap', '5.3', 'Base styles and the sliding menu on tablets'],
        ['Interface', 'IBM Plex Sans font and Tabler Icons', '5.3 / 3.x', 'Typeface and menu icons, stored in the project for offline use'],
        ['Build', 'Node.js, npm and Vite', '24 / 10 / 7', 'Compiles the CSS and JavaScript; not needed to run the system'],
        ['Packages', 'Composer', '2', 'PHP libraries'],
        ['Testing', 'PHPUnit, through php artisan test', '11.5', 'Automated tests'],
        ['Testing', 'Microsoft Edge, Google Chrome, Apache Bench', '–', 'Browser checks and load testing'],
        ['Code quality', 'Laravel Pint', '1.24', 'Consistent code style'],
        ['Editor', 'Visual Studio Code', '–', 'Writing and reviewing code'],
        ['Version control', 'Git', '–', 'Change history, one commit per development stage'],
    ]),
    todo('An AI coding assistant (Claude Code) was used to help write and test the code. Check your university’s rules on AI use and, if required, state this here in your own words.'),
);

/* 10 Challenges */
add(
    H1('10. Challenges Faced and How They Were Managed'),
    P('Most challenges appeared when several people used the system at the same time, or when it held large amounts of data. Each was found through testing and resolved in the code, as summarized in Table 7.'),
    table('Challenges and solutions', [45, 55], ['Challenge', 'How it was managed'], [
        ['Two fault reports submitted at the same moment could receive the same request number, or block each other in the database.', 'Request numbers are issued one at a time using a database lock (MySQL GET_LOCK).'],
        ['Two reports for the same device at the same moment could both change its status.', 'The device record is locked first, so the second report waits and sees the result of the first.'],
        ['Under heavy load on Apache, some requests lost their configuration settings and failed.', 'Laravel was configured not to use putenv, so each request keeps its own settings.'],
        ['A second officer working from an out-of-date page could overwrite the first officer’s decision.', 'The form sends the status it was opened with; if the request has changed since, the action is refused with a message.'],
        ['The officer’s start page was slow with 50,000 requests and 50 users (up to 3.5 seconds).', 'Historical figures are reused until new data arrives, and the late repairs list uses an index. The slowest response fell to 1.5 seconds.'],
        ['XAMPP on Windows has no task scheduler, so preventive maintenance alerts would never be created.', 'The daily check runs automatically on the first page opened each day.'],
        ['A server error when adding a spare part was not detected by the tests.', 'All tests now fail on any server error, not only on wrong results.'],
        ['Tests could have changed the real demonstration data.', 'Tests refuse to run on any database other than the separate test database.'],
        ['The first interface looked generic and template-like.', 'It was redesigned twice; sample pages were approved before the remaining pages were changed.'],
        ['Several rules were left open in the requirements.', 'Rules were chosen, kept in one settings file and recorded for the supervisor to confirm (section 6.1).'],
    ]),
);

/* 11 Deviations */
add(
    H1('11. Scope Deviations and Their Reasons'),
    P('No in-scope function was dropped. The deviations concern technology details, one design experiment and several additions, all listed in Table 8.'),
    table('Scope deviations', [18, 22, 26, 34], ['Item', 'Planned', 'Delivered', 'Reason'], [
        ['Database server', 'MySQL 8', 'MariaDB 10.4', 'MariaDB is the MySQL-compatible server bundled with XAMPP Control Panel 3.3.0. Only features that MySQL 8 also supports are used.'],
        ['Notifications', 'In-app or email, to be confirmed', 'In-app only', 'No mail server is available in the XAMPP environment.'],
        ['PDF export', 'Not specified', 'Print page saved with the browser’s Save as PDF', 'Avoids an extra server-side PDF library.'],
        ['Arabic interface', 'Optional (NFR-16)', 'Not built; Arabic text can be entered in any field', 'Required functions were completed first.'],
        ['Interface structure', 'One Laravel web application', 'One Laravel web application', 'A separate JavaScript front end was tried and then dropped, because a single project matches the proposal and is simpler to install and demonstrate.'],
        ['Additional functions', '–', 'Audit log page, equipment photo, request for more information, rejection of a request, reassignment, late repair alerts', 'Needed by the general scenario, NFR-04 and the interface sketches.'],
    ]),
);

/* 12 Testing */
add(
    H1('12. Testing Report'),
    P('Testing combined automated tests written by the developer, system tests in real browsers, a load test, and a black-box test by other people. The first three are complete; the black-box test has not yet been carried out.'),
    H2('12.1 Automated tests'),
    P('The automated suite contains 85 tests with 1,134 checks, all passing. It runs with `php artisan test` against a separate test database, so the demonstration data is never affected.'),
    table('Automated test suite', [24, 8, 68], ['Test file', 'Tests', 'What it verifies'], [
        ['WorkflowTest', '17', 'Request steps from review to closure, reassignment, rejection, requests for information, notifications'],
        ['ReportTest', '10', 'Dashboard figures and all five reports against totals worked out by hand; PDF and CSV export'],
        ['PreventiveTest', '9', 'Schedules, next due date, due soon and overdue alerts, notifications'],
        ['AdministrationTest', '8', 'Users, roles, passwords, departments and the audit log'],
        ['EquipmentTest', '8', 'Registration, duplicate rejection, search, history and retirement'],
        ['FaultReportTest', '7', 'Fault reports, photo checks, staff limited to their own department'],
        ['SparePartsTest', '7', 'Stock deduction, over-use refused, low stock alerts, stock adjustments'],
        ['DatabaseRulesTest', '6', 'Foreign keys, transactions, no hard deletion of equipment with history'],
        ['LoginTest', '6', 'Sign-in and sign-out, account lockout, deactivated accounts, session timeout'],
        ['PermissionTest', '4', 'Every route tried by all five roles: allowed roles succeed, others are refused'],
        ['BackupTest', '2', 'The backup produces the database file and copies of the photos'],
        ['GeneralScenarioTest', '1', 'The general scenario from the analysis phase, from start to finish'],
    ]),
    H2('12.2 System and compatibility tests'),
    bullet('The general scenario was carried out through the real pages with all five roles, including incorrect input on each main form. Every error was reported next to the field concerned, and no data was saved.'),
    bullet('Every page was opened by every role at desktop (1280 px), tablet (768 px) and phone (390 px) widths in Microsoft Edge and Google Chrome 158: 150 page views in each browser, with no errors and no horizontal scrolling.'),
    bullet('Keyboard-only use was checked for the menu, filters, forms and confirmation window.'),
    H2('12.3 Performance test'),
    P('The test database was filled with 5,000 devices and 50,000 requests, and each page was requested 200 times by 50 simultaneous users through Apache (Table 10). All results are well within the NFR-05 targets of 3 seconds per page and 2 seconds per search.'),
    table('Load test results', [40, 20, 20, 20], ['Page', 'One user', '50 users, median', '50 users, slowest'], [
        ['Officer start page', '0.2 s', '0.7 s', '1.5 s'],
        ['Management overview', '0.3 s', '0.7 s', '1.3 s'],
        ['Request list', '0.3 s', '0.9 s', '1.6 s'],
        ['Request search', '0.3 s', '0.6 s', '1.2 s'],
        ['Equipment list', '0.3 s', '0.7 s', '1.1 s'],
        ['Equipment search', '0.3 s', '0.7 s', '1.2 s'],
        ['Technician repairs list', '0.2 s', '0.6 s', '1.1 s'],
    ]),
    H2('12.4 Black-box test by other users'),
    P('The black-box test must be carried out by people who did not develop the system and who do not see the code. Table 11 contains the prepared test cases; the testers fill in the last three columns.'),
    todo('Ask 3 to 5 people outside the project to run the test cases below using the demonstration accounts in the README. Add the completed table, the testers’ names, the date, any defects found and how they were fixed.'),
    table('Black-box test cases', [7, 13, 24, 24, 14, 8, 10], ['ID', 'Role', 'Steps', 'Expected result', 'Actual result', 'Pass / Fail', 'Tester'], [
        ['BB-01', 'Any', 'Sign in with a wrong password', 'A message says the details are wrong; no access', '', '', ''],
        ['BB-02', 'Department Staff', 'Report a fault with a description and a photo', 'A request number is shown', '', '', ''],
        ['BB-03', 'Department Staff', 'Report a fault without choosing a device', 'The device field is marked with a message', '', '', ''],
        ['BB-04', 'Department Staff', 'Attach a file that is not JPG or PNG', 'The file is refused with a message', '', '', ''],
        ['BB-05', 'Maintenance Officer', 'Review the new request, set the priority and assign a technician', 'Status becomes Assigned; the technician is notified', '', '', ''],
        ['BB-06', 'Technician', 'Start the repair and add more parts than are in stock', 'The part is refused; stock is unchanged', '', '', ''],
        ['BB-07', 'Technician', 'Press Repair complete without a test result', 'Refused with a message; status stays In progress', '', '', ''],
        ['BB-08', 'Technician', 'Complete the repair with a test result', 'Status becomes Complete; the department is notified', '', '', ''],
        ['BB-09', 'Department Staff', 'Confirm and close the repaired request', 'Status becomes Closed; every step shows its date', '', '', ''],
        ['BB-10', 'Maintenance Officer', 'Create a preventive schedule with a past due date', 'It is shown as overdue, in red and with the word Overdue', '', '', ''],
        ['BB-11', 'Hospital Management', 'Run each report and export it as PDF and CSV', 'The figures match the requests; both files open', '', '', ''],
        ['BB-12', 'System Administrator', 'Deactivate a user, then sign in as that user', 'Sign-in is refused', '', '', ''],
        ['BB-13', 'Department Staff', 'Type the address of the Users page', 'Access is refused', '', '', ''],
        ['BB-14', 'First-time user', 'Report a fault without help while being timed', 'Finished in under 3 minutes (NFR-08)', '', '', ''],
    ]),
);

/* 13 Practices */
add(
    H1('13. Practices Used in Each Phase'),
    P('The project followed the Waterfall model selected in Chapter 1, in which each phase is completed before the next begins [4]. Table 12 lists the practices applied in each phase.'),
    table('Practices by phase', [24, 76], ['Phase', 'Practices'], [
        ['Requirements analysis', 'A general scenario based on a realistic case; a use case diagram with five actors; numbered requirements (FR-01 to FR-42 and NFR-01 to NFR-16) with Must and Should priorities; measurable targets for each non-functional requirement.'],
        ['Design', 'A class diagram with enumerations; a relational database with foreign keys and check constraints; twelve low-fidelity interface sketches; a table of which role may use each page.'],
        ['Implementation', 'Laravel MVC structure; business rules in service classes; access rules in policies; validation in form request classes; database migrations and demonstration data seeders; adjustable rules in one settings file; development in seven stages with one Git commit per stage; a consistent code style enforced by Laravel Pint.'],
        ['Testing', 'Automated tests for every functional requirement; a permission test covering every route and role; a separate test database; load testing against the NFR-05 targets; browser checks at three screen widths in two browsers.'],
        ['Deployment and documentation', 'A README covering installation, demonstration steps, backup and restore; demonstration accounts; a backup script; a table tracing each requirement to its tests.'],
    ]),
    todo('After the black-box test, add the practices used in it (such as test cases written in advance and testers independent of the developer) to the Testing row.'),
);

/* 14 Summary */
add(
    H1('14. Summary'),
    P('This project delivered a web-based Medical Equipment Maintenance and Fault Management System built with Laravel, PHP and a MySQL-compatible database. It brings equipment records, fault reports, priority setting, technician assignment, spare parts, preventive maintenance, notifications and reports together in one place, and it follows each fault from the first report to its closure.'),
    P('All 42 functional requirements were implemented and are covered by 85 automated tests. Twelve of the sixteen non-functional requirements are fully met, including security, auditability, data integrity and performance: with 5,000 devices, 50,000 requests and 50 simultaneous users, no page took longer than 1.6 seconds. The design documents were updated to match the finished system, and every deviation from the original plan has been recorded with its reason.'),
    P('The remaining work is evidence rather than development: the black-box test by independent users, including the timed usability trial, together with scheduling the daily backup, checking Firefox and uploading the project to GitHub. Possible future extensions include fault prediction, integration with hospital information systems, QR-code access, an Arabic interface and a mobile application for technicians.'),
);

/* References */
add(
    H1('References'),
    ...[
        '[1] World Health Organization, Inventory and maintenance management information systems for medical devices. Geneva: WHO, 2025. Available: https://www.who.int/publications/b/74278',
        '[2] Z. Lin, J. Kang, Y. Wei, and B. Zou, “Maintenance management strategies for medical equipment in healthcare institutions: a review,” BME Horizon, vol. 2, no. 3, p. 2024135, Nov. 2024. Available: https://doi.org/10.70401/bmeh.2024.135',
        '[3] International Organization for Standardization, ISO 55000:2024, Asset management – Vocabulary, overview and principles. Geneva: ISO, July 2024. Available: https://www.iso.org/standard/83053.html',
        '[4] A. Saravanos, “A brief history of the waterfall model: Past, present, and future,” in Proc. 18th Int. Conf. Computer Science and Information Technology (ICCSIT), Paris, France, Oct. 2025. arXiv:2510.03894. Available: https://arxiv.org/abs/2510.03894',
        '[5] Laravel, “Laravel Documentation.” Available: https://laravel.com/docs (accessed Dec. 2026).',
        '[6] Bootstrap, “Introduction,” Bootstrap v5.3 Documentation. Available: https://getbootstrap.com/docs/5.3/getting-started/introduction/ (accessed Dec. 2026).',
    ].map((r) => new Paragraph({ children: [new TextRun(r)], spacing: { after: 120, line: 280 }, indent: { left: 540, hanging: 540 } })),
);

/* Appendix */
add(H1('Appendix A: System Screens'), P('The following screens show the finished interface with the demonstration data.'));
for (const [f, t] of [
    ['01-login', 'Sign-in page'], ['02-today', 'Maintenance officer start page with the work waiting'], ['03-requests', 'Request list'],
    ['04-report-fault', 'Report a fault (Department Staff)'], ['05-review', 'Review a request, set the priority and assign a technician'],
    ['06-request', 'Request page with the date of each step'], ['07-repair', 'Repair page for the technician'], ['08-equipment', 'Equipment record with its history'],
    ['09-preventive', 'Preventive maintenance schedule'], ['10-parts', 'Spare parts inventory'], ['11-reports', 'Reports with filters and export'],
    ['12-users', 'User management (System Administrator)'], ['13-overview', 'Overview for hospital management'],
]) add(figure(`shots/${f}.png`, t));

/* ---------- document ---------- */
const doc = new Document({
    creator: 'MEMS project',
    title: 'MEMS Final Report',
    features: { updateFields: true },
    styles: {
        default: { document: { run: { font: FONT, size: 24 } } },
        paragraphStyles: [
            { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { font: FONT, size: 32, bold: true, color: '1F3864' }, paragraph: { spacing: { before: 120, after: 240 }, keepNext: true, outlineLevel: 0 } },
            { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { font: FONT, size: 26, bold: true, color: '1F3864' }, paragraph: { spacing: { before: 280, after: 120 }, keepNext: true, outlineLevel: 1 } },
        ],
    },
    numbering: {
        config: [
            { reference: 'dots', levels: [{ level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 300 } } } }] },
            { reference: 'steps', levels: [{ level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 300 } } } }] },
        ],
    },
    sections: [{
        properties: { page: { size: { width: 12240, height: 15840 }, margin: { top: 1440, bottom: 1440, left: 1440, right: 1440 } }, titlePage: true },
        footers: {
            default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 20 })] })] }),
            first: new Footer({ children: [new Paragraph({ children: [] })] }),
        },
        children,
    }],
});
Packer.toBuffer(doc).then((b) => { fs.writeFileSync('MEMS_Final_Report.docx', b); console.log('written', b.length, 'bytes;', figureNo, 'figures;', tableNo, 'tables'); });
