# Wbcom Essential - Claude Code Instructions

> **READ FIRST:** `audit/manifest.summary.json` (counts and pointers), then `audit/manifest.json` for the category you need, `CAPABILITIES.md` (what the plugin can do) and `audit/ROLE_MATRIX.md`. Trust order: summary > CAPABILITIES > code. QA data lives in `docs/qa/` (PRODUCT_PROFILE, FIRST_HOUR, CORE_PATHS, SURFACES, AGENT_SMOKE_RUNBOOK) and `audit/escapes.json`; `bash bin/local-ci.sh` is the gate.

## Project Overview

**Plugin**: Wbcom Essential
**Version**: 4.8.0
**Purpose**: Companion plugin for BuddyX theme providing Elementor widgets and Gutenberg blocks for BuddyPress, WooCommerce, and general WordPress functionality.
**Branch**: one development branch per release, named for the version (currently `4.8.0`); main changes only through the release PR

## Architecture Documentation

Full architecture documentation available in `docs/architecture/`:
- [PLUGIN_ARCHITECTURE.md](docs/architecture/PLUGIN_ARCHITECTURE.md) - Complete reference
- [FINAL_REPORT.md](docs/architecture/FINAL_REPORT.md) - Validation report
- [manifest/](docs/architecture/manifest/) - Index files (classes, blocks, hooks, etc.)

## Project Management

### Basecamp Card Table Columns

| Column | URL | Purpose |
|--------|-----|---------|
| **Ready for Development** | https://3.basecamp.com/5798509/buckets/37595336/card_tables/columns/7416110488 | Tasks ready to be picked up |
| **Bugs** | https://3.basecamp.com/5798509/buckets/37595336/card_tables/columns/7416110477 | Bug reports and issues |
| **Ready for Testing** | https://3.basecamp.com/5798509/buckets/37595336/card_tables/columns/7416110490 | Completed work awaiting QA |

---

## Directory Structure

```
wbcom-essential/
├── admin/                      # Admin panel functionality
├── build/                      # Compiled block assets (generated)
│   └── blocks/                 # Built block JS/CSS
├── includes/                   # Core plugin functionality
│   ├── shared-admin/           # Shared admin components
│   └── wbcom-essential-function.php  # Shared helper functions
├── plugins/
│   ├── elementor/              # Elementor integration
│   │   ├── assets/             # Elementor CSS/JS
│   │   ├── widgets/            # Widget classes
│   │   ├── Plugins.php         # Widget registration
│   │   └── wbcom-essential-elementor.php
│   └── gutenberg/              # Gutenberg V2 blocks
│       ├── src/
│       │   ├── shared/         # Shared infrastructure (components, hooks, utils, tokens)
│       │   └── blocks/         # one folder per block
│       ├── includes/           # PHP infrastructure (WBE_CSS, WBE_Schema, WBE_Fonts)
│       ├── patterns/           # 13 block patterns
│       ├── BlockRegistrar.php  # Auto-register from build/blocks/
│       ├── gutenberg.php       # Loader, categories, REST routes
│       └── README.md
├── plan/                       # V2 rebuild plan + competitive audit
│   ├── GUTENBERG-V2-REBUILD.md
│   └── audit/                  # Kadence, Stackable, Spectra, Otter audits
├── scripts/                    # Build scripts
│   ├── build-blocks.js         # Production build (src/blocks → build/blocks)
│   └── dev-blocks.js           # Development watch
├── package.json                # NPM configuration
└── wbcom-essential.php         # Main plugin file
```

---

## Block Inventory (38 blocks)

Run `ls plugins/gutenberg/src/blocks` for the live list; `includes/ai/component-index.json` (built by `npm run build:ai-catalog`) holds what each block does. Category comes from each block.json.

