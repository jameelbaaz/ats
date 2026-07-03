# LinkedIn Jobs Auto-Publish Architecture (Workopia)

## 1) Objective

When a job owner creates a job in Workopia, the job should be published to LinkedIn Jobs automatically, reliably, and with full auditability.

## 2) Current State (Your App)

- Job creation entrypoint: `POST /jobs` in `app/Http/Controllers/JobController.php`.
- Persistence: `job_listings` table via `App\Models\Job` (custom table name).
- Queue driver is already configured (`config/queue.php`, default `database`).
- No LinkedIn integration objects, status tracking, or async publish pipeline yet.

## 3) External Constraints (LinkedIn)

- LinkedIn Talent APIs are restricted to approved partners.
- Job Posting API overview currently states they are not accepting new Job Posting API partnerships and directs teams to Apply Connect access request.
- Job Posting endpoints are asynchronous (task-based) and require polling task status after create/update/delete.
- Versioned Talent API path is `https://api.linkedin.com/rest/` (for supported endpoints/versions).

References:
- https://learn.microsoft.com/en-us/linkedin/talent/job-postings/api/overview
- https://learn.microsoft.com/en-us/linkedin/talent/job-postings/api/create-basic-jobs
- https://learn.microsoft.com/en-us/linkedin/talent/job-postings/job-posting-release-notes
- https://learn.microsoft.com/en-us/linkedin/shared/authentication/getting-access

## 4) Target Architecture

### 4.1 High-Level Components

1. Job Write Path
- `JobController@store` creates job in `job_listings`.
- After DB commit, dispatch domain event `JobCreated`.

2. Outbox + Queue
- Write a `linkedin_publish_requested` event into an outbox table in the same transaction.
- A queue worker consumes outbox rows and dispatches `PublishJobToLinkedIn` job.

3. LinkedIn Publisher
- `LinkedInJobPayloadMapper` maps `job_listings` record to LinkedIn schema.
- `LinkedInApiClient` sends request to LinkedIn.
- Store returned task URN and status.

4. Task Status Poller
- Scheduled command polls `simpleJobPostingTasks` for IN_PROGRESS tasks.
- Updates local sync records to `SUCCEEDED` / `FAILED`.

5. Sync Ledger & Audit
- `linkedin_job_syncs` table tracks each outbound operation and lifecycle state.
- Includes request/response metadata, retries, error codes, and final LinkedIn posting URN.

### 4.2 Component Diagram

```mermaid
flowchart LR
    U[Job Owner UI] --> C[JobController@store]
    C --> DB[(job_listings)]
    C --> O[(integration_outbox)]
    O --> Q[Queue Worker]
    Q --> P[PublishJobToLinkedIn]
    P --> M[LinkedInJobPayloadMapper]
    P --> A[LinkedInApiClient]
    A --> LI[LinkedIn Talent API]
    P --> S[(linkedin_job_syncs)]
    SCH[Scheduler] --> POLL[PollLinkedInTaskStatus]
    POLL --> LI
    POLL --> S
```

## 5) Data Model

### 5.1 New Table: `linkedin_job_syncs`

- `id`
- `job_id` (FK -> `job_listings.id`)
- `operation` enum: `CREATE|UPDATE|DELETE`
- `state` enum:
  - `PENDING`
  - `DISPATCHED`
  - `IN_PROGRESS`
  - `SUCCEEDED`
  - `FAILED_RETRYABLE`
  - `FAILED_PERMANENT`
  - `BLOCKED_NOT_ELIGIBLE`
- `external_job_posting_id` (string, unique per tenant/job)
- `linkedin_task_urn` (nullable)
- `linkedin_job_posting_urn` (nullable)
- `request_payload` (json)
- `response_payload` (json)
- `error_code` (nullable)
- `error_message` (nullable)
- `attempts` (int)
- `next_retry_at` (nullable datetime)
- `published_at` (nullable datetime)
- timestamps

Indexes:
- `(state, next_retry_at)`
- `(job_id, operation, created_at)`
- unique `(external_job_posting_id, operation)` if your lifecycle strategy requires strict uniqueness per operation.

### 5.2 New Table: `integration_outbox`

- `id`
- `aggregate_type` (e.g., `job`)
- `aggregate_id` (`job_listings.id`)
- `event_type` (`job.created`, `job.updated`, `job.deleted`)
- `payload` (json)
- `status` (`NEW|PROCESSING|DONE|FAILED`)
- `available_at`
- timestamps

### 5.3 Optional Columns on `job_listings`

- `publish_to_linkedin` boolean default `true`
- `linkedin_sync_state` cached state for fast UI badge rendering

## 6) Event Flows

### 6.1 Create Job -> Auto Publish

```mermaid
sequenceDiagram
    participant Owner as Job Owner
    participant App as Workopia
    participant DB as MySQL
    participant W as Queue Worker
    participant LI as LinkedIn API

    Owner->>App: Submit Create Job form
    App->>DB: Insert job_listings row
    App->>DB: Insert integration_outbox(job.created)
    App-->>Owner: 201/redirect success
    W->>DB: Read outbox row
    W->>LI: POST simpleJobPostings (CREATE)
    LI-->>W: task URN (async)
    W->>DB: Insert linkedin_job_syncs (IN_PROGRESS)
```

