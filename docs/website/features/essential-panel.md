# Manage blocks, widgets and settings (Essential panel)

**Also called:** settings page, Wbcom Designs menu, switch off blocks, disable widgets, export settings, import settings, reset settings, system info.

## What this does

All of Wbcom Essential's settings live on one page: **Wbcom Designs > Essential**. A menu on the left opens each part. The page looks the same on every theme, and it follows your computer's dark mode.

![The Home screen of the Essential panel, listing the theme, blog page, single posts, blocks and integrations](../images/essential-panel-home.webp)

| Menu item | What it is for |
|-----------|----------------|
| **Home** | A short list of what Essential is doing on your site: your theme, the blog page and post layouts, how many blocks are on, and which supported plugins are active. Each line has a button that opens its setting. |
| **Blocks** | Switch off blocks your site does not use. |
| **Elementor widgets** | Switch off widgets your site does not use. Shows only when Elementor is active. |
| **Integrations** | The plugins Essential works with (BuddyPress, bbPress, WooCommerce, Easy Digital Downloads, Elementor), whether each one is active, and what Essential adds for it. |
| **Blog page** and **Single posts** | The blog and post layouts. See [Blog page and post layouts](blog-and-post-templates.md). |
| **Tools** | Export, import and reset settings, and system info for support. |
| **Help** | Links to these guides and to support, and the Wbcom Collection, our complete set of Pro plugins and community themes, on a site that does not have it yet. |

Use the search box at the top to jump to any setting, block or widget by name.

## Switch off blocks you do not use

![The Blocks screen, with a switch on each block and filters for each plugin](../images/essential-panel-blocks.webp)

1. Go to **Wbcom Designs > Essential > Blocks**.
2. Find the block. Type its name in **Search**, or click a plugin name such as **WooCommerce** to see only its blocks.
3. Turn its switch off.
4. Click **Save changes**.

A block that is switched off is not loaded on your site and is not offered in the block editor.

Each block shows how many pages use it. **Keep a block on while a page uses it.** If you switch it off, that part of the page shows nothing until you switch the block back on. The panel warns you when you turn off a block that is in use.

Blocks for a plugin that is not active show **Needs** and the plugin name, for example **Needs WooCommerce**. They come back on their own when you activate that plugin.

**Elementor widgets** work the same way, under **Wbcom Designs > Essential > Elementor widgets**.

## See which plugins Essential works with

Go to **Wbcom Designs > Essential > Integrations**. The screen lists BuddyPress, bbPress, WooCommerce, Easy Digital Downloads and Elementor. For each one you see whether it is active on your site and which blocks and widgets it adds.

There is nothing to connect. Activate the plugin and its blocks appear. Deactivate it and they are hidden until you turn it on again.

## Move settings to another site

![The Tools screen with Export, Import, Reset a section and System info](../images/essential-panel-tools.webp)

1. On the first site, go to **Wbcom Designs > Essential > Tools** and click **Export**. A JSON file downloads.
2. On the other site, open the same screen, choose the file under **Import** and click **Import**.

Only Essential's own settings are read from the file, and each value is checked before it is saved. A file from another plugin is refused and nothing changes.

## Reset a section

1. Go to **Wbcom Designs > Essential > Tools**.
2. Under **Reset a section**, choose the section.
3. Tick **Yes, reset it** and click **Reset**.

This puts that section back to its defaults and cannot be undone. Export first if you may want the old settings back.

## Get help faster

Under **Tools > System info**, click **Copy** and paste the text into your support ticket. It lists your WordPress, PHP and theme versions, the active integrations and your Essential layouts. It holds no passwords or personal data.

## The Wbcom Designs menu

The **Wbcom Designs** menu opens this panel. When you use other Wbcom Designs plugins, their settings pages are listed in the same menu, and under **Your Wbcom plugins** on **Home**.

## For developers

Two filters add to the panel without editing the plugin. See [Hooks and filters](../developer-guide/hooks-and-filters.md#essential-panel).
