# Admin sign-in security

Applies to the admin panel only. The public website and its enquiry forms are never blocked by anything here.

## What there is
| Feature | Where | Default |
|---|---|---|
| Block an address after repeated failed sign-ins, with an email alert | Admin > Security | On: 5 failures in 15 minutes blocks for 60 minutes |
| Shared threat network (AbuseIPDB): block known attackers, report new ones | Admin > Security | Off until an API key is saved |
| Custom login URL | Admin > Security | Off (`/admin/login`) |
| Two-factor sign-in (authenticator app, recovery codes) | Admin > My sign-in security | Off, per person |
| Require two-factor for every admin | Admin > Security | Off |
| Passkeys | Admin > My sign-in security | None |
| Strong passwords (12+ characters, mixed case, number, symbol, not the person's name, not in a known leak) | New and changed passwords | On |

## Set up after deploying
1. **Email must work**, or alerts only reach the log. Set `MAIL_MAILER=smtp` and the SMTP details in the server `.env`, then clear and rebuild the config cache.
2. Admin > Security: enter **Send alerts to**, save, press **Send a test alert**.
3. Admin > Security: check "The site sees your address as ..." is really your own public IP (compare with any "what is my IP" page). If it is not (a proxy or CDN in front of the site), **stop and fix that first**: otherwise one attacker's failures would block everybody.
4. Admin > My sign-in security: turn on two-factor, save the recovery codes, optionally add a passkey.
5. Optional: AbuseIPDB key (free account at abuseipdb.com), **Test the AbuseIPDB key**, then tick the two boxes.
6. Optional: a custom login address. Write it down.

## Locked out?
Another admin can lift a block (Admin > Security) or reset someone's two-factor (Admin > Admin users > Edit). With nobody able to sign in, use SSH in the app folder (`~/domains/gobelgiumtrips.com/gobelgium`, PHP 8.4):
```
php artisan admin:security status
php artisan admin:security reset-login          # back to /admin/login
php artisan admin:security unblock all          # or one IP address
php artisan admin:security disable-2fa someone@example.com
php artisan admin:security optional-2fa
```

## How it behaves
- Failures counted: wrong password, wrong two-factor or recovery code, rejected passkey. There is also a per-minute limit (5 password tries per IP and email).
- A blocked address gets "Sign-in unavailable" on the sign-in screens only. Admins already signed in stay signed in.
- With a custom login URL, `/admin/login` and every `/admin` address answer 404 to signed-out visitors. This hides the door from bots; it does not replace a strong password and two-factor.
- A passkey is verified with PIN, fingerprint or face, so it does not ask for a code as well. It belongs to one domain: after a domain move, add passkeys again. It needs HTTPS (or `http://localhost` while developing; not `127.0.0.1`).
- AbuseIPDB receives the IP address of someone submitting the sign-in screens, and for blocked attackers an attack category and a note with no names or email addresses. If the service is down, sign-in works as usual. Mention it in the privacy policy if a legal adviser wants that.
- The leaked-password check sends the first 5 characters of a password hash to haveibeenpwned.com, never the password.
- Secrets (two-factor keys, AbuseIPDB key) are encrypted with `APP_KEY`. If `APP_KEY` changes they must be set up again.

Tests: `tests/Feature/AdminSecurityTest.php`.
