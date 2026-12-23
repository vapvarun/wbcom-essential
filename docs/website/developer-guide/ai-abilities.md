# AI Abilities

On WordPress 6.9 and later, Wbcom Essential tells AI agents what it can build. An agent connected to your site can list the blocks, widgets and patterns, read how one works, and put together a draft landing page from them. It can also read the blocks of an existing page, change the settings of one live-data block on it, and add a section to it.

An agent never publishes. A new page is always a draft: you open it, check it and publish it yourself. On an existing page the agent can change the settings of a dynamic Wbcom Essential block, such as how many items it shows, and add a section (a block or a pattern). It cannot edit text or remove blocks. Before each change the page is saved as a revision, and a page that someone else is editing is left alone. Both changes can be tried first as a dry run, which saves nothing.

You do not need to set anything up. On older WordPress versions nothing changes.

## What an agent can do

| Ability | Who can use it | What it does |
|---------|----------------|--------------|
| `wbcom-essential/list-components` | Users who can edit posts | Lists the blocks and Elementor widgets with what each one is for, the page sections it suits (hero, pricing, faq ...) and the plugins it needs. By default it lists only what works on this site. With type `pattern` it lists the registered block patterns instead. |
| `wbcom-essential/get-component` | Users who can edit posts | Returns everything about one block or widget: settings, when to use it and when not, examples, and for the marketing blocks the ready-made designs ("variants") and the text slots each one has. |
| `wbcom-essential/compose-page` | Users who can edit pages | Creates a new draft page from a list of sections, top to bottom, and returns its edit and preview links. A section can be a block or a registered block pattern. |
| `wbcom-essential/list-pages` | Users who can edit posts | Lists pages (or posts) built in the block editor, newest change first, with how many Wbcom Essential blocks each one uses. It lists only what the user may edit. |
| `wbcom-essential/get-page-blocks` | Users who can edit that page or post | Returns every block of a page in order, with its path, settings and a short text excerpt. It marks the blocks that `update-block` can change. |
| `wbcom-essential/update-block` | Users who can edit that page or post | Changes the settings of one dynamic Wbcom Essential block on an existing page. |
| `wbcom-essential/insert-block` | Users who can edit that page or post | Adds one section, a block or a pattern, to an existing page: at the start, at the end, or next to a block. |
| `wbcom-essential/site-counts` | Users who can edit posts | Returns how much content each Wbcom Essential content block would show (posts, members, groups, forum topics, products, downloads), so an agent adds only sections there is content for. |

The **Developers and AI** card on **Wbcom Designs > Essential > Help** links to the component catalog and to the abilities endpoint.

## How a draft page is built

- **Marketing and content blocks** (Hero, Call to Action, Feature Grid, Pricing Table, FAQ Accordion, Testimonials, Tabs, Timeline and the other blocks that save their own HTML) come in one to three ready designs. The agent picks a design and fills its text slots, for example `heading`, `buttonOneUrl` or `faqs.0.question`. Text is always written as plain text: anything that looks like HTML shows up as typed. Links go through WordPress's URL check, so `javascript:` links are refused. Any slot left out keeps the design's sample text.
- **Live-data blocks** (Post Carousel, Members Grid, Product Grid ...) take their normal settings. Settings the block does not have, or values of the wrong type, are dropped and reported back.
- **Block patterns** (from your theme, WordPress or a plugin) are copied into the page as they are. The page stays editable if you switch themes later.
- Sections the agent asks for that do not exist, that need a plugin you have not activated, or that name an unknown design or pattern are skipped and listed in the reply, so the agent can fix its request.
- If your theme offers a page layout for landing pages, the draft uses it. Themes declare this with `add_theme_support( 'wbcom-page-layout', array( 'apply' => '<ability id>' ) )`; Wbcom Essential calls that ability with the new page's ID and the chosen preset, and never edits theme settings itself.

Elementor pages are not composed yet: asking for `builder: elementor` returns the error `not_supported_yet`.

## Connecting an agent

The abilities are listed by the WordPress REST API at `/wp-json/wp-abilities/v1/abilities?category=wbcom-essential` and run at `/wp-json/wp-abilities/v1/abilities/<name>/run`. They are marked public, so the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) offers them to MCP clients such as Claude without extra setup. The agent acts as the WordPress user it signs in as, so give it an account with the Editor role or lower.

MCP clients pick the HTTP method for you. If you call the REST route directly, WordPress decides the method from each ability's annotations, and any other method is refused. The reads (`list-components`, `get-component`, `list-pages`, `get-page-blocks` and `site-counts`) use `GET`, with `input` as a query parameter. The writes (`compose-page`, `update-block` and `insert-block`) use `POST`, with `input` in the JSON body. No Wbcom Essential ability is marked destructive, so none uses `DELETE`.

