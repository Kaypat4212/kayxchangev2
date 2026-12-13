# Customer Google sign-in and passkeys

Install the locked Composer packages and apply the customer sign-in migration
before enabling the controls. Keep the application's existing PHP extensions,
including GMP, installed in the deployment environment.

Register a Google OAuth **Web application** client with this authorized
redirect URI:

`https://tradewithkay.com/auth/google/callback`

Set the environment variables on the server and refresh Laravel's config and
view caches:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://tradewithkay.com/auth/google/callback
CUSTOMER_PASSKEYS_ENABLED=true
CUSTOMER_PASSKEY_ORIGIN=https://tradewithkay.com
```

Use the exact canonical HTTPS origin, with no path or trailing slash. Both
passkey registration and sign-in must run on that origin. The session driver
must support server-side sessions and the cache must support session locks.

Google signup uses the existing registration form. Customers still enter their
required details and set a password for recovery and Account Security. An
existing customer must sign in and confirm their password before linking Google.
Sign-in with either method still requires the configured authenticator code.

Before enabling broadly, smoke-test on the canonical site with a test customer:
register via Google, link and unlink from an existing password account, enroll
and remove a passkey, and check that both sign-in buttons trigger 2FA when enabled.
