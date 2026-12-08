CLOUDY COFFEE SHOP — Step 9 (bundled local photos + shared hosting)

LOCAL XAMPP
1. Back up the current cloudycoffee folder outside htdocs. Extract this ZIP into C:\xampp\htdocs.
2. Photos are already included in assets/images as standard JPEG files. No download script or internet connection is required. Check reuse rights before public hosting.
3. Start Apache and MySQL; open http://localhost/cloudycoffee/ and Ctrl+F5. Your existing cloudy_coffee database is unchanged. For a fresh local install only, import database/cloudy_coffee.sql once. Register a demo account if needed (12-character minimum password, max 72 bytes).
4. Photos and local ordering work without internet when Apache and MySQL are running.

NAMECHEAP SHARED HOSTING (cPanel, PHP/MySQL; a domain alone is not hosting)
1. Photos are already installed. Before public hosting, verify their reuse rights or replace them. In cPanel create a new MySQL database and separate database user with a strong password. Assign the user to that database with privileges. Write down the full prefixed names.
2. In cPanel phpMyAdmin select the EMPTY new database and import database/cloudy_coffee_hosting.sql. This is a clean demo with 12 products, no user accounts or orders. Never import into an existing populated database. To migrate existing demo records, export the existing database without CREATE DATABASE / USE and import instead into a fresh database; keep credentials and personal data private.
3. Upload the contents of cloudycoffee to the document root for the intended domain (usually public_html for a primary domain). Include assets/images and the PHP includes. Do not upload setup, database, README or .gitignore. Do upload .htaccess (show hidden files). If deploying to a subfolder, use an explicit private path via COFFEE_CONFIG_PATH or change $privatePath in includes/db.php to a path outside public_html.
4. Copy setup/cloudycoffee-config.example.php to /home/YOUR_CPANEL_USERNAME/cloudycoffee-config.php, outside public_html. Edit host/name/user/password to match cPanel. Set restrictive permissions (e.g. 600 if PHP runs as your user). Do not upload the example with credentials to public_html or GitHub. For installations in public_html this private file is auto-detected. Environment variables COFFEE_DB_HOST, COFFEE_DB_NAME, COFFEE_DB_USER and COFFEE_DB_PASSWORD override settings. If the database host differs, use the host from your provider.
5. Select a supported PHP version (8.2+ recommended) with PDO MySQL and mbstring. Enable HTTPS, and test registration, login, menu, ordering, order history and logout on the hosted site. The site is a demo only: no real payments, card collection, production hardening, cart, drink options, or admin dashboard. Do not take real customer orders. Order history uses current menu prices rather than historical order prices.

Namecheap reference guides:
https://www.namecheap.com/support/knowledgebase/article/9363/2180/how-to-create-and-maintain-databases-in-cpanel/
https://www.namecheap.com/support/knowledgebase/article.aspx/9143/2180/how-to-import-and-export-a-database-via-phpmyadmin-access-denied-create-database-db_name-error/

Photo sources: setup/PHOTO-SOURCES.txt and photo-credits.php. No external menu image requests. The original website and database are unchanged.