## For developers

Every ability sets all four annotations. The five reads (`list-components`, `get-component`, `list-pages`, `get-page-blocks` and `site-counts`) are read-only. No ability is destructive: `compose-page` only adds a draft, and `update-block` and `insert-block` save a revision first. `update-block` is idempotent, since the same settings give the same page; `compose-page` and `insert-block` are not, since each run adds another draft or section. None is open-world: none calls another site or an AI service. Every output schema lists its `required` keys.


The catalog behind the component abilities is `includes/ai/component-index.json`, read once per request. A readable version is `docs/ai/COMPONENTS.md` in the plugin repository. Both are generated by `npm run build:ai-catalog`.

### Compose a page

Input:

| Field | Type | Notes |
|-------|------|-------|
| `title` | string, required | Page title, plain text. |
| `builder` | `blocks` or `elementor` | Default `blocks`. |
| `layout` | `default` or `landing` | Default `landing`. Passed to the theme's layout ability as `preset`. |
| `sections` | array, 1 to 30 items, required | Each item needs `component` (block name) or `pattern` (registered pattern slug), not both. Other fields: `variant` (design name; the first design when left out), `content` (slot path => text or number), `attributes` (live-data blocks only). A pattern is copied as it is, so `variant`, `content` and `attributes` are ignored on a pattern section. |

Example request through the REST API, run as a logged-in editor (send a `wp_rest` nonce or an application password):

```bash
curl -X POST -u editor:app-password \
  -H 'Content-Type: application/json' \
  https://example.com/wp-json/wp-abilities/v1/abilities/wbcom-essential/compose-page/run \
  -d '{"input":{"title":"Spring launch","sections":[
        {"component":"wbcom-essential/hero","variant":"centered",
         "content":{"heading":"Meet the new studio","buttonOneUrl":"/signup"}},
        {"component":"wbcom-essential/pricing-table","variant":"two-plans"},
        {"component":"wbcom-essential/post-carousel","attributes":{"postsPerPage":4}}]}}'
```

Reply:

```json
{
  "post_id": 2054,
  "edit_url": "https://example.com/wp-admin/post.php?post=2054&action=edit",
  "preview_url": "https://example.com/?page_id=2054&preview=true",
  "builder": "blocks",
  "layout_applied": false,
  "skipped": [],
  "notes": []
}
```

`skipped` lists sections that were left out, each with a `reason`. `notes` lists things that were ignored inside a section that was added, such as an unknown slot or attribute.

### List patterns

Call `wbcom-essential/list-components` with `"type": "pattern"` to get the registered patterns that show in the inserter. Patterns are listed only when you ask for them. Each entry has `slug`, `type`, `title` and `purpose`. The `section` input filters by pattern category. Use the `slug` as `pattern` in a `compose-page` section.

### Find and read a page

`wbcom-essential/list-pages` input, all optional:

| Field | Type | Notes |
|-------|------|-------|
| `post_type` | string | `page` (default), `post` or another content type edited in the block editor. |
| `essential_only` | boolean | Only content that already uses a Wbcom Essential block. Default false. |
| `search` | string | Search term. |
| `status` | string | `any` (default), `publish`, `draft`, `pending`, `private` or `future`. |
| `page` | integer | Starts at 1. |
| `per_page` | integer | 1 to 50. Default 20. |

It returns `total` and `pages`. Each page has `id`, `title`, `status`, `modified`, `url` and `essential_blocks`, the number of Wbcom Essential blocks in it. Only pages the user may edit are listed, so other people's drafts and private pages stay out.

`get-page-blocks`, `update-block` and `insert-block` work on pages and posts edited in the block editor; anything else is refused with `not_block_editor`.

`wbcom-essential/get-page-blocks` takes `post_id` and returns `post_id`, `title` and `blocks`. Each block has:

| Field | Description |
|-------|-------------|
| `path` | Where the block sits, as dot-separated positions. `2` is the third block. `2.0` is the first block inside it. |
| `name` | The block name. |
| `editable` | `true` when `update-block` can change it. |
| `attributes` | The block's saved settings. |
| `text` | The first 120 characters of its text. |

### Change a block

`wbcom-essential/update-block` takes:

| Field | Type | Notes |
|-------|------|-------|
| `post_id` | integer, required | The page or post. |
| `path` | string, required | A `path` from `get-page-blocks`. |
| `attributes` | object, required | At least one setting. Settings you leave out keep their value. |
| `dry_run` | boolean | Check the change and return the settings it would save, without saving. Default false. |

