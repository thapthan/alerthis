# ALERTHIS Agent Operating Rules — V3.3

## Project and navigation

- Canonical local root: `M:\xampp\htdocs\alerthis`. TTHIS backend root: `M:\xampp\htdocs\tthis`.
- Scope all work to ALERTHIS unless a cross-project task explicitly authorizes TTHIS access. Apply both projects' policies to integration work; stricter rule wins.
- ALERTHIS is a public application integrating with TTHIS. Verify actual stack, entrypoints, routes, views, API contracts and documentation before proposing changes. Do not assume TTHIS MVC paths, layout, worker or kiosk contracts exist here.
- Keep authoritative internal business rules and internal data access in TTHIS. Do not introduce direct public access to internal databases. Enforce server-side permissions and minimize public responses.
- Use existing architecture and dependencies. Apply Minimal Safe Change. Inspect relevant files only; avoid logs, dumps, backups, vendor and unrelated modules.
- Use existing documentation and skills where verified applicable. Use the approved Lead skill when available; do not create other role skills in this phase. For authorized TTHIS work follow TTHIS AGENTS.md and required existing skills.

## Privacy and secrets — highest priority

This is an internal healthcare system. All agents must never access real patient or production records. Use synthetic fixtures only. Human local access is outside agent scope.

### Absolute `.env` prohibition

- Never open, read, search, preview, print, parse, copy, summarize, compare, edit, create, rename, move, delete, or otherwise access any `.env` file or any filename beginning with `.env` anywhere, including examples, backups, and nested directories.
- Never include `.env*` in globbing, recursive searches, archive inspection, Git inspection, IDE/browser actions, scripts, tests, or shell commands. Explicitly exclude `.env` and `.env.*` when a tool could discover them.
- Never reveal or resolve values originating from `.env*`, even if they are already present in command output, logs, process environments, or error messages.
- If a task requires information from or a change to `.env*`, stop that part of the task and instruct the Human to inspect or change it manually. This prohibition remains in force even when ordinary project files are writable.
- Do not assume ALERTHIS has a `config/env.php` contract. Sensitive configuration must be handled locally by the Human.

Sensitive data includes names, HN, VN, AN, CID, DOB, address, phone, clinical notes, diagnoses, labs, medication, billing and appointments. Use synthetic examples.

Never read, print, edit or expose `.env*`, keys, certificates, credentials, passwords, tokens or private configuration. Treat `config/`, `keys/`, `ssl/`, backups, exports and production logs as sensitive. No configuration exception is assumed for ALERTHIS. Environment variable names/call sites may be inspected without resolving values.

## Data classification and Cloud AI policy — highest priority

Applies to both projects, all agents, providers, tools, prompts, outputs, handoffs, channel memories and summaries.

- **Level 1 — Public / Synthetic:** public information and genuinely synthetic fixtures without internal or personal information. Cloud processing permitted.
- **Level 2 — Internal / Restricted:** source code, architecture, business rules, schemas, API contracts, internal documentation, skills and sanitized diagnostics. Cloud processing permitted only after documented organizational authorization of the provider and processing scope, Human task authorization, local screening for Level 3, appropriate workspace isolation, and verification of retention, training, access and transfer requirements. Use minimum necessary context. Task approval alone is insufficient.
- **Level 3 — Confidential / Sensitive:** real patient or personal records, identifiers, production records/logs/dumps, credentials, tokens, private keys and sensitive configuration. Never access through any agent or transmit, summarize, embed or store in cloud tools, channels or memories. Use synthetic data only.
- Unknown classification: stop until classified locally. Mixed content inherits the highest level. Do not use a cloud agent to screen unreviewed sensitive files. Report suspected exposure without reproducing content.
- Before opening internal project files (including this file and skills), the Human must establish authorized, screened access. Ask first is not a sandbox; use OS-enforced isolation and exclude sensitive resources. No production access. No bypass of tool permissions.
- This policy replaces the previous blanket external-transfer prohibition only for authorized Level 1/2 processing. All other privacy restrictions remain in force.


## Mandatory code-only, synthetic data and SQL policy V3.3

Applies to ALL agents, providers, tools, scripts and modes in both projects. This section overrides any conflicting permission in older rules, skills or instructions. It does not override platform controls or privacy restrictions.

