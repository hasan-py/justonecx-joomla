# JustOneCX

Free, open-source Joomla **system plugin** connecting a configured JustOneCX workspace to approved public guest content pages. Designed for Joomla **5.4 and 6.2**, PHP 8.3+; verified on Joomla 5.4.12 and 6.2.2 using PHP 8.3.38. The adapter does not create a workspace, change billing, or supply the AI model. The hosted service is separate; workspace and model-provider usage/plan limits apply. Free plugin does not mean unlimited service.

**Download:** [JustOneCX 1.0.1 ZIP](https://github.com/hasan-py/justonecx-joomla/releases/download/v1.0.1/justonecx-1.0.1.zip) and [SHA-256 checksum](https://github.com/hasan-py/justonecx-joomla/releases/download/v1.0.1/SHA256SUMS). The native plugin name is System - JustOneCX, with JustOneCX product branding unchanged. [Report issues or ask setup questions](https://github.com/hasan-py/justonecx-joomla/issues). The directory listing is subject to independent review.

## Install

1. Download `justonecx-1.0.1.zip` from the verified release. Compare SHA-256 from the release/checksum file.
2. In the Joomla administrator open **System → Install → Extensions → Upload Package File**, select the ZIP. Alternatively use Joomla's official CLI: `php cli/joomla.php extension:install --path=/path/to/justonecx-1.0.1.zip`.
3. Open **System → Manage → Plugins**, search **JustOneCX** (native name **System - JustOneCX**). Plugin installs disabled; consent mode defaults to Disabled.
4. Enter a workspace **public** key (`pk_` + 32 URL-safe characters), exact lowercase HTTPS hostname (for example `www.example.com`), and one literal approved public page path per line, such as `/` or `/pricing`. Do not enter a secret key, wildcard or arbitrary script/API URL.
5. Choose consent mode below. Enable the plugin and save. Test in an incognito/guest browser with network and storage inspector on every approved URL before making it available.
6. To stop the connection, disable consent mode or the plugin and purge any cached pages; to remove, choose System → Manage → Extensions → System - JustOneCX → Uninstall. Uninstall removes the plugin/media/config and update registration; visitor state created earlier on other devices cannot be remotely erased. Withdraw using the visitor/CMP control before removal where possible.

## Privacy boundary and supported pages

- Only normal, full-document public **guest** Joomla core `com_content` articles, categories and featured/home pages with a Public menu entry (access level 1). Not administrator, API, authenticated, login/registration, ecommerce checkout or other components. No SPA routing or private content embedded in an approved page.
- Exact bare HTTPS hostname, default port, literal lowercase ASCII paths (letters, numbers, slash, underscore, hyphen), max 30. No query, fragment (even empty delimiters), wildcard, encoded, dot segments, private-looking routes, credentials or arbitrary full referrers. One invalid configured path disables all. Trailing slash is distinct.
- Pages containing password fields or detectable login/payment/checkout form markers are blocked even on a public route. Joomla's default Home often contains the Login Form module: remove/unpublish it from an approved public page, or choose another public page. Do not put private input, personal information, or logged-in content on approved pages. Merchant can mark any private DOM region with `data-jcx-private` to fail closed. This is a supplemental guard, not a universal form classifier.
- Do not use Joomla System - Page Cache, global caching, CDN/page caching, or HTML optimization that preserves stale authenticated/plugin options on approved pages. The plugin refuses core page/global caching; administrator must configure any outside caches. Purge cached output after config changes. Use no-referrer/origin referrer policy for sensitive-to-public navigation; full external or unlisted private referrer blocks activation.
- Keep any other JustOneCX installation off these pages. The adapter refuses existing SDK/boards globals or script tags, claims one page without overwriting, and never loads twice.
- No localStorage, cookies, SDK/CDN/API calls, tracking or identifiers from this adapter before visitor opt-in. Joomla core may use its own session cookies/assets; those are not created by this extension. The local loader/CSS are same-origin. Joomla's normal administrator extension-update checks may access the public GitHub update XML separately from visitor consent.

## Consent mode

**Visitor opt-in control (no other CMP)**: only use for sites without another consent manager; update your privacy notice and confirm this is appropriate for your site. A keyboard-accessible JustOneCX privacy settings button opens a choice explaining optional analytics, support (including AI if enabled), tours, surveys and feedback. Choosing Keep off sends no JustOneCX data; close/Escape is not consent. Allow explicitly grants the combined optional services and applicable third-party processing for this page only. The control remains available to withdraw. Consent is not remembered across pages.

**Existing consent manager (requires bridge)**: use if your site already has a CMP. This mode never offers a separate visitor grant control. The site owner must expose `window.JustOneCXJoomlaConsent` before the plugin loader, implement a strict boolean `get()` from the actual CMP state and `subscribe(listener)` which registers a synchronous change callback and returns strictly true. False/unknown/non-boolean or missing/throwing bridge fails closed. Your real CMP must call listeners synchronously on every withdrawal/decision. A browser-side example interface:

```js
// Wire ONLY to your actual verified CMP decision/callbacks, not hardcoded grants.
let current = false;
const callbacks = [];
window.JustOneCXJoomlaConsent = Object.freeze({
  get: () => current,
  subscribe: callback => {
    callbacks.push(callback);
    callback(current);
    return true;
  }
});
function onActualCmpDecision(decision) {
  current = decision.analytics === true &&
    decision.functionality === true &&
    decision.justOneCXThirdPartyProcessing === true;
  for (const callback of callbacks) callback(current);
}
```

Adapt these category labels to the site's real CMP, including applicable third-party processing. Never mark them granted by default. No bridge, no SDK.

**Withdrawal/navigation:** After grant, the button or authoritative CMP callback may withdraw synchronously. The SDK closes its network gate, clears owned identifiers/SDK state, stops widgets/timers/listeners and refuses regrant until a full document reload. Before any same-document URL or sensitive-view change, call `window.JustOneCXJoomla?.beforeNavigation()` synchronously before changing data/DOM/URL, then navigate with a full document load. An observer provides a defensive stop for newly inserted sensitive form elements, plus popstate/hashchange/bfcache guards; it does not make SPAs or logged-in pages supported. Previously dispatched CDN/API requests cannot be recalled. Site must remain public throughout the document lifetime.

## SDK, data and license

Only after consent: fixed immutable main 0.6.1 script from `https://app.justonecx.com/sdk/justonecx-sdk.v0.6.1.global.js` with SHA-384 SRI, uses documented `startConsentSession` / `revokeConsent`, fixed API `https://api.justonecx.com` and matching lazy board pin `https://app.justonecx.com/sdk/justonecx-boards.v0.6.1.global.js`. The SDK itself loads the matching board pin (no runtime SRI for lazy board), uses configured JustOneCX workspace features, and may create identifiers/analytics/chat transport after explicit consent. SDK route tracking disabled. No secret key or payment access; public key is intentionally present in approved page HTML. Do not add unversioned scripts, Custom HTML fallback, secret credentials, or legacy init/reset. The adapter does not process billing or inference. Proper CSP/privacy policy and actual workspace configuration are the site owner's responsibility. CDN/API/provider service terms are separate.

The plugin adapter source in this repository is GPL-2.0-or-later; included LICENSE is GPL v2 text. JustOneCX is a separate hosted SaaS and its hosted SDK/service are not relicensed by this connector. Original JustOneCX logo is for brand identification; no Joomla logo is used as plugin branding.

## Build and test

```sh
python3 build.py
python3 tests/package.py
php tests/policy.php
```

The deterministic root ZIP contains manifest, PHP, local JS/CSS, language files and GPL text. Build also updates `update.xml` checksums (SHA256/384/512) and dist/SHA256SUMS. Official Joomla 5.4 and 6.2 synthetic browser/installer QA and official JED Checker zero-error/zero-warning results were verified for 1.0.1. Browser tests fetch the exact public SDK pins, validate SHA-256, then intercept API/socket traffic in an isolated Chromium fixture; no live workspace AI response or production customer data verified.

Official docs: [Joomla plugin lifecycle](https://manual.joomla.org/docs/5.4/building-extensions/plugins/plugin-events/application/), [Web Asset Manager](https://manual.joomla.org/docs/5.4/general-concepts/web-asset-manager/), [manifest](https://manual.joomla.org/docs/next/building-extensions/install-update/installation/manifest/), [updates](https://manual.joomla.org/docs/next/building-extensions/install-update/update-server/).
