# Vive Host — CORE-01 Re-baseline & Technical QA

Date: 2026-12-11 (Asia/Ho_Chi_Minh). Scope: local checkout and disposable Docker Compose project `vive-qa`; no production deployment or production data changes.

## Baseline and method

- Before edits, the checkout was clean on `chore/rebaseline-qa`, tracking `origin/docs/roadmap-v2` at `c3c104d28e690f826e461a9baaf70b59a601201f`. `origin` is `https://github.com/dinhvansh/vide-hosting.git`. The roadmap branch adds `docs/VIVE-HOST-ROADMAP-V2.md` to code baseline `2b78deb2adb492887c6b0e4a516a3fec3beac2d5` on `master`.
- Read `README.md`, all `vibe-hosting-spec/` files (README and 01–16), roadmap V2, and applicable repository instructions. Architecture and Dokploy provider were not changed.
- Windows host: Node 24.11, PHP 8.4.24, Docker Desktop Linux engine. Local Compose uses `FakeDeploymentProvider`. The production Docker image excludes test files and dev dependencies, so the existing tests and Composer dev dependencies were copied/installed **only inside the disposable local QA container**. For a faithful test run, explicit `APP_ENV=testing`, SQLite in-memory, array cache/session, and sync queue were passed to the container; the Compose defaults otherwise override `phpunit.xml` and cause misleading PostgreSQL/Redis failures. Tests were run as root in this disposable container because the production image has unwritable test log/cache paths for its default user.

## Verification results

| Check and command | Result | Evidence / limit |
| --- | --- | --- |
| `docker compose -p vive-qa up -d --build` | PASS | Frontend, backend, worker, notification-worker, scheduler, PostgreSQL and Redis running; backend/PostgreSQL healthy. Backend and frontend images built locally. |
| `php artisan migrate:status`, `php artisan db:seed --force` in local backend | PASS | Migrations applied and local seed completed. |
| `GET /api/v1/health/ready`, `pg_isready`, Redis `PING` | PASS | API returned 200; local DB and Redis responsive. Fake provider does not establish Dokploy readiness. |
| `php artisan test --compact` with explicit test env | PASS with warnings | 418 assertions; PHPUnit reported 104 warnings and 1 ordinary pass. First run with Compose env failed 2 tests because PostgreSQL/Redis settings leaked into tests; a non-root SQLite run failed 7 tests on log/cache permissions. Corrected disposable-container run exited 0. These are test-harness reproducibility gaps, not proof that all runtime behavior works. |
| `vendor/bin/pint --test` | PASS | 151 PHP files. |
| `composer audit --no-interaction` | FAIL | 59 advisories across 11 locked packages: `guzzlehttp/guzzle`, `laravel/framework`, `laravel/mcp`, `league/commonmark`, `nesbot/carbon`, `symfony/http-foundation`, `http-kernel`, `mailer`, `mime`, `routing`, `yaml`. Severity and applicability require triage; CI backend job will fail. |
| Frontend `npm ci`, `npm run lint`, `npm run build` | PASS | Next.js 16.3.4 production build compiled and generated 34 routes. Lint exited 0. |
| Frontend `npm audit --audit-level=high` | FAIL | 13 findings: 7 moderate, 4 high, 2 critical. Includes vulnerable Next.js 16.3.4, `sharp`, `source-map-js`, `zod`, and build-tool transitive packages. CI web job will fail. |
| MCP `npm ci`, `npm run typecheck`, `npm run build` | PASS | TypeScript compiler and build exited 0. |
| MCP `npm audit --audit-level=high` | FAIL | 10 findings: 4 moderate, 4 high, 2 critical, including SDK/Zod and transitive packages. CI web job will fail. |
| `docker compose config --quiet`; production compose config with dummy values; Caddyfile validation | PASS | Syntax/config only. No production preflight or network routing test. |
| Local HTTP/API smoke | PARTIAL PASS | `/vi`, `/en`, `/vi/dashboard`, `/vi/admin`, `/vi/forgot-password` returned 200. New user registration and `/me`, empty `/apps`, admin login and `/admin/system/overview`, forgot-password response succeeded. HTTP 200 for admin does **not** verify its rendered browser flow. |
| Playwright browser smoke | PARTIAL PASS | VI landing rendered; clicking EN changed route and copy. Registration with a disposable local user opened the dashboard; logout and login returned to the same user's dashboard. Email verification, reset completion, admin browser flow, quota limits and application deploy were not exercised. |
| MCP stdio runtime | PASS (read-only smoke) | SDK client connected to built server, listed 11 tools, and `projects.list` returned `[]` against the local API with a disposable user token. Mutating tools and revocation were not exercised. |
| Dokploy contract, five framework fixtures, real email delivery, payment, domain/TLS, cross-tenant isolation, backup restore | NOT RUN | Need isolated staging, controlled credentials and dedicated test fixtures; none can be inferred from FakeProvider or source. |
| Fresh GitHub Actions CI | NOT RUN | Workflow exists in `.github/workflows/ci.yml`; local audit gate failures predict red CI. Do not claim CI PASS or G0 PASS. |

