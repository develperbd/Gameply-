# Gameply Core Authentication

## Scope

The core browser authentication flow provides session-based sign-in, player registration, sign-out, password recovery, and a minimal authenticated dashboard. It uses the platform's existing Eloquent User, Role, and Permission models.

## Routes

| Method | Path | Name | Access |
|---|---|---|---|
| GET | /login | login | Guest |
| POST | /login | login.store | Guest, 5 attempts/minute per login + IP |
| GET | /register | register | Guest |
| POST | /register | register.store | Guest, 5 registrations/hour per IP |
| GET | /forgot-password | password.request | Guest |
| POST | /forgot-password | password.email | Guest, 3 requests/hour per email + IP |
| GET | /reset-password/{token} | password.reset | Guest |
| POST | /reset-password | password.update | Guest, 3 requests/hour per email + IP |
| GET | /dashboard | dashboard | Authenticated |
| POST | /logout | logout | Authenticated |

## Security behavior

- Login accepts either username or email and only authenticates accounts with status active.
- Authentication failures use a generic message.
- Session IDs are regenerated after login and registration.
- Logout invalidates the session and regenerates the CSRF token.
- Registration normalizes username/email to lowercase and validates uniqueness.
- New accounts receive only the player role; registration never assigns administrative permissions.
- Passwords require at least 12 characters with letters and numbers and are stored using the User model's hashed cast.
- Password reset responses do not reveal whether an email address is registered.
- Reset tokens use Laravel's password broker and the existing password_reset_tokens table.
- Login, registration, and reset endpoints have named rate limits.
- All browser forms use CSRF protection.

## Mail configuration

The default mailer is log for local development. This does not deliver real email. Before enabling password recovery in production, configure a trusted SMTP provider in the environment:

- MAIL_MAILER=smtp
- MAIL_HOST, MAIL_PORT
- MAIL_USERNAME, MAIL_PASSWORD
- MAIL_FROM_ADDRESS, MAIL_FROM_NAME

Never commit SMTP credentials. Test delivery and reset links on staging before launch.

## Roles and permissions

The registration flow creates the system player role if it does not exist and assigns it to the new account. It does not seed or grant Super Administrator privileges. Run the platform database seeder separately to create the platform's system roles and permissions.

## Legal and release limitations

The included Terms of Use and Privacy Notice are development drafts, not final legal documents. The operator must complete them with legal entity/contact details, data retention, hosting/provider disclosures, jurisdiction, and dispute terms before public launch.

Email verification is not enabled in this implementation. If the product requires verified email before game access, add the MustVerifyEmail workflow and apply the verified middleware to the relevant routes.

## Verification

Run:

    php artisan test

The authentication feature suite covers registration, player-role isolation, username/email login, suspended-account rejection, logout, password-reset request and token handling, and login throttling. Production acceptance also requires SMTP staging verification and a security review.
