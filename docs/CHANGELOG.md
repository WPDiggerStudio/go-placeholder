# Changelog

## 2026-02-27
- Added guest-session authorization checks for session status, file actions, and ZIP downloads.
- Added `guest_token` cookie management in session creation flow.
- Added API routing + `VerifyWpSignature` middleware for WordPress signed requests.
- Added dashboard route and new Inertia pages (`Landing`, `History`) to fix missing-page runtime failures.
- Hardened WordPress plugin with nonce/capability checks, sanitized settings, and safer request handling.
- Added architecture/deployment documentation.