Only dynamic Wbcom Essential blocks can be changed, such as Post Carousel, Members Grid or Product Grid. Static blocks, such as Hero or Pricing Table, and blocks from other plugins are refused. As in `compose-page`, settings the block does not have, or values of the wrong type, are dropped and listed in `notes`.

The page is saved as a revision first, and the reply returns its `revision_id`. Restore it from the editor's **Revisions** panel to undo the change. If revisions are turned off for the page's content type, `revision_id` is 0 and `notes` says the change cannot be undone from the editor. The reply also has `post_id`, `path`, `dry_run`, the block's new `attributes` and `notes`. With `dry_run`, `revision_id` is 0 and nothing is saved.

| Status | Code | Meaning |
|--------|------|---------|
| 404 | `not_found` | No page or post has that ID. |
| 409 | `post_locked` | Someone else is editing the page right now. Try again later. |
| 404 | `no_block` | No block at that path. Read the paths again with `get-page-blocks`. |
| 400 | `not_editable` | The block is not a dynamic Wbcom Essential block. |
| 400 | `nothing_to_change` | None of the given settings could be applied. The page is unchanged and `notes` says why. |

Example: show six posts in the first Post Carousel, which `get-page-blocks` reported at path `1`.

```bash
curl -X POST -u editor:app-password \
  -H 'Content-Type: application/json' \
  https://example.com/wp-json/wp-abilities/v1/abilities/wbcom-essential/update-block/run \
  -d '{"input":{"post_id":2054,"path":"1","attributes":{"postsPerPage":6}}}'
```

### Add a section to a page

`wbcom-essential/insert-block` takes:

| Field | Type | Notes |
|-------|------|-------|
| `post_id` | integer, required | The page or post. |
| `section` | object, required | One section, exactly as in `compose-page`: `component` with `variant` and `content` (static blocks) or `attributes` (dynamic blocks), or `pattern`. |
| `position` | string | `start`, `end` (default), `before` or `after`. |
| `path` | string | Needed for `before` and `after`: the `path` of the block, from `get-page-blocks`. Nested paths such as `2.0` add the section inside that group. |
| `dry_run` | boolean | Return the block markup without saving. Default false. |

It returns `post_id`, `position`, `path`, `dry_run`, `markup` (the block markup added), `revision_id` and `notes`. As with `update-block`, the page is saved as a revision first and a page someone else is editing is refused with `post_locked`. A section that cannot be built is refused with `section_skipped` and the reason, such as an unknown component or a block whose plugin is not active.

### Count the site's content

`wbcom-essential/site-counts` takes no input. For each kind of content a Wbcom Essential block can show, it returns the published `count` and the `blocks` that show it: `posts` (Post Carousel, Posts Ticker, Category Grid), `members` (Members Grid, Members Carousel), `groups` (Groups Grid, Group Carousel), `forum_topics` (Forums), `products` (Product Grid, Product Carousel, Customer Reviews) and `downloads` (Product Catalog). A kind is left out when none of its blocks works on the site, for example when its plugin is off or its blocks are switched off. An agent can use it to skip a Members Grid on a site with no members.

### Rules the compose follows

- A variant's markup is generated from the block's own `save()`, and the test `plugins/gutenberg/tests/ai-catalog.test.js` proves that filling its slots gives the same HTML `save()` would write, including `& < > " '`. Drafts therefore open in the block editor with no "unexpected or invalid content" warnings.
- FAQ text is also written into the page's FAQ structured data, so a FAQ slot that contains `<` is refused and the section is skipped.
- Number slots (Stats Counter numbers, Progress Bar percentages) take numbers only.
- The draft is created with `wp_insert_post()` as the current user, so a user without the `unfiltered_html` capability gets WordPress's usual content filtering.

## Write with AI in the editor

This is separate from the abilities above. On WordPress 7.0 and later, Hero Section, CTA Section, FAQ Accordion and Pricing Table have a **Write with AI** panel. It calls the WordPress AI client with the provider the owner connected in **Settings > Connectors**. Wbcom Essential stores no keys and has no providers of its own. Where WordPress cannot write text, the panel is hidden.

The panel changes text only, and applying it is one Undo step. Pricing Table keeps its prices, periods, links and featured plan. The editor talks to the REST route `POST /wbcom-essential/v1/ai-draft`, described in [REST API, AJAX and Shortcode](rest-api-and-ajax.md#write-with-ai). The owner's steps are in [Marketing Blocks](../blocks/marketing-blocks.md#write-with-ai).
