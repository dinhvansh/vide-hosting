# SEC-01 disposable container isolation PoC

Date: 2026-12-11. Environment: local Docker Desktop Linux engine. Image: `busybox:1.37` (`sha256:a7dbc319b1438115a207e11930dc4bb3e643dcb3ec0bdd694bb36cd8fad289ec`). No Dokploy or production server was involved.

Command (run in a local shell; no secrets are passed):

```sh
docker run --rm --network none --read-only \
  --tmpfs /tmp:rw,noexec,nosuid,size=8m --user 65534:65534 \
  --cap-drop ALL --security-opt no-new-privileges:true \
  --pids-limit 32 --memory 128m --cpus 0.5 busybox:1.37 sh -ec '
    test ! -e /var/run/docker.sock && echo socket_absent=PASS
    test ! -e /run/secrets && echo secrets_absent=PASS
    if touch /root-write-test 2>/dev/null; then exit 1; else echo root_readonly=PASS; fi
    touch /tmp/write-test && echo tmpfs_write=PASS
    if wget -q -T 2 -O /dev/null http://1.1.1.1 2>/dev/null; then exit 1; else echo egress_blocked=PASS; fi
  '
```

Observed exit code 0; all five markers printed `PASS`. The flags configure CPU, memory and PID ceilings, but this command did not stress those ceilings. `--network none` proves only this container's egress was absent; a real application will need ingress and scoped egress. There was no test of kernel escape, cross-tenant storage/network, Dokploy compatibility, build process, host socket use by Dokploy, or cleanup after failed provider operations. Do not use this PoC as G1 evidence.

Next staging test: pin Dokploy version, deploy an intentionally hostile but non-destructive fixture on a dedicated workload host, probe socket/metadata/control/other-tenant paths, exhaust each resource within a bounded budget, verify cleanup and audit logs, then repeat with two tenant identities. Keep staging isolated from production control-plane credentials and data.
