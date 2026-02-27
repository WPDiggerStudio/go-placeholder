# CompressorForge Pro & KyNet Image Optimizer

A Laravel + Inertia image optimization platform with a companion WordPress plugin.

## Deep Review Findings (prioritized)

### P0 (fixed)
- Missing access control for guest sessions (`/sessions/{id}/status`, file download/delete/retry/original, ZIP download).
- Missing API route registration for WordPress endpoints and missing request signature verification middleware.
- Broken web rendering due to missing Inertia pages (`Landing`, `History`) and missing `dashboard` route.

### P1 (partially addressed)
- WordPress plugin security gaps: missing nonce/capability checks and weak option sanitization.
- Hardcoded plugin API URL and weak request handling patterns.

### P2 (next)
- Full premium dashboard with billing/quotas/team UX.
- Expanded test matrix and CI.
- Object storage + malware scanning integrations.

## Implemented Product Direction

### Free tool flow
- Landing page with compression settings and drag/drop upload.
- Instant session creation and queueing.
- Session page with status polling and ZIP download.

### Premium foundation
- Signed API for WordPress/site clients.
- History and dashboard routing structure.
- Data model already supports account/site/session separation for future plans/quotas.

## Docs
- `docs/ARCHITECTURE.md`
- `docs/DEPLOYMENT.md`
- `docs/CHANGELOG.md`

## Dev Commands
- `npm run dev`
- `php artisan serve`
- `php artisan queue:work`
- `php artisan test`
