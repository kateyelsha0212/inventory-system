

### Default Login Credentials
| Field    | Value               |
|----------|---------------------|
| Email    | admin@abtc.local    |
| Password | Admin@1234          |



| Feature              | Implementation                                |
|----------------------|-----------------------------------------------|
| Password hashing     | Argon2id via `password_hash(PASSWORD_ARGON2ID)` |
| SQL injection        | PDO prepared statements throughout             |
| CSRF protection      | Token in session, verified on every POST       |
| XSS prevention       | `htmlspecialchars()` wrapper `e()` on all output |
| Brute-force lock     | Max 5 attempts, 15-min lockout per email       |
| Session security     | HttpOnly, SameSite=Strict, Secure (HTTPS)      |
| Directory protection | `.htaccess` blocks direct access to PHP dirs   |
| Input sanitization   | `Security::sanitize*()` methods on all input   |
| Audit logging        | Every action logged with IP + user agent       |

---

## User Roles

| Role               | Access                                              |
|--------------------|-----------------------------------------------------|
| Admin              | Full access: all modules, user management, delete   |
| Inventory Officer  | Inventory CRUD, stock in/out, audit logs (read)     |
| Staff              | Stock in/out only, view inventory                   |

---

## Database Stored Procedures

| Procedure             | Description                                      |
|-----------------------|--------------------------------------------------|
| `sp_stock_in`         | Records stock-in, updates stock, logs movement   |
| `sp_stock_out`        | Records stock-out with stock validation          |
| `sp_dashboard_summary`| Returns aggregated dashboard KPIs                |

## Database Triggers

| Trigger                          | Description                                     |
|----------------------------------|-------------------------------------------------|
| `trg_low_stock_alert_after_update` | Creates/resolves low-stock alerts automatically |
| `trg_audit_items_update`         | Logs all item record changes                    |
| `trg_audit_users_update`         | Logs all user record changes                    |

---

## Troubleshooting

**Cannot access http://casestudy**
- Verify hosts file entry: `127.0.0.1 casestudy`
- Verify Apache virtual host config is correct
- Ensure Apache is running in XAMPP
- Check `mod_rewrite` is enabled in `httpd.conf`

**Database connection error**
- Verify MySQL is running in XAMPP
- Check `DB_PORT` in `.env` matches your MySQL port
- Ensure database `inventory_abtc` was created by importing the SQL file

**Session issues**
- Ensure PHP session directory is writable
- Check `session.name` in `.env` matches expectations

**Pusher not working**
- Verify credentials in `.env` are correct
- Check browser console for WebSocket errors
- Ensure PHP SDK is installed in `includes/pusher-php-server/`
- System functions fully without Pusher (no real-time push only)

---

## License

For educational and clinical use within Animal Bite Treatment Center facilities.