### 6.2 Update Job

- Emit `job.updated` outbox event.
- Queue job sends LinkedIn update operation.
- Preserve idempotency using stable `external_job_posting_id`.

### 6.3 Delete Job

- Emit `job.deleted` outbox event.
- Queue job sends LinkedIn close/delete operation.
- Mark local sync `SUCCEEDED` only after LinkedIn task completes.

## 7) Mapping: Workopia -> LinkedIn Job Schema

Use deterministic mapping and defaults where Workopia fields are missing.

- `externalJobPostingId` <- deterministic key, e.g., `workopia:{job_id}`
- `integrationContext` <- tenant integration URN (stored per customer/account)
- `title` <- `job_listings.title`
- `description` <- `job_listings.description`
- `companyName` <- `job_listings.company_name`
- `companyPageUrl` <- `job_listings.company_website`
- `location` <- concat `address/city/state/zipcode`
- `listedAt` <- job create timestamp (epoch ms)
- `posterEmail` <- `contact_email`
- `employmentStatus` <- map from `job_type`
- `workplaceTypes` <- from `remote` boolean (`REMOTE` vs `ONSITE/HYBRID` policy)
- `categories` <- from `tags` parser + category mapper
- `experienceLevel` <- derived from title/tags/default policy

Notes:
- Do not send unsupported/deprecated fields.
- Keep mapper versioned so schema changes do not break old jobs.

## 8) Reliability, Idempotency, and Error Handling

1. Idempotency
- Use stable `externalJobPostingId` for the same logical job.
- De-duplicate outbox processing with unique constraint on `(aggregate_type, aggregate_id, event_type, created_at bucket)` or explicit idempotency key.

2. Retry Strategy
- Retries only for transient failures (`429`, `5xx`, network timeout).
- Exponential backoff: `1m, 5m, 15m, 1h, 6h`.
- Max attempts: 8; then `FAILED_PERMANENT`.

3. Async Task Polling
- Poll every 5 minutes for `IN_PROGRESS`.
- Task status transitions persisted in `linkedin_job_syncs`.

4. Failure Isolation
- Never fail local job creation if LinkedIn publish fails.
- UI shows warning badge and retry action.

## 9) Security and Compliance

- OAuth tokens stored encrypted at rest (Laravel encrypted cast or app-level encryption).
- Least-privilege scopes only.
- Secrets from `.env`/secret manager, never hardcoded.
- Redact PII/secrets from logs.
- Store legal acceptance metadata for LinkedIn terms if required for tenant onboarding.

## 10) Operational Observability

Metrics:
- publish success rate
- median publish latency
- retry rate
- permanent failure count
- in-progress age > SLA threshold

Logs:
- Correlation ID per job lifecycle (`job_id`, `externalJobPostingId`, `linkedin_task_urn`).

Alerts:
- Success rate drops below threshold (for last 15 min)
- Queue backlog exceeds threshold
- Any tenant with consecutive permanent failures

## 11) Proposed Laravel Structure

- `app/Domain/Jobs/Events/JobCreated.php`
- `app/Domain/Jobs/Events/JobUpdated.php`
- `app/Domain/Jobs/Events/JobDeleted.php`
- `app/Listeners/QueueLinkedInPublish.php`
- `app/Jobs/LinkedIn/PublishJobToLinkedIn.php`
- `app/Jobs/LinkedIn/PollLinkedInTaskStatus.php`
- `app/Services/LinkedIn/LinkedInApiClient.php`
- `app/Services/LinkedIn/LinkedInJobPayloadMapper.php`
- `app/Services/LinkedIn/LinkedInSyncService.php`
- `app/Models/LinkedInJobSync.php`
- `app/Models/IntegrationOutbox.php`
- `app/Console/Commands/PollLinkedInTasksCommand.php`

## 12) Rollout Plan

1. Phase 0 - Eligibility Gate
- Add tenant-level flag: `linkedin_enabled`.
- If not eligible/approved, mark sync rows as `BLOCKED_NOT_ELIGIBLE`.

2. Phase 1 - Internal Pipeline
- Implement outbox, queue jobs, ledger tables, and mapper.
- Feature flag disabled for production tenants.

3. Phase 2 - Sandbox/Partner Validation
- Validate schema, throttling, task polling, retries.
- Add dashboards and alerts.

4. Phase 3 - Controlled Production
- Enable by tenant allowlist.
- Monitor SLOs and error classes.

## 13) Acceptance Criteria

- Creating a job always creates exactly one publish sync record.
- LinkedIn publish is attempted asynchronously within 1 minute.
- Transient failures retry automatically with backoff.
- Permanent failures are visible in UI and auditable.
- Update/delete operations keep LinkedIn job lifecycle in sync.
- No duplicate LinkedIn postings for the same local job ID.

