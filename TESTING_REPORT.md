# LogisTix — Functional, Filter & Security Testing Report

**Date Executed**: 2026-12-02
**Branch**: `redesign/modern-logistix-ui`
**Test Suites Executed**:
- `tests/Feature/LogistixWorkflowTest.php`
- `tests/Feature/MandatoryFilterTest.php`
- `tests/Feature/StaffLogisticAndSecurityTest.php`
- `tests/Feature/WmsMasterFeaturesTest.php`
- Live HTTP Verification (`http://127.0.0.1:8000`)

**Overall Result**: 27/27 automated feature tests PASSED (266 assertions); live HTTP login, route & authorization checks returned expected HTTP 200 / 403 responses.

---

## 1. Mandatory Filter Test Matrix (12 Scenarios)

| Test ID | Feature | Test Scenario | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| `FLT-01` | Date-Range Filter | Filter `/admin/laporan` with valid `start_date=2026-12-01` and `end_date=2026-12-05` | Only transactions inside date range are returned; no invalid date error | `dateFilter['valid'] === true`; only `Beta LowItem` (01/12/2026) rendered in table | PASS |
| `FLT-02` | Invalid Date Format | Filter `/admin/laporan` with malformed `start_date=not-a-date` | Request rejected cleanly without DB error; format validation message shown | `dateFilter['valid'] === false`; `"Invalid date range. Please provide valid dates in YYYY-MM-DD format."` displayed | PASS |
| `FLT-03` | End Date < Start Date | Filter `/admin/laporan` with `start_date=2026-12-10` and `end_date=2026-12-01` | Invalid range rejected; `end_date` flagged; exact error notification displayed | `dateFilter['valid'] === false`; `"Invalid date range. End date cannot be earlier than start date."` displayed & `end_date` marked invalid | PASS |
| `FLT-04` | Transaction Status Filter | Filter `/admin/laporan` by `status_transaksi=diproses` | Only transactions with status `diproses` appear in table | Only `Beta LowItem` (`diproses`) rendered; `Gamma NormalItem` (`selesai`) excluded | PASS |
| `FLT-05` | Supplier Classification Filter | Filter `/admin/suppliers` by `klasifikasi=Prioritas` | Only suppliers classified as `Prioritas` appear | `Supplier Prioritas Jaya` rendered; `Supplier Lokal Makmur` (`Lokal`) excluded | PASS |
| `FLT-06` | Product Filter | Filter `/admin/stok` by `item_id` of `Gamma NormalItem` | Only transactions for `Gamma NormalItem` appear | `Gamma NormalItem` row rendered; `SHP-DEC-001` excluded | PASS |
| `FLT-07` | Stock Level Filter | Filter `/admin/barang` across `Stok Habis`, `Stok Menipis`, `Stok Tersedia` | Each filter returns only items matching computed stock thresholds (`Min=5`, `Max=50`) | `Alpha OutItem` (`0`), `Beta LowItem` (`3`), `Gamma NormalItem` (`25`) isolated accurately | PASS |
| `FLT-08` | Delivery Status Filter | Filter `/admin/deliveries` by `delivery_status=Dalam Pengiriman` | Only outgoing shipments in `Dalam Pengiriman` status appear | `SHP-DEC-001` (`Kurir Andi`) rendered | PASS |
| `FLT-09` | Combined Filters | Filter `/admin/laporan` with `start_date`, `end_date`, `jenis`, `status_transaksi`, `supplier_id`, and `item_id` | All filter conditions combined via AND logic return matching rows | Only `Gamma NormalItem` matched & displayed | PASS |
| `FLT-10` | Reset Filters | Visit `/admin/laporan` without filter params (Reset Filter target) | Full unfiltered dataset returned | Both `Gamma NormalItem` and `Beta LowItem` rendered | PASS |
| `FLT-11` | Empty Results | Filter `/admin/laporan` for date range `2025-01-01` to `2025-01-31` | Empty state message displayed without errors | `"Tidak ada data laporan yang sesuai filter."` rendered | PASS |
| `FLT-12` | DB vs Displayed Parity | Compare Eloquent query count & sum for Nov 2026 against rendered view data & HTML | View count (`1`) and inbound sum (`+15`) match DB query | `viewData('transactions')` count = 1, ID and `+15` sum matched DB exactly | PASS |

---

## 2. Admin Functional Test Matrix

