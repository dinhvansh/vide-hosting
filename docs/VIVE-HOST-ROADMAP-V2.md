# VIVE HOST — Product Strategy & Development Roadmap V2

**Ngày:** 11/12/2026  
**Trạng thái:** Draft for review — đề xuất phát triển, chưa phải quyết định phát hành  
**Repository:** [dinhvansh/vide-hosting](https://github.com/dinhvansh/vide-hosting)  
**Baseline:** `master @ 2b78deb2adb492887c6b0e4a516a3fec3beac2d5`  
**Đối tượng:** Product Owner, developer, AI coding agent, IT/Security và DevOps.

---

## 1. Executive summary

Vive Host là nền tảng quản trị vòng đời và triển khai ứng dụng được xây dựng bằng AI hoặc code thông thường. Người dùng tiếp tục phát triển ứng dụng trên máy cá nhân bằng công cụ họ lựa chọn. Vive Host không cung cấp AI coding IDE ở giai đoạn này; nền tảng nhận mã nguồn từ Git, quản lý quá trình build, deploy, tài nguyên và vận hành.

Định hướng hai edition dùng chung một Core Engine:

| Edition | Khách hàng | Giá trị cung cấp | Mô hình kinh doanh |
|---|---|---|---|
| Cloud | Developer, Vibe Coder, nhóm nhỏ | Deploy dễ dàng, tài nguyên rõ ràng, hỗ trợ tiếng Việt | Subscription theo gói tài nguyên |
| Enterprise | Doanh nghiệp, IT Manager, Security | Quản trị ứng dụng nhân viên tự phát triển, giảm Shadow IT, kiểm soát dữ liệu và phê duyệt release | License/subscription theo tổ chức; triển khai và hỗ trợ riêng |

**Định vị:** Deploy easily. Govern centrally. Operate securely.

Không chỉ cạnh tranh bằng giá VPS. Lợi thế cần xây dựng là workflow quản trị, khả năng kiểm soát deployment từ AI, khả năng triển khai trên hạ tầng doanh nghiệp và hỗ trợ người dùng Việt Nam. MCP và tiếng Việt không được xem là lợi thế độc quyền.

**Thứ tự:** kiểm chứng Core → security gates → closed beta → Cloud thương mại giới hạn → Enterprise pilot → mở rộng khi có bằng chứng nhu cầu. Có thể nghiên cứu nhu cầu B2B song song, nhưng không bỏ qua gate bảo mật chung.

## 2. Baseline hiện tại

### 2.1 Nguồn đã kiểm tra

Remote có một branch `master` tại HEAD nêu trên. Hai lần chạy CI được ghi nhận thành công; [lần gần nhất](https://github.com/dinhvansh/vide-hosting/actions/runs/33594166013) bắt đầu 02/09/2026, 12:18 ICT. Chưa kiểm tra working tree local, VPS đang chạy, cấu hình DNS thực tế hoặc trạng thái deployment production. CI lịch sử không thay thế kiểm thử lại tại thời điểm phát hành.

| Hạng mục | Bằng chứng tại baseline | Kết luận |
|---|---|---|
| Portal khách và admin | README, cấu trúc frontend, i18n đã kiểm tra trong các lượt trước | Có source, chưa chạy UI lại |
| API, queue, auth, token scope | `backend/routes/api.php`, README | Có source |
| Deploy provider | `DeploymentProvider.php`, `DokployProvider.php`, `FakeDeploymentProvider` | Có adapter; local mặc định fake |
| Node scheduler | `NodeScheduler.php`: transaction, row lock, reserve CPU/RAM/disk | Có logic placement; cần E2E hai node |
| Quota | `QuotaService.php`: max apps, per-app defaults, build concurrency | Có logic; chưa chứng minh tổng quota runtime/database và hard disk quota |
| Build | `StoreApplicationRequest.php`, `DokployProvider.php` | GitHub URL; auto/nextjs/node/laravel/python/static; static hoặc Railpack; không mở Dockerfile tùy ý ở baseline |
| Domain, database, secrets, logs | API và provider interface | Có contract; cần xác minh DNS/TLS, data isolation và secret redaction runtime |
| Billing/SePay | API routes, tài liệu cũ | Có luồng source; chưa test giao dịch thật |
| MCP | `mcp/src/index.ts`: list/create/deploy/status/logs/restart/stop/env/usage | Có tool; dùng cùng API và token |
| Security | Security spec 08, API tests, production compose đã kiểm tra trước đó | Có kiểm soát lớp ứng dụng; chưa xác minh sandbox, DDoS, firewall, hard disk/PID toàn diện |
| Backup | README: backup PostgreSQL control plane, hướng dẫn restore | Có quy trình tài liệu; chưa chứng minh restore và backup dữ liệu khách |
| Enterprise governance | Chưa có bằng chứng đầy đủ trong phần source đã đọc | Gap phát triển: organization, SSO, app catalog, policy, approval, ownership |

### 2.2 Điểm không được đánh đồng

- Có file hoặc endpoint ≠ hoạt động E2E.
- Có quota trong DB ≠ kernel/filesystem thực thi hard limit.
- Có audit middleware ≠ đầy đủ mọi sự kiện hoặc chống sửa log ở mọi lớp.
- Có HTTPS ≠ chống DDoS hoặc bảo vệ origin.
- Có provider abstraction ≠ hỗ trợ đồng thời nhiều provider. Binding hiện tại chọn Dokploy hoặc Fake theo config toàn hệ thống.
- Build frontend có 5.000 modules không tự nó chứng minh code bloat. Đo initial JS, chunk, build time và peak RAM trước khi tối ưu; chưa có log thực tế của Vive Host trong lần lập roadmap này.

## 3. Product scope và nguyên tắc

### 3.1 Cloud Edition

Hành trình: đăng ký → kích hoạt gói → kết nối GitHub/chọn repository → cấu hình tối thiểu → deploy → nhận URL HTTPS → quản lý logs, tài nguyên, domain, database → gia hạn hoặc xuất dữ liệu.

MCP cho phép người dùng yêu cầu AI thực hiện cùng thao tác mà Portal hỗ trợ; không cấp quyền quản trị Dokploy hoặc SSH vào host. Auto-deploy từ webhook, GitHub private repo, rollback, backup khách hàng phải được xác nhận/hoàn thiện trước khi quảng cáo.

### 3.2 Enterprise Edition

Hành trình: nhân viên code local → đăng ký ứng dụng và mục đích → phân loại dữ liệu → build/test/scan trong sandbox → review → IT/Security phê duyệt release → deploy môi trường được phép → SSO truy cập → theo dõi ownership, chi phí, audit → bàn giao hoặc ngừng ứng dụng.

Người dùng mục tiêu: nhân viên nghiệp vụ (citizen developer), IT application owner, IT/Security reviewer, IT Manager và auditor. Ưu tiên tích hợp Microsoft Entra ID cho doanh nghiệp dùng Microsoft 365; OIDC chuẩn trước, SAML/SCIM khi khách hàng có nhu cầu. Không bắt buộc sử dụng một AI model hoặc công cụ tạo code nhất định.

**Giới hạn:** nền tảng kiểm soát được các ứng dụng và luồng truy cập chạy qua nó, không tự phát hiện hoặc ngăn toàn bộ Shadow IT hay việc nhân viên gửi dữ liệu vào AI bên ngoài. Cần chính sách tổ chức, DLP/endpoint controls và quản trị Git/identity bổ sung.

### 3.3 Non-goals

- Không xây Cloud IDE, AI model gateway, ERP, DMS, công cụ tạo app low-code hoặc workflow builder tổng quát trong MVP.
- Không rewrite framework, không fork Dokploy core, không thêm Coolify khi chưa có nhu cầu và bằng chứng lợi ích.
- Không triển khai Kubernetes, live migration, automatic failover hoặc multi-region chỉ để dự phòng tương lai.
- Không cho khách gửi Docker Compose, privileged container, host mount, Docker socket hay host networking tùy ý trên node chia sẻ.
- Không tuyên bố bảo mật tuyệt đối, không bán SLA cao khi chưa đo khả năng phục hồi.

## 4. Kiến trúc mục tiêu

```mermaid
flowchart TD
    U[Cloud developer / Enterprise employee] --> UI[Next.js Portal VI / EN]
    AI[AI Coding Agent local] --> MCP[MCP Gateway]
    UI --> API[Laravel Core API]
    MCP --> API
    ID[Identity / Entra ID OIDC] --> API
    API --> GOV[Policy / Approval / Authorization]
    GOV --> Q[Deployment queue]
    API --> PG[(PostgreSQL)]
    API --> RED[(Redis)]
    Q --> B[Isolated build / scan]
    B --> REG[Approved image digest / artifact registry]
    REG --> P[DeploymentProvider / Dokploy]
    P --> S[Scheduler-selected runtime node]
    S --> T1[Cloud tenant isolated workload]
    S --> T2[Enterprise private workload]
    IN[Edge / WAF / TLS / protected ingress] --> T1
    IN --> T2
    API --> OBS[Monitoring / audit / incident response]
    S --> OBS
```

Sơ đồ là kiến trúc mục tiêu, không phải topology đã triển khai. `NodeScheduler` phải chọn/reserve node trước khi tạo provider resource; hình trên rút gọn để thể hiện các lớp. Enterprise approval có thể cấp quyền build/test sandbox trước review, nhưng tuyệt đối không cấp production deployment trước khi policy gate thành công.

### 4.1 Giữ nền tảng kỹ thuật

- Next.js 16 frontend, Laravel 13 modular monolith, PostgreSQL, Redis, queue worker, TypeScript MCP theo baseline. Pin phiên bản tương thích, cập nhật bản vá và dependency sau khi test; không tự ý nâng major.
- Một backend duy nhất cho Portal, Admin, MCP, webhook, scheduled jobs. Authorization và quota phải nằm server-side. Không tạo logic nghiệp vụ song song trên UI hoặc MCP.
- Dokploy là deployment engine, không phải nơi lưu ownership, plan, approval và business policy. PostgreSQL của Vive Host là source of truth cho metadata nghiệp vụ; provider IDs là mapping.
- Cải thiện provider contract theo nhu cầu thật; unsupported capability phải trả lỗi rõ, không fake success. Giữ fake provider cho local/CI.

### 4.2 Hạ tầng an toàn theo trust zone

| Zone | Thành phần | Chính sách |
|---|---|---|
| Edge | Cloudflare hoặc dịch vụ tương đương, proxy, TLS | DDoS/WAF với traffic đi qua edge; origin firewall; xác thực proxy headers |
| Control | Portal/API, DB/Redis quản trị, Dokploy quản trị | Không chạy code khách; mạng riêng; SSH key, MFA, VPN/private access |
| Build | Worker/build sandbox và registry | Tạm thời, hạn mức, không đặc quyền, không host socket/secret, egress policy |
| Runtime | App và database khách | Cách ly theo tenant, quota thực thi thật, network deny mặc định, logging giới hạn |
| Backup/Observability | Backup off-site, metrics, alerts | Credential riêng, retention, restore drill, audit access |

Tối thiểu tách control plane khỏi host chạy code khách trước beta có người dùng bên ngoài. Build có thể sử dụng hạ tầng riêng hoặc sandbox có ranh giới độc lập đã được kiểm thử; không tự coi Docker build thông thường là sandbox an toàn. Với public untrusted workloads, ưu tiên VM/microVM hoặc sandbox runtime có bằng chứng tương thích và isolation; nếu Dokploy không thực thi được, phải hạn chế workload hoặc chọn cách triển khai khác. Không coi Docker hardening một mình là gate public hosting.

Cloudflare bảo vệ lưu lượng HTTP(S) được proxy/tunnel phù hợp; DDoS L3/L4 trực tiếp vào IP cần nhà cung cấp hạ tầng hỗ trợ. Custom domain phải xác minh ownership, TLS, routing và không bypass policy bảo vệ origin. Không hứa bảo vệ mọi IP/port.

## 5. Roadmap theo phase và release gate

Đây là thứ tự công việc, không phải cam kết ngày hoàn thành. Công sức chỉ được ước lượng sau khi chạy lại dự án, xác định hạ tầng và khả năng isolation. Mọi phase phải tạo bằng chứng test, không đánh dấu hoàn thành chỉ vì agent đã code.

### Phase 0 — Re-baseline & Technical QA (P0)

**Mục tiêu:** xác định những gì thực sự chạy được, không viết lại.

- Fetch remote; kiểm tra branch, HEAD, local changes; tạo branch `chore/rebaseline-qa`; không reset thay đổi người dùng.
- Rebuild Docker local bằng FakeProvider; seed admin local, test signup/login/email/reset, tiếng Việt/Anh, UI/admin/MCP.
- Chạy backend tests, frontend lint/build, MCP typecheck/build, compose config; lưu output và SHA. Phân tích bundle nếu build chậm (không tối ưu theo số module đơn thuần).
- Lập fixture repos Next.js, Node, Laravel, Python, static; chuẩn bị staging không chứa dữ liệu thật. Pin Dokploy version và kiểm tra API compatibility, tài nguyên, errors, retry/reconciliation.

**Gate G0:** CI mới xanh; reproducible build; local user journey PASS; danh sách gap và lỗi có owner, mức độ, bằng chứng. Không quảng cáo khả năng production từ fake provider.

### Phase 1 — Security & Infrastructure Hardening (P0)

**Mục tiêu:** tạo ranh giới bảo mật thực tế trước khi nhận code khách ngoài đội phát triển.

- Tách control/workload; thiết lập private management networking, origin protection, edge DDoS/WAF và quy trình liên hệ upstream khi bị DDoS. Xác nhận điều khoản reseller/abuse của VPS.
- Threat model build/runtime/API/MCP/GitHub/webhook/supply chain; kiểm soát SSRF, cross-tenant access, secrets, trusted proxy, redirect/URL, injection, token expiry/revocation, MFA admin.
- Chọn isolation mode bằng PoC; build ephemeral không mount host socket, không kế thừa credentials quản trị, timeout; network segmentation, blocked metadata/control endpoints, egress restrictions.
- Thực thi memory/CPU/PID/disk quota, log rotation, database và build quotas; chặn noisy neighbor. Không giải phóng reservation trước khi xác nhận provider resource đã bị xóa.
- Security scan code/dependencies/secrets/images (ví dụ Gitleaks, Trivy, OSV-Scanner hoặc công cụ phù hợp; pin version/rule DB). Không biến scan thành chứng nhận an toàn. Quét với quyền tối thiểu, xử lý kết quả như dữ liệu không tin cậy.
- Backup control plane + app data + database riêng; encrypt off-site, restore drill; alerts cho disk, OOM, CPU, traffic, queue, node offline; quy trình suspend/quarantine và incident response.

**Gate G1:** test hai tenant đối kháng trong staging; không đọc được DB/secret/log/network khách khác hoặc control plane; không access host socket; resource exhaustion bị giới hạn; edge/origin test; upstream DDoS policy được xác nhận; restore thành công; không còn lỗi Critical/High chưa xử lý liên quan phạm vi release. Rủi ro tồn dư cần sign-off. Chưa đạt isolation cho untrusted code thì chỉ dùng đội nội bộ tin cậy, không mở beta bên ngoài.

### Phase 2 — Real Deployment & Multi-node Closed Beta (P0/P1)

**Mục tiêu:** 5–10 người dùng mời thử, sau G1, với workload giới hạn.

- Kết nối Dokploy thật, deploy fixture frameworks; test GitHub public/private theo capability đã xác minh, OAuth/GitHub App token scoped nếu triển khai private repo.
- GitHub webhook signature, idempotency, replay protection; pin commit SHA; log build/runtime redacted; retry đúng lỗi, reconcile queue crash; rollback image trước, DB migration tương thích.
- Test 2 node thực tế: add/activate/drain/disable, reserved vs actual, heartbeat stale, capacity full, API provider unavailable; app cũ không tự di chuyển. Xác nhận routing wildcard/custom domain đến đúng node, TLS và DB placement.
- Onboarding tiếng Việt: chọn repo, port/framework, environment variables, deploy, lỗi dễ hiểu. MCP hướng dẫn khởi tạo scoped token, revoke và xác nhận hành động nhạy cảm; không cấp production approval thông qua token của người gửi.
- Benchmark CPU/RAM/SSD/IOPS/build time, queue wait, tỷ lệ deploy thành công, DB storage, support workload và abuse.

**Gate G2:** fixture E2E và fault tests PASS; HTTPS route đúng node; NO_CAPACITY không tạo provider resource; build/restart/stop/delete/rollback và data restore có evidence; không vi phạm quota; có feedback người dùng thực và số liệu capacity. Chưa mở đăng ký công khai.

### Phase 3 — Cloud Paid MVP (P1)

**Mục tiêu:** xác thực khả năng kinh doanh với gói trả phí, mở bán theo năng lực và mức cách ly đã chứng minh.

- Chốt quota tổng tài khoản, giới hạn số app/DB, build concurrency/CPU/time, storage/log/backup, egress và giới hạn domain. Entitlement theo plan phải cùng enforcement trên API/MCP/admin.
- Test SePay sandbox/production có kiểm soát; IPN authenticity, amount/currency/reference, idempotent callback, reconciliation; không kích hoạt dựa vào frontend; grace period, thông báo, suspension, retention và xóa dữ liệu có chính sách.
- Portal plan/billing, upgrade/add-on, usage, support, backup/export/restore. Cấu hình custom domain ownership + WAF/origin routing phù hợp. Cân nhắc ZIP upload chỉ sau threat model, không phải blocker.
- Công bố Terms/AUP, privacy, backup/retention, support scope, thông tin VAT và SLA thực tế; kiểm tra pháp lý, license dependency, điều khoản hạ tầng trước thương mại.
- Open registration mặc định OFF; bật theo quota/capacity và security gate. Công bố phạm vi framework được test, không hứa Dockerfile/Compose tự do.

**Gate G3:** thanh toán lặp callback không kích hoạt hai lần; gói hết hạn không deploy mới; export/restore đã test; unit economics dương sau chi phí biến đổi và có kế hoạch hỗ trợ; isolation sign-off cho đối tượng đăng ký công khai, có upstream abuse response. Nếu chưa đạt, chỉ tiếp tục invite-only theo phạm vi được duyệt.

### Phase 4 — Enterprise Foundation & Design Partner (P1, có thể discovery song song)

**Mục tiêu:** một tổ chức pilot thực sự cần quản trị ứng dụng nội bộ, không bắt buộc public Cloud thành công trước khi discovery.

- Organization, membership, department, role, service account, org quota; backfill user hiện tại sang personal workspace, giữ `/api/v1` và MCP tương thích.
- App Registry: app name/purpose, business owner, technical owner, department, repository thuộc tổ chức, environment, data classification, criticality, lifecycle status, dependencies, support contact.
- OIDC SSO cho Portal và bảo vệ truy cập app nội bộ qua gateway; authn ≠ authz, mỗi app có assignment riêng. Entra ID tenant allowlist, group mapping có kiểm soát, revoke/offboarding. SAML/SCIM để sau nếu chưa cần.
- Chính sách theo org/app/env: public/private, repo allowlist, allowed region/node, egress/API allowlist, secret và data classification, approval requirement. Mặc định private cho app doanh nghiệp.
- Hạ tầng pilot isolated/private hoặc on-prem của tổ chức; không dùng dữ liệu ERP/HR/Finance thật khi chưa có phê duyệt. MVP không bắt buộc SaaS multi-org chung với Cloud production.

**Gate G4:** hai org test không truy cập lẫn nhau; user chuyển org không leo quyền; private app yêu cầu SSO/assignment; disable user thu hồi quyền/token; app có owner thay thế; IT nhìn thấy catalog và capacity; migration/backfill không làm mất app cũ.

### Phase 5 — Enterprise Governance MVP (P1)

**Mục tiêu:** kiểm soát release do nhân viên tạo bằng AI trước khi production.

- Release request gồm app, env, commit SHA, config hash, artifact digest, scan results, policy version, risk và ticket/reference. Build/test/scan trong sandbox; không dùng production secrets trong build.
- State machine: `DRAFT → SUBMITTED → SCANNING → REVIEW_REQUIRED → APPROVED → DEPLOYING → DEPLOYED`; nhánh `BLOCKED`, `REJECTED`, `FAILED`, `CANCELLED`, `SUPERSEDED`. Tách release status khỏi Application/Deployment status hiện hành.
- Quy tắc mặc định: người gửi không tự phê duyệt production; reviewer và security role theo policy; sửa source/config/policy liên quan phải invalid approval và review lại; exception có lý do, hạn dùng, approver và audit.
- Gate ở backend ngay trước enqueue/dispatch, kiểm tra lại ở worker trước provider mutation; webhook/MCP/admin không bypass; deploy đúng digest được duyệt, không rebuild branch mutable sau phê duyệt. Nếu Dokploy không hỗ trợ image-by-digest an toàn, chưa mở enterprise production cho đến khi có đường triển khai đã test.
- Dev/UAT/Production: quota, secrets, data/network tách riêng; không tự clone dữ liệu production; promotion dùng immutable artifact. Rollback tuân theo policy và tương thích schema.
- IT dashboard: catalog, pending approvals, findings, overdue review, ownerless app, usage theo phòng ban; audit timeline, export, access review và decommission.
- Ownership transfer/offboarding: transfer repository/service account/domain/database/access sang tổ chức, revoke user/token, rotate secrets khi cần; archived app có retention/restore policy.

**Gate G5:** scan policy fail-closed khi scanner unavailable ở production; không deploy commit/digest khác bản duyệt; bypass attempts qua API/MCP/webhook/job bị từ chối; revoke/transfer, audit, exception expiration, rollback và decommission PASS. Pilot có IT/Security sign-off, tài liệu vận hành và người chịu trách nhiệm rõ.

### Phase 6 — Scale & Enterprise Commercial (P2)

**Chỉ thực hiện khi có demand/metrics:** automated node onboarding, capacity planning, build pools, registry GC, migration có kiểm soát, policy templates, SAML/SCIM, audit export/SIEM, private/on-prem installer, license offline nếu cần, upgrade/rollback automation. Provider Coolify PoC chỉ khi có requirement cụ thể mà Dokploy không đáp ứng hoặc bằng chứng chi phí/độ ổn định đáng kể. Thêm adapter theo node khi cần đa provider; không đổi config làm hỏng mapping app cũ.

**Gate G6:** triển khai thêm node không downtime không cần thiết; recovery/migration được diễn tập; tenant deployment license và support contract rõ; SLO dựa trên đo lường; upgrade/rollback có version matrix.

## 6. Enterprise data model và authorization đề xuất

Đây là logical schema để review, không phải migration đã được chấp thuận. Giữ tên bảng hiện hành khi có thể.

| Entity | Trường/key chính | Ý nghĩa |
|---|---|---|
| organizations | id, slug, type, status | Personal hoặc Enterprise workspace |
| memberships | organization_id, user_id, role, status | Membership có scope tổ chức |
| departments | organization_id, name, parent_id (optional) | Đơn vị nghiệp vụ |
| applications (extend) | organization_id, department_id, owner_id, technical_owner_id, classification, criticality | Catalog và ownership |
| app_access_grants | org_id, app_id, principal/group, role | Quyền truy cập ứng dụng |
| app_environments | app_id, name, visibility, node_policy, secret_scope | Dev/UAT/Production |
| releases | app_id, environment_id, commit_sha, artifact_digest, config_hash, status, policy_version | Release bất biến sau submit |
| scan_runs/findings | release_id, scanner, rule_version, severity, evidence_ref | Bằng chứng scan, retention |
| approval_requests/decisions | release_id, reviewer, decision, reason, decided_at | Quyết định review |
| policies/policy_versions | organization_id, version, rules, effective_at | Version hóa chính sách |
| service_accounts | org_id, scopes, expires_at, revoked_at | Automation identity, không phụ thuộc nhân viên |
| audit_logs (extend) | org_id, actor, target, action, result, correlation_id, timestamp | Trace từ request tới deployment |

RBAC mặc định (cần IT pilot duyệt):

| Role | Quyền chính | Hạn chế |
|---|---|---|
| Employee / Developer | Register app, dev deploy, submit release, xem app được cấp | Không tự approve production |
| App Owner | Quản lý metadata, access request, bàn giao | Không bypass policy |
| IT Operator | Operate approved releases, node/app support theo scope | Không tự override security |
| Security Reviewer | Review finding, approve/reject theo policy | Không tự phê duyệt release của mình |
| Org Admin | Membership, quota, organization policy | Thay đổi nhạy cảm có audit và phân quyền |
| Auditor | Read-only catalog/audit/report theo scope | Không xem raw secrets |
| Platform Admin | Hạ tầng/control plane | Không mặc định có quyền đọc dữ liệu business của tenant; break-glass có audit |

Migration: expand schema → backfill personal org → verify counts/ownership → dual-read/compat nếu cần → enforce org scope cho mọi endpoint/job/provider mapping → cleanup sau rollout. Mọi FK/unique constraints phải bảo đảm không liên kết chéo tổ chức; test IDOR và token scope trên API, MCP, direct deployment ID và export. Không hardcode organization mặc định để vượt scope.

## 7. Work items cho AI coding agent

| ID | Priority | Deliverable | Depends on | Evidence chính |
|---|---|---|---|---|
| CORE-01 | P0 | Rebaseline, CI, QA report | — | SHA, logs, test matrix |
| SEC-01 | P0 | Threat model + ADR trust zones/isolation | CORE-01 | Architecture review, compatibility PoC |
| SEC-02 | P0 | Control plane separation, edge/origin, admin security | SEC-01 | Config, network probes, MFA/revoke |
| SEC-03 | P0 | Build/runtime sandbox + quotas + DB/network isolation | SEC-01 | Cross-tenant/resource tests |
| OPS-01 | P0 | Backup/restore, monitoring, incident runbook | SEC-02 | Restore log, alert drill |
| DEP-01 | P0 | Real Dokploy contract tests, fixture deploy, lifecycle | CORE-01, SEC-03 | Provider/E2E logs |
| INF-01 | P0 | Multi-node onboarding/routing/reconciliation | DEP-01, SEC-02 | Two-node QA matrix |
| SEC-04 | P0 | Release security gate, controlled load/fault testing | SEC-02/03, OPS-01, DEP-01 | Signed risk register, G1/G2 evidence |
| UX-01 | P1 | VI/EN onboarding, actionable errors, MCP setup | DEP-01 | Browser QA, no secret leak |
| BILL-01 | P1 | Plan entitlements, quota, SePay verification | SEC-04, INF-01 | Payment and lifecycle tests |
| ENT-01 | P1 | Organization/RBAC schema and migration | CORE-01, SEC-01 | Migration + authorization tests |
| ENT-02 | P1 | Catalog, owners, departments, SSO/app access | ENT-01 | SSO/access/transfer tests |
| ENT-03 | P1 | Policy, scanner, immutable artifact, approvals | ENT-02, SEC-03 | Gate and bypass regression tests |
| ENT-04 | P1 | IT governance dashboard, promotion, offboarding | ENT-03 | Enterprise E2E + pilot evidence |
| SCALE-01 | P2 | Node automation / private installer | G3/G5 demand | Capacity/upgrade drill |
| PROVIDER-02 | P2 | Optional Coolify compatibility PoC | Approved ADR | Comparable benchmark & contract test |

SEC-04 là bằng chứng gate tổng hợp: phần G1 hoàn tất trước khi mở beta bên ngoài, phần G2 thực hiện sau khi fixture và hai node sẵn sàng; không đợi người dùng thật để phát hiện lỗ hổng nền tảng. ENT-01 có thể thiết kế sớm, nhưng triển khai từng PR sau khi baseline và threat model rõ.

### Definition of Done cho từng task

1. Check `git status`, branch, HEAD/origin; ghi scope và dependency. Không force push/reset, không sửa module ngoài phạm vi.
2. Viết acceptance criteria và test trước/đồng thời thay đổi; migration, API contract, frontend client, MCP và docs cập nhật cùng PR nếu bị ảnh hưởng.
3. Thực thi test phù hợp: backend, frontend lint/build, MCP typecheck/build, compose validation và E2E cần thiết. Fake tests không thay cho live provider tests.
4. Ghi security impact, rollback/compatibility, evidence (SHA, command, log, screenshot nếu UI, test data không nhạy cảm).
5. PR review + CI PASS; không tự merge/deploy production ngoài thẩm quyền. Báo rõ PASS/FAIL/NOT RUN/BLOCKED; lỗi còn lại và lý do. Không công bố production ready dựa trên code count.

## 8. Capacity, pricing và unit economics

Dùng giá VPS từ ảnh/chương trình đã thảo luận như giả định, không phải báo giá mới: workload 12 vCPU/24 GB/145 GB NVMe, 3.299.000 VND/năm; control plane 3 vCPU/4 GB/35 GB, 899.000 VND/năm. Hai VPS khoảng 349.833 VND/tháng; thêm 150.000 VND/tháng backup/phụ trợ giả định ⇒ 499.833 VND/tháng. Chưa bao gồm build sandbox riêng, isolated VM/runtime overhead, VAT, thuế, phí thanh toán, support, công phát triển, giám sát và incident.

| Gói thử nghiệm | Giá/tháng | CPU | RAM | SSD |
|---|---:|---:|---:|---:|
| Starter | 49.000 | 0,5 vCPU | 512 MB | 3 GB |
| Developer | 89.000 | 1 vCPU | 1 GB | 6 GB |
| Pro | 139.000 | 1,5 vCPU | 2 GB | 10 GB |

Giá và quota là **giả thuyết**, chưa cập nhật plan trong code. Resource áp dụng tổng account gồm app/DB; tách quota build và storage overhead. Không dùng quota per-app hiện tại như quota tổng khi chưa sửa/test. Không cam kết số app chạy ổn với mọi framework. Benchmark rồi mới định giá. Đặc biệt kiến trúc cách ly an toàn có thể làm chi phí tăng đáng kể.

Ví dụ hai VPS, fixed cost giả định 499.833 VND/tháng; hòa vốn hạ tầng nếu chỉ bán một gói: Starter 11, Developer 6, Pro 4. Công thức khi có chi phí biến đổi `ceil(fixed_cost / (price - variable_cost_per_customer))`, chỉ có nghĩa nếu contribution margin dương. Với mix 6 Starter + 3 Developer + 1 Pro, doanh thu 700.000 VND/tháng, chênh lệch 200.167 VND trước chi phí chưa tính; CPU đặt trước 7,5, RAM 8 GB, SSD 46 GB. Đây không phải lợi nhuận ròng hoặc capacity đã kiểm chứng.

Enterprise: báo giá theo organization, số app hoặc node, mức support, deployment model; đề xuất phí triển khai ban đầu + phí định kỳ. Khoảng 3–15 triệu VND/tháng từng thảo luận chỉ là giả thuyết khám phá, không phải thị trường đã xác nhận. Validate willingness-to-pay qua design partner, không chốt giá cứng trong Core.

Chỉ mở thêm VPS khi capacity dự báo, queue, pressure metrics và doanh thu chứng minh nhu cầu. Dùng reserve CPU/RAM/disk theo node; quota database/build/registry/logs phải được tính vào capacity hoặc ngân sách riêng. Không auto-overcommit RAM; CPU burst chỉ sau benchmark. NodeScheduler đã có reserve nhưng cần xác minh telemetry freshness và trạng thái offline.

## 9. KPI, release checklist và quyết định cần chốt

KPI dưới đây là target nội bộ đề xuất cho pilot, không phải SLA/benchmark đã đo. Mẫu nhỏ phải báo cả số lượng và tỷ lệ.

| KPI | Định nghĩa | Mục tiêu pilot |
|---|---|---|
| First deploy success | User mới deploy thành công / user đã thử | ≥ 80%, theo framework |
| Platform deploy success | Job thành công / job hợp lệ; phân biệt lỗi code khách và lỗi nền tảng | ≥ 95% fixture runs, ghi sample size |
| Time to first URL | P50/P95 từ submit đến HTTPS healthy | Đo baseline trước khi đặt target |
| Queue wait / Build RSS | P95 wait, peak RAM và disk/build | Không làm node vượt reserve; đặt target sau benchmark |
| Security bypass | Case cross-tenant/approval bypass thành công | 0 trên test suite; không hàm ý zero risk |
| Recovery | Restore app DB/control plane có checksum/health check | PASS; pilot RPO 24h/RTO 4h là mục tiêu cần đo/chốt |
| Cloud retention | Khách trả phí gia hạn / khách đến hạn | Đo cohort sau tháng đầu |
| Enterprise governance coverage | App pilot đã đăng ký có owner, classification, policy / toàn bộ app thuộc pilot scope | 100% |
| Governed production releases | Release prod có approval hợp lệ theo policy / tất cả release prod trong platform | 100% |
| Cost per active tenant | Hạ tầng + backup + support + payment + allocation / active paid tenants | Theo dõi tháng; contribution margin dương |

**Release checklist:**

- [ ] G0 fresh CI/local QA, real provider capability matrix.
- [ ] G1 infrastructure isolation, quota, DDoS/origin, backup and restore, remediation.
- [ ] G2 actual deployment and two-node routing, benchmark, invited-user feedback.
- [ ] G3 plans/payment/retention/AUP, public isolation scope and support readiness.
- [ ] G4 organization/SSO/catalog/offboarding migration.
- [ ] G5 immutable release/approval enforcement, security scan, pilot sign-off.
- [ ] G6 business trigger and tested scale/installer when applicable.

**Decisions pending Product Owner:**

| ID | Quyết định đề xuất | Trạng thái |
|---|---|---|
| DEC-01 | Giữ Vive Host repo + stack + Dokploy; không rewrite | Proposed |
| DEC-02 | Hai edition, Core chung; Enterprise pilot riêng hạ tầng | Proposed |
| DEC-03 | Security gates bắt buộc trước khách ngoài/public | Proposed; không được bỏ qua vì deadline |
| DEC-04 | Brand Vive Host/BeeSky Cloud/Enterprise | Chưa chốt tên thương mại |
| DEC-05 | VPS vendor, isolation technology, build zone, upstream DDoS | Cần PoC/báo giá/quyền reseller |
| DEC-06 | Giá Cloud, quota tổng, backup retention, SLA/SLO | Cần benchmark và feedback |
| DEC-07 | Design partner, identity, data classification, approver matrix | Cần xác nhận doanh nghiệp |
| DEC-08 | License và deployment model Enterprise, data residency | Cần legal/IT review |

Nếu pilot tại nơi làm việc hiện tại, cần phê duyệt chính thức về IP, sử dụng source, dữ liệu, hạ tầng và xung đột lợi ích. Không đưa dữ liệu nội bộ hoặc credentials thật vào môi trường test cá nhân.

## 10. Reference repositories — học theo module, không fork toàn bộ

Danh sách từ khảo sát trước trong cuộc trao đổi; chưa audit license hoặc source mới của các repo này trong lần soạn roadmap. Xác minh lại tag, license/NOTICE, dependency và quyền tái sử dụng trước khi copy code. Có thể học khái niệm/kiến trúc và triển khai độc lập.

| Repository | Nghiên cứu |
|---|---|
| [GatekeeperAI](https://github.com/jacobthomasmichael/GatekeeperAI) | Security scanning, review/approval workflow |
| [VibeStack](https://github.com/Dendrix-AI/vibestack) | Nhân viên đưa app từ AI lên hạ tầng nội bộ |
| [OpenRun](https://github.com/openrundev/openrun) | Private app access, SSO và Git-based deployment |
| [Backstage](https://github.com/backstage/backstage) | Catalog, owner, lifecycle, metadata |
| [OpenChoreo](https://github.com/openchoreo/openchoreo) | Platform engineering, governance pattern |
| [Dokploy](https://github.com/Dokploy/dokploy) | Deployment engine, server API, capability/version matrix |
| [Coolify](https://github.com/coollabsio/coolify) | Provider alternative khi có gap rõ ràng |

Không tự động lấy code AGPL/ELv2 hoặc phần proprietary vào sản phẩm thương mại; license review theo đúng phiên bản và mô hình cung cấp dịch vụ.

## 11. Handoff: nhiệm vụ kế tiếp cho Codex/Claude Code

**Task CORE-01 — Re-baseline & QA only**

> Đọc `VIVE-HOST-ROADMAP-V2.md`, README và `vibe-hosting-spec/`. Kiểm tra git status/branch/HEAD/origin trước mọi thay đổi; report nếu khác baseline `2b78deb2`. Tạo branch `chore/rebaseline-qa` từ remote phù hợp sau khi bảo toàn thay đổi local. Không rewrite, không đổi Dokploy, không thêm feature Enterprise, không deploy production. Chạy Docker local với FakeDeploymentProvider; chạy backend tests, frontend lint/build, MCP typecheck/build, compose config. Kiểm tra user/admin journey và MCP trên dữ liệu giả lập, đo build time/peak RAM nếu có thể. Lập `docs/qa/baseline-report.md` gồm command, SHA, PASS/FAIL/NOT RUN, logs, blocker, module gaps, ưu tiên và đề xuất phạm vi SEC-01. Không tự đánh dấu G0/G1 PASS nếu thiếu bằng chứng. Chỉ fix blocker nhỏ trong scope đã nêu; nếu lỗi lớn, tạo issue/task riêng. Commit/PR theo quy tắc repo và báo cáo, không force push hoặc tự merge. Không yêu cầu production credentials trong task này.

Task sau: `SEC-01` — viết threat model/ADR và PoC isolation trước khi mở rộng tính năng. Tách tài liệu roadmap thành spec chi tiết theo phase sau khi Product Owner review; không coi mọi đề xuất trong bản này là yêu cầu đã chốt.

## 12. Source references (baseline)

Các link cố định theo commit, dùng đối chiếu thay vì dựa vào trạng thái branch thay đổi:

- [README](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/README.md)
- [02 Scope & Roadmap](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/vibe-hosting-spec/02-scope-roadmap.md)
- [03 Architecture](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/vibe-hosting-spec/03-system-architecture.md)
- [06 Provider abstraction](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/vibe-hosting-spec/06-deployment-provider.md)
- [08 Security rules](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/vibe-hosting-spec/08-security-rules.md)
- [14 Git workflow](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/vibe-hosting-spec/14-git-workflow-and-change-control.md)
- [16 Multi-VPS scheduler](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/vibe-hosting-spec/16-multi-vps-node-scheduler.md)
- [NodeScheduler](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/backend/app/Services/NodeScheduler.php), [QuotaService](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/backend/app/Services/QuotaService.php)
- [DeploymentProvider](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/backend/app/Contracts/DeploymentProvider.php), [DokployProvider](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/backend/app/Providers/DokployProvider.php)
- [API routes](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/backend/routes/api.php), [MCP entry](https://github.com/dinhvansh/vide-hosting/blob/2b78deb2adb492887c6b0e4a516a3fec3beac2d5/mcp/src/index.ts)

**Document disposition:** tài liệu mới là roadmap bổ sung, không tự động thay thế spec 02 hoặc các contract cũ. Sau khi duyệt, lưu vào `docs/VIVE-HOST-ROADMAP-V2.md` và cập nhật spec/ADR liên quan bằng PR. Trong lần soạn này chưa sửa repo, chưa chạy CI, chưa kiểm thử trên VPS. Các đề xuất kiến trúc mới, pricing, KPI, RBAC, release model đều cần review.
