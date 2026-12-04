# The watchdog checks

Seven checks run for every client once a day. All thresholds can be changed per install (*Checks*) and per client (client page).

| Check | What it catches | Default |
|---|---|---|
| **Conversion drop** | Conversions over the last 1 or 3 complete days are zero, or below 50 % of the trailing 14-day baseline, while the account keeps spending. Google + Meta. For Google the most recent day is skipped (conversions arrive late; `google_skip_recent_days`, default 1), and the finding names the day it judged. | critical at zero, warning below 50 %; needs ≥ €50 spend in the window and ≥ 5 baseline conversions |
| **Spend without leads** | Ads keep spending but the lead source has received no new lead for N hours — a broken form, webhook or sync. | 48 h, ≥ €30 spend, critical |
| **Connection health** | Failed authentication, no successful fetch for too long, Meta token expiring within 14 days, disabled/unsettled ad account. Covers the lead source too. | warning after 26 h, critical after 72 h; token warning 14 d, critical 3 d |
| **Budget pacing** | Month-to-date spend vs. the pro-rata monthly budget per platform. | warning outside ±15 %, critical when already over budget or projected > 125 %; from day 3 |
| **Disapproved / limited ads** | Google policy approval status (`DISAPPROVED`, `APPROVED_LIMITED`, …) and Meta `effective_status` (`DISAPPROVED`, `WITH_ISSUES`) on ads in running campaigns. One finding per account, ads listed. | warning; critical when a campaign has no approved ad left; limited = info |
| **CPL spike** | Cost per lead over the last 7 days vs. the 28 days before, per platform. Uses attributed leads from the lead source when available, platform conversions otherwise. | warning at 1.5×, critical at 2× |
| **Landing-page health** | Final URLs of active ads plus monitored URLs: HTTP status, redirect chains, off-site redirects, HTTPS downgrades, response time, TLS expiry. **Plain GET only — vigilo never submits a form.** | critical after 2 failures in a row; warnings for > 2 redirects, > 3 s, TLS < 14 d (critical < 3 d) |

## How findings behave

- the same problem keeps one stable *dedupe key*, so it is one finding, not a daily re-alert;
- it **escalates** (and alerts again) when it gets worse;
- it **auto-resolves** when the condition clears, and **reopens** if it comes back;
- missing data never resolves anything: when a fetch fails, the finding stays.

---

← Back to the [README](../README.md)
