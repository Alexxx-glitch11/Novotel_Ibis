# DINEA Demo Deployment Preparation Plan

## Goal

Prepare a safe, reviewable Laravel 12 deployment path for DINEA using the existing `dinea_v2` migration target, TiDB Cloud TLS, Gmail SMTP, and Google OAuth. Do not connect to or modify either database during preparation.

## Constraints

- Preserve the original and existing fixed SQL files.
- Create a third SQL copy with no changes to any `INSERT` statement.
- Never import into `dinea`; do not run production migrations or seeders.
- Keep credentials in provider secret variables only; do not place them in Git.
- Preserve unrelated existing workspace changes.
- Use Koyeb's current free web instance as the proposed host, documenting its resource and ephemeral-storage limits.

## Approaches

1. **Koyeb free + TiDB Cloud + Gmail SMTP.** No-cost web instance and uses the already selected database provider. It is resource constrained and has no persistent volume, so local uploads require an external object store for durable demo behavior.
2. **Railway.** Familiar from the existing demo URL, but not treated as a guaranteed free long-term host.
3. **VPS.** Most control and persistent storage, but not free.

Proceed with Koyeb preparation because the request prioritizes a free demo. Document persistent uploaded-file storage as a deployment prerequisite/limitation rather than silently implying Koyeb's local disk is durable.

## Work

1. Validate the SQL pair: INSERT equality, schema objects, keys, foreign keys, charset statements, and AUTO_INCREMENT values.
2. Write a new TiDB-ready SQL copy that omits only the session charset/collation restore statements that reintroduce Windows `cp850`.
3. Harden container startup so migrations are opt-in, demo seeding never runs at startup, and the DB readiness probe honors TLS CA and certificate verification.
4. Update deployment examples with DINEA branding, `dinea_v2`, secure cookies, TiDB TLS, SMTP, and Google OAuth variable names, without credentials.
5. Ignore local database backups and document Koyeb, TiDB, Gmail, OAuth, domain, storage, and final manual steps.
6. Perform static checks only; do not run tests, imports, migrations, seeds, or external deployments.

## Completion criteria

- New SQL file differs from the fixed source only by an explanatory comment and removal of the three client-session restore statements; all INSERT statements are byte-identical.
- Docker startup cannot alter the target database unless explicitly enabled in deployment variables.
- Example configuration contains names/instructions only, never real secrets.
- Deployment guide clearly separates prepared configuration from provider actions that still require account access or credentials.
