# deron/codeigniter4-keycloak

This package moves a CodeIgniter 4 app's logins to Keycloak single sign-on. It implements the [shared migration contract](../README.md#what-every-package-does). CodeIgniter discovers it from Composer, so it needs no wiring beyond configuration.

## Install

```sh
composer config repositories.keycloak-php path ../packages/keycloak-php
composer config repositories.codeigniter4-keycloak path ../packages/codeigniter4-keycloak
composer require deron/codeigniter4-keycloak
php spark migrate --all        # adds users.keycloak_id
```

In `.env`:

```dotenv
keycloak.baseUrl = http://localhost:8080
keycloak.realm = demo
keycloak.clientId = my-app
keycloak.clientSecret = ...
keycloak.sessionUserKey = user_id   # the session key your own auth already checks
keycloak.home = dashboard
```

Other settings are in `Deron\CodeIgniterKeycloak\Config\Keycloak`. You can set them in `.env` or extend that class as `app/Config/Keycloak.php`:
- `users`: the table and column names, if yours differ from `users`/`email`/`name`/...
- `publicBaseUrl`
- `apiAudience`
- Admin login for the import: `adminClientId`/`adminClientSecret`, or `adminUsername`/`adminPassword`.

## What you get

| Piece | Detail |
|---|---|
| Routes | `GET auth/keycloak/redirect`, `GET auth/keycloak/callback`, `POST auth/keycloak/logout` |
| Filter `keycloak` | Pages that need a signed-in user: `$routes->get('dashboard', 'Dashboard::index', ['filter' => 'keycloak'])`. Guests go to Keycloak and come back to the page they asked for. |
| Filter `keycloakBearer` | API routes for mobile apps. The linked user is in `service('keycloak')->apiUser`. |
| `php spark keycloak:import-users [--dry-run]` | Copies the users and their password hashes into Keycloak |

After login, the user's id goes into the session key your app already checks, so existing "is logged in" code keeps working.

Notes:
- CodeIgniter's database drivers aren't PDO, so the package opens its own PDO connection with the same settings.
- An SQLite database at `:memory:` can't be shared that way. Use a file, as the example's test group does.
- Table prefixes aren't added: give the users table name in full.

## Example and tests

```sh
cd example && KC_PORT=8080 ./setup.sh            # appstarter + package + overlay/ in ./ci4-app
cd ci4-app && php spark serve --host 127.0.0.1 --port 8004   # http://ci4.localhost:8004/dashboard
vendor/bin/phpunit tests/KeycloakFlowTest.php    # Keycloak faked
```

## Rollback

Run `php spark migrate:rollback` and `composer remove deron/codeigniter4-keycloak`, then restore your login controller. Local password hashes are never deleted.