| Test ID | Feature | Test Scenario | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| `ADM-01` | Guest & Registration Flow | Access `/`, `/login`, `/register`, register `@mlogistix.id` user, poll `/check-approval/{email}`, approve by Admin, then log in | Pending user assigned `staff_logistic`, blocked until approved, redirected to `/staff/dashboard` after login | Pending user created with `is_approved=false`, blocked on login, approved by Admin, redirected to `/staff/dashboard` | PASS |
| `ADM-02` | Admin Dashboard & Charts | Open `/admin/dashboard` as Admin | Chart.js charts (`Grafik Aktivitas Gudang` & `Kondisi Stok Gudang`) render with DB data | HTTP 200; chart canvases and 4 primary KPI cards rendered cleanly | PASS |
| `ADM-03` | User Management | Open `/admin/users`, toggle access, switch role (`staff_logistic` <-> `admin`), delete user | Role & approval states updated in DB and target user deleted | `is_approved` toggled, role updated to `admin`, deleted record missing from `users` | PASS |
| `ADM-04` | System Settings (Thresholds) | Submit `default_min_stock=10`, `default_max_stock=50` on `/admin/settings` | Thresholds persisted in `system_settings` and used in stock classification | `SystemSetting::defaultMinStock() === 10`, `defaultMaxStock() === 50` | PASS |
| `ADM-05` | Supplier CRUD & Detail | Create supplier (`Prioritas`), update classification (`Internasional`), open `/admin/suppliers/{id}` | Supplier persisted, classification updated, detail view renders history | Supplier created, updated to `Internasional`, detail page returned HTTP 200 | PASS |
| `ADM-06` | Product & Stock Classification | Create item with `stok=5` (`Min=10`) then add `20` via inbound | Stock classification transitions automatically from `Stok Menipis` to `Stok Tersedia` | Computed level changed from `Stok Menipis` to `Stok Tersedia` (`stok=25`) | PASS |
| `ADM-07` | Outbound & Delivery Monitoring | Record outbound with courier & destination, inspect `/admin/deliveries` and `/admin/deliveries/{id}` | Delivery tracked with courier, destination, and history | HTTP 200; `Pak Joko` and `Cabang Bandung` visible in monitoring & detail views | PASS |
| `ADM-08` | Stock Adjustment Approval | Approve pending `StockAdjustment` on `/admin/adjustments/{id}/approve` | Status set to `approved` and `items.stok` updated to `stok_fisik` (`18`) | Adjustment marked `approved`; `item->stok === 18` | PASS |
| `ADM-09` | Activity Logs & CSV Export | Open `/admin/activity-logs` and download `/admin/laporan/export/stok` | Audit entries shown and CSV stream returned with `text/csv` header | HTTP 200 on both; `Content-Type: text/csv` verified | PASS |

---

## 3. Staff Logistic & Security Authorization Matrix

| Test ID | Feature | Test Scenario | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| `STF-01` | Staff Dashboard | Log in as `staff_logistic` and open `/staff/dashboard` | Dedicated Staff Logistic operational workspace rendered | HTTP 200; `"Beranda Staff Gudang"` and inventory table rendered | PASS |
| `STF-02` | Incoming Goods Inspection | Submit inbound on `/staff/incoming` with supplier and `kondisi_barang=Baik` | Item stock incremented (`20 -> 30`) and condition saved | `item->stok === 30` and redirect to `/staff/incoming` | PASS |
| `STF-03` | Outgoing & Delivery Tracking | Submit outbound on `/staff/outgoing` with courier, date, ref `SHP-STAFF-001`, destination | Stock decremented (`30 -> 24`), `Transaction` + initial `DeliveryHistory` created | `item->stok === 24` and `SHP-STAFF-001` recorded | PASS |
| `STF-04` | Picking & Packing Queue | Execute `markPicked` and `markPacked` on `/staff/picking-packing` | `picked_at` / `packed_at` recorded; status transitions to `Packing` then `Siap Kirim` | `picked_at` & `packed_at` populated; status became `Siap Kirim` | PASS |
| `STF-05` | Delivery Update & Proof | Post status `Terkirim` + `proof_of_delivery` on `/staff/deliveries/{id}/status` | Transaction marked `Terkirim` / `selesai` and `DeliveryHistory` appended | `delivery_status === 'Terkirim'`, `4` `DeliveryHistory` entries recorded | PASS |
| `STF-06` | Personal History & Activity | Open `/staff/history` | Personal transactions & staff activity feed rendered | HTTP 200; `Pallet Kayu` and `Terkirim` visible | PASS |
| `STF-07` | Stock Discrepancy Request | Submit physical count `22` vs system `24` on `/staff/stock-checks` | `StockAdjustment` created with `status=pending` and `selisih=-2` | Record created with `status='pending'`, `selisih=-2` | PASS |
| `SEC-01` | Staff Blocked from Admin URLs | Staff Logistic requests GET `/admin/*` (11 routes) and POST/DELETE Admin mutations | All unauthorized Admin routes return HTTP `403 Forbidden` | All 11 GET routes and 4 POST/DELETE mutations returned `403` | PASS |
| `SEC-02` | Admin Blocked from Staff Routes | Admin requests `/staff/dashboard`, `/staff/incoming`, `/staff/outgoing` | Role middleware blocks cross-role route access with HTTP `403 Forbidden` | All 3 routes returned `403` | PASS |

