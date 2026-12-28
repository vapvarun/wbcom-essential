---
journey: ai-abilities
plugin: wbcom-essential
priority: high
roles: [admin, editor, subscriber]
covers: []
prerequisites:
  - "Site reachable at $SITE_URL (qa-config base_url), WordPress 6.9+"
  - "An editor and a subscriber account"
estimated_runtime_minutes: 15
---

# An AI agent composes a draft landing page

The abilities let an agent build pages on a live site, so a wrong escape is a broken page or a script in content. Run with WP-CLI as below, then open the draft in the block editor. Delete the drafts afterwards.

## Setup

- `wp eval 'wp_set_current_user( <editor id> ); print_r( wp_get_ability( "wbcom-essential/<name>" )->execute( <input> ) );'`
- Block editor and front end at 1440 and 390, `?autologin=<login>`.

## Steps

### 1. Abilities exist
- **Action**: `wp eval 'var_dump( wp_has_ability( "wbcom-essential/compose-page" ) );'`
- **Expect**: `bool(true)`; REST `/wp-json/wp-abilities/v1/abilities?category=wbcom-essential` lists 3 abilities with `meta.mcp.public` true
- **On fail**: includes/abilities.php hooks, wbcom-essential.php includes()

### 2. List components
- **Action**: list-components with `available_only: false`, then with no input
- **Expect**: 78 with `available_only: false`; the default lists only blocks registered here and widgets whose plugins are active (none without Elementor)
- **On fail**: wbcom_essential_ai_available()

### 3. Compose hero + feature grid + pricing + faq + cta as an editor
- **Action**: compose-page with text containing `& < > " '` and `<script>` in the hero heading
- **Expect**: a draft page; the block editor shows every block valid, no "unexpected or invalid content", 0 console errors; the heading shows `<script>` as text and the page has no extra script element
- **On fail**: variant templates in includes/ai/component-index.json (rebuild with npm run build:ai-catalog) or wbcom_essential_ai_escape()

### 4. Bad input is reported, not built
- **Action**: unknown slug, unknown variant, Elementor widget slug, unknown attribute on a dynamic block, `javascript:` button URL, FAQ text with `<`
- **Expect**: first three and the FAQ section in `skipped` with a reason; the attribute in `notes`; the URL falls back to the variant's `#`; slots left out print nothing (no `CEO, TechCorp`, no `+`), list items without content are gone, and a section with no content is in `skipped`
- **On fail**: wbcom_essential_ability_compose_page()

### 5. Permissions
- **Action**: compose-page as a subscriber
- **Expect**: `ability_invalid_permissions`, no post created
- **On fail**: permission_callback (edit_pages)

### 6. Front end
- **Action**: open the preview at 1440 and 390
- **Expect**: every section renders, no horizontal scroll at 390
