# App updates

Students on old builds should hear about new versions, and builds that can no longer work safely should be stopped, without nagging people every time they open the app.

## Two kinds of update

| Kind | What changes | How it reaches phones |
| --- | --- | --- |
| Over-the-air (OTA) | JavaScript, styles, images | `expo-updates` through EAS Update. Downloaded in the background, applied on the next launch. No store visit. |
| Store build | Native code, new permissions, SDK upgrades | App Store and Play Store. Needs the student to update. |

Most fixes ship OTA, so most students never see an update prompt. Prompts are only for store builds.

## Version check endpoint

`GET /api/v1/app/version?platform=ios&version=1.4.0&build=42` (public, cached at the edge for 5 minutes)

```json
{
  "latest": "1.5.0",
  "min_supported": "1.3.0",
  "level": "soft",
  "store_url": "https://apps.apple.com/app/id...",
  "notes": ["Voice notes in chats", "Faster feed"]
}
```

- `level` is `none`, `soft` (newer build available) or `hard` (this build is below `min_supported`).
- Every API request also carries `X-App-Version`, `X-App-Build` and `X-App-Platform`. If a build is below `min_supported`, the API answers `426 Upgrade Required` and the app switches to the update screen. This catches students who leave the app open for days.
- The app checks on launch and when it returns to the foreground, at most every 6 hours.

## What students see

- **Soft:** a dismissible sticker-style banner on Home ("New drop: voice notes in chats. Update"). Shown at most once every 3 days per version, never during onboarding or mid-action.
- **Hard:** a full screen with the release notes and one Update button that opens the store. Used only for security fixes or API changes the old build cannot handle. Drafts stay saved for when they come back.
- **What's new:** after an update lands (OTA or store), a short sheet with the notes, shown once.

## Staff control (Filament)

`app_releases` table: platform, version, build, notes, store URL, release date, and whether it raises `min_supported`. Staff add a release once it is live in the store, preview who is affected (device counts by version from `user_devices`), and choose:

- **Publish quietly:** soft banner only.
- **Publish and notify:** one push to devices on older builds ("A new version is out"), sent once per release, respecting quiet hours and the student's push settings.
- **Raise minimum:** older builds are hard-blocked. Needs a second staff member to confirm.

## Data

- `user_devices` gains `app_version`, `app_build` and `os_version`, updated from the request headers (throttled).
- Staff dashboard: share of active devices per version, so we know when an old build can be retired.

## Rules

- The API stays backward compatible within `/v1`. Raising the minimum is a last resort, not a release habit.
- OTA updates are tied to a fingerprint `runtimeVersion`, so JavaScript never lands on a native build that cannot run it.
- Update pushes count toward the daily push budget in the retention playbook.
