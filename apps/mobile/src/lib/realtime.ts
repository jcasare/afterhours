import Echo from "laravel-echo";
import * as PusherModule from "pusher-js";
import { useSyncExternalStore } from "react";
import { getApiToken } from "./api";
import { resolveApiUrl } from "./apiUrl";

// The React Native build of pusher-js exports `{ Pusher }` (sometimes wrapped again in
// `default`), not the class itself, so find the constructor whichever shape we get.
const Pusher = [
  PusherModule,
  (PusherModule as any).default,
  (PusherModule as any).Pusher,
  (PusherModule as any).Pusher?.default,
  (PusherModule as any).default?.Pusher,
].find((candidate) => typeof candidate === "function");

export type RealtimeStatus = "off" | "connecting" | "connected" | "offline";

let echo: Echo<"reverb"> | null = null;
let status: RealtimeStatus = "off";
const listeners = new Set<() => void>();

function setStatus(next: RealtimeStatus) {
  if (next === status) return;
  status = next;
  listeners.forEach((l) => l());
}

/** Reverb sits next to the API: same host, its own port. */
function socketConfig() {
  const key = process.env.EXPO_PUBLIC_REVERB_KEY;
  if (!key) return null;

  const api = new URL(resolveApiUrl());
  const secure = api.protocol === "https:";
  const port = Number(
    process.env.EXPO_PUBLIC_REVERB_PORT || (secure ? 443 : 8080),
  );

  return {
    key,
    host: process.env.EXPO_PUBLIC_REVERB_HOST || api.hostname,
    port,
    secure,
    authUrl: `${api.origin}/api/broadcasting/auth`,
  };
}

/** Without a key the app keeps working on polling alone. */
export function connectRealtime(): Echo<"reverb"> | null {
  if (echo) return echo;
  const config = socketConfig();
  if (!config || !Pusher) return null;

  // Live updates are optional: if the client can't start, the app stays on polling.
  try {
    echo = new Echo({
      broadcaster: "reverb",
      Pusher,
      key: config.key,
      wsHost: config.host,
      wsPort: config.port,
      wssPort: config.port,
      forceTLS: config.secure,
      enabledTransports: ["ws", "wss"],
      authorizer: (channel: { name: string }) => ({
        authorize: (
          socketId: string,
          callback: (error: Error | null, data: any) => void,
        ) => {
          fetch(config.authUrl, {
            method: "POST",
            headers: {
              Accept: "application/json",
              "Content-Type": "application/json",
              Authorization: `Bearer ${getApiToken() ?? ""}`,
            },
            body: JSON.stringify({
              socket_id: socketId,
              channel_name: channel.name,
            }),
          })
            .then((r) =>
              r.ok
                ? r.json()
                : Promise.reject(
                    new Error(`Channel auth failed (${r.status})`),
                  ),
            )
            .then((data) => callback(null, data))
            .catch((error: Error) => callback(error, null));
        },
      }),
    });
  } catch (error) {
    if (__DEV__)
      console.warn("Realtime is off, falling back to polling:", error);
    echo = null;
    return null;
  }

  setStatus("connecting");
  echo.connector.pusher.connection.bind(
    "state_change",
    ({ current }: { current: string }) => {
      setStatus(
        current === "connected"
          ? "connected"
          : current === "connecting" || current === "initialized"
            ? "connecting"
            : "offline",
      );
    },
  );

  return echo;
}

export function disconnectRealtime() {
  echo?.disconnect();
  echo = null;
  setStatus("off");
}

export const getEcho = () => echo;
export const isRealtimeLive = () => status === "connected";

export function useRealtimeStatus(): RealtimeStatus {
  return useSyncExternalStore(
    (listener) => {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    () => status,
  );
}
