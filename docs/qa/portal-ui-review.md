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

## Cross-page review and dashboard repair (2026-12-12)

The frontend review covered source and local browser journeys for landing/auth, customer dashboard, application detail, account/MCP, and the admin route structure. The local runtime pass used a disposable account and one FakeDeploymentProvider application. The admin control flows, real Dokploy, payment callbacks and external email delivery were not exercised in this pass.

| Acceptance criterion | Result | Evidence / limit |
| --- | --- | --- |
| A temporary API outage on a saved-token reload keeps the session and offers a working retry | PASS | Stopped only the local `vive-qa` backend, reloaded dashboard, observed the retry state without a sign-in form; restarted backend and used Retry to restore the populated dashboard. A real expired token still depends on the API's HTTP 401 response. |
| An optional billing-catalog failure does not prevent dashboard profile/apps from rendering | PASS in source/build | Catalog fetch is separated from the required profile/apps requests; the billing action shows an error if catalog is unavailable. This specific failure was not injected in the browser. |
| Populated application list has distinct detail, quick-view and deploy actions | PASS | Created a disposable local application in the browser, inspected the populated desktop list, opened quick view and followed the detail link. |
| Mobile application list is readable without horizontal page overflow | PASS | Checked at 390px: `document.documentElement.scrollWidth` was 390px; the card layout and full-width drawer were inspected. A legacy 65px cell height was found and corrected. |
| Resource figures in quick view represent allocation rather than invented utilization | PASS | The quick view now lists RAM/CPU/disk limits. Actual runtime usage remains in the application detail's usage endpoint. |
| App-creation quota matches the signed-in account | PASS in source/build | Drawer now reads the returned `user.quota`; differing paid-plan quota was not browser tested. |
| VI/EN copy, lint, build, native-select rule and CI | PENDING CI | New UI strings are translated. Local lint/build passed and the native-select scan returned no matches; final GitHub Actions run must pass. |

### Remaining UI and security work

| Priority | Finding | Next acceptance evidence |
| --- | --- | --- |
| P0 | No isolated real Dokploy staging exists; visual FakeProvider success cannot prove release readiness or tenant isolation. | Provision disposable staging and run the roadmap DEP-01/SEC-03 acceptance suite before production claims. |
| P1 | Drawer focus management and keyboard trapping are inconsistent; admin actions were reviewed in source but not exercised end to end in this visual pass. | Shared accessible dialog behavior and keyboard/mobile browser tests for create, billing and admin drawers. |
| P1 | Initial account/detail views show a generic error after API interruption without an in-place retry. | Reusable request/retry pattern and outage recovery tests for each protected route. |
| P1 | Auth tokens remain stored in browser storage; a frontend redesign cannot resolve the underlying XSS exposure. | Security review of token/session model and CSP under SEC-01/02; migrate only with API-compatible design and tests. |
| P2 | `globals.css` contains multiple generations of broad selectors and overrides, making responsive regressions likely. | Extract page-scoped styles, preserve visual snapshots, and remove obsolete rules after desktop/mobile regression checks. |
| P2 | Real network latency, reduced-motion transition behavior across all routes and payment/email error states have not been measured end to end. | Test with throttling and integration fixtures in isolated staging. |

No production deployment or production-ready designation follows from this review.

Route-level `loading.tsx` fallbacks were also added for dashboard and account in both locale and non-locale routes. They give Next.js an immediate fallback during route navigation; the client loading state remains responsible for API hydration after the route renders. Production build verifies the route files compile, but exact navigation timing under real network conditions has not been benchmarked.
