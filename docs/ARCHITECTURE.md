# Architecture Overview

## Platform
- **Backend:** Laravel 12 app handling sessions, assets, queue jobs, API endpoints, and storage.
- **Frontend:** Inertia + Vue pages (`Landing`, `SessionShow`, `History`, `Dashboard`) with Tailwind-based components.
- **Processing:** `ProcessAssetJob` executes image optimization via `OptimizationEngine` (Intervention driver).
- **Storage:** Local disk paths split by `sessions/*` and `sites/*`.
- **WordPress Integration:** Signed API requests (`X-Public-Key`, `X-Timestamp`, `X-Signature`) verified by `VerifyWpSignature` middleware.

## Key data model
- `optimization_accounts` (plans/limits)
- `optimization_sites` (public key + secret)
- `optimization_sessions` (user or guest sessions + settings)
- `optimization_assets` (input/output metadata and statuses)

## Queue model
- Upload => create queued asset => dispatch `ProcessAssetJob`.
- Job retries up to 3 times with backoff.
- Dedupe path reuses previous optimized output when checksum+settings match.
