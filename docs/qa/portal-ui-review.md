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

## Loading and motion follow-up (2026-12-12)

| Criterion | Result | Evidence / limit |
| --- | --- | --- |
| Saved-token dashboard reload shows a stable loading state without flashing the sign-in form | PASS | Delayed `/api/v1/me` by 5 seconds in local browser; skeleton `role=status` was present and sign-in heading count was zero during the delay. |
| App detail and account show loading layout until initial API calls finish | PASS in source/build | Both use the shared loading component; app detail normal route and account guest state were browser checked. A throttled app-detail/account capture was not run. |
| Guest account route does not show a nonfunctional token form | PASS | Fresh browser session showed only the sign-in link and message. |
| Drawer entry is subtle and reduced-motion users do not see looping shimmer | PASS | CSS entry animation is 180–220 ms. Browser emulation with `prefers-reduced-motion: reduce` reported the shimmer duration as `0.01 ms`; the existing global reduced-motion rule also limits iterations. |
| Frontend lint/build and final branch CI | PENDING CI | Local lint and production build passed; check GitHub Actions for the final commit. |

These checks cover perceived loading behavior on the local API. Network latency in real Dokploy and production edge routing remains unmeasured.

Route-level `loading.tsx` fallbacks were also added for dashboard and account in both locale and non-locale routes. They give Next.js an immediate fallback during route navigation; the client loading state remains responsible for API hydration after the route renders. Production build verifies the route files compile, but exact navigation timing under real network conditions has not been benchmarked.