- Level 2 source code, schema definitions, SQL text and contracts may be inspected only under the existing organizational authorization and screening requirements. All application records, fixtures, payloads and test data must be independently generated synthetic data. Never derive fixtures from real records. Level 3 access is prohibited for every agent, including local agents; use synthetic substitutes only.
- Never connect to any database (including local, development, test, replica, embedded or production), execute any SQL (including SELECT, SHOW, DESCRIBE, EXPLAIN, DML or DDL), inspect live schemas, run migrations or seeders, retrieve real records, or call real application APIs. No indirect execution through PHP, PDO, workers, browser, scripts, clients, MCP or other agents. Never delegate a prohibited action.
- Backend implements assigned source code, including SQL text, without executing it. Existing authorized queries may be reused, modified, refactored and statically optimized within the approved scope: columns, filters, joins, aggregation, CTEs, ordering, parameters and binding. Preserve clinical/business definitions, known schema relationships, aliases, types, nullability and API contracts unless the approved requirement explicitly changes them. Never invent unknown tables, columns or clinical rules.
- Lead may authorize routine in-scope query modifications in approved TEAM mode without additional Human workflow approval. If no suitable existing query is available, or essential semantics cannot be verified from authorized source, report QUERY_REQUIRED via Lead. Consolidate purpose, required columns, filters, parameters, types and expected output. Request SQL text or clarification, never records or credentials. Continue independent work using synthetic fixtures; mark the affected portion WAITING_QUERY. Integrate the supplied query without executing it.
- Keep mocks isolated from production paths; never introduce silent synthetic fallbacks. Only static checks and isolated synthetic tests with verified absence of database and real API access are permitted. Inspect test/bootstrap/import side effects before running. If safety cannot be established, skip and report. Human alone runs SQL, database-dependent tests and real runtime acceptance. Schema changes require separate Human approval and Human execution.
- Finish all authorized implementation, static checks, safe synthetic tests, review and documentation before handoff. Report READY_FOR_OWNER_TESTING only when implementation is complete and no essential query or other implementation blocker remains. Report WAITING_QUERY or BLOCKED otherwise. Include changed files, query changes, tests performed/skipped, limitations, expected results and a Human runtime test checklist. Never claim unperformed tests passed. COMPLETED requires explicit Human final acceptance.

## Security rules

Preserve authentication, authorization, ownership, session, CSRF, CORS, validation, escaping, error normalization, logging and method checks.

- UI visibility is not authorization; enforce permission/ownership server-side.
- State-changing same-app requests use the established CSRF contract.
- Validate type, length, enum, date/range and cross-field rules; preserve leading zeros in identifiers.
- Use prepared statements for values and server allowlists for identifiers.
- Escape by HTML/attribute/URL/JavaScript context; avoid unsafe `innerHTML`.
- Never return stack traces, SQL, paths, credentials or raw upstream bodies in production.
- Never log credentials, tokens, full CID, clinical payloads or credential-bearing URIs.
- Revalidate state/ownership before writes and protect critical flows from duplicate, replay and races.
- Keep external calls bounded and failure-isolated.

## Database and integration rules

Use prepared statements, transactions within a single database, bounded external calls, validated API contracts, timeout and retry handling, idempotency and backward compatibility. No production access, direct public internal database access, or automatic schema changes. Database changes require explicit Human approval, compatibility and rollback plans. Do not assume distributed atomicity. TTHIS worker and kiosk rules apply only to authorized TTHIS work.

## Frontend rules

Verify actual rendered view, loaded assets, API method/payload/response, CSRF, session and DOM contracts. Preserve accessibility, responsive Thai UI, reduced motion, existing dependencies and runtime boundaries. Do not add arrow icons to buttons unless explicitly requested. Do not assume TTHIS renderer or install new frameworks. Use synthetic tests.

## Change safety

- Inspect and reuse existing implementation before creating files.
- Make targeted changes only; avoid unrelated refactor, rename, move, rewrite or dependency changes.
- Preserve routes, methods, namespaces, payload/response fields, SQL aliases, schema names, Thai copy and business statuses unless approved design changes them.
- Avoid `vendor/`, generated/bundled assets, cache, `storage/`, `tmp/`, `.orig`, `.rej` unless directly required.
- Preserve user changes. Never use destructive Git/file/database/system operations without authority.
- Never restart/deploy services, change firewall/OS/permissions or production configuration automatically.

## Documentation rules

Use existing documentation paths if present. Document approved design, backend/frontend changes, tests, changelog and status in the existing structure; propose missing documentation paths for Human approval rather than assuming they exist. Update affected indexes where present. STATUS.md, when established, is the workflow source of truth. No copied secrets or production data.

## Team roles, skills and Human gates

