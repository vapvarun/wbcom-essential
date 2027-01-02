# Blocks Overview (All 38 blocks)

**Also called:** Gutenberg blocks, block editor blocks, page building blocks, hero banner, pricing table, testimonial slider, product slider, member grid, countdown timer.

Wbcom Essential adds 38 blocks to the WordPress block editor. They cover animated cards, FAQs, tabs, hero banners, pricing tables and countdown timers. They also cover post and product sliders, member grids, forum lists, a community header bar and a download store. You add them like any other block and style them from the block sidebar. No code is needed.

## Find the blocks

1. Edit a page or post.
2. Open the block inserter.
3. Search for the block name, or scroll to one of the **Essential** categories.

The blocks are grouped in eight inserter categories:

| Inserter category | Blocks | Needs | Page |
|-------------------|--------|-------|------|
| Essential - Design | 4 | Nothing extra | [Design Blocks](design-blocks.md) |
| Essential - Content | 5 | Nothing extra | [Content Blocks](content-blocks.md) |
| Essential - Blog | 3 | Nothing extra | [Blog Blocks](blog-blocks.md) |
| Essential - Marketing | 7 | Nothing extra | [Marketing Blocks](marketing-blocks.md) |
| Essential - BuddyPress | 7 | BuddyPress or BuddyBoss Platform | [BuddyPress Blocks](buddypress-blocks.md) |
| Essential - Forums | 1 | bbPress | [BuddyPress Blocks](buddypress-blocks.md#forums) |
| Essential - WooCommerce | 3 | WooCommerce | [WooCommerce Blocks](woocommerce-blocks.md) |
| Essential - EDD | 8 (7 show in the inserter) | Easy Digital Downloads | [EDD Blocks](edd-blocks.md) |

BuddyPress, bbPress, WooCommerce and EDD blocks work only when their plugin is active. Until then they still appear in the inserter, and a copy on a page shows a notice that the plugin is required. Two blocks are hidden from the inserter on some sites: see [BuddyPress Blocks](buddypress-blocks.md). See [Set up the plugins Wbcom Essential works with](../intro/set-up-companion-plugins.md).

## Settings shared by all blocks

Most blocks have the same Spacing, Style and Visibility controls in the block sidebar.

| Setting | What it does |
|---------|--------------|
| Padding | Space inside the block. Set each side, or link the sides. Choose the unit. |
| Margin | Space around the block. Set each side, or link the sides. Choose the unit. |
| Border Radius | Rounds the corners. Set each corner, or link them. Choose px, % or em. |
| Box Shadow | Turns a shadow on, then sets X, Y, Blur, Spread and Shadow Color. |
| Device Visibility | Hide on Desktop, Hide on Tablet and Hide on Mobile. |

Some blocks show these under Style or Spacing, others under one **Spacing, Border & Visibility** panel. Blocks that keep spacing elsewhere have a **Visibility** panel for Device Visibility. The four EDD checkout section blocks have only Padding and Device Visibility. The **Advanced** panel at the bottom is the WordPress one, with the HTML anchor and extra CSS classes.

## Start from a ready-made look

Twelve blocks have a **Ready-made look** list at the top of the block sidebar: Hero Section, CTA Section, Feature Grid, Testimonial Carousel, Promo Banner, Pricing Table, Stats Counter, FAQ Accordion, Tabs, Flip Box, Text Rotator and Timeline.

1. Select the block.
2. Open **Ready-made look** in the block sidebar.
3. Pick a look.

Picking a look changes the design only. Your words, links and photos stay, and you can change any setting afterwards. The list then shows **Your own settings** when the result no longer matches a look. Blocks already on your pages keep their design until you pick one.

| Look | What you get |
|------|--------------|
| Hero: photo | Your photo across the section, darker behind the words. Add the photo under **Style**; without one the section has your site color. |
| Features: numbered steps | Large numbers 1, 2, 3 instead of icons. |
| Testimonials: one large quote | One large quote beside a large photo of the person. Nothing moves. Several quotes sit one below another. |
| Banner: photo beside text | A photo beside the text, on your site color. Add the photo under **Style**. |
| Numbers: plain | Still numbers in one row with thin lines. |
| Questions: thin lines | Questions with a thin line between them and a plus sign. |
| Call to action: color strip | A strip in your site color, words on one side and the button on the other. |

Developers can add or remove looks: see [Hooks and filters](../developer-guide/hooks-and-filters.md#ready-made-looks).

## Style each part of a block

Every block except the hidden EDD Enhanced Checkout block lists its text parts, such as the title, the details or the button, in the **Styles** tab of the block sidebar. Each part has its own panel.

1. Select the block.
2. Open the **Styles** tab in the block sidebar.
3. Open the panel of the part you want to change, for example **Title** or **Button**.
4. Change the settings you need.

![The Styles tab of a Hero block with the Heading panel open: font, size, weight, line height, letter spacing and letter case](../images/block-styles-per-part.webp)

| Setting | What it does |
|---------|--------------|
| Font | Picks one of your theme's fonts. Shown only when the theme has font presets. |
| Size | Font size for Desktop, Tablet and Mobile, in px, em, rem or vw. |
| Weight | Light to Extra bold. |
| Line height | Space between lines of text. |
| Letter spacing (px) | Space between letters. |
| Letter case | None, Uppercase, Lowercase or Capitalize. |
| Colours > Text | Text colour. Only on parts that can take a colour. |
| Colours > Text on hover | Text colour when a visitor points at or tabs to the part. Only on links and buttons. |
| Colours > Background on hover | Background colour in the same state. Only on links and buttons. |

A setting you leave empty keeps the block's own look. The editor preview updates as you change a setting.

## Link and anchor settings

- Buttons with a link have an **Open in new tab** switch under the link field. It is on Hero Section (both buttons), CTA Section, Promo Banner, Pricing Table (each plan) and the back of Flip Box.
- Every block except the hidden EDD Enhanced Checkout block has an **HTML anchor** field in the **Advanced** panel. Type a word such as `pricing`, then link to `#pricing` from a menu or button to jump to the block.

## Settings for each screen size

Many blocks let you set columns or slides separately for desktop, tablet and phone. Text Rotator does the same for its font size. Look for the Desktop, Tablet and Mobile labels in the Layout or Carousel panel of each block.

## You'll know it worked when

You search for a block name in the inserter and it appears. After you add it, the block sidebar shows its settings and the page shows the block.

## Good to know

### Which blocks need another plugin?

BuddyPress, bbPress, WooCommerce and EDD blocks need their own plugin. The other 19 blocks work alone. The Community Header Bar also shows search and Sign in without BuddyPress, but its message, friend request and notification items need it.

### Why does a block show a short note in the editor and nothing on the page?

A block with nothing to show prints nothing for visitors. Administrators see a short note that says why, such as a missing plugin, an empty cart or no reviews yet. Countdown Timer with no date also prints nothing.

### Where did the EDD Enhanced Checkout block go?

It is hidden from the inserter. It stays only so pages saved before version 4.7.0 keep working.

## Related

- [Design Blocks](design-blocks.md)
- [Content Blocks](content-blocks.md)
- [Blog Blocks](blog-blocks.md)
- [Marketing Blocks](marketing-blocks.md)
- [BuddyPress Blocks](buddypress-blocks.md)
- [WooCommerce Blocks](woocommerce-blocks.md)
- [EDD Blocks](edd-blocks.md)
