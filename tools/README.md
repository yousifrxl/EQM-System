# Tools (not needed to run MEMS)

Browser checks and the final report builder. They need Node.js and, once:

```bash
cd tools && npm install
```

| Folder | Script | What it does |
|---|---|---|
| checks | `crawl2.js` | Opens every page as all five roles at 1280, 768 and 390 px in Edge; reports errors, sideways scrolling, missing labels and low contrast. Reads only. |
| checks | `scenario.js`, `scenario2.js` | Plays the General Scenario through the real forms. **Writes data**: run only against the test server below. |
| checks | `behave.js` | Confirm window, double clicks, messages, keyboard. **Writes data**: test server only. |
| checks | `test-server-router.php` | Runs a copy of MEMS on port 8011 fixed to the `mems_test` database: `php -S 127.0.0.1:8011 -t C:/xampp/htdocs/EQM-System/public C:/xampp/htdocs/EQM-System/tools/checks/test-server-router.php` (full paths; a relative router path was ignored on Windows) |
| report | `screens.js` | Chrome check of every page, then the screenshots for the report |
| report | `diagrams.js`, `build.js`, `pages.js` | Use case and class diagrams, the Word report, and page previews of its PDF |

Scripts sign in with the demo accounts and read the password from `DEMO_PASSWORD` in `.env`.
Run them from their own folder (`cd tools/checks`), with `php artisan serve` running for the
read-only ones.
