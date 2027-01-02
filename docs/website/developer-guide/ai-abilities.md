# AI Abilities

On WordPress 6.9 and later, Wbcom Essential gives AI agents the whole journey of a page or blog post built in the block editor. An agent connected to your site can find pages and posts, read their blocks, create a new one from the blocks, widgets and patterns, change its title, address, status, excerpt, featured image, categories, tags and parent page, change its text, add, move or remove blocks, and move it to the Trash and back.

Only site administrators can use these abilities: every one needs the Manage options capability (`manage_options`), the same as the Wbcom Essential settings. Editors, Authors, Contributors and Subscribers are refused.

- **Removing a page or post** moves it to the Trash, as **Move to Trash** does in wp-admin. `restore-post` brings it back. Deleting for good stays in wp-admin, and the homepage and blog page set in **Settings > Reading** are refused.
- **Before every change** to an existing page the page is saved as a revision, so **Revisions** in the editor undoes it, and a page someone else is editing is left alone. Every change can be tried first as a dry run, which saves nothing.

Each ability's description says what it is for, what it is not for and how to undo it, so an agent picks the right one instead of guessing. Every reply that changes a page includes its edit and view links.

You do not need to set anything up. On older WordPress versions nothing changes.

## What an agent can do

| Ability | Who can use it | What it does |
|---------|----------------|--------------|
| `wbcom-essential/list-components` | Administrators | Lists the blocks and Elementor widgets with what each one is for, the page sections it suits (hero, pricing, faq ...) and the plugins it needs. By default it lists only what works on this site. With type `pattern` it lists the registered block patterns instead. |
| `wbcom-essential/get-component` | Administrators | Returns everything about one block or widget: settings, when to use it and when not, examples, and for the marketing blocks the ready-made designs ("variants") and the text slots each one has. |
| `wbcom-essential/site-counts` | Administrators | Returns how much content each Wbcom Essential content block would show (posts, members, groups, forum topics, products, downloads), so an agent adds only sections there is content for. |
| `wbcom-essential/get-settings` | Administrators | Returns the design settings of the blog page and single posts, with their value, default and choices. |
| `wbcom-essential/update-settings` | Administrators | Changes those settings by ID and returns each old and new value. `dry_run` checks without saving. |
| `wbcom-essential/list-pages` | Administrators | Lists pages (or posts) built in the block editor, newest change first, with how many Wbcom Essential blocks each one uses. Status `trash` lists removed ones. |
| `wbcom-essential/get-page-blocks` | Administrators | Returns every block of a page in order, with its path, settings and its text. It marks the blocks that `update-block` can change. |
| `wbcom-essential/compose-page` | Administrators | Creates a page or blog post from a list of sections, with its title, address, excerpt, featured image, categories, tags and parent page. A draft unless `status` says otherwise. |
| `wbcom-essential/update-post` | Administrators | Changes a page or post's title, address, status, date, excerpt, featured image, categories, tags or parent page, and lists each old and new value. |
| `wbcom-essential/trash-post` | Administrators | Moves a page or post to the Trash. |
| `wbcom-essential/restore-post` | Administrators | Brings a page or post back from the Trash with its earlier status. |
| `wbcom-essential/update-block` | Administrators | Changes the settings of one dynamic Wbcom Essential block on an existing page. |
| `wbcom-essential/insert-block` | Administrators | Adds one section, a block or a pattern, to an existing page: at the start, at the end, or next to a block. |
| `wbcom-essential/move-block` | Administrators | Moves one block to the start or end of the page, or before or after another block. |
| `wbcom-essential/remove-block` | Administrators | Removes one block, with everything inside it. |
| `wbcom-essential/replace-text` | Administrators | Replaces exact text in one block or on the whole page, never inside HTML tags or links. |
| `wbcom-essential/list-media` | Administrators | Finds images in the Media Library, for featured images and image blocks. |

The **Developers and AI** card on **Wbcom Designs > Essential > Help** links to the component catalog and to the abilities endpoint.

## How a draft page is built

- **Marketing and content blocks** (Hero, Call to Action, Feature Grid, Pricing Table, FAQ Accordion, Testimonials, Tabs, Timeline and the other blocks that save their own HTML) come in one to three ready designs. The agent picks a design and fills its text slots, for example `heading`, `buttonOneUrl` or `faqs.0.question`. Text is always written as plain text: anything that looks like HTML shows up as typed. Links go through WordPress's URL check, so `javascript:` links are refused. A slot left out stays empty and prints nothing, a list item without content is left out, and sample text is never published. The reply names the slots that were left empty.
- **Live-data blocks** (Post Carousel, Members Grid, Product Grid ...) take their normal settings. Settings the block does not have, or values of the wrong type, are dropped and reported back.
- **Block patterns** (from your theme, WordPress or a plugin) are copied into the page as they are. The page stays editable if you switch themes later.
- Sections the agent asks for that do not exist, that need a plugin you have not activated, or that name an unknown design or pattern are skipped and listed in the reply, so the agent can fix its request.
- If your theme offers a page layout for landing pages, the draft uses it. Themes declare this with `add_theme_support( 'wbcom-page-layout', array( 'apply' => '<ability id>' ) )`; Wbcom Essential calls that ability with the new page's ID and the chosen preset, and never edits theme settings itself.

