# Google login

Copy these three lines into `.env` after cloning. `.env` is not in git.

```
GOOGLE_CLIENT_ID=978598452309-3qmooii275v6e3o4qpd8u5tl94epprn3.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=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
GOOGLE_REDIRECT_URI=http://localhost:8001/auth/google/callback
```

The redirect URI has to be allowed on this Google OAuth client. The same client is used by the carmaxing app. Login routes are `/auth/google` and `/auth/google/callback`.

On a new machine:

1. `composer install`
2. Copy `.env.example` to `.env` and run `php artisan key:generate`
3. Paste the three `GOOGLE_` lines above into `.env`
4. `npm install` and `npm run build`
5. `php artisan serve --host=127.0.0.1 --port=8001`

The database is already in `database/database.sqlite`. `database/obyavi.sql` is the same SQLite data. Do not run `migrate:fresh` or `db:seed`. The demo account is `demo@obyavi.test` with password `password`.
