LINK SHORTENER (PHP + MySQL) - InfinityFree setup
=================================================

1. In InfinityFree: Control Panel > MySQL Databases > create a database.
   Note the host name (sqlXXX.infinityfree.com), database name, user name.

2. Copy config.sample.php to config.php, then edit config.php: fill in DB_HOST, DB_NAME, DB_USER, DB_PASS and
   set ADMIN_PASSWORD to a strong password of your own.

3. Upload the tools home page (separate repo) to "htdocs", and
   this folder (including its hidden .htaccess) to "htdocs/link-shortener".

4. Open https://yourname.infinityfreeapp.com/link-shortener/, log in with
   ADMIN_PASSWORD, and create links. The database table is created
   automatically on first use.

Short links look like https://yourname.infinityfreeapp.com/abc123 and are
public. Only someone with the password can create or delete links.

Troubleshooting
- "Server error. Check your database settings": wrong values in config.php.
- Short links give a 404 from the host (not this app): the .htaccess in
  "htdocs" was not uploaded. Make sure the hidden file is there.
- Do not share config.php or commit it anywhere public: it holds passwords.
