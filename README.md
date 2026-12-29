# Link Shortener

**Live (test site):** <https://tools.infy.click/link-shortener/> · [How to use it](https://tools.infy.click/help.html#link-shortener)

Turns a long link into a short one and counts its clicks (PHP + MySQL). Only someone
with the password can create or delete links; the short links are public. Part of
[Jugaad Box](https://github.com/santoshkrsah/Jugaad-Box).

## Screenshots

The page after logging in, on a computer, with made-up links.

**Light mode**

![Link Shortener in light mode](screenshots/light.png)

**Dark mode**

![Link Shortener in dark mode](screenshots/dark.png)

## Set up on InfinityFree

1. In InfinityFree, open Control Panel > MySQL Databases and create a database.
   Note the host name (`sqlXXX.infinityfree.com`), database name and user name.
2. Copy `config.sample.php` to `config.php`, then edit `config.php`: fill in
   `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS`, and set `ADMIN_PASSWORD` to a strong
   password of your own.
3. Upload the [home page](https://github.com/santoshkrsah/Jugaad-Box) to `htdocs`, and
   this folder (including its hidden `.htaccess`) to `htdocs/link-shortener`.
4. Open `https://yourname.infinityfreeapp.com/link-shortener/`, log in with
   `ADMIN_PASSWORD`, and create links. The database table is created on first use.

Short links look like `https://yourname.infinityfreeapp.com/abc123`.

## Troubleshooting

- "Server error. Check your database settings": wrong values in `config.php`.
- Short links give a 404 from the host (not this app): the `.htaccess` in `htdocs` was
  not uploaded. Make sure the hidden file is there.
- Do not share `config.php` or commit it anywhere public: it holds passwords.
