# Research: Design Systems and Campus Transit

Date: 2026-11-22. Scope: design systems we can drive through MCP for a Nuxt web + Expo mobile campus app, the standards to build against, and how to add campus bus scheduling and tracking.

## 1. The constraint that decides everything

Web is Vue (Nuxt) and mobile is React Native. **No component library spans both.** Tamagui and gluestack can share components between React web and React Native, but not with Vue. So the shared layer has to be **design tokens**, not components, and each platform gets the best library for that platform.

## 2. MCP-connectable options

| Option | Platform | MCP server | Status | Verdict |
| --- | --- | --- | --- | --- |
| **Nuxt UI v4** | Web (Vue) | `https://ui.nuxt.com/mcp`, hosted, no auth | Official | **Use.** Component API, props, slots, theming via MCP. Tailwind v4 `@theme` tokens, Reka UI accessibility primitives, free. |
| Nuxt docs | Web | `https://nuxt.com/mcp` | Official | **Use** for framework docs. |
| shadcn-vue | Web (Vue) | `shadcn-vue mcp` via CLI | Official CLI, community MCP mirrors | Fallback if we want copy-in ownership on web. |
| **React Native Reusables** | Mobile | `rnr-mcp-server --framework expo`; registry is shadcn-CLI compatible | Library maintained, MCP community-built | **Use.** shadcn-style copy-in components, styled with Uniwind (Tailwind v4), so we own the code and can restyle fully. |
| gluestack-ui | Mobile | `gluestack-ui-mcp-server` | Community, very early | Runner-up. Larger component set, but heavier and with compatibility reports. |
| Tamagui | Mobile + React web | None found | n/a | Skip. Its main advantage (sharing with web) doesn't apply to a Vue web app. |
| **Expo MCP** | Mobile | `https://mcp.expo.dev/mcp` (remote), `expo-mcp` (local, SDK 54+) | Official, free plan included | **Use.** Versioned Expo docs, and local tools for driving the running app. |
| **Figma MCP + Code Connect** | Design to code | Figma official server and Claude connector | Official | **Use once designs exist.** `get_variable_defs` exports variables as tokens. Code Connect maps Figma components to our real components. |
| Filament | Admin | None needed | n/a | Keep. Theme it from the same tokens. |

## 3. Recommended stack

```text
packages/design-tokens   DTCG 2025.10 JSON  →  Style Dictionary
   ├─ CSS variables + Tailwind v4 @theme   → apps/web (Nuxt UI)
   ├─ Uniwind theme CSS + TS tokens         → apps/mobile (Uniwind + RN Reusables)
   └─ Filament color palette                → apps/api admin
Figma variables ⇄ tokens (via Figma MCP / Tokens Studio)
```

- **Tokens:** the W3C Design Tokens Community Group format reached its first stable version (2025.10) in October 2025. Style Dictionary, Tokens Studio and Terrazzo implement it. One token source feeds all three surfaces, and Figma can sync to it.
- **Web:** Nuxt UI v4, themed entirely from tokens. Its defaults are generic, so we override radius, colour, type and motion and write our own content components (post card, club card, event card, bus ETA card).
- **Mobile:** React Native Reusables on Uniwind. Uniwind is Tailwind v4 for React Native, so mobile reads the same token CSS as web (NativeWind v5 is still an RC). Copy-in means no dependency lock and full control of the look.
- **Why not one "big" design system (Material 3, Carbon, Fluent)?** They are excellent references, but adopting one wholesale makes a student social app look like enterprise software or a stock Android app. We take their *rules* (below), not their *look*.

## 4. Industry standards we build against

| Area | Standard | What it means for us |
| --- | --- | --- |
| Accessibility | WCAG 2.2 AA | 4.5:1 text contrast, visible focus, 24px minimum target (we use 48dp), no drag-only interactions, captions on video. |
| Platform conventions | Material 3 (Android), Apple HIG (iOS) | Native back behaviour, system sheets, bottom navigation, dynamic type, respect reduced motion. Android first, since most KNUST students use Android. |
| Tokens | DTCG 2025.10 | Single token source, semantic layer (`color.surface.raised`) over primitive layer (`plum.800`). |
| Mobile security | OWASP MASVS | Secure token storage (SecureStore), certificate pinning later, no secrets in the bundle. |
| Transit data | GTFS Schedule + GTFS-Realtime | Industry format for routes, stops, timetables, live positions and alerts. |
| Privacy | Ghana Data Protection Act 2012 (Act 843) | Location data is personal data: purpose limitation, retention limits, consent. Confirm with local counsel. |
| Performance | Core Web Vitals (web), sub-2s cold start on mid-range Android | Budget payloads, cache schedules offline. |

## 5. Campus bus scheduling and tracking

### What students need (benchmarked against TransLoc, Passio GO)

1. Live map of buses on each route.
2. "Next bus at my stop" with an ETA, from the nearest stop by default.
3. Timetables that work offline.
4. Service alerts (reroutes, suspensions, delays) in-app and by push.
5. "Notify me when the bus is 3 minutes away."
6. Crowding level ("seats", "standing", "full"). KNUST reporting points to too few shuttles for demand, so this matters more than usual.