---

## 4. WMS Master Features Matrix (`WmsMasterFeaturesTest`)

| Test ID | Feature | Test Scenario | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| `WMS-01` | Domain Login (`no .id`) | Log in as `admin@logistix` (`admin`) and `staf@logistix` (`staff`) | Both roles authenticate cleanly and redirect to role dashboards | `admin@logistix` -> `/admin/dashboard`; `staf@logistix` -> `/staff/dashboard` | PASS |
| `WMS-02` | Auto Transaction Code | Generate `masuk` (`IN-YYYYMMDD-XXX`) & `keluar` (`OUT-YYYYMMDD-XXX`) sequences across days and attempt update on `transaction_code` | Independent daily-resetting sequences; `transaction_code` remains immutable after save | Day 1 & Day 2 sequences started at `001`; manual `HACK-000` update rejected by boot guard | PASS |
| `WMS-03` | Auto Transaction History & Rollback | Record valid inbound then attempt outbound exceeding available stock (`999 > 15`) | Inbound records `previous_stock=10`, `new_stock=15`; invalid outbound throws `ValidationException` & rolls back history/stock | Atomic rollback preserved `stok=15` and zero stray history rows | PASS |
| `WMS-04` | Notifications & Isolation | Trigger `LOW_STOCK`, repeat low-stock outbound (deduplication), trigger `OUT_OF_STOCK`, restock to `normal`, test `notifications.read` cross-staff `403` & `read-all` | Transition alerts fire once until recovery; personal notifications isolated per `recipient_id` | Cross-staff `notifications.read` returned `403`; deduplication & `read-all` verified | PASS |
| `WMS-05` | Adjustment Request & Reject | Staff submits physical check (`stok_fisik=8`), Admin rejects with `admin_notes` | Stock unchanged while pending (`10`); rejection keeps stock at `10` and notifies Staff with reason | `adj->status === 'rejected'`; Staff notification included rejection reason | PASS |
| `WMS-06` | Safe Delete (`Class Supplier` & `Category`) | Attempt delete on used `SupplierClass` and `Category`, plus create & delete unused `SupplierClass` | Used master records blocked with flash `error`; unused record deleted cleanly | Used records preserved in DB; unused `Sementara` class deleted | PASS |
| `WMS-07` | Staff Core Duties: Read-Only Catalog, Daily Mutation Report & Sequential `IN`/`OUT` Codes | Open `/staff/items` (verify read-only & 403 on item mutations), record 2 inbound & 2 outbound via Staff routes, verify `IN-YYYYMMDD-001/002` & `OUT-YYYYMMDD-001/002`, immutable `TransactionHistory`, and `/staff/daily-report` print/CSV | Sequential daily codes & immutable automatic history created; read-only catalog & daily mutation report render HTTP 200 | `IN-...-001/002` & `OUT-...-001/002` verified; tamper attempt ignored; daily report & CSV export HTTP 200 | PASS |
| `WMS-08` | Formatted Nominal (`harga`) & No Currency Conversion | Submit item creation with formatted `harga='57,000'` and render `/admin/barang` + `/admin/barang/create` | Formatted `57,000` normalized to `57000.0` in DB; `Rp 57,000` displayed; `Mata Uang` converter absent | `57000.0` saved in DB; `Rp 57,000` rendered; `'Mata Uang'` absent from UI | PASS |

---

## 5. Notes on Unmodified Boilerplate Tests
- Default Laravel Breeze boilerplate tests (`tests/Feature/Auth/*` and `tests/Feature/ProfileTest.php`) shipped in the original repository reference a `name` column on `users` that does not exist in this repository's `first_name`/`last_name` schema and were not modified.
- Interactive Chrome DevTools inspection was unavailable in this environment (`DevToolsActivePort` not active); all views, routes, role boundaries, filters, and database mutations were verified via automated Feature tests and live HTTP requests against `php artisan serve`.
