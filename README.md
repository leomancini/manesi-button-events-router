# manesi-button-events-router

Receives button presses and runs the matching action from `config.json`. `${NAME}` in that file is filled in from `.env`.

## How it runs

Plain PHP inside Apache. There is no Node server, port or pm2 process, and no packages to update.

- Apache settings: `apache.conf`. After changing it, copy it to `/etc/apache2/php-apps/manesi-button-events-router.conf` on the server and reload Apache.
- Settings in `.env` (not in git): `API_KEY`, `FCC_KIOSK_API_KEY`
- Deploy: push to `main`.
- Errors: `/var/log/apache2/` on the server.
- Try it locally: `php -S localhost:8000 public/index.php`.

The button gets its answer first, then the action runs.

Created: Mon 26 May 2025 11:13:28 AM EDT
