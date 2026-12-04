# lodgely integration

How vigilo reads lead metadata from lodgely. The wire format is in [LODGELY-CONTRACT.md](LODGELY-CONTRACT.md).

**Status: available from lodgely 0.59.0.** vigilo reads a read-only,
PII-free lead-metadata feed with cursor paging and deletions, specified in
[docs/LODGELY-CONTRACT.md](LODGELY-CONTRACT.md). vigilo's client is
covered by contract tests against fixtures. There is no on/off switch: the
integration is on as soon as the URL and the token are set.

To connect a lodgely 0.59.0+ install:

1. In lodgely, *Settings → API tokens* → create a token with *Lead metadata*
   access and copy it (shown once).
2. Set `VIGILO_LODGELY_URL` and `VIGILO_LODGELY_API_TOKEN`, then restart.
3. Set each client's lead source to *lodgely* with its client key: the slug
   of the lodgely client name (`Kanzlei Brenner & Partner` →
   `kanzlei-brenner-partner`). *Test* calls the feed with `limit=1`.
   Changing a client's key (or its source) starts the feed over: the stored
   leads go, and the next fetch reads the last 60 days again.

In mock mode the feed is simulated. The *spend without leads* check and
lead-based CPL need a lead source; all other checks work without one.
lodgely sends `has_gclid: false` until it stores click ids per lead, so
Google CPL uses platform conversions until then.

vigilo counts a lead only if it is not a duplicate (by status or lodgely's
duplicate flag) and not incomplete, the same rule lodgely's reporting uses,
so lead numbers and cost per lead agree between the two tools.

---

← Back to the [README](../README.md)