| Category | Blocks |
|----------|--------|
| `essential-marketing` | countdown-timer, cta, feature-grid, hero, pricing-table, promo-banner, testimonial-carousel |
| `essential-content` | faq-accordion, login-form, portfolio-grid, tabs, timeline |
| `essential-blog` | category-grid, post-carousel, posts-ticker |
| `essential-design` | flip-box, progress-bar, stats-counter, text-rotator |
| `essential-buddypress` (BuddyPress) | activity-feed, community-bar, group-carousel, groups-grid, members-carousel, members-grid, profile-completion |
| `essential-forums` (bbPress) | forums |
| `essential-woocommerce` (WooCommerce) | customer-reviews, product-carousel, product-grid |
| `essential-edd` (EDD) | edd-account-dashboard, edd-checkout-enhanced, edd-checkout-progress, edd-checkout-recommendations, edd-checkout-social, edd-checkout-trust, edd-order-success, product-catalog |

Inserter rules (gutenberg.php, `register_block_type_args`): profile-completion is hidden when BuddyNext is active; community-bar is hidden on Reign, BuddyX and BuddyX Pro, which have their own header bar. Owners switch blocks off in Wbcom Designs > Essential > Blocks (option `wbcom_essential_disabled_blocks`).

AI: `includes/abilities.php` registers the WordPress abilities; `plugins/gutenberg/includes/ai-draft.php` is the only place that calls a model, through `wp_ai_client_prompt()` (WordPress 7.0). No plugin keys or providers.

## Technical Features (V2)

### Shared Infrastructure

Every block uses the shared components in `plugins/gutenberg/src/shared/`:

| Component | Purpose |
|-----------|---------|
| `ResponsiveControl.js` | Desktop/Tablet/Mobile switcher |
| `SpacingControl.js` | Per-side padding/margin with linked toggle |
| `TypographyControl.js` | Font family/size/weight/line-height (responsive) |
| `BoxShadowControl.js` | Shadow editor |
| `BorderRadiusControl.js` | Per-corner radius control |
| `ThemeColorPalette.js` | The one colour control: theme palette + custom picker; a palette pick is stored as `var(--wp--preset--color--<slug>)`, a custom pick as hex. Every block colour setting uses it (render.php reads colours with `WBE_Elements::sanitize_color()`) |
| `ColorHoverControl.js` | Color picker with Normal/Hover tabs |
| `DeviceVisibility.js` | Hide on desktop/tablet/mobile toggles |
| `ElementStyles.js` | Per-part text and hover styles, declared as `wbeElements` in block.json and printed by `includes/class-wbe-elements.php` |
| `TermSelect.js` | Taxonomy term picker |
| `AiDraftPanel.js` | "Write with AI" panel; import it directly (not via the index) so only the blocks that use it load `wp-api-fetch` |
| `useUniqueId.js` | Auto-generate unique ID on insert |
| `useResponsiveValue.js` | Get value for current preview device |
| `attributes.js` | Standard attribute schemas |
| `css.js` | Generate scoped CSS from attributes |
| `design-tokens.css` | `--wbe-*` CSS custom properties |
| `base.css` | Block reset + responsive visibility + prefers-reduced-motion |

PHP classes: `WBE_CSS.php` (per-instance CSS), `WBE_Schema.php` (JSON-LD), `WBE_Fonts.php` (Google Fonts)

### Block File Structure (V2)

```
src/blocks/{block-name}/
├── block.json           # Block metadata (apiVersion 3)
├── index.js             # Entry point
├── edit.js              # Editor component (uses shared components)
├── save.js              # Save component
├── render.php           # Server-side render (dynamic blocks)
├── view.js              # Frontend JS (interactive blocks)
├── style.css            # Frontend styles (design tokens)
└── editor.css           # Editor-only styles
```

### Build System

```bash
npm run build:blocks     # Build every block (src/blocks → build/blocks)
npm run dev:blocks       # Development with watch
npm run clean:blocks     # Remove build/blocks
```

### Quality Standard (every block)

- apiVersion 3, responsive 3-breakpoint, per-side spacing, device visibility
- Box shadow, per-corner radius, unique ID scoping (.wbe-block-{uniqueId})
- BEM naming (.wbe-{block}__{element}), design tokens (--wbe-*)
- ARIA attributes, keyboard navigable, prefers-reduced-motion
- No jQuery, mobile-first CSS, tested on 5 themes

