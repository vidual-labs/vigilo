# Webhooks

Outgoing, HMAC-signed webhooks for n8n, Make, Slack and friends.

*Notifications* → *Webhooks* adds endpoints. vigilo POSTs JSON:

| Event | When | Body |
|---|---|---|
| `finding.critical` | a critical finding opens, reopens or escalates | `{"event", "sent_at", "vigilo_version", "text", "finding": {…}}` |
| `digest` | after the scheduled daily run | `{"event", "sent_at", "vigilo_version", "text", "summary": {"critical", "warning", "info", "new"}, "findings": [{…}]}` |
| `ping` | *Send test* button | `{"event": "ping", …, "text"}` |

A finding object: `id`, `client {id, name}`, `check`, `severity`, `status`,
`platform`, `title` (English), `title_key`, `title_params`, `dedupe_key`,
`first_detected_at`, `last_detected_at`, `opened_at`, `url`. The top-level
`text` makes the payload postable to a Slack incoming webhook as is.

Every request carries `X-Vigilo-Event`, `X-Vigilo-Delivery` (UUID),
`X-Vigilo-Timestamp` and `X-Vigilo-Signature`. Verify it:

```text
expected = "sha256=" + hex(hmac_sha256(secret, X-Vigilo-Timestamp + "." + raw_body))
reject if expected != X-Vigilo-Signature, or |now − timestamp| > 300 s
```

Failed deliveries are retried twice (after 30 s and 5 min).

---

← Back to the [README](../README.md)
