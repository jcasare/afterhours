# Security

How the platform protects students, what is still open, and what must be true before production.

## Threats we design for

| Threat | Why it matters here |
| --- | --- |
| SIM swap and stolen inboxes | Sign-in uses codes to a phone or email; SIM-swap fraud is common in Ghana (MoMo) |
| SMS toll fraud ("pumping") | Attackers trigger codes to premium numbers and we pay per text |
| Harassment, stalking, doxxing | Campus apps put people in the same physical place |
| Account takeover of staff | Staff can remove content and suspend accounts |
| Abuse of uploads | Storage exhaustion, decompression bombs, location leaks through photo metadata |
| Scraping and enumeration | Profiles, followers and posts of students |

## Controls in place

### Sign-in and sessions

- Passwordless 6-digit codes. Stored as HMACs, 10-minute expiry, 60-second resend cooldown, burned after 5 wrong attempts.
- Rate limits per destination (normalised, so number spellings share one budget) and per IP. Global API limit per user.
- SMS only to allowed countries (`AUTH_SMS_REGIONS`, Ghana by default).
- Code-request responses never reveal whether an email or phone has an account. Username sign-in shows a masked destination, since usernames are public.
- Google and Apple ID tokens verified against published keys: signature, issuer, audience, expiry; Apple nonce prevents replay. Only provider-verified emails link accounts.
- Sanctum tokens expire after 180 days and are pruned daily. Suspended accounts are cut off on their next request and their tokens revoked.
- **Student 2-step (opt-in):** a sign-in on an untrusted device also needs a code from the account's *other* contact, or a one-time backup code (stored as HMACs). Devices can be remembered, listed and signed out remotely. Turning 2-step off needs a fresh code. Existing accounts get an email for every new device.
- **Staff 2-step:** authenticator app with recovery codes, optional with a suggestion banner; `STAFF_MFA_REQUIRED=true` enforces it. Never prompted in local development.
- Local-only conveniences (`AUTH_EXPOSE_CODES`) require `APP_ENV=local` as well as the flag.

### Authorisation and privacy

- Policies on every content action. Posts the viewer may not see return 404, not 403, so followers-only posts and blocks leak nothing.
- Campus scoping, post audiences, profile visibility (bio and lists), and blocks in both directions are enforced on the server.
- Content from suspended accounts disappears from feeds, comments and profiles.
- Reports can only target things the reporter can see. Interaction signals are accepted only for visible posts.
- Private fields (email, phone, security state) appear only on the account's own `/me` response.
- Verification timestamps, staff and status flags are never mass-assignable.
- Account deletion in the app (type your username to confirm) removes the account, its content and its files, and corrects counts on other people's posts.

### Messaging

- Conversations are visible only to participants; outsiders get 404. Blocks stop new chats and new messages.
- Messages from outside the recipient's chosen audience become requests: capped at five until accepted, photos and videos hidden until accepted, pushes say "New message request" with no preview.
- Sends are idempotent on a client id. Senders can delete for everyone, which also deletes the media.
- Participants can report a message; moderators see that message only.
- Not end-to-end encrypted in the MVP (see Known gaps).
- Live updates (Reverb) carry ids only, never message content; clients refetch through the API. Private channels are authorised with the same bearer token: your own inbox channel, chats you're in, and typing only once every request is accepted and nobody is blocked.
- Typing signals carry rhythm, rough draft length and voice loudness, never text or audio. Turning them off is reciprocal.

### Uploads

- Images are re-encoded to WebP, which strips EXIF (including GPS). Originals are never stored.
- Pixel cap checked from the header before decoding, to stop decompression bombs. Size and type limits.
- Uploads never attached to a post, profile or message are deleted after 24 hours.
- Videos (messages only, up to 30 s) are probed with ffprobe, then transcoded in the background to H.264 at up to 720p with metadata stripped; the original upload is deleted. Voice notes (comments and messages, up to 30 s) are converted to mono AAC with metadata stripped. Commands are run as argument arrays, never through a shell.

### Platform

- Production refuses to boot with `APP_DEBUG=true`, the log SMS driver, exposed codes, or no `APP_KEY`.
- CORS limited to configured browser origins. Baseline security headers on every response; API responses are `no-store`.
- Mobile: tokens in the Keychain or Keystore (SecureStore); release builds require an `https://` API URL; signing out clears the query and image caches.
- **Anonymous content:** the author is kept on the row and hidden only in API responses (posts, comments, activity, push). Aliases are per post, so anonymous people cannot be followed across threads. Anonymous posts are rate limited and excluded from profiles and counts. Staff see real authors through reports.
- **App lock (opt-in):** Face ID, Touch ID or fingerprint, with a 4-digit app PIN as fallback (salted hash in SecureStore). Locks on launch and after a chosen time away; the app-switcher preview is covered while inactive. Five wrong PINs sign the device out, so the PIN cannot be brute-forced; getting back in needs a sign-in code. Sign-out removes the lock.

## Known gaps

| Gap | Plan |
| --- | --- |
| Media URLs are public and unguessable, but not signed | Move to S3 with short-lived signed URLs behind the CDN before launch |
| No content security policy for the admin panel | Add a CSP compatible with Filament and Livewire |
| Messages will not be end-to-end encrypted in the MVP | Stated in the privacy policy; staff read messages only through reports, audit-logged |
| No admin audit log yet | Backlog 1.8 |
| Staff can see who wrote anonymous content without a logged reveal | Audit-logged reveal action in Filament, with the admin audit log |
| Push approval of new sign-ins and passkeys | After push notifications ship |
| `minimatch` ReDoS advisory in Expo's build tooling | Dev-time only, not shipped; update when Expo bumps it |
| Web sign-in (Sanctum SPA cookies, CSRF) | When the student web app gets accounts |

## Production checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY` stored in a secrets manager
- [ ] Real SMS driver configured; `AUTH_SMS_REGIONS` set; `AUTH_EXPOSE_CODES=false`
- [ ] `CORS_ALLOWED_ORIGINS` set to the real web origins
- [ ] HTTPS everywhere, HSTS on the load balancer, `SESSION_SECURE_COOKIE=true`
- [ ] `MEDIA_DISK` on S3-compatible storage with signed URLs and a CDN
- [ ] Scheduler running (orphan media, expired tokens, old activity) and a queue worker running, with a long enough timeout for video transcodes
- [ ] `ffmpeg` and `ffprobe` installed on API and worker hosts (`FFMPEG_BINARY`, `FFPROBE_BINARY` if not on PATH)
- [ ] Redis for cache, sessions and queues, not reachable from the internet
- [ ] Reverb behind TLS (`wss://`) with its own `REVERB_APP_KEY` and `REVERB_APP_SECRET`, `allowed_origins` narrowed, and supervised like the queue worker
- [ ] Database backups encrypted and restore-tested
- [ ] Google and Apple client IDs set; Sign in with Apple configured for the bundle ID
- [ ] Staff accounts created with `php artisan staff:create`; decide on `STAFF_MFA_REQUIRED`
- [ ] Privacy policy and data protection review under Ghana's Data Protection Act 2012 (Act 843)

## Reporting a vulnerability

Report privately to the security contact listed in the app and on the website. Do not open public issues for security problems.
