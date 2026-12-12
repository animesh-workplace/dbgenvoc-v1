# #0010 Registration/contact forms could mail-bomb DAC/applicants after solving Anubis PoW; CAPTCHA used str_shuffle without rotation/noise; legacy plaintext passwords in users_request

- 2026-12-11T18:17:16Z `issue`: Registration/contact forms could mail-bomb DAC/applicants after solving Anubis PoW; CAPTCHA used str_shuffle without rotation/noise; legacy plaintext passwords in users_request [app/src/ratelimit.php]
- 2026-12-11T18:17:16Z `fix`: Added app/src/ratelimit.php (max 3/email and 10/IP per 24h on register.php/contact.php with schema/users_sqlite.sql migration), hardened auth/captcha.php (random_int, ±18° rotation, noise arcs/pixels), and added CLI-only scripts/hash_legacy_passwords.php. [app/src/ratelimit.php]
