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
- `includes/llms.php`: /llms.txt for AI assistants.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.