---

## Shared Dependencies

### JavaScript Libraries

| Library | Purpose | Location |
|---------|---------|----------|
| Swiper | Carousels/Sliders | Shared with Elementor |
| @wordpress/scripts | Build tooling | `node_modules` |
| @wordpress/block-editor | Block controls | WordPress Core |
| @wordpress/components | UI components | WordPress Core |

### Available Theme CSS Variables

Reference: `/plugins/gutenberg/assets/css/theme-colors.css`

| Variable | Purpose | Fallback |
|----------|---------|----------|
| `--wbcom-color-primary` | Primary accent | `#0073aa` |
| `--wbcom-color-secondary` | Secondary accent | `#6c757d` |
| `--wbcom-color-base` | Background | `#fff` |
| `--wbcom-color-base-2` | Secondary bg | `#f8f9fa` |
| `--wbcom-color-contrast` | Primary text | `#212529` |
| `--wbcom-color-contrast-2` | Secondary text | `#495057` |
| `--wbcom-heading-color` | Headings | `inherit` |
| `--wbcom-text-color` | Body text | `inherit` |
| `--wbcom-link-color` | Links | Primary |
| `--wbcom-card-bg` | Card backgrounds | Base |
| `--wbcom-card-border` | Card borders | `#ddd` |

---

## Control Mapping: Elementor to Gutenberg

| Elementor Control | Gutenberg Equivalent |
|-------------------|---------------------|
| `TEXT` | `TextControl` |
| `TEXTAREA` | `TextareaControl` |
| `NUMBER` | `NumberControl` / `RangeControl` |
| `SLIDER` | `RangeControl` |
| `SELECT` | `SelectControl` |
| `SELECT2` (multi) | `FormTokenField` |
| `SWITCHER` | `ToggleControl` |
| `CHOOSE` | `ButtonGroup` / `ToggleGroupControl` |
| `COLOR` | `ColorPalette` / `ColorPicker` |
| `ICONS` | Custom icon picker |
| `MEDIA` | `MediaUpload` / `MediaUploadCheck` |
| `DIMENSIONS` | `BoxControl` |
| `TYPOGRAPHY` | `FontSizePicker` + `FontFamilyControl` |
| `BORDER` | `BorderControl` |
| `BOX_SHADOW` | Custom control |
| `BACKGROUND` | `ColorGradientControl` |
| `REPEATER` | `InnerBlocks` / Custom repeater |

---

## Code Quality Standards

### PHP Standards
- Follow WordPress Coding Standards (WPCS)
- Run `mcp__wpcs__wpcs_pre_commit` before commits
- Escape all output
- Sanitize all input
- Use nonces for forms

### JavaScript Standards
- ES6+ syntax
- Use WordPress packages where available
- Follow WordPress JS coding standards
- No jQuery in new blocks (vanilla JS or React)

### CSS Standards
- Use SCSS
- BEM naming: `.block__element--modifier`
- Mobile-first responsive
- CSS custom properties for theming
- Prefix all classes with `wbcom-essential-`

---

## Remaining Gap

### NotificationArea Block

**Status**: Not implemented
**Priority**: Low
**Reason**: BuddyPress has native notification handling, and this widget has limited use cases.

If needed in the future, create:
- `blocks/notification-area/`
- Display WordPress/BuddyPress notifications in a dismissible panel

---

## Notes

- Only Category Grid has a "Use Theme Colors" toggle; other blocks read `--wbcom-*` CSS custom properties with fallbacks
- Use `ServerSideRender` for dynamic content (BuddyPress, WooCommerce, posts)
- Test with BuddyX theme for full compatibility
- All strings must be translatable using `__()` or `_e()`
- WooCommerce-specific widgets (AddBanner, CustomerReview, ProductTab, WcTestimonial) are intentionally skipped as WooCommerce provides native block equivalents
