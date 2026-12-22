# Wbcom Essential: surface map

> One row per behaviour: every surface that implements it (views, templates, shortcodes, blocks, editors,
> Quick/Bulk Edit, REST, import, email). Add the row for the behaviour a card or audit touches; never the whole
> map at once. Standard: `~/.claude/skills/wp-card-qa/SKILL.md` ("Per-plugin data").

| Behaviour | Surface | file:line | Grep that re-verifies it | Last checked |
|---|---|---|---|---|
| Block style scope (per-block uniqueId, render-time scope for blocks saved without one) | every wbcom-essential/* block: editor, saved markup, REST/CLI/import, front end | plugins/gutenberg/BlockRegistrar.php:83 | `grep -n "scope_blocks_without_id" plugins/gutenberg/BlockRegistrar.php` | 2026-11-19 |
| Posts Ticker phone layout (rows with and without a featured image) | Elementor Posts Ticker (newsticker type 1) | plugins/elementor/assets/css/wbcom-posts-revolutions.css:1737 | `grep -n "has(.mega-thumb)" plugins/elementor/assets/css/wbcom-posts-revolutions.css` | 2026-11-19 |
| Posts Ticker stylesheet scope | Elementor Posts Ticker (acme ticker) | plugins/elementor/assets/css/acmeticker.css:1 | `grep -nE '^(\*|a|html|body)[ ,{]' plugins/elementor/assets/css/acmeticker.css` (must be empty) | 2026-11-19 |
| Elementor icon defaults (Font Awesome class) | Shape, Slider, Post Carousel, Team Carousel, Pricing Table, Timeline widgets | plugins/elementor/widgets/General/Shape.php:284 | `grep -rnE "'value' *=> *'fa[srbl]? +[a-z]" plugins/elementor/widgets` | 2026-11-19 |
| Member profile URL (BuddyPress 12+ safe) | Header Bar, member avatar links, messages dropdown | includes/wbcom-essential-function.php:224 | `grep -rn "bp_core_get_user_domain(" --include='*.php' plugins includes` | 2026-11-19 |
| Header and footer around a full-page template (classic theme: get_header/get_footer; block theme: template parts) | Blog Index layouts (grid, list, magazine, newspaper) and Single post templates (classic, magazine, minimal, modern) | includes/wbcom-essential-function.php:1244 | `grep -rn "wbcom_essential_get_header\|wbcom_essential_get_footer" templates includes` | 2026-12-22 |
| Community bar Sign in returns to the current page | Community bar block (visitor state) | plugins/gutenberg/src/blocks/community-bar/render.php:223 | `grep -n "wp_login_url" plugins/gutenberg/src/blocks/community-bar/render.php` | 2026-12-22 |
| Tools: export, import and reset settings | Essential panel Tools tab (admin-post `wbcom_essential_export`, `wbcom_essential_import`, `wbcom_essential_reset`) | admin/class-wbcom-essential-settings.php:49 | `grep -n "admin_post_wbcom_essential" admin/class-wbcom-essential-settings.php` | 2026-12-22 |
| list-pages ability returns a modified time for new drafts | WordPress ability `wbcom-essential/list-pages` | includes/abilities.php:862 | `grep -n "get_post_datetime" includes/abilities.php` | 2026-12-22 |