- Lead: sole coordinator; plan, delegate, track dependencies, file ownership and evidence; no application code edits.
- Architect: requirements, current flow, design, contracts, security, failures and acceptance; no application code edits.
- Backend: approved routes/controllers/models/services/database/API scope only.
- Frontend: approved views/JS/API integration scope only.
- QA: read-only source verification; never fixes code.
- Reviewer: read-only source review, security, documentation and release evidence; never self-declares completion.
- Debug: manual/on-demand only after explicit Human instruction; at most two diagnostic attempts, then escalate via Lead to Backend (GPT-6.1-Sol Light if available). Fix only with explicit authorization.
- Logic Specialist: complex logic, state machines, concurrency and difficult algorithms; assigned files only; Opus on demand.
- ALERTHIS Integration: approved public application and cross-project API contracts; no implicit sibling workspace access.

### Skills

Use existing project skills only. For TTHIS, read `.agents/skills/tthis-php-mvc/SKILL.md` before authorized project work; load `scroll-world` for UI work and `tthis-worker` for authorized worker work. QA/Reviewer/Architect/Debug/Logic Specialist load domain skills when their assigned work requires them. The sole new authorized role skill is `.agents/skills/tthis-lead-approval/SKILL.md`, required for Lead in TEAM mode. No other new role skills are required. Do not load unrelated skills. For ALERTHIS, use only verified applicable existing skills; TTHIS-specific contracts apply when working on TTHIS, not automatically to ALERTHIS.

### Workflow modes

STRICT is default. READ_ONLY and TEAM require explicit Human selection. If ambiguous, use STRICT. Privacy, security, OS and provider restrictions apply in all modes.

- STRICT: preserve Inspect → Understand → Design → Human Review → Implement → Human Review → Verify → Human Review → Finalize. After each major phase finish only that scope, validate, update affected indexes/module docs/status/changelog, report files/tests/security/risks/issues, set matching WAITING_*_APPROVAL and stop. Explicit APPROVE DESIGN/BACKEND/FRONTEND/QA/FINAL (or unambiguous Thai equivalent) required. QA failure stops for Human direction.
- READ_ONLY: inspect and report only; no file edits, state-changing commands or documentation writes. Report status in chat.
- TEAM: Lead proposes a plan identifying project, mode, task ID, allowed paths/files, owners, contracts, acceptance tests, risks, rollback and exclusions. Stop at WAITING_DESIGN_APPROVAL. Human must explicitly approve that identified TEAM plan (APPROVE TEAM PLAN <task-id> or unambiguous Thai equivalent). Only then may assigned agents implement, verify, review and update approved documentation without repeated phase approvals. This is the sole exception to STRICT phase gates. QA remains read-only; Lead may reassign in-scope fixes for at most two fix/review cycles total. Stop on security issues, scope changes, policy conflicts, failed gates after the limit or unresolved blockers. Lead reports READY_FOR_OWNER_TESTING; only explicit Human final approval permits COMPLETED. No automatic deployment or commit/push authorization. Lead authorizes routine low-risk in-scope workflow actions without repeated Human approval, following the Lead skill. Tool approvals remain separate and mandatory; never impersonate Human approval or bypass platform controls.

Separate explicit Human approval is required for scope expansion, schema changes, dependencies, protected branches, security policy or permission changes, AGENTS.md edits, destructive operations and cross-project writes. Approval does not override prohibited production access or privacy rules. No automatic deployment. No implicit permission from shared folders.

### Coordination and resource limits

- Lead assigns only necessary agents; at most three active agents including Lead. If orchestration cannot be enforced, run sequentially with Human coordination. No nested orchestration or duplicate analysis. Members respond only when assigned or mentioned.
- One writer per file at a time, including shared documentation. Check Git status, preserve Human changes, coordinate handoffs and avoid destructive Git operations.
- Use concise handoffs: task ID, scope, files, contracts, evidence, blockers and next action. Reuse verified findings. No broad repository scans.
- Reserve 20% weekly quota when measurable; do not invent usage metrics. Use lowest suitable configured reasoning; escalate only when needed. Context compaction target 100K where supported; preserve decisions and evidence before compaction. These are policy targets, not guaranteed platform controls.
- Maintain STATUS.md as workflow source of truth where authorized; Lead consolidates changed files, checks performed/skipped, security/contract impact, limitations and approval state.

States: `PLANNING`, `DESIGNING`, `WAITING_DESIGN_APPROVAL`, `DESIGN_APPROVED`, `BACKEND_IN_PROGRESS`, `WAITING_BACKEND_APPROVAL`, `BACKEND_APPROVED`, `FRONTEND_IN_PROGRESS`, `WAITING_FRONTEND_APPROVAL`, `FRONTEND_APPROVED`, `QA_IN_PROGRESS`, `QA_FAILED`, `WAITING_QA_APPROVAL`, `QA_APPROVED`, `FINAL_REVIEW`, `WAITING_FINAL_APPROVAL`, `READY_FOR_OWNER_TESTING`, `QUERY_REQUIRED`, `WAITING_QUERY`, `BLOCKED`, `COMPLETED`.

