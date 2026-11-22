# Realtime

Laravel Reverb (Pusher protocol). Events are small "something changed" signals carrying ids only; clients refetch through the REST API, so visibility rules live in one place. If the socket is down, the API still works and the app falls back to polling.

## Connecting

- Socket: `REVERB_HOST:REVERB_PORT` (8080 locally, 443 with TLS in production).
- Channel auth: `POST /api/broadcasting/auth` with the Sanctum bearer token, `socket_id` and `channel_name`.

## Channels

| Channel | Who may join | Events |
| --- | --- | --- |
| `private-users.{userId}` | That user | `message.created`, `message.deleted`, `conversation.read`, `conversation.updated` (inbox refresh) |
| `private-conversations.{id}` | Participants who haven't left | `message.created`, `message.updated`, `message.deleted`, `conversation.read`, `conversation.updated` |
| `private-typing.{id}` | Participants, only when nobody's request is pending and nobody is blocked | client event `client-typing` |
| `posts` (public) | Anyone | `post.removed` `{ id }` |

## Typing signal

Sent as the client event `client-typing`, at most every 300 ms while active:

```json
{ "u": "<sender id>", "s": "t", "n": 3, "k": [0, 110, 240], "d": 1 }
```

- `s`: `t` typing, `r` recording a voice note, `i` stopped.
- `n`: draft length bucket, 0 to 12, about 20 characters each.
- `k`: keystroke offsets in ms within the window, replayed by the receiver for real rhythm.
- `d`: present when the sender deleted a chunk (shown as "rewriting…").
- `a`: 0 to 1 loudness samples while recording.

No text or audio is ever sent. Turning off "Show when I'm typing" stops both sending and seeing.
