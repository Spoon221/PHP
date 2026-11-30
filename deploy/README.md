# CI/CD

GitHub Actions runs the PHP tests and Vite build for pull requests and pushes to `main`. A successful push to `main` deploys the exact tested commit to:

https://php-ipogorenko.178-72-166-157.sslip.io/

Manual runs deploy only when started from `main`.

## GitHub configuration

The repository requires one Actions secret: `DEPLOY_SSH_KEY`. It contains a separate Ed25519 private key for the `phpdeploy` account. Never commit this key. The server host key is pinned in the workflow.

The deployment key cannot open a shell, forward ports, or access root. Its forced command accepts only an artifact upload or deployment for a 40-character commit SHA. The account can reload PHP-FPM through one specific sudo rule.

## Server layout

- `/var/www/php-console-deploy/releases/<commit>`: immutable application source, vendor dependencies and built frontend.
- `/var/www/php-console-deploy/current`: active release symlink used by nginx.
- `/var/www/php-console-deploy/backups`: SQLite backup taken before each migration.
- `/var/www/php-console/.env`: existing production settings and application key, preserved across releases.
- `/var/www/php-console/storage`: persistent storage.
- `/var/www/php-console/database/database.sqlite`: persistent database.
- `/usr/local/bin/php-console-ci`: root-owned forced SSH command, installed from `ssh-entrypoint.sh`.
- `/usr/local/libexec/php-console-release`: root-owned deployment script, installed from `release.sh`.

Tests and frontend compilation run on GitHub, not on the production server. Production dependencies are included in the artifact. The deploy script runs migrations and Laravel optimization, atomically switches the current symlink, reloads PHP-FPM and checks `/up` and `/login`. Failed health checks restore the previous code release. Migrations should remain compatible with the previous release: the database is not automatically restored because that could discard new user data.

Server scripts are installed separately by an administrator. Editing them in a commit does not replace the root-owned copies. Keep at least the current and previous releases when cleaning old releases; preserve database backups according to your retention needs.

To inspect the active version:

```sh
cat /var/www/php-console-deploy/current/REVISION
```