## Source versus exercised behavior

| Capability | In source | Exercised in this QA |
| --- | --- | --- |
| Next.js VI/EN pages and admin/dashboard components | Yes | Build, HTTP 200, browser language switch and user dashboard auth flow. Admin browser flow not proven. |
| Laravel auth, quota, ownership, admin, email/reset routes | Yes | Register/login/logout in browser; `/me`, apps list, admin overview and forgot response via API. Email receipt/reset completion and quota boundaries not proven. Existing automated tests passed in isolated test env. |
| PostgreSQL, Redis, queue workers, scheduler | Yes | Containers/health/migrations/seed ran. Actual queue delivery and failure recovery not end-to-end tested. |
| MCP stdio gateway | Yes | Tool discovery and one local read call. Sensitive write tools not tested. |
| Dokploy provider and node scheduler | Yes | Source and existing tests only. No real provider contract or multi-node runtime evidence. |
| Security boundaries for untrusted tenant code | Roadmap design, partial controls in source | No hostile-tenant staging or infrastructure isolation proof. |

## Issues and release blockers

| Priority | Issue / evidence | Suggested owner and acceptance evidence |
| --- | --- | --- |
| P0 | Dependency gates fail in all three package areas; Next.js 16.3.4 has Critical advisories. | Dependency/security owner: upgrade within compatibility constraints, review each advisory applicability, rerun all audit/test/build/CI gates, record residual risk. Do not force major upgrades without regression tests. |
| P0 | Public untrusted workload isolation and control-plane separation are unproven; current local provider is fake. | Infrastructure/security owner: SEC-01 threat model, trust-zone ADR and compatibility PoC; then SEC-02/03 enforcement and hostile two-tenant tests before external beta. |
| P0 | G0 requires fresh green CI and complete local user journey; neither is evidenced. | QA owner: fresh CI run and reproducible browser/API checks for signup/login/email/reset, VI/EN, user/admin, ownership/quota, and MCP with recorded results. |
| P0 | Existing landing page uses “Open Beta” and makes isolation/security claims not supported by this baseline. | Product/security owner: align public claims with verified capabilities before release; review copy against G0/G1 evidence. |
| P1 | Test harness in production Compose container inherits PostgreSQL/Redis and lacks test files/dev dependencies; initial 2 failures and non-root permission failures were environment artifacts. | Backend/CI owner: document or provide reproducible isolated test runner; demonstrate same result locally and in CI without mutating the running app DB. |
| P1 | Real Dokploy API version/capability, 5 fixture deployments, retry/reconciliation, lifecycle and multi-node routing are untested. | Provider/QA owner: DEP-01 staging contract matrix and E2E logs after SEC-03 isolation controls. |
| P1 | SMTP delivery/reset completion, admin MFA/token revoke, edge/origin policy, off-site restore and operational alerts lack runtime evidence. | Security/operations owner: staging tests, network probes, restore drill and incident runbook under SEC-01/02 and later tasks. |
| P2 | Build time and peak RAM were not captured systematically; browser coverage is limited to language switch and user auth. | QA owner: capture reproducible build metrics and browser screenshots/traces for remaining journeys in a follow-up baseline run. |

## CORE-01 acceptance and gate

This report supplies the SHA, command/results matrix, source/runtime distinction, prioritization and SEC-01 proposal required by CORE-01. **G0 remains FAIL / not accepted** until fresh CI passes, the full local user/admin journey is recorded, and unresolved P0 dependency/security findings are addressed or explicitly dispositioned. Passing tests with FakeProvider is not evidence of production readiness.

### Follow-up on the same branch (2026-12-11)

The table above is the immutable finding for the original `c3c104d` baseline. A later local remediation updated only dependency manifests/lockfiles: frontend Next.js and `eslint-config-next` 16.5.1, MCP SDK 1.32.2 and Zod 4.6.7, plus compatible Composer lockfile updates (Laravel 13.46.0, Symfony 8.2.1 and transitive fixes). No application module, architecture or Dokploy provider code was rewritten. The 104 PHPUnit warnings came from the production container lacking `/app/.env`; copying `.env.example` into the **disposable QA container** removed them. CI already creates `.env` before tests.

