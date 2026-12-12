# DEP-01 / INF-01 local contract matrix

Status: mock/provider-contract evidence only. No real Dokploy or second node was available. Date: 2026-12-11.

## Adapter contract coverage

The existing PHPUnit suite exercises `DokployProvider` through Laravel HTTP fakes while preserving the public `DeploymentProvider` boundary. It verifies:

| Capability | Test evidence | Real provider state |
| --- | --- | --- |
| Project/environment/application/domain creation and mapping | `Tests\\Unit\\DokployProviderTest::test_it_creates_and_maps_a_dokploy_application` | NOT VERIFIED |
| Compensation after incomplete application creation | `test_it_compensates_when_application_creation_fails` | NOT VERIFIED |
| Deploy polling, normalized success/failure and logs | `test_it_deploys_waits_for_completion_and_reads_logs`, `test_it_includes_provider_logs_when_a_deployment_fails` | NOT VERIFIED |
| Environment and managed PostgreSQL mapping | `test_it_syncs_environment_and_managed_postgres` | NOT VERIFIED |
| Delete ordering and provider resource cleanup | `test_it_deletes_the_application_service_before_project_metadata` | NOT VERIFIED |
| Git branch/build configuration and Railpack version | `test_it_updates_git_branch_and_build_configuration`, `test_it_configures_non_static_apps_with_a_valid_railpack_version` | NOT VERIFIED |
| Host metrics normalization and token non-disclosure | `test_it_normalizes_dokploy_host_metrics_without_exposing_monitoring_token` | NOT VERIFIED |
| Provider auth/error normalization | `test_provider_errors_are_redacted_and_normalized` | NOT VERIFIED |

FakeProvider local smoke also exercises queue dispatch and a simulated successful deployment. It does not clone/build a repository, create a container, route HTTPS, enforce a cgroup, or call Dokploy.

## Scheduler and multi-node coverage

`NodeSchedulingTest` covers assignment before provider creation, reserved CPU/RAM/disk, drain behavior, no-capacity errors, admin node transitions and safe node metadata. `DeploymentReconciliationTest` covers queued re-dispatch, stale provider recovery, missing deployment failure and log redaction. These tests are suitable for deterministic CI but cannot prove two-node routing, actual capacity, heartbeat freshness, network placement or provider cleanup.

## Real DEP-01/INF-01 acceptance still required

On a dedicated staging topology, record Dokploy version/API responses and run five pinned fixture repositories (Next.js, Node, Laravel, Python and static) through create, deploy, status, logs, restart, stop, delete, environment, database and domain operations. Repeat on two runtime nodes with drain/disable/no-capacity/provider-outage faults. Assert commit identity, idempotency, retry/reconciliation, HTTPS route, resource limits, cleanup and no cross-tenant access. A green fake/HTTP test must not be promoted to real-provider evidence.