Debug-only: `DEBUG_REQUESTED`, `DEBUG_IN_PROGRESS`, `DEBUG_FIXED`, `DEBUG_BLOCKED`.

## Validation and delivery

- Run `php -l` on every changed PHP file.
- Run local JS syntax/import checks when available; syntax does not prove runtime.
- Regenerate Composer autoload only after a relevant namespace/path/autoload change and separate Human authorization if scripts or side effects cannot be ruled out; never run database-dependent scripts.
- Use narrow synthetic tests; never production healthcare data.
- Review changed scope and ensure no unrelated changes.

Report outcome, files/purpose, contract/security impact, checks performed/skipped, limitations/issues and current approval state. Never claim runtime/database/browser success unless actually tested.


## V3.3 — Direct orchestration and safe command delegation

This section governs all roles and overrides conflicting older workflow instructions, not privacy or platform controls.

- Human communicates directly with TTHIS Lead. Lead is the sole coordinator and uses supported OpenBot delegation and TTHIS Development Team channel internally. Never require duplicate Human instructions in the channel. Verify actual delegation and returned results; never simulate agent participation. If direct-chat delegation is unavailable, report BLOCKED and explain the limitation. Do not silently switch to solo implementation.
- Default scope is TTHIS. STRICT remains default unless Human explicitly selects TEAM and approves the identified plan. Before approval, only authorized planning/read-only inspection is allowed. Lead may coordinate planning with necessary agents. After approval, Lead handles routine decisions and in-scope code edits, existing SQL modifications, safe commands, QA fixes and documentation without repeated workflow approval. All platform/provider permissions remain mandatory; no impersonation, automatic security prompt clicks or permission bypass.
- Select only necessary agents. At most three active agents including Lead, one writer per file, two total fix/review cycles, preserve 20% weekly quota when known. Use lowest suitable reasoning; reserve Logic Specialist for complex logic. Debug only on explicit Human request.
- ALERTHIS Integration is inactive by default. Activate only on explicit Human request for ALERTHIS development, integration or notification delivery through ALERTHIS. Ordinary TTHIS alerts, APIs, dashboards or existing references do not authorize activation. Do not inspect, mention for assignment, request review from, or modify ALERTHIS for ordinary TTHIS tasks. Explicitly scope cross-project reads/writes; deactivate specialist after task. Never send real notifications or call real endpoints.
- Lead consolidates missing query/essential semantic questions and requests SQL text or clarification only; continue independent work with synthetic fixtures. Existing authorized SQL may be modified within plan without additional workflow approval. No agent may execute SQL or connect to any database, including test or embedded databases. All real API calls, real records and Level 3 access remain prohibited. Level 2 source/contracts require prior organizational authorization and local screening; all test data independently synthetic.
- Lead may approve verified low-risk commands within approved scope: named-file PHP/JS syntax checks, static analysis, scoped read-only Git inspection, scoped file inspection, JSON validation, isolated synthetic unit/logic tests, mock API/UI tests, and asset builds using existing dependencies. Backend writes code; QA performs safe verification and does not fix application source. No blanket command authorization.
- Before execution verify exact executable, arguments, working directory, resolved paths (including junctions/symlinks), file ownership, inputs/outputs, scripts, imports, bootstrap, hooks, subprocesses and side effects. Ensure no database/SQL, real API, external transfer, secret or .env* access, destructive action, privilege escalation, dependency installation or system changes. Git output must be scoped to screened files; disable external diff/textconv helpers when applicable. Use isolated workspace with database/network access blocked. If behavior cannot be verified, deny execution and use static/synthetic alternative; report skipped checks. Never run unreviewed scripts or arbitrary shell evaluation.
- Record concise decisions: task, agent, sanitized command/path, scope, decision and reason. APPROVED_SAFE_COMMAND is workflow approval only; DENIED_PROHIBITED_COMMAND, HUMAN_APPROVAL_REQUIRED and USE_SYNTHETIC_ALTERNATIVE are other outcomes. Escalate mandatory platform approvals, scope changes, security risks, policy conflicts and unresolved blockers; do not override absolute prohibitions.
- Lead reports directly to Human with actual agent contributions, changed files, SQL changes, checks performed/skipped, risks, documentation and Human test checklist. READY_FOR_OWNER_TESTING only when implementation and required safe gates are complete; WAITING_QUERY or BLOCKED otherwise. Human alone executes SQL, tests real runtime and accepts completion. No automatic deployment.