| Recheck after updates | Result |
| --- | --- |
| Backend `php artisan test --compact` with the explicit isolated test env and local `.env` fixture | Exit 0; 105 passed, 418 assertions, 0 warnings. |
| Backend `vendor/bin/pint --test`, `composer audit --no-interaction` | Exit 0; 151 files; no advisories. |
| Frontend `npm audit --audit-level=high`, lint, build | Exit 0; 0 vulnerabilities; Next.js 16.5.1 built 34 routes. |
| MCP `npm audit --audit-level=high`, typecheck, build, stdio read smoke | Exit 0; 0 vulnerabilities; 11 tools listed and `projects.list` returned an empty local account result. |
| Docker image builds for backend, frontend and MCP | Exit 0 for all three. |
| Rebuilt local Compose stack and smoke | Exit 0; seven containers running; API readiness and frontend `/vi` returned 200. |
| Local account and email journey | PASS with log mailer: registration, signed email verification, forgot/reset, old token rejected (401), new password login. This does not test external SMTP delivery. |
| Local admin browser | PASS: admin logged in through dashboard and reached `/vi/admin`, which showed local user/app/node counts and explicitly identified the fake provider. |
| Quota/ownership checks | PASS: first app created, second app rejected (422), unrelated user read rejected (404). |
| MCP scoped token write/read/revoke | PASS: `projects.create`, `projects.list`, `projects.get`; revoked token rejected (401). Other sensitive MCP tools not exercised. |
| FakeProvider deployment/worker | PASS within simulation: queued deployment was processed by `ExecuteDeployment` and reached `RUNNING`; no actual repository was built or served. |
| GitHub Actions CI on `ff55cdd` | PASS: workflow run `48800565279` completed successfully. Subsequent documentation-only commits require their own CI result. |
| Trivy 0.77.0 tracked-source scan on `ff55cdd` | PASS within scope: pinned image digest `sha256:6c905f47039ccead7e05e9c452b9a880e02d5a410d7eb6b70fa71fd9f7f54a36`; `fs --scanners vuln,secret --severity HIGH,CRITICAL` found 0 vulnerabilities in the three lockfiles and no reported High/Critical secrets. Dev dependencies, built images and running host were not covered. |

This closes the observed package-audit blocker and most local G0 journey gaps, but the original baseline findings remain historical evidence. Real Dokploy contract/capability checks and hostile tenant tests are still required for later gates. External mail delivery and production routing were not tested.

Read-only VPS inspection on 2026-12-11 found `/opt/vide-hosting` still at `master @ 2b78deb2`, with existing local frontend changes and deployment files left untouched. The running backend reports `services.deployment_provider = fake`, `services.dokploy.url` empty, and no Dokploy container appeared in `docker ps -a`. The host also runs unrelated applications. This is direct evidence that the current VPS cannot serve as a real-provider or hostile-tenant isolation test environment; do not deploy the updated branch there as part of CORE-01.

Read-only external network probes found `vibe.beeskybase.com` resolves to Cloudflare and normal HTTPS returns `Server: cloudflare`, but `curl --resolve vibe.beeskybase.com:443:36.50.27.139 https://vibe.beeskybase.com/ -I` reached the origin and returned `Server: openresty` with the same `/vi` redirect. Thus the public origin currently accepts a direct HTTPS path that bypasses Cloudflare. TCP 22/80/443 were reachable; 3000/5432/6379 were not reachable from this client. This is a P0 SEC-02 origin-protection gap; no firewall change was made on the shared VPS.

## Proposed SEC-01 scope (next task)

1. Map assets, entry points and trust boundaries for API, browser, MCP, GitHub/webhooks, Dokploy, build jobs, tenant runtime, DB/Redis, backups and administrator access. Record threat scenarios: SSRF, tenant escape, secret exfiltration, proxy-header spoofing, token misuse, replay, dependency/image compromise and resource exhaustion.
2. Write an ADR for edge/control/build/runtime/backup zones and the minimum control-plane separation before outside users. Preserve the current provider boundary; specify capability errors rather than fake success.
3. Run a bounded staging PoC for one candidate build/runtime isolation mode with Dokploy compatibility: no host Docker socket or control credentials in tenant workloads, blocked metadata/control endpoints, egress restrictions, and enforced CPU/memory/PID/disk/time limits. Record negative tests and cleanup behavior; do not deploy it to production in SEC-01.
4. Produce a risk register with owners and acceptance tests feeding SEC-02/03. SEC-01 passes when the threat model and ADR are reviewed and the PoC has reproducible evidence; it does not itself satisfy G1 or authorize public beta.
