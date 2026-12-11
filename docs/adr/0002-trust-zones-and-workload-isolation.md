# ADR 0002: Trust zones and workload isolation

## Status

Proposed for security/infrastructure review. No production rollout authorized by this ADR.

## Context

Vive Host accepts repositories whose install/build/runtime code can be arbitrary. The current modular monolith and Dokploy adapter are retained. The control plane stores user data and provider credentials; Docker-level app resource settings alone do not establish a security boundary for unknown customer code. CORE-01 verified the fake provider and local API, not real Dokploy isolation.

## Proposed decision

1. Run portal/API/PostgreSQL/Redis/admin access on a control-plane host or VM separate from hosts that build or run customer code. Connect Laravel to the Dokploy management API through a private, authenticated management path. Do not expose DB/Redis, Dokploy admin, Docker API or SSH as public application endpoints. Restrict origin ingress to the approved edge path; test direct-IP bypass.
2. Separate transient build workers from both control plane and tenant runtime. Builds must not mount the host Docker socket or inherit Dokploy/control credentials. Use a disposable VM/microVM or another independently tested isolation mode with bounded CPU, memory, PIDs, disk, time and egress. Pin source commit and artifact identity before promotion.
3. Place each tenant runtime and database in a network/storage boundary that denies other tenants and control-plane endpoints by default. Enforce the account entitlement at API admission and the actual host/container layer. Reservations remain until provider deletion is confirmed.
4. Keep `DeploymentProvider` and `DokployProvider` contracts. If current Dokploy cannot launch a workload within the chosen isolation boundary, return a documented unsupported capability or restrict deployment to trusted internal repositories. Do not report a successful deployment or open external beta by substituting an unisolated path.
5. Use a distinct backup/observability zone with least-privilege credentials, encrypted off-site copies and restore drills. Admin access requires private management access, MFA and auditable break-glass handling before public beta.

## Alternatives to test

- Docker hardening on the same host reduces accidental privilege but is insufficient evidence against hostile build scripts, kernel escape or access through the host daemon.
- A separate Docker host with private networking improves blast radius, but build jobs still need a socket-free sandbox and runtime tenant separation.
- VM/microVM per build or tenant offers a stronger boundary at additional cost and operational complexity. Measure Dokploy compatibility, performance and cleanup in staging before selection.

## Compatibility and rollout gates

SEC-01 staging PoC must record the Dokploy version, API endpoint behavior, build/runtime isolation mode, denied socket/metadata/control access, resource exhaustion behavior, cleanup and failure codes. SEC-02/03 may implement the chosen topology only after review. G1 requires adversarial two-tenant tests and backup/edge evidence; this ADR alone does not pass it. Rollback of a staged PoC is deletion of its isolated fixtures and networks after verifying provider resources are gone. Existing production remains unchanged.
