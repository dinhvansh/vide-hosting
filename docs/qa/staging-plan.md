# Dedicated staging plan for SEC-01 through G2

Status: proposed, not provisioned. Date: 2026-12-11. The shared VPS `36.50.27.139` contains unrelated live applications and Vive Host currently uses FakeProvider there. Do not run hostile fixtures or install Dokploy into that host for this test.

## Minimum topology

| Node | Initial planning size | Purpose and boundary |
| --- | --- | --- |
| `stage-control` | 2 vCPU, 4 GB RAM, 40 GB SSD | Vive API/portal, PostgreSQL/Redis, Dokploy UI/API. Private management access; no customer build/runtime. |
| `stage-build` | 4 vCPU, 8 GB RAM, 80 GB SSD | Disposable build isolation PoC and registry push. No Vive control credentials or control network access from build processes. |
| `stage-runtime-1` | 4 vCPU, 8 GB RAM, 80 GB SSD | First tenant runtime host; customer app/database fixtures only. |
| `stage-runtime-2` (required for G2) | Same as runtime-1 | Multi-node scheduler, routing, drain/fault and capacity tests. |

These are sizing assumptions for small fixtures, not capacity or price commitments. Choose a VPS provider with private networking, upstream DDoS policy, snapshots and firewall controls. Record actual region, CPU architecture, kernel, Docker and Dokploy versions before testing. Use a separate staging DNS zone and wildcard domain; never reuse production cookies, API keys, provider token, DB dumps, registry credentials or payment credentials.

Dokploy documents [remote deploy servers](https://docs.dokploy.com/docs/core/remote-servers) and a [separate build server](https://docs.dokploy.com/docs/core/remote-servers/build-server). Its build server applies to Applications, not Docker Compose, and requires a registry for cross-server deployment. This is a compatibility lead, not proof that customer build scripts are sandboxed. The build process must still pass the socket, secret, egress and resource tests in `docs/security/threat-model-v1.md`.

## Provisioning and security sequence

1. Create the dedicated VMs, private management network and staging DNS. Use distinct SSH keys and a non-root operator account with controlled sudo; put SSH/Dokploy admin behind VPN or a private access gateway. Record provider DDoS escalation contact and allowed ports.
2. Pin OS and Dokploy versions. Install Docker/Dokploy only on staging; configure a private registry with per-node scoped credentials. Keep control DB/Redis bound to private networks. Probe public IPs to verify management and database ports are closed.
3. Connect Dokploy to remote runtime and build nodes. Record endpoint/version responses for every method used by `DokployProvider`; mark unsupported operations explicitly. Never copy the production `APP_KEY`, provider token or user data.
4. Run five harmless fixture repos (Next.js, Node, Laravel, Python, static) with pinned commits. Record build time, peak memory/disk, deployment status, logs, HTTPS route, restart/stop/delete and reconciliation after failures.
5. On the isolated staging nodes only, run bounded hostile fixtures from two tenant identities: attempt socket/host/control/metadata/other-tenant access, excessive CPU/RAM/PIDs/disk/egress, and provider/API failure paths. Abort on evidence of cross-boundary access, preserve logs, and remove all fixtures after provider resource deletion is verified.
6. Run an isolated backup restore and edge/origin bypass test, then review the risk register. G1/G2 remain blocked until results and residual risks are signed off.

## Required handoff inputs

Dedicated VPS IPs and SSH access, staging DNS delegation, private network/firewall capability and a registry choice. These are needed to turn the proposed topology into tests. No purchase, DNS change or production deployment was made by this plan.
