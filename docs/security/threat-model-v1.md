# Vive Host security threat model v1 — SEC-01

Status: Draft for architecture/security review. Date: 2026-12-11. Baseline: `chore/rebaseline-qa` after CORE-01. This document is a test plan and risk register, not a claim of isolation or production readiness.

## System, assets and trust boundaries

Vive Host is a Laravel control plane with PostgreSQL, Redis, a Next.js portal, an MCP stdio client, workers and a `DeploymentProvider` adapter. The production adapter calls Dokploy; local tests bind `FakeDeploymentProvider`. The Laravel database owns users, authorization, quotas, audit and resource mapping. Dokploy owns deployment operations. These are separate trust domains even when currently placed on one VPS.

| Zone | Assets and entry points | Trust boundary / required check |
| --- | --- | --- |
| Public edge | DNS, TLS, browser, custom domains, proxy headers | Only accepted Host/proxy values may reach portal/API; origin access and non-HTTP ports require independent controls. |
| Control plane | Laravel API, admin, PostgreSQL, Redis, queue, `APP_KEY`, provider token | No tenant code, build job or public network path may read credentials or connect directly to DB/Redis/admin. |
| MCP client | Bearer token in a local AI client, 11 stdio tools calling the API | Treat client/tool input as untrusted. API must enforce actor, ability, ownership and quota; revoke and expiry must work. |
| Provider management | Dokploy API, `x-api-key`, server IDs and application mappings | Allow only control plane to call it. Responses and logs are untrusted; never return the provider key. |
| Build | GitHub repository, dependencies, build commands, image registry and temporary files | Customer source and package scripts are arbitrary code. Build needs separate credentials, socket-free isolation, bounded time/resources and controlled egress. |
| Tenant runtime/data | App containers, customer env values, app DB, logs, volumes and domains | Separate tenants and their data. Enforce CPU, memory, PIDs, disk, network and lifecycle deletion at the runtime, not just in metadata. |
| Recovery/operations | Backups, monitoring, SSH, incident access | Separate credentials and off-site encryption; prove restore and limit operator access. |

The proposed production Compose file has a private `control` network and distinct `edge`/`egress` networks, but a network definition alone does not prove tenant isolation. It places the API and Dokploy workload path on the same host unless infrastructure is separated. Read-only inspection of the current VPS on 2026-12-11 found the running backend configured with the **fake provider**, no Dokploy URL and no Dokploy container; it also hosts unrelated applications. This VPS is not suitable for a hostile-tenant staging PoC. `DokployProvider` sets CPU/memory and a Swarm nproc ulimit at application creation; disk enforcement, build resource limits and tenant network boundaries have not been verified against a real Dokploy installation. `StoreApplicationRequest` restricts repository URLs to HTTPS GitHub paths; repository contents and dependencies remain untrusted. `DomainService` checks a feature flag and calls the provider, but ownership proof for a custom domain is not visible in that service.

Local SEC-03 follow-up: `ApplicationService` now retains a failed application and its node reservation when provider creation or cleanup fails. After successful provider cleanup following environment setup failure, it releases the reservation and removes the local record. This is deliberately conservative: an ambiguous provider-create failure may leave a `FAILED` app consuming account and node capacity until an operator confirms remote cleanup. A future reconciliation command and provider resource inventory must make this recoverable without guessing; real Dokploy behavior is still unverified.

## Threats and required evidence

| ID | Scenario / impact | Existing source control or uncertainty | Required negative test / owner | Priority |
| --- | --- | --- | --- | --- |
| T01 | Build or runtime reaches Docker socket, host filesystem or control credentials; host takeover | Specification forbids these mounts; real provider deployment has no isolation evidence | Launch hostile fixture on isolated staging; attempts to read socket, host paths and env secrets must fail. Infrastructure/security | P0 |
| T02 | Tenant A reads tenant B app, DB, env, logs or network | API ownership checks and tests exist; runtime boundary untested | Two independent tenants attempt cross-account API/MCP access and direct network/data access. Backend + infrastructure | P0 |
| T03 | Repository install/build scripts exhaust CPU, RAM, PIDs, disk or queue time | API quota and app limits exist; build/runtime hard limits unproven | CPU/memory/fork/disk/time fixture; observe enforced limits and cleanup, no control-plane outage. Infrastructure | P0 |
| T04 | Build/runtime SSRF to metadata, private control services, Dokploy or webhook endpoints | GitHub URL regex narrows the initial repo URL; arbitrary code can issue network requests | From both build and runtime, probe metadata/control/Dokploy addresses; deny and log. Infrastructure | P0 |
| T05 | API/MCP token stolen or over-scoped; admin operation abuse | Tokens are hashed, scoped and revocable in source; MCP tool names and sensitive actions need runtime test | Token expiry/revocation tests; compromised scoped token cannot invoke admin/other tenant; MFA/step-up for admin. Backend/security | P0 |
| T06 | Spoofed Host/X-Forwarded headers, origin bypass or custom-domain takeover | Read-only probe on 2026-12-11 confirmed direct HTTPS access to the shared origin using `--resolve` while normal DNS traversed Cloudflare. Custom-domain ownership proof is not demonstrated | Block direct origin for protected hostnames with an ingress design that preserves unrelated apps; probe direct IP, forwarded headers and DNS ownership after staging rollout. Edge/backend | P0 |
| T07 | Malicious provider response/log causes secret disclosure or confused lifecycle | Provider normalizes some errors and logs; real contract/version not pinned by evidence | Fake malformed/error responses plus real staging contract; assert no secret in API, MCP, audit, UI/logs. Provider/QA | P1 |
| T08 | GitHub webhook replay or wrong commit is deployed | No verified end-to-end webhook/commit pin evidence in CORE-01 | Signature, replay window, idempotency and commit SHA fixture tests. Provider/backend | P1 |
| T09 | Dependency or image compromise reaches control plane | Lockfile audits were initially red and then remediated locally; image/secret scan not run | Fresh CI audit, image/secret scan with pinned tools and triage; verify provenance. Security/CI | P0 |
| T10 | Backup absent, readable by tenant, stale or unrestorable | Backup command exists; off-site encryption and restore drill not tested | Isolated restore with checksum and access-denial test; measure RPO/RTO. Operations | P0 |
| T11 | Payment callback or privilege transition grants entitlement incorrectly | SePay paths and tests exist; external callback authenticity not tested live | Sandbox signed/forged/replay callbacks and reconciliation test before paid release. Billing/security | P1 |

## SEC-01 acceptance criteria

1. Security and infrastructure reviewers approve an asset/flow diagram and this risk register; each P0 has an owner, decision and negative test.
2. ADR 0002 selects a trust-zone design while preserving the Laravel `DeploymentProvider` boundary and Dokploy as the current adapter. Unsupported isolation capability fails closed; no fake success.
3. A disposable local container PoC demonstrates socket absence, read-only root, non-root execution and denied egress; its evidence and limits are in `docs/qa/isolation-poc.md`.
4. A **separate** Dokploy staging compatibility PoC runs hostile build/runtime fixtures and validates no control network/socket/secret access, limits and cleanup. Until this is run, SEC-01 remains partially verified and G1 is blocked.

No production credentials or production workload changes are required for this document. Decisions about the actual isolation technology and provider compatibility require staging measurements.
