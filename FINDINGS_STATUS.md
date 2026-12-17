# Audit findings — what was done and how it was checked

"Tested" = covered by the automated tests (SQLite stand-in, not MySQL) and/or the real-browser test. Nothing here was run on a real MySQL server.

## Findings sheet
| ID | Status | What was done | Check |
|---|---|---|---|
| SEC-01 Any staff role can do admin work | Fixed | The server checks every change against the person's role (pages, records, settings, accounts; no granting more than own rights; Admin accounts owner-only). | API tests (teacher refused: admin creation, settings, fees; accountant refused attendance), 39 unit tests, browser test (teacher's settings change refused and reverted) |
| SEC-02 Password hashes sent to every login | Fixed | Passwords live in a separate protected table (salted bcrypt mixed with a server secret). They are never in school data or any answer; the browser drops its copy after saving. | API tests (no password text in any answer or export), browser test |
| DATA-01 Last write wins | Fixed | Browsers send only what changed plus the version they started from; the server merges inside a locked transaction. Other devices refresh by version check every 40 s. | API test (two simultaneous saves both kept), 300 random changes replayed on the server |
| SEC-03 Default console password, root DB user | Fixed | No built-in password; the console password is generated at install and stored as a hash; the app refuses to start with root, an empty DB password, or backups inside the web root. | API test (old default refused); installer/health check NOT run on MySQL |
| SEC-04 Guessable parent/student logins | Fixed | Phone-number and date-of-birth logins removed. Random PINs are issued by the school (Users & Roles). | API + browser tests |
| DEP-01 Real backups shipped | Fixed | The three real school backups are not in the package. | Folder is empty. **Keep your own copy if those schools are live.** |
| PERF-01 Whole document per request | **NOT fixed** | Data is still one JSON document per school. Needs a separate project (real tables). | — |
| PERF-02 Schema checks on every call | Fixed | Tables are created only by the installer; each request checks one version number. | API tests |
| SEC-05 Lockout per IP | Fixed | Limit per account (8 wrong tries / 15 min) plus a high per-IP limit. One account locked does not lock others. | API test |
| SEC-06 30-day snapshot sessions | Fixed | Role and status are re-read on every request; sessions last 7 days (setting). | API test (deactivated/demoted staff lose access at once) |
| BIZ-01 Double-approve of payments | Fixed in code | The claim is a single conditional update inside a locked transaction; transaction id is unique. | Not exercised by a test with two real simultaneous requests |
| SEC-07 Error details leaked | Fixed | Errors show a reference number; details go to the server log. | Code review only |
| SEC-08 No security headers / unsafe pages | Fixed | Headers on pages and API, HTTPS redirect, Content-Security-Policy in all pages (no inline scripts), unescaped values escaped, stricter photo check. | Real-browser test runs with the policy active and no violations |
| DATA-02 Orphaned rows on school delete | Fixed | Sessions, logins, activity, resets, data are deleted together. Payment and promo records are kept on purpose as accounting history. | API test |
| BIZ-02 Client-only location lock, duplicate rolls | Fixed | Server checks the location (100 m accuracy slack) and refuses duplicate roll numbers. | API tests (duplicate roll); location rule covered by unit tests |

## Missing-features sheet
1 Server permissions — done. 2 Safe passwords — done. 3 Simultaneous saves — done. 4 Receipt numbers — done (the server issues them; a payment is blocked when offline). 5 Real backups — daily job and database dump added (needs the cron entry; copy off-server yourself). 6 Owner export/restore — done (a safety copy is written first). **7 E-mail — NOT done.** 8 Server activity log — done. 9 Headers/HTTPS — done. 10 Server location check — done. 11 Duplicate roll check — done. 12 Tests and setup notes — added (tests/, DEPLOY.md).

## Not tested (unchanged from the audit, except where noted)
Real MySQL; PDF/Excel/print output; phone/tablet layouts on real devices; load with many users. Browser flows (login, student, fee, reload, lock screen, roles, student portal) were tested in Chrome.
