# OPS-01 backup, restore and incident runbook

Status: local implementation and procedure; restore and alert drills require a dedicated staging environment. No production restore was run.

Local drill on 2026-12-11: dumped the disposable `vive-qa` PostgreSQL database, copied the custom-format dump into a separate PostgreSQL 17 container with `--network none`, restored into a new empty database and queried 15 migration records and 9 users. The container and temporary dump were removed. This proves the local control-plane dump is structurally restorable; it does not prove application readiness, tenant data recovery, off-site storage or production RPO/RTO.

## Backup artifact

The production Compose `backup-postgres` maintenance service creates a PostgreSQL custom-format dump and a same-basename `.sha256` file with mode `0600` under the host `backups/` directory. The checksum is generated inside the backup container before it exits. Keep this directory outside the public web root, encrypt it at rest, copy it to separate off-site storage with separate credentials, and retain only according to the approved policy.

Run after confirming the stack is healthy:

```bash
docker compose --env-file .env.production -f docker-compose.production.yml --profile maintenance run --rm backup-postgres
```

Verify an artifact without connecting to the application database:

```bash
cd backups
sha256sum --check postgres-YYYYMMDDTHHMMSSZ.sha256
```

The file name and checksum are evidence of integrity only. They do not prove the backup is restorable.

## Isolated restore drill

Use a disposable PostgreSQL instance or isolated staging VM with no route to production. Never point a restore command at the live control-plane database. Copy the dump and checksum into the isolated host, verify the checksum, then restore into a newly created empty database:

```bash
sha256sum --check postgres-YYYYMMDDTHHMMSSZ.sha256
createdb -h 127.0.0.1 -U restore_operator vive_restore_drill
pg_restore --clean --if-exists --no-owner \
  -h 127.0.0.1 -U restore_operator -d vive_restore_drill \
  postgres-YYYYMMDDTHHMMSSZ.dump
psql -h 127.0.0.1 -U restore_operator -d vive_restore_drill \
  -c 'select count(*) from migrations;'
```

Record checksum, dump timestamp, restore duration, migration count, application health/readiness and cleanup. Delete the disposable database and temporary credentials after the drill. A passing restore drill requires both checksum and application-level health evidence.

## Incident response

1. **Contain:** suspend affected users/apps, stop deployments, disable public origin access if safe, preserve request IDs and provider/audit logs. Do not delete evidence.
2. **Rotate:** revoke exposed API/MCP tokens, rotate provider/SMTP/registry/DB credentials and `APP_KEY` only under a reviewed migration plan. Do not paste secrets into tickets or logs.
3. **Assess:** identify tenant scope, time window, affected domains, logs, backups and provider resources. Treat customer source and logs as untrusted input.
4. **Recover:** restore into isolation first, validate migrations and health, then obtain explicit operator approval before any production recovery. Reconcile deployments only after provider resource state is known.
5. **Communicate and learn:** record owner, timeline, impact, containment, residual risk and corrective tests. Re-run the relevant negative test before closing the incident.

## Alert drill requirements

Before G1, configure alerts for disk pressure, OOM/restarts, CPU saturation, queue age, stale scheduler heartbeat, failed backups, checksum mismatch and origin reachability. Use a staging-only alert destination and exercise one synthetic failure per alert; record delivery latency and acknowledgement. This runbook does not claim those alerts are configured on the shared VPS.
