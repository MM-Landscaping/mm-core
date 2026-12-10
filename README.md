# MM Landscaping Core (WordPress plugin)

Business details, schema markup, meta and social tag fallbacks, sitemap and robots.txt fixes, redirects and /llms.txt for mmlandscapinghardscaping.com.

## Install once
1. Download this repository as a zip, rename the folder inside to `mm-core`, and upload it under Plugins > Add New > Upload.
2. Activate it, then click **Enable auto-updates** next to it on the Plugins screen.

## Updates
WordPress checks the `main` branch of this repository. When the `Version:` line in `mm-core.php` is higher than the installed version, Plugins shows **Update now**, and with auto-updates on WordPress installs it by itself within about 12 hours.

## Releasing
1. Raise `Version:` in `mm-core.php` and `MM_CORE_VERSION` to the same new number.
2. Commit and push to `main`. No tag is needed.

## Where things live
- `includes/business.php`: business facts (phone, licence, towns, services). Change them here.
- `includes/schema.php`: completes Yoast's Organization node; adds Service, FAQPage and ItemList.
- `includes/meta.php`: fills empty meta descriptions and Open Graph tags.
- `includes/sitemaps.php`: one sitemap (Yoast), no author or attachment pages, robots.txt welcome for AI search bots.
- `includes/redirects.php`: 301 redirect map.
- `includes/fixes.php`: audit fixes. Menu and body links skip redirects (`/request-a-quote/`, `/contact-us/` go straight to `/free-estimate/`), pages forced indexable or noindex, sitemap leaves out redirecting and noindex pages, titles kept to 60 characters, FAQPage schema built from the questions on the page, alt text for uploaded photos that have none, category and tag archives set to noindex, leftover template pages redirected, the theme's duplicate Organization schema dropped, smaller new uploads, and the lead-tracking script (`assets/tracking.js`: click-to-call, estimate button clicks, form start, `generate_lead` on the thank-you page).
- `includes/llms.php`: /llms.txt for AI assistants.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.

## Replacing an older mm-core
The site already runs a plugin in the `mm-core` folder with the same tracking script. This version includes that script under the same handle (`mm-tracking`), so lead tracking keeps working after you replace it. Before replacing, copy the old folder from your host's file manager as a backup.
