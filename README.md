# AquaSync

A plain PHP 8 / PDO / MariaDB water refilling and recurring delivery system. Includes customer, station admin and rider portals. Bootstrap 5 and Bootstrap Icons are loaded from CDN; internet access is needed for those styles and icons. No PHP framework or Composer dependencies are required.

## Run on XAMPP

1. Put this folder in `C:\xampp\htdocs\AquaSync` and start Apache and MySQL.
2. Import `aquasync_db.sql` with phpMyAdmin, or run `C:\xampp\mysql\bin\mysql.exe -u root < aquasync_db.sql` in Command Prompt. Import once into an empty database; the script preserves existing databases and does not drop tables.
3. Edit `app/config.php` if your credentials differ. Environment overrides: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `APP_BASE` (default `/AquaSync`).
4. Open http://localhost/AquaSync/.

Development accounts all use **AquaSync123!**:

| Role | Email |
|---|---|
| Admin | admin@aquasync.local |
| Customer | customer@aquasync.local |
| Rider | rider@aquasync.local |

**Change every development password in Profile / Settings before production.** Use a dedicated database user, HTTPS, protected backups and disable public PHP error display. This application is for a single local station. Registration creates customer accounts only; admins create rider accounts.

## Workflows

- Container water level: residents can use Dashboard or Water Level to report Empty (0%), Low (25%), Half (50%), Three quarters (75%) or Full (100%). This is one manually reported container level per resident, with an update timestamp. Riders see it on resident location cards and their assigned delivery cards; opening a pin fetches the latest level. Reporting a low level does not create an order. Existing installations can apply `migrations/20261009_water_levels.sql` to their configured database once; new imports include the table.
- Resident address pins: in Customer > Addresses, tap Use my current location and allow browser location access, or tap the map / drag the pin to your home. Save the address to store the pin. Coordinates are handled automatically. Residents select a supported barangay from the list and save the pin without typing an address. A delivery label is generated automatically. A pin is required when adding or editing an address; existing written addresses remain usable for ordering. Pins are copied to future orders (including recurring orders); changing an address does not move a pin on an already placed order. Internet is needed for the map; automatic location needs HTTPS or localhost.
- Customer: save an address, order a product, review live price and delivery fee, confirm, and open the order to track status or submit a GCash/Maya reference. Reorder prefills product and quantity with current prices. Customers may cancel Pending orders. Feedback is available once per Delivered order.
- Admin: confirm Pending orders, prepare, assign a rider, verify payments manually, and manage products, delivery fees and station settings. Products and delivery areas are disabled rather than deleted to preserve historical records. Customer entries link to their order history. Reports filter by order creation dates, barangay and status and display paid revenue separately from order totals.
- Rider: open an assigned delivery, mark Picked Up, Out for Delivery and Delivered. COD is marked Paid on delivery. Update availability and share a location manually while handling active deliveries. The Maps page shows an OpenStreetMap street map using Leaflet, with blue pins for assigned active deliveries and a separate green Resident locations layer showing saved customer address pins even before assignment. Refresh locations retrieves new or edited resident pins. Directions on cards and popups draws an OSRM driving route inside the rider map, with distance, estimated duration and route steps. Use GPS or choose a starting point on the map. Update route requests a fresh route; GPS movement alone does not reroute. Routing requires internet and the public OSRM service, which can be unavailable and does not provide live traffic. Addresses without coordinates have an external Maps search link. Start live location to show your current position and accuracy circle, and save location updates during active deliveries at most once every 15 seconds when GPS updates arrive. Stop live location or leave the page to stop tracking. Browser location needs permission and HTTPS or localhost (plain HTTP over a LAN IP will not enable GPS). Map tiles and Leaflet require internet access. Refresh deliveries to retrieve new assignments. There is no background GPS tracking or invented ETA.
- Subscriptions: choose weekdays, gallons, time and start date. Pause, resume or cancel future generation. Already generated orders remain and may be managed separately. Each subscription/date pair is unique.
- Customer tracking shows current status, rider contact and last coordinates during active delivery. Refresh to retrieve updates. Rider Maps saves shared positions to `rider_locations`; no map API key is required.
- Refill estimates use the average interval between distinct completed delivery dates (up to ten most recent dates). At least two delivery dates are required. The estimate is not AI and does not block ordering.
- Delivery groups use barangay, requested date and morning/afternoon window. Where coordinates exist, the first two points show Haversine straight-line distance; this is not route optimization.

## Automatic recurring orders and reminders

Run `C:\xampp\php\php.exe C:\xampp\htdocs\AquaSync\cron\schedules.php` from Windows Task Scheduler every hour. Run only via CLI; HTTP access is denied. The job generates due deliveries through tomorrow, sends tomorrow-delivery and approaching-refill notifications, skips missed dates and avoids duplicates through a database lock, unique keys and per-subscription transactions. Failed subscriptions are reported and retried on the next run. Products or areas disabled by the station block generation until corrected. Scheduler-generated orders require normal admin confirmation.

## Structure

`app/` contains configuration, PDO helpers, reusable authentication, actions and shared portal/layout components. `customer/`, `admin/`, `rider/` enforce role access at entry. `assets/` contains responsive CSS and JavaScript. `cron/` contains the CLI scheduler. `aquasync_db.sql` includes all 16 required tables, foreign keys, indexes and sample orders. `tests/` contains isolated database integration checks.

## Verification

Run `C:\xampp\php\php.exe tests\integration.php`. It creates a uniquely named temporary database, exercises pricing, ownership restrictions, delivery transitions, payment references, subscriptions, address changes, feedback, notifications and repeated scheduler runs, then removes only that temporary database. Lint with `php -l` for each PHP file. The sample data includes two completed dates for refill prediction and a Pending order.

The pre-existing local database was preserved in `aquasync_archive_20261005_050016` before this application's schema was installed. It retains its original tables and settings. `tests/archive_legacy.php` is a one-time migration helper, not part of routine setup.

Passwords use PHP password hashing. All application queries use PDO prepared statements. Forms require CSRF tokens, user sessions rotate on login, cookies use HttpOnly and SameSite, output is escaped, and important order updates lock rows transactionally. Apache access rules protect application internals and SQL files. Bootstrap/font CDNs are external UI dependencies; self-host them if offline operation is required. GCash/Maya are manual workflows, with no direct payment API integration.
