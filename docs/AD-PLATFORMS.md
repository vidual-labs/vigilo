# Connecting Google Ads and Meta Ads

vigilo only ever reads. These are the credentials it needs and where to get them.

## Google Ads

vigilo talks to the Google Ads API over REST with GAQL `search` queries only.
Google has no read-only OAuth scope for Ads (`https://www.googleapis.com/auth/adwords`
is the only one); vigilo's client contains no mutate call, and a test
guards that.

1. **Developer token.** Sign in to your Google Ads **manager account
   (MCC)** → *Admin* → *API Center*, accept the terms and copy the developer
   token. A new token only works with test accounts; apply for **Basic
   access** to read real accounts.
2. **Google Cloud project.** In the [Google Cloud console](https://console.cloud.google.com/),
   create (or pick) a project and enable the **Google Ads API**.
3. **OAuth consent screen.** Configure it (*Internal* if you use Google
   Workspace; otherwise *External* and **publish it to production** —
   refresh tokens of apps in *Testing* expire after 7 days).
4. **OAuth client.** *Credentials* → *Create credentials* → *OAuth client ID*
   → type *Web application*, with the authorised redirect URI
   `https://developers.google.com/oauthplayground`. Note client ID and secret.
5. **Refresh token.** Open the [OAuth 2.0 Playground](https://developers.google.com/oauthplayground),
   click the gear icon → *Use your own OAuth credentials* → paste ID and
   secret. Enter the scope `https://www.googleapis.com/auth/adwords`,
   authorise **with the Google user that has access to your MCC**, then
   *Exchange authorization code for tokens* and copy the refresh token.
6. **Configure vigilo.** In `.env`:

   ```dotenv
   VIGILO_GOOGLE_ADS_DEVELOPER_TOKEN=…
   VIGILO_GOOGLE_ADS_CLIENT_ID=….apps.googleusercontent.com
   VIGILO_GOOGLE_ADS_CLIENT_SECRET=…
   VIGILO_GOOGLE_ADS_REFRESH_TOKEN=1//…
   VIGILO_GOOGLE_ADS_LOGIN_CUSTOMER_ID=123-456-7890   # your MCC
   VIGILO_MOCK_MODE=false
   ```

   then `docker compose up -d`.
7. **Add the connection.** *Connections* → *Add connection* → client,
   *Google Ads*, the client's **customer ID** (e.g. `987-654-3210`) → *Save*
   → *Test*. *Fetch now* pulls data immediately; otherwise the daily run does.

A client account that is not under your MCC can still be connected: give it
its own refresh token (and its own manager id, if any) on the connection.

## Meta Ads

vigilo uses the Marketing API with a **system-user token** and the
`ads_read` permission, GET requests only.

1. **Business portfolio.** In [Meta Business Suite](https://business.facebook.com/)
   → *Settings*, make sure every client ad account is either owned by your
   business or shared with it as a partner.
2. **App.** At [developers.facebook.com](https://developers.facebook.com/apps)
   create an app of type *Business*, add the *Marketing API* product and
   connect the app to your business portfolio.
3. **System user.** *Business settings* → *Users* → *System users* → *Add*
   (role *Employee* is enough). *Assign assets* → *Ad accounts* → select the
   client accounts with the **View performance** permission only.
4. **Token.** On the system user, *Generate new token*, pick your app,
   choose the expiry (*Never* is the simplest; vigilo warns 14 days before a
   60-day token expires), and select only **`ads_read`**.
5. **Configure vigilo.**

   ```dotenv
   VIGILO_META_ADS_ACCESS_TOKEN=EAAB…
   VIGILO_META_APP_SECRET=…        # optional, adds appsecret_proof
   VIGILO_MOCK_MODE=false
   ```

   then `docker compose up -d`.
6. **Add the connection.** *Connections* → *Add connection* → client,
   *Meta Ads*, the ad account id (`act_…` or just the digits) → *Save* →
   *Test*.

---

← Back to the [README](../README.md)
