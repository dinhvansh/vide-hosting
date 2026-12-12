# Vive Host Roadmap V2 — execution ledger

Updated: 2026-12-11. This ledger distinguishes code, local tests, CI, staging and release gates. Source roadmap: `docs/VIVE-HOST-ROADMAP-V2.md`. A task is not complete because its design exists or CI is green; its own acceptance evidence must also exist. No production rollout has been authorized or performed from this branch.

| Task | Status | Evidence / next gate |
| --- | --- | --- |
| CORE-01 | Partial | Baseline report, local QA and dependency remediation complete. CI run `48800565279` on `ff55cdd` passed all four jobs. Real Dokploy version/capability matrix is blocked because the current VPS runs FakeProvider and no Dokploy container. |
| SEC-01 | Partial | Draft threat model, ADR 0002 and bounded local container PoC committed. Security/architecture review and an isolated Dokploy build/runtime compatibility PoC remain. |
| SEC-02 | Audit finding | Read-only direct-origin probe demonstrated Cloudflare bypass on the shared VPS. Remediation depends on SEC-01 topology and must preserve unrelated live apps; admin MFA/revoke and private-management evidence remain. |
| SEC-03 | Partial | Existing API quota/ownership/resource reservation tests plus local socket-free container PoC pass. Failed provider create/cleanup now retains app and reservation until cleanup is verified; 3 failure-path tests cover hold/release. Hostile two-tenant build/runtime/network/database tests and actual provider ceilings remain. |
| OPS-01 | Partial | Added checksum-producing production backup command and restore/incident runbook. A local dump was restored into a network-isolated disposable PostgreSQL 17 container; 15 migrations and 9 users were present. Off-site encryption, isolated application health and alert drill still require staging. |
| DEP-01 | Partial | Mock HTTP contract matrix covers Dokploy adapter mapping, polling, errors, cleanup, logs and metrics; real Dokploy staging and five fixtures remain. |
| INF-01 | Partial | NodeScheduler and reconciliation tests cover reservation, drain, no-capacity and stale jobs; two workload nodes, routing/TLS and lifecycle fault tests remain. |
| SEC-04 | Partial | CI now includes a pinned Trivy High/Critical source/lockfile scan. Release gate still needs image/runtime scan, SEC-02/03, OPS-01, DEP-01 evidence and signed residual risk. |
| UX-01 | Partial | Customer portal dashboard, app detail, account/MCP and auth/recovery share a consistent visual hierarchy. Local browser smoke covered signup/login, a disposable FakeProvider app, detail, account, drawer and 390px layout. Saved-token loading now uses a stable accessible skeleton instead of flashing sign-in; guest account hides the token form; subtle drawer entry respects Reduced Motion. Frontend lint/build passed. Real Dokploy feedback, email recovery completion and full onboarding remain. |
| BILL-01 | Partial | Billing and entitlement source/tests exist; live SePay callback authenticity/replay, approved pricing and lifecycle evidence remain. |
| ENT-01–04 | Not started | Need Product Owner design partner, org/RBAC/SSO/governance decisions and phased migration/tests. |
| SCALE-01 | Not started | Conditional on measured demand and G3/G5; no scale trigger evidenced. |
| PROVIDER-02 | Not started | Optional only after an approved ADR identifies an actual Dokploy gap. |

## Gate state

| Gate | State | Missing evidence |
| --- | --- | --- |
| G0 | Partial | Real provider capability/version matrix and final clean CI on any new documentation commits. Local FakeProvider journey and current branch CI are green. |
| G1 | Blocked | Isolation and two-tenant adversarial tests, edge/origin remediation, isolated restore drill, alert drill and reviewed risk sign-off. |
| G2 | Blocked | Five real fixture deployments, two-node routing and lifecycle/fault/benchmark evidence. |
| G3 | Blocked | Approved pricing, SePay proof, support/AUP/retention and demonstrated public isolation scope. |
| G4 | Blocked | Organization/SSO/catalog/offboarding migration and tests. |
| G5 | Blocked | Immutable artifacts, approval enforcement, security scan, enterprise pilot sign-off. |
| G6 | Not applicable yet | Business demand trigger and tested scale/installer have not been established. |

The current shared VPS at `36.50.27.139` must not be used for hostile tenant tests: it runs other applications and the Vive Host backend is configured with FakeProvider. A dedicated disposable staging environment, owner decisions DEC-04 through DEC-08 when their phases arrive, and review of ADR 0002 are required to move beyond this ledger.
