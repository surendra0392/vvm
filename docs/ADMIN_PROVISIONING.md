# Administrator provisioning

Run `php artisan admin:create` interactively after migrating and seeding the intended environment. Enter the approved name and email, select an existing role and status, then provide the password twice using hidden input. Use a secure operator session. No password flag is supported. Duplicate email, including a soft-deleted identity, is rejected. Creation, role grant and the provisioning audit record commit together.

Use an approved administrator identity. The company contact email is public and should be used as an administrator identity only when explicitly approved. To automate future deployment, use an approved secret manager and an audited provisioning channel with a protected secret input. Avoid shell arguments, command output and committed configuration for credentials.

A first sign-in for a Super Administrator or Administrator opens the enrollment workflow. Provisioning was verified on disposable fixtures. A real administrator email was not supplied.
