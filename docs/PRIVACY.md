# Privacy and GDPR notes for self-hosters

What vigilo stores, what it never stores, and what leaves your server.

You run vigilo, so you are the controller for what it processes. In short:

- **Ad data is aggregated.** vigilo stores campaign-level daily metrics
  (spend, impressions, clicks, conversions) and ad metadata (name, campaign,
  review status, policy topics, final URLs). No user-level data from the
  platforms.
- **Lead data is metadata only.** Per lead: an opaque id, submission and
  status-change times, status/outcome, source type, Meta campaign/ad
  set/ad/form ids, a `has_gclid` flag and boolean flags (duplicate,
  qualified, contacted, organic, spam). **No names, email addresses, phone
  numbers, free-text answers, IP addresses or click ids are stored** — the
  table has no column for them and the importer is an allow-list. Lead ids
  still point to people inside lodgely, so treat the metadata as
  pseudonymous personal data.
- **Deletion propagates.** When a lead is deleted in lodgely, the feed sends
  a tombstone and vigilo deletes its row. Retention defaults to 400 days
  (`VIGILO_RETENTION_LEADS_DAYS`) and runs daily.
- **Users.** vigilo stores its users' names, emails, password hashes,
  language and last sign-in.
- **Outbound connections** go only to the Google Ads API, the Meta Graph
  API, your lodgely install, the landing pages being checked (GET, user
  agent `vigilo-linkcheck/…`), your SMTP server and the webhooks you add.
  No telemetry, no CDNs, no external fonts.
- **Secrets at rest.** Per-connection tokens and webhook secrets are
  encrypted with `APP_KEY`. Agency-wide tokens live in `.env`; protect that
  file and the server accordingly.
- **Logs.** `MAIL_MAILER=log` writes digest mails (client names and finding
  titles, no lead data) to `storage/logs/mail.log`.
- Google and Meta are already your processors for the ad accounts; check
  that your hosting provider has a data processing agreement with you.

---

← Back to the [README](../README.md)