Lesson from the field: the University of Chicago moved from TransLoc to Passio GO and is now adding Citymapper after poor satisfaction scores. Tracking only works if the **data is reliable**, so driver compliance and ETA accuracy matter more than map polish.

### KNUST context (verify with the Transport Unit)

- Shuttles run between halls of residence, academic areas, the commercial area, and occasionally Tech Junction.
- Shuttles and KNUST-embossed taxis are the only commercial vehicles allowed on campus.
- No published route or stop list was found online. We will need to map stops ourselves or get the list from the Transport Unit. A 2024 accessibility study surveyed six shuttle stops.
- The fare on the official page (50Gp) is likely dated. Fares are display-only in the MVP, with no payment.

### Architecture

| Concern | Decision |
| --- | --- |
| Data model | GTFS-aligned: routes, stops, trips, stop_times, shapes, service calendars, vehicles, service alerts. Lets us export a standard GTFS feed later (and get KNUST shuttles into Google Maps). |
| Position source | **Separate lightweight driver app** (Expo, Android, background location as a foreground service). This keeps background-location permission and its Google Play review out of the student app. Dedicated GPS trackers are the upgrade path if driver phones prove unreliable. |
| Update rate | Driver app sends a fix every 5 to 10 s while on shift. gtfs.org recommends publishing at least every 30 s. We stay well inside that and mark positions stale after 90 s. |
| Ingest | `POST /transit/positions` (batched, idempotent). Latest position per vehicle in Redis. History in a Postgres table partitioned by day, retained 30 days. |
| Live delivery | Laravel Reverb broadcasts `route.{id}` channels. Clients fall back to 15 s polling on poor networks. **Realtime moves earlier in the roadmap because of this.** |
| ETA | v1: distance along route shape at observed speed, capped by schedule. v2: historical segment travel times by hour of day. |
| Maps | MapLibre (no licence fee) with OpenStreetMap tiles from a hosted provider or self-hosted PMTiles. This avoids Google Maps per-load pricing at campus scale. Needs an Expo development build. |
| Privacy | Students are never tracked. Drivers are tracked only while on shift, and their positions are tied to the vehicle, not exposed with their name. |
| Android reliability | Foreground service with `killServiceOnDestroy: false`, test against OEM battery killers (Tecno, Infinix, Samsung are common in Ghana). |

### Biggest risks are not technical

1. **Operator buy-in.** Shuttles are run by operators, so drivers must actually run the app. This needs a partnership with the Transport Unit and the operators.
2. **Stop data.** No public source exists, so someone has to walk the routes and map the stops.
3. **Driver devices.** Every bus needs a phone with data and power. Budget for cheap dedicated devices and in-bus chargers.

## Sources

- Nuxt UI MCP: https://ui.nuxt.com/docs/getting-started/ai/mcp
- Nuxt MCP: https://nuxt.com/docs/guide/ai/mcp
- shadcn MCP and registries: https://ui.shadcn.com/docs/mcp, https://www.shadcn-vue.com/docs/registry/getting-started
- React Native Reusables: https://github.com/founded-labs/react-native-reusables, rnr-mcp-server: https://app.unpkg.com/rnr-mcp-server@1.0.0/files/README.md
- gluestack MCP (community): https://github.com/gauravsaini/gluestack-ui-mcp-server
- RN library landscape 2026: https://blog.logrocket.com/best-react-native-ui-component-libraries/, https://reactnativerelay.com/article/react-native-styling-2026-nativewind-unistyles-tamagui-compared
- Expo MCP: https://docs.expo.dev/eas/ai/mcp, https://expo.dev/changelog/the-expo-mcp-server-is-now-available-on-the-free-plan
- Figma MCP and Code Connect: https://github.com/figma/mcp-server-guide, https://figma.com/blog/the-benefits-of-code-connect-in-mcp
- DTCG 2025.10: https://w3.org/community/design-tokens/2025/10/28/design-tokens-specification-reaches-first-stable-version/
- GTFS-Realtime best practices: https://gtfs.org/documentation/realtime/, https://dot.ca.gov/cal-itp/california-minimum-general-transit-feed-specification-gtfs-guidelines-v2_0
- TransLoc: https://transloc.com/solutions/gtfs/, Passio GO at UChicago: https://safety-security.uchicago.edu/Transportation/PassioGO, Chicago Maroon coverage: https://chicagomaroon.com/tag/passio-go
- KNUST transport: https://www.knust.edu.gh/node/69, shuttle stop accessibility study: https://engrxiv.org/preprint/view/4729, shuttle shortage report: https://www.myjoyonline.com/?p=1007936
- Expo background location: https://docs.expo.dev/versions/v58.0.0/sdk/location/, https://expo.dev/blog/how-to-build-a-resilient-activity-tracker-with-expo
- Maps pricing comparison: https://www.pkgpulse.com/guides/react-native-maps-vs-mapbox-rn-vs-maplibre-rn-mobile-2026, https://www.woosmap.com/blog/maplibre-alternative
