# Wbcom Essential - Role Matrix

The plugin registers **no custom capabilities**. Every gate uses a WordPress or WooCommerce
capability, or "logged in". Derived from `current_user_can` and REST `permission_callback`
calls (stub packs, vendor and build excluded), refreshed 2026-12-22 at 4.8.0.

Legend: **R** = read, **U** = update, **-** = no access, **(own)** = own data only.

## Admin surfaces

| Surface | Admin (`manage_options`) | Editor | Author / Contributor | Subscriber | Visitor |
|---|---|---|---|---|---|
| Wbcom Designs > Essential (widget showcase, settings) | R/U | - | - | - | - |
| Shared Wbcom dashboard, licence and plugin cards | R/U (install/activate/update plugins caps for those actions) | - | - | - | - |
| Essential panel (Wbcom Designs > Essential): block and widget switches, Blog page, Single posts, Integrations, Tools | R/U | - | - | - | - |
| Tools: export, import and reset settings (`admin-post.php?action=wbcom_essential_export` / `_import` / `_reset`) | U (`manage_options`, nonce) | - | - | - | - |
| Elementor out-of-date notice dismiss (AJAX `wbcom_essential_dismiss_elementor_notice`) | U | - | - | - | - |
| Block editor: all 38 blocks | R/U | R/U | R/U (own posts; `edit_posts`) | - | - |
| Elementor: all 43 widgets | per Elementor's own role manager | | | | |

## REST

| Route | Admin | Editor / Author | Subscriber / Customer | Visitor | Notes |
|---|---|---|---|---|---|
| `GET /wbcom-essential/v1/xprofile-groups` | R | R | - | - | `edit_posts`; feeds the Profile completion block picker |
| `GET /wbcom-essential/v1/forums` | R | R | - | - | `edit_posts`; feeds the Forums block forum picker |
| `POST /wbcom-essential/v1/ai-draft` | U | U (Editor only) | - | - | `edit_pages` (filter `wbcom_essential_ai_draft_capability`), 20 an hour per person; Write with AI on Hero, CTA, FAQ accordion, Pricing table; 503 `ai_unavailable` unless WordPress 7.0 AI client has a text provider |
| `GET /wbcom-essential/v1/activity-feed` | R | R | R | R | Public; BuddyPress checks visibility per item |
| `GET /wbcom/v1/products`, `/wbcom/v1/product-categories` | R | R | R | R | Public catalog of published EDD downloads; filter `wbcom_essential_product_catalog_public_permission` can close it |
| `/wbcom/v1/edd-account/(?P<tab>)` | R (own) | R (own) | R (own) | - | Logged in; returns the current user's EDD account tab |
| `/wbcom/v1/edd-account/states/(?P<country>)` | R | R | R | - | Logged in; state list for the address form |
| `/wbcom/v1/edd-account/claim-free` | U (own) | U (own) | U (own) | - | Logged in; claims a free download for the current user |

## Front end

| Action | Visitor | Logged in | Notes |
|---|---|---|---|
| AJAX login (`wbcom_ajax_login`, Elementor Login Form) | yes | - | nonce, honeypot, lockout by IP (trusted proxies filterable) |
| BuddyPress blocks and widgets (members, groups, activity, forums) | what BuddyPress shows a visitor | what BuddyPress shows that member | Read through BuddyPress's own APIs; hidden groups never listed |
| EDD blocks (account, checkout, order success) | checkout only | own orders, licences, subscriptions | Order Success shows details only for an order the visitor may see |
| "Show in account" flag on an EDD discount (Downloads > Discounts edit screen) | - | `manage_shop_discounts` | EDD shop managers only; saved with a nonce |

## WordPress abilities (WordPress 6.9+, `includes/abilities.php`)

| Ability | Needs | Writes | Notes |
|---|---|---|---|
| `wbcom-essential/list-components`, `get-component` | `edit_posts` | no | Reads `includes/ai/component-index.json` |
| `wbcom-essential/site-counts` | `edit_posts` | no | Counts of site content |
| `wbcom-essential/get-settings` | `manage_options` | no | Blog page and single post design settings |
| `wbcom-essential/update-settings` | `manage_options` | seven existing design options | Every value checked before the first save; `dry_run` |
| `wbcom-essential/list-pages` | `edit_posts` | no | Only pages and posts the user can edit (`perm=editable`); status `trash` lists removed ones |
| `wbcom-essential/get-page-blocks` | `edit_post` on that post | no | Blocks of one post |
| `wbcom-essential/compose-page` | `create_posts` of the chosen type | new page or post | Draft unless `status` given; `publish`/`future`/`private` need `publish_posts` (`cannot_publish`); sections may copy a registered block pattern |
| `wbcom-essential/update-post` | `edit_post` on that post | title, slug, status, date, excerpt, thumbnail, terms, parent | Revision saved first; new categories only with `manage_categories` |
| `wbcom-essential/trash-post`, `restore-post` | `delete_post` on that post | post status (trash / untrash) | Homepage and blog page refused; restore drops to draft without `publish_posts` |
| `wbcom-essential/move-block`, `remove-block`, `replace-text` | `edit_post` on that post | post content | Revision saved first; 409 `post_locked` |
| `wbcom-essential/list-media` | `upload_files` | no | Images only, paged |
| `wbcom-essential/update-block` | `edit_post` on that post | one dynamic block's attributes | Revision saved first; 409 `post_locked` while another user edits |
