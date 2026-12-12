# Customer portal UI refresh — local QA

Date: 2026-12-12. Scope: customer portal only; local `vive-qa` Compose stack with `FakeDeploymentProvider`. No production deployment.

## Acceptance criteria

| Criterion | Result | Evidence / limit |
| --- | --- | --- |
| Dashboard prioritizes applications and deploy action over billing; billing CTA does not overlap quota text | PASS | Desktop and 390px browser screenshots reviewed after the preceding dashboard refresh. |
| Application detail shows status, source, branch/framework, actions and tabs with consistent hierarchy | PASS | Local FakeProvider app created through the portal and app detail inspected at desktop and 390px. Provider status is simulated. |
| Account/MCP page keeps profile, token creation and long token names readable on mobile | PASS | Local account page inspected at 390px; wrapping was corrected after a long browser-generated token name exposed the problem. Token creation/revocation was not repeated in this visual pass. |
| Auth and recovery pages share the same visual system and visible focus treatment | PARTIAL | Login was exercised in browser; recovery completion and email delivery were not run. |
| No native select is introduced; frontend lint and production build pass | PASS | `rg -n '<select|</select>' frontend/src --glob '*.tsx'` returned no match; `npm run lint` and `npm run build` exited 0. |
| CI passes for the submitted SHA | PENDING | Record the GitHub Actions run for the final commit before treating this branch as CI green. |

The browser checks used disposable local account/app data. They demonstrate layout and basic navigation, not a real Dokploy deployment, public tenant isolation, or release readiness.