Elementor pages are not composed yet: asking for `builder: elementor` returns the error `not_supported_yet`.

## Connecting an agent

The abilities are listed by the WordPress REST API at `/wp-json/wp-abilities/v1/abilities?category=wbcom-essential` and run at `/wp-json/wp-abilities/v1/abilities/<name>/run`. They are marked public, so the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) offers them to MCP clients such as Claude without extra setup. The agent acts as the WordPress user it signs in as, and that account must be an administrator.

MCP clients pick the HTTP method for you. If you call the REST route directly, WordPress decides the method from each ability's annotations, and any other method is refused:

| Method | Abilities | Input |
|--------|-----------|-------|
| `GET` | `list-components`, `get-component`, `site-counts`, `get-settings`, `list-pages`, `get-page-blocks`, `list-media` | `input` as a query parameter |
| `DELETE` | `trash-post` | `input` as a query parameter |
| `POST` | `update-settings`, `compose-page`, `update-post`, `restore-post`, `update-block`, `insert-block`, `move-block`, `remove-block`, `replace-text` | `input` in the JSON body |

## For developers

Every ability sets all four annotations. The seven reads are read-only. `trash-post` is the one destructive ability, and it is idempotent (a page already in the Trash stays there), so WordPress runs it with `DELETE`. `update-post`, `restore-post`, `update-block` and `replace-text` are idempotent: the same input leaves the same page. `compose-page`, `insert-block`, `move-block` and `remove-block` are not, since each run adds, moves or removes again. None is open-world: none calls another site or an AI service. Every output schema lists its `required` keys.

The catalog behind the component abilities is `includes/ai/component-index.json`, read once per request. A readable version is `docs/ai/COMPONENTS.md` in the plugin repository. Both are generated by `npm run build:ai-catalog`.

### Create a page or post

Input:

