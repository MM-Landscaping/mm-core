# MM SEO Fixes (WordPress plugin)

SEO audit fixes for mmlandscapinghardscaping.com. **It runs next to the MM Core plugin and never replaces it.** The theme depends on MM Core (page types, phone links, breadcrumbs, footer areas, lead tracking), so leave MM Core installed.

## Install once
1. Download this repository as a zip (Code, then Download ZIP) and rename the folder inside to `mm-seo-fixes`.
2. Plugins, Add New, Upload Plugin, then activate **MM SEO Fixes**.
3. Click **Enable auto-updates** next to it.

## Updates
WordPress checks the `main` branch of this repository. When `Version:` in `mm-seo-fixes.php` is higher than the installed version, Plugins shows **Update now**, and with auto-updates on it installs by itself within about 12 hours.

## Releasing
1. Raise `Version:` in `mm-seo-fixes.php` and `MMX_VERSION` to the same new number.
2. Commit and push to `main`. No tag is needed.

## What it does
- `includes/fixes.php`: menu and page links skip redirects (`/request-a-quote/` and `/contact-us/` go straight to `/free-estimate/`), pages forced indexable or noindex, category and tag archives noindex, leftover template pages redirected, sitemap leaves out redirecting and noindex pages, titles kept to 60 characters, FAQPage schema built from the questions on the page, alt text for uploaded photos that have none, the old MM Core's duplicate Organization schema dropped, smaller new uploads.
- `includes/schema.php`: completes Yoast's Organization with phone, office, owner, address, licence and service area (and adds the Organization itself when Yoast leaves it out because no company logo is set); adds Service, FAQPage and ItemList schema.
- `includes/meta.php`: fills empty meta descriptions and Open Graph tags; hand-written descriptions for Services, About, Gallery, Reviews and Blog.
- `includes/sitemaps.php`: one sitemap (Yoast), no author or attachment pages, robots.txt welcome for AI search bots.
- `includes/redirects.php`: 301 redirect map.
- `includes/llms.php`: serves /llms.txt when MM Core is not active; when MM Core serves it, corrects the phone number and adds the office and owner lines. Lead tracking: only used if MM Core is not active.
- `includes/business.php`: business facts. Change them here.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.