| Field | Type | Notes |
|-------|------|-------|
| `title` | string, required | Title, plain text. |
| `post_type` | string | `page` (default), `post` or another content type edited in the block editor. |
| `builder` | `blocks` or `elementor` | Default `blocks`. |
| `layout` | `default` or `landing` | A page built from sections gets `landing`; anything else keeps the site default. Passed to the theme's layout ability as `preset`. |
| `status`, `slug`, `date`, `excerpt`, `featured_image`, `categories`, `tags`, `parent` | | The same fields as `update-post`, below. |
| `sections` | array, up to 30 items | Each item needs `component` (block name) or `pattern` (registered pattern slug), not both. Other fields: `variant` (design name; the first design when left out; a design with `needs` takes an image address in that slot, and without one the design named in `without` is used and the reply says so), `content` (slot path => text or number), `attributes` (live-data blocks only). A pattern is copied as it is, so `variant`, `content` and `attributes` are ignored on a pattern section. |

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
  "post_type": "page",
  "status": "draft",
  "builder": "blocks",
  "layout_applied": false,
  "skipped": [],
  "notes": [],
  "edit_url": "https://example.com/wp-admin/post.php?post=2054&action=edit",
  "view_url": "https://example.com/?page_id=2054&preview=true"
}
```

`skipped` lists sections that were left out, each with a `reason`. `notes` lists things that were ignored inside a section that was added, such as an unknown slot or attribute, slots left empty because no content was given, and things done for a field, such as a new category created. `view_url` is the page itself once it is public, and a preview link before.

### List patterns

Call `wbcom-essential/list-components` with `"type": "pattern"` to get the registered patterns that show in the inserter. Patterns are listed only when you ask for them. Each entry has `slug`, `type`, `title` and `purpose`. The `section` input filters by pattern category. Use the `slug` as `pattern` in a `compose-page` section.

### Find and read a page

`wbcom-essential/list-pages` input, all optional:

| Field | Type | Notes |
|-------|------|-------|
| `post_type` | string | `page` (default), `post` or another content type edited in the block editor. |
| `essential_only` | boolean | Only content that already uses a Wbcom Essential block. Default false. |
| `search` | string | Search term. |
| `status` | string | `any` (default), `publish`, `draft`, `pending`, `private`, `future` or `trash`. |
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
| `text` | The first 120 characters of its text, as plain text. |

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

### Change a page or post's details

`wbcom-essential/update-post` takes `post_id`, an optional `dry_run`, and only the fields to change:

| Field | Type | Notes |
|-------|------|-------|
| `title` | string | Plain text. |
| `slug` | string | The web address part. |
| `status` | string | `publish`, `draft` (unpublish), `pending` (send for review), `future` (schedule, needs a future `date`) or `private`. `publish`, `future` and `private` need an account that may publish. |
| `date` | string | Publish date, for example `2027-01-15 09:00`, in the site's timezone. |
| `excerpt` | string | An empty string removes it. |
| `featured_image` | integer | An image ID from `list-media`; `0` removes it. |
| `categories` | array | Names or IDs; replaces the current ones. A new name is created when the account may, otherwise the reply lists the categories to choose from. Posts only. |
| `tags` | array | Names; replaces the current ones, new ones are created. An empty list removes them all. Posts only. |
| `parent` | integer | The parent page; `0` makes it top level. Pages only. |

Everything is checked before anything is saved. The reply lists `changes` (each `field` with its `old` and `new` value, so sending the old values back undoes it), `revision_id`, `notes`, `edit_url` and `view_url`. A page in the Trash is refused with `in_trash`.

### Move to the Trash and back

`wbcom-essential/trash-post` takes `post_id` and returns `title`, `previous_status` and `trash_url`. The homepage and blog page set in **Settings > Reading** are refused with `site_page`. `wbcom-essential/restore-post` takes `post_id` and brings it back with the status it had, or as a draft when the account may not publish. It returns `status`, `edit_url` and `view_url`; something that is not in the Trash is refused with `not_in_trash`.

### Move, remove and change text

All three take `post_id` and an optional `dry_run`, save a revision first, refuse a page someone else is editing with `post_locked`, and return `revision_id`, `edit_url` and `view_url`. Paths come from `get-page-blocks`; read them again after a change, because positions move.

- `move-block`: `path` and `position` (`start`, `end`, `before`, `after`); `before` and `after` need a `target` path. A block cannot move into itself (`inside_itself`). Returns `moved` (the block name).
- `remove-block`: `path`. Returns `removed` with the block's `name` and `text`.
- `replace-text`: `find` (exact text, at least 2 characters), `replace`, and an optional `path` to change one block only. Text is replaced in the page text and in block settings, never inside HTML tags or links, and the new text is plain text. Returns `replaced` (how many places); no match is refused with `text_not_found`.

### Find images

`wbcom-essential/list-media` takes optional `search`, `page` and `per_page` (1 to 50, default 20) and returns `total` and `images`, newest first, each with `id`, `title`, `alt`, `url` (medium size), `width` and `height`.

### Count the site's content

`wbcom-essential/site-counts` takes no input. For each kind of content a Wbcom Essential block can show, it returns the published `count` and the `blocks` that show it: `posts` (Post Carousel, Posts Ticker, Category Grid), `members` (Members Grid, Members Carousel), `groups` (Groups Grid, Group Carousel), `forum_topics` (Forums), `products` (Product Grid, Product Carousel, Customer Reviews) and `downloads` (Product Catalog). A kind is left out when none of its blocks works on the site, for example when its plugin is off or its blocks are switched off. An agent can use it to skip a Members Grid on a site with no members.

### Change the blog design

`wbcom-essential/get-settings` lists what **Wbcom Designs > Essential > Blog page** and **Single posts** offer: the blog layout, the post details on cards, posts per page, the category bar, the ticker, the slider and the default post template. An optional `search` narrows the list.

`wbcom-essential/update-settings` takes `settings`, a map of setting ID to new value:

```json
{ "settings": { "wbcom_essential_blog_index_layout": "magazine" } }
```

When one value is wrong, nothing is saved. An empty layout or template gives the design back to the theme. The sections of the magazine and newspaper layouts are set on the settings screen only.

### Rules the compose follows

- A variant's markup is generated from the block's own `save()`, and the test `plugins/gutenberg/tests/ai-catalog.test.js` proves that filling its slots gives the same HTML `save()` would write, including `& < > " '`. Drafts therefore open in the block editor with no "unexpected or invalid content" warnings.
- FAQ text is also written into the page's FAQ structured data, so a FAQ slot that contains `<` is refused and the section is skipped.
- Each slot carries a `sample` that shows the kind of text it takes. It is never written to the page. A section with no content at all is skipped.
- Number slots (Stats Counter numbers, Progress Bar percentages) take numbers only.
- The draft is created with `wp_insert_post()` as the current user, so a user without the `unfiltered_html` capability gets WordPress's usual content filtering.

## Write with AI in the editor

This is separate from the abilities above. On WordPress 7.0 and later, Hero Section, CTA Section, FAQ Accordion and Pricing Table have a **Write with AI** panel. It calls the WordPress AI client with the provider the owner connected in **Settings > Connectors**. Wbcom Essential stores no keys and has no providers of its own. Where WordPress cannot write text, or for people who cannot edit pages, the panel is hidden.

The panel changes text only, and applying it is one Undo step. Pricing Table keeps its prices, periods, links and featured plan. The editor talks to the REST route `POST /wbcom-essential/v1/ai-draft`, described in [REST API, AJAX and Shortcode](rest-api-and-ajax.md#write-with-ai). The owner's steps are in [Marketing Blocks](../blocks/marketing-blocks.md#write-with-ai).
