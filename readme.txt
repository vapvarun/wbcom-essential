=== WBcom Essential ===
Contributors: wbcomdesigns
Donate link: https://wbcomdesigns.com/contact/
Tags: elementor, gutenberg, buddypress, woocommerce, blocks
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 4.8.1
Requires PHP: 8.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Part of Reign, BuddyX and BuddyX Pro: 43 Elementor widgets and 38 Gutenberg blocks for pages, BuddyPress, WooCommerce and EDD.

== Description ==

WBcom Essential extends both Elementor and Gutenberg with widgets and blocks designed for community websites, online stores, and content-rich sites.

= What's Included =

**43 Elementor Widgets**

* 27 General widgets (sliders, carousels, pricing tables, forms)
* 11 BuddyPress widgets (member grids, group carousels, activity feeds)
* 5 WooCommerce widgets (product displays, reviews, banners)

**38 Gutenberg Blocks**

* 7 Marketing blocks (Hero Section, CTA Section, Pricing Table, Testimonial Carousel, Feature Grid, Promo Banner, Countdown Timer)
* 5 Content blocks (FAQ Accordion, Tabs, Login Form, Portfolio Grid, Timeline)
* 3 Blog blocks (Post Carousel, Posts Ticker, Category Grid)
* 4 Design blocks (Flip Box, Progress Bar, Text Rotator, Stats Counter)
* 5 BuddyPress blocks (Activity Feed, Members Grid, Members Carousel, Groups Grid, Group Carousel)
* 3 WooCommerce blocks (Product Grid, Product Carousel, Customer Reviews)
* 8 EDD blocks (Account Dashboard, Order Success, Product Catalog, Checkout Progress, Checkout Trust Badges, Checkout Social Proof, Checkout Recommendations, and the legacy Enhanced Checkout)

= Key Features =

* **Shared Infrastructure** - All 38 blocks inherit from the same components for consistent UX
* **Responsive 3-Breakpoint** - Desktop/Tablet/Mobile controls on every block
* **Theme Colors** - Blocks read your theme's `--wbcom-*` CSS custom properties, with built-in fallbacks
* **Accessibility** - ARIA attributes, keyboard navigation, prefers-reduced-motion
* **Server-Side Rendering** - Dynamic blocks for BuddyPress, WooCommerce, EDD, and post queries
* **Performance Optimized** - Conditional loading based on active plugins
* **BEM Naming + Scoped CSS** - `.wbe-block-{uniqueId}` isolation for theme-safe styling

= Block Categories =

All 38 blocks are organized into 8 categories:

* Essential - Marketing (7 blocks)
* Essential - Content (5 blocks)
* Essential - Blog (3 blocks)
* Essential - Design (4 blocks)
* Essential - BuddyPress (7 blocks, need BuddyPress or BuddyBoss Platform)
* Essential - Forums (1 block, needs bbPress)
* Essential - WooCommerce (3 blocks, need WooCommerce)
* Essential - EDD (8 blocks, need Easy Digital Downloads)

= Best Used With =

* Reign, BuddyX or BuddyX Pro theme (Wbcom Essential is part of each)
* BuddyPress for community features
* WooCommerce for e-commerce features
* bbPress for forum features

== Installation ==

1. Upload `wbcom-essential` to `/wp-content/plugins/`
2. Activate through the Plugins menu
3. Elementor widgets appear in the "Wbcom Essential" category
4. Gutenberg blocks appear in "Essential - *" categories

= Requirements =

* WordPress 6.0 or higher
* PHP 8.0 or higher
* Elementor 3.5+ (for Elementor widgets)
* BuddyPress 10.0+ (for BuddyPress features)
* WooCommerce 7.0+ (for WooCommerce features)

== Frequently Asked Questions ==

= Do I need Elementor installed? =

For Elementor widgets, yes. Gutenberg blocks work without Elementor - they're native WordPress blocks.

= What happens if BuddyPress isn't active? =

The BuddyPress Elementor widgets only appear when BuddyPress is active. The BuddyPress blocks stay in the block inserter and show a short notice asking for BuddyPress until it is active. The same applies to the WooCommerce and EDD blocks.

= Can I use theme colors in blocks? =

Yes. Any colour setting you leave empty follows your theme, in light and dark mode: blocks read Reign, BuddyX and BuddyX Pro colours (accent, buttons, headings, text and card background) through the `--wbcom-*` CSS custom properties. Pick a colour in a block's settings to override it for that block. The Category Grid block also has a **Use Theme Colors** toggle.

= Are blocks compatible with Full Site Editing? =

Yes. All blocks work in the Site Editor, post editor, and widget areas.

== External Services ==

Wbcom Essential connects to the Wbcom Designs update server (https://updates.wbcomdesigns.com, falling back to the store at https://wbcomdesigns.com) so your site can receive plugin updates.

* Licence activation: once, in the background shortly after the plugin is activated. If the server cannot be reached it tries again hourly, at most 24 times; if it answers no, it stops and an admin notice explains why. Sent: the licence key, the product id, your site address (home URL) and the environment type (production, staging or development).
* Weekly licence check: while the plugin is active, WordPress cron checks the licence once a week. Sent: the licence key, product id, plugin version, site address and environment type.
* Update checks: when WordPress looks for plugin updates it asks the same server for the latest version. Sent: the licence key, product id, plugin version, plugin slug, PHP version, WordPress version, site address and the environment type (production, staging or development).
* Update signature: when an update is installed and the download has no signature header, the plugin fetches the release signature from https://wbcomdesigns.com/package-signatures/. For now a failed check is logged and the update still installs.
* None of these requests sends visitor or user data or email addresses.
* Why: the licence is used only to deliver updates. No feature is locked or limited by it, and the plugin works the same if the request fails.
* Privacy policy: https://wbcomdesigns.com/privacy-policy/

== Changelog ==

= 4.8.1 - December 2026 =

* New      - AI abilities: agents can read and change the blog page layout, the post details on cards and the single post template.
* New      - Ready-made look: a list at the top of the sidebar of 12 blocks changes the design and keeps your words, links and photos.
* New      - Seven looks: photo opening, numbered steps, one large quote, photo beside text, plain numbers, questions with thin lines and a call to action strip.
* Improve  - Testimonial Carousel: choose the person's photo from your media library.
* Improve  - Items you add in the editor (testimonials, stats, bars, plans, questions, features, tabs, timeline items) start empty and show the sample only as a grey hint.
* Improve  - AI abilities: a page built by an agent leaves out what it was not given, lists it in the reply, and never publishes sample text.
* Improve  - New Hero, FAQ and Progress Bar blocks use your site color instead of purple. Blocks already on your pages keep their colors.
* Improve  - Promo Banner has a Background Color setting.
* Fix      - Write with AI works when Claude (Anthropic) is the connected AI service; every request was refused. The panel also shows again when an AI service is connected; it stayed hidden.
* Fix      - Stats Counter shows the real numbers to visitors without JavaScript, to search engines and in print; it showed 0. A number with decimals keeps them.
* Fix      - FAQ Accordion shows its answers when JavaScript is off.
* Fix      - Flip Box: the button on the back is easy to read in every site color.
* Fix      - An empty role, number ending, label, button or description in a block prints nothing on the live page, on pages you already built too.
* Fix      - Newspaper blog layout: the headline ticker stays on one line for visitors who turn on reduced motion.
* Fix      - Checkout Recommendations: the add to cart button on each Easy Digital Downloads card matches the plugin's other buttons.
* Fix      - Checkout Recommendations: a product with price options shows Choose an option, which leads to its page. Its button only said to select an option, and there was none to select.
* Fix      - Category Grid no longer stops the page with an error on servers without PHP's mbstring extension.
* Fix      - AI abilities: a page with a testimonial from someone whose name starts with a letter such as É is saved on those servers too.
* Fix      - Elementor post widgets: a shortened excerpt never ends in half a letter on those servers.
* Fix      - Dark mode: the letter in the Testimonial circle and the text or number in a Timeline dot are white on a deep colour.
* Fix      - Carousel arrows sit on the correct side and point the right way on right-to-left sites.
* Fix      - Carousel arrows in the post, product, testimonial and review carousels use your site color instead of a fixed blue.
* Fix      - Testimonial cards in one row are now the same height.
* Fix      - Plan names and prices in Pricing Table and text in Flip Box are easier to read, and the Call to Action button keeps readable text on hover in Reign dark mode.
* Fix      - The sign-in form in the EDD Account Dashboard block fills its card and uses your site color.
* Fix      - Short previews of Japanese and Chinese posts are cut to length instead of printing the whole post.
* Fix      - The widget list in the settings shows the same names as Elementor, in your language.
* Fix      - Community Bar no longer causes a BuddyPress warning in the editor.
* Fix      - Initials with accented letters are capitalized on servers without the mbstring PHP extension.
* Fix      - The component list for AI tools no longer carries sample menus, authors and categories.
* Dev      - Looks are WordPress block variations: get_block_type_variations adds or removes one in the editor and for AI tools.
* Security - Write with AI is for people who can edit pages, and each person can use it 20 times an hour. Members who may only write blog posts could use it without a limit, at the site owner's cost.

= 4.8.0 - December 2026 =

* New      - Wbcom Designs > Essential is one settings panel with a side menu (Home, Blocks, Elementor widgets, Integrations, Blog page, Single posts, Tools, Help) and a search box that finds any setting, block or widget.
* New      - Switch off blocks and Elementor widgets the site does not use; each one shows how many pages use it and warns before you turn off one that is in use.
* New      - Integrations screen lists the supported plugins, whether each is active and the blocks and widgets it adds.
* New      - Tools: export settings to a file, import them on another site, reset one section, and copy system info for a support ticket.
* New      - Help shows the Wbcom Collection, our complete set of Pro plugins and community themes, on a site that does not have it yet.
* New      - Hero block: Heading Level (H1, H2 or H3) and Content Width settings. Existing heroes keep H1 and 860px.
* New      - Translations in Arabic, Dutch, French, German (informal and formal), Italian, Portuguese (Brazil), Russian, Spanish and Turkish, for every admin screen, block and widget.
* New      - Blog Index setting Post details on cards: choose Category, Author, Date, Comments and Reading time; every layout and card size shows the same details in the same order.
* New      - Forums block: a list of bbPress forums with their topic and reply counts and latest activity.
* New      - Profile completion block: shows members how complete their profile is as a bar or a ring, with a link to each missing step; you choose which steps count.
* New      - Community header bar block: search, messages, friend requests, notifications, cart and the member menu in one bar, with sign in and register links for visitors.
* New      - Write with AI on the Hero, Call to action, FAQ accordion and Pricing table blocks: describe the section and the block's text is written for you, using the AI provider connected in WordPress (WordPress 7.0, Settings > Connectors).
* New      - Members grid and Groups grid blocks: choose a Grid or List layout.
* New      - Blocks: per-part text and hover controls (colour, size, weight) for headings, buttons, names and other parts of each block.
* New      - Buttons in blocks can open their link in a new tab, and blocks take an HTML anchor so menus can link to them.
* New      - AI abilities: agents can find, create and change your pages and blog posts (title, address, status, excerpt, featured image, categories, tags, parent page), change their text, add, move or remove blocks, change a Wbcom Essential block's settings, find images, and move a page to the Trash and back, with a dry run first and a revision saved before any change. Only site administrators (manage_options) can use them.
* New      - Feature Grid: choose centred or left-aligned cards, pick one of 24 Lucide line icons for each card, and set the icon tile and icon colours.
* Improve  - Block colour settings show your theme's palette; a palette colour follows later palette changes and dark mode, and a custom colour stays as picked.
* Improve  - Feature Grid, Timeline, Flip Box and Customer Reviews card text is body size (16px) instead of 14-15px, unless you set a text size.
* Improve  - Blog page and post layout choices show a small drawing of each layout.
* Improve  - The Wbcom Designs menu opens the Essential panel; the old Dashboard page with its sales tabs is gone.
* Improve  - Blog Index cards load every author in one query instead of one per card.
* Improve  - Blocks no longer show two panels called Advanced: the block's own panel is now Visibility, or Spacing, Border & Visibility, and Advanced is the WordPress panel (HTML anchor, CSS classes).
* Improve  - Elementor Profile Completion widget lists one row per profile field group, and shares its progress count with the new block.
* Improve  - On phones the settings menu opens on the current section, and every settings card fits the screen.
* Improve  - Home counts only the blocks this site can use, and says how many wait for another plugin.
* Fix      - Feature Grid icon tiles and the bordered-card hover border take the theme accent instead of a fixed purple, unless you picked a colour.
* Fix      - Blog Index layouts and single post templates keep the theme's header, menu, footer and comments styling on block themes such as Twenty Twenty-Five.
* Fix      - Community Header Bar: Sign in brings the visitor back to the page they were on (profiles, groups, forums, archives, search), not the home page.
* Fix      - The list-pages ability now returns the last-modified time of new drafts.
* Fix      - AI services accept the Count the site's content ability: its empty input is sent as an object, which Anthropic requires.
* Fix      - The AI abilities no longer offer or place BuddyPress, bbPress, WooCommerce or EDD blocks on a site where that plugin, the BuddyPress component the block reads, or the EDD Recommended Products add-on is not active.
* Fix      - The category label on the Modern and Magazine single post templates takes the theme's button colours, so it stays readable in dark mode.
* Fix      - Category Grid tiles without an image use deeper colours and the post count is full white, so the name and count are readable on every tile.
* Fix      - Carousels and sliders (blocks and Elementor widgets) no longer stop after one move when the visitor's device asks for reduced motion; autoplay stays off and slides change instantly.
* Fix      - Hero block: Left and Right content alignment now move the content to that side of the hero, not only its text.
* Fix      - Blog Index layouts keep the theme's sidebar on BuddyX, BuddyX Pro and other classic themes that have one, not only on Reign, and never print it twice.
* Fix      - Blog Index layouts follow the theme's own blog sidebar choice on GeneratePress, Astra and similar themes: no sidebar, left sidebar, and GeneratePress's two-sidebar layouts.
* Fix      - Blog Index card excerpts in Chinese and Japanese are shortened like other languages instead of showing the whole post.
* Fix      - Blog Index Newspaper layout no longer scrolls sideways on phones with themes such as GeneratePress.
* Fix      - Single post templates follow the theme's dark mode on Reign, BuddyX and BuddyX Pro, so post text is no longer near-black on a dark page.
* Fix      - Reading time counts words in every language, so Russian, Greek and other posts no longer show 1 min read, and Chinese and Japanese are counted by characters; cards and single posts use the same 250 words a minute.
* Fix      - Deleting the plugin also removes the Post details on cards setting.
* Fix      - Blog Index card pictures fill their box on themes that size post thumbnails inline, such as Twenty Twenty-One.
* Dev      - Filters wbcom_essential_integrations and wbcom_essential_settings_sections add a supported plugin or a settings screen to the panel without editing Essential.
* Dev      - Filter wbcom_essential_profile_progress replaces wbcom_essential_user_progress_formatted; it receives the full progress (percent, steps, edit link) and the user ID.
* Dev      - Every AI ability states all four annotations (read-only, destructive, idempotent, open-world) and has a full output schema with its required keys.
* Dev      - REST route POST /wbcom-essential/v1/ai-draft writes block text through the WordPress AI client; there are no plugin API keys.
* Compat   - Requires PHP 8.1 or newer, the same as the Reign theme.

= 4.7.5 - December 2026 =

Fixes for carousels, the FAQ chevron, blog layouts and dark mode.

* Fix      - Posts Ticker block: keyboard and screen reader users reach each post link once, not twice.
* Fix      - Carousel blocks: slides outside the view no longer take keyboard focus, and autoplay pauses while focus is inside the carousel.
* Fix      - Post Carousel block: posts without a featured image show as text cards instead of a grey box.
* Fix      - Post Carousel block: the dots are visible in dark mode.
* Fix      - FAQ Accordion block: the chevron keeps one shape and size and turns when an item opens.
* Fix      - Category Grid block: long category names fit their tile instead of being cut off or split mid-word.
* Fix      - Category Grid block: text tiles stay readable in dark mode.
* Fix      - Blog settings: the Content Sections fields no longer overlap.
* Fix      - Blog layouts: Grid, List, Magazine and Newspaper sit beside the theme's sidebar on Reign 8.1.4 and later.
* Fix      - Magazine layout: titles in the compact list no longer touch their thumbnails.
* Fix      - Post Carousel widget: cards without an image have space around the text.
* Fix      - Post Carousel and Group Carousel widgets: dots are visible in dark mode, and the Dots Color setting now applies.
* Fix      - Group Carousel widget: arrows are visible on light pages, and hidden groups show their card to members who can see them.
* Fix      - Members Carousel widget: arrows are visible on light pages.
* Fix      - Forums Activity widget: the View My Discussions button no longer covers the widget above it.
* Fix      - Universal Product widget: cards follow the theme's colours in dark mode.
* Fix      - Testimonial Carousel block: no second arrow when another plugin loads its own carousel styles.
* Fix      - Customer Reviews block: the product link no longer sits under the dots on phones.
* Fix      - Customer Reviews and Post Carousel blocks: the arrows keep their own space beside the cards on desktop, whatever the theme sets.
* Fix      - Carousel arrow styles apply only to Essential's own carousels, not to other plugins' sliders.
* Dev      - New actions wbcom_essential_before_blog_layout and wbcom_essential_after_blog_layout.

= 4.7.4 - December 2026 =

Login Form, star ratings, countdown time zones and owner controls on eight blocks and widgets.

* New      - AI abilities (WordPress 6.9+): AI assistants can list Essential's blocks and widgets, read how each one is used, and build a draft landing page from them. Drafts only, for editors and above.
* New      - A catalog of every block and widget (what it is for, its settings and examples) ships with the plugin for AI tools.
* New      - Post Carousel and Product Grid blocks: pick categories in the sidebar, for any post type with categories (product, course and post categories).
* New      - Add Banner widget: button background colours and a Text order setting (subtitle or title first).
* New      - Category Grid block: optional switch to use the newest post's image when a category has no image; the name and post count sit in a small label that stays readable on any photo.
* New      - EDD Account Dashboard block: switch to show or hide the Free Plugins tab.
* Fix      - Login Form widget: label, field and button style settings apply. On sites without Paid Memberships Pro they never did, so a form you styled shows those colours and spacing after this update.
* Fix      - Login Form widget and block: two forms on one page no longer share field ids, and every label opens its own field.
* Fix      - Login Form widget: Start and End alignment follow the text direction on right-to-left sites.
* Fix      - The update checker cron left by Wbcom Essential 3.9.4 and older is removed.
* Fix      - WooCommerce Testimonial and Customer Review widgets: star ratings show filled, half and empty stars on every theme, cards in a row have the same height, and names no longer squeeze.
* Fix      - WooCommerce Testimonial, Customer Review and Add Banner widgets work on sites without WooCommerce (their entries are typed by you).
* Fix      - Product Grid block: the "No products found" box fits narrow columns and phones without a sideways scroll, and the WooCommerce Testimonial role drops below the name in narrow cards instead of running past the edge (seen on Twenty Twenty-Five).
* Fix      - Add Banner widget: the link is a real button in your theme's button colours.
* Fix      - Countdown block and widget count down to the date in your site's time zone, so every visitor sees the same end time.
* Fix      - Activity Feed block shows its first page straight away, so the page no longer jumps when activity loads, and an activity whose author is gone shows "Someone".
* Fix      - EDD Account Dashboard block: the support link is hidden until you enter your own Support URL (it pointed to the Wbcom Designs support page), and tab labels show beside the icons when there is room.
* Fix      - FAQ Accordion block: text such as code in a question or answer no longer breaks the page or the FAQ search data. Saved FAQs keep working.

= 4.7.3 - November 2026 =

Blocks and widgets keep their own spacing and colours on every theme, read clearly in dark mode, work with a keyboard, and stop leaking styles into the page.

* Improve  - On Reign 8.1.1 or later the Members Grid and Groups Grid widgets print Reign's own directory cards; older Reign keeps the bundled cards.
* Improve  - Block Padding and Margin controls have Desktop, Tablet and Mobile tabs, and unlinked sides show two by two with labels.
* Improve  - Checkout Recommendations and Checkout Social placeholders say when the block will show.
* Fix      - A duplicated, copied or imported block gets its own styles, so editing one copy no longer changes another.
* Fix      - Theme isolation reaches the dynamic blocks, so Reign and block themes no longer leak paragraph, list and link styles into them.
* Fix      - Posts Ticker keeps its styles to itself, keeps the owner's padding inside the bar, and keeps post titles on phones when a post has no featured image.
* Fix      - Shape widget draws its default arrow icon.
* Fix      - Feature Grid, Pricing Table, Stats Counter, Product Grid, Category Grid, Portfolio Grid and carousels drop columns in narrow containers instead of crushing their cards.
* Fix      - Post Carousel and Product Carousel show as many slides as fit, and carousels with too few slides stop repeating cards and hide their arrows.
* Fix      - Long words and links wrap inside Hero, CTA, Feature Grid, Promo Banner, Stats Counter, Progress Bar, Timeline, FAQ, Flip Box and Portfolio Grid.
* Fix      - Default badges, buttons, carousel arrows, sale prices and muted text reach AA contrast in light and dark mode, while colours owners picked stay as saved.
* Fix      - Flip Box, Portfolio Grid filter and the Elementor Tabs widget work with a keyboard and screen readers, and carousel arrows and join buttons show a focus ring.
* Fix      - FAQ Accordion blocks share one FAQPage schema per page.
* Fix      - Blocks with nothing to show render nothing for visitors and tell the owner why, and Countdown Timer with no date prints nothing.
* Fix      - Elementor widgets no longer publish placeholder copy or images: Add Banner, Dropdown Button, Slider, Team Carousel and Portfolio Grid show nothing to visitors until filled in, and Smart Menu with no menu prints nothing.
* Fix      - Post Carousel, Product Grid and Product Carousel image placeholders sit on the theme's surface in dark mode instead of showing white tiles.
* Fix      - WC Testimonial and Customer Review show one column on phones and two on tablets unless the owner sets a count.
* Fix      - Groups Grid and Group Carousel join buttons follow the group type: Join Group, Request Membership, or none for hidden groups.
* Fix      - Activity Feed photos and videos are capped at 360px tall, and Show Media Preview off hides them.
* Fix      - EDD Order Success shows the right message for completed, pending and failed orders, and EDD account buttons are readable in dark mode.
* Fix      - Sale, order, subscription and licence dates show in the site timezone.
* Fix      - Posts Revolution, Posts Carousel, Posts Ticker and Product Tab no longer stop the page with a fatal error on an empty or text setting.
* Fix      - The Header Bar no longer logs a BuddyPress deprecation notice on BuddyPress 12 or later.
* Fix      - Product Tab and repeater widgets no longer run a query per item.
* Fix      - Site Logo widget falls back to the Customizer logo, then the site title.
* Dev      - reign_notification_area_output receives the real tablet visibility and, as a new last argument, the mobile visibility.
* Dev      - Groups Grid widget fires reign_before_group_avatar_group_directory again.
* Dev      - The update rebuilds Elementor's generated CSS once, so the new colour defaults reach pages built before the update.
* Dev      - Admin screens print no inline styles or scripts.
* Dev      - npm run dist and npm run release build through bin/build-release.sh, so every zip passes the release gates.
* Dev      - Build tools move to @wordpress/scripts 37.

= 4.7.2 - November 2026 =

Blocks follow your theme's colours and spacing in light and dark mode, and updates move to the signed update flow.

* New      - Login Form block: a "When logged in" setting chooses what members who are already signed in see.
* New      - Product Grid and Product Carousel: Add to Cart background and text colour settings; left empty, they follow the theme.
* Improve  - Blocks and Elementor widgets take their colours from Reign, BuddyX and BuddyX Pro in light and dark mode, unless you pick a colour.
* Improve  - Post Carousel and Posts Ticker follow the theme's card, text and accent colours unless you pick a colour.
* Improve  - Blocks use the theme's spacing between blocks instead of a fixed margin of their own.
* Improve  - Phone layouts: members grid in two columns, groups as rows, countdown boxes on one row and larger carousel dots.
* Improve  - Customer Reviews: arrows sit beside the cards instead of over the text (on the correct sides in right-to-left languages), and cards in a row share one height.
* Improve  - Category Grid: a category without an image shows a faint initial behind the name, in the theme accent when theme colours are on.
* Improve  - Elementor widget styles load only on pages that use those widgets.
* Improve  - Updates come from updates.wbcomdesigns.com, with wbcomdesigns.com as a fallback.
* Fix      - Hero, CTA and Feature Grid set to Full width fill the screen edge to edge.
* Fix      - Product Grid and Product Carousel no longer list products hidden from the shop, or out-of-stock products when the store hides them.
* Fix      - Theme-specific features find the Reign theme again.
* Fix      - Feature Grid no longer leaves a single card alone on the last row at tablet width.
* Fix      - Groups Grid reads "1 Member", not "1 Members".
* Fix      - The modern single post table of contents links to the right heading when headings repeat.
* Fix      - Open in new tab and nofollow now apply in the Shape, Portfolio Grid, Team Carousel, Dropdown Button and Flip Box widgets.
* Fix      - EDD blocks show their "EDD required" notice when Easy Digital Downloads is not active.
* Fix      - BuddyPress's own activity script is no longer replaced with an older copy.
* Fix      - Easy Digital Downloads blocks: filled buttons use the theme's button colours, so their labels stay readable in dark mode; account menu labels and Free prices are easier to read.
* Fix      - Site Logo widget: a plain link no longer opens in a new tab with nofollow.
* Fix      - Forums widget: the reply icon shows again.
* Fix      - Blog layouts (Grid, List, Magazine and Newspaper) show your posts again instead of an empty page; on category, tag and author archives Magazine and Newspaper use the Grid layout.
* Fix      - The 10 Wbcom Essential block patterns appear in the pattern inserter again, under "Wbcom Essential - Magazine" and "Wbcom Essential - Single Post".
* Fix      - Classic post template shows the theme's right sidebar on Reign, BuddyX and BuddyX Pro.
* Fix      - Category Grid with images turned off shows readable text tiles instead of white text on a white card.
* Fix      - Block styles update with each release instead of staying cached from an earlier version.
* Security - The login lockout counts the visitor's own IP address unless the request comes through a trusted proxy, and the Elementor login form has a spam trap.
* Security - The AJAX login gives the same message for an unknown username and a wrong password.
* Security - Each update package is checked against its release signature before it installs; for now a failed check is logged, not blocked.
* Dev      - New filter wbcom_essential_login_security_trusted_proxies lists proxies whose forwarded IP address is trusted.
* Dev      - New helper wbcom_essential_product_visibility_tax_query() for product lists that match the shop.
* Dev      - New filter wbcom_essential_single_post_sidebars sets which sidebar the Classic post template shows.
* Dev      - Removed the Blog Timeline and Author Bio patterns, which inserted sample company and testimonial content instead of posts.
* Dev      - Removed the post view counter, which wrote to the database on every post view and was never shown.
* Dev      - The readme's External Services section lists what the update licence request sends and when.
* Dev      - Block tests now check that every block's styles and scripts resolve, that Elementor widget names are unique, and that every string uses the plugin's text domain.

= 4.7.1 - November 2026 =

* Improve  - Elementor no longer offers the Wbcom prebuilt template library, and the plugin makes no calls to the Wbcom template server.
* Improve  - Documentation rewritten to match the current 35 blocks and 43 widgets, with FAQ and Troubleshooting sections.
* Improve  - Docs links on the Plugins screen and the plugin page now open the Wbcom Essential documentation.
* Fix      - Members, groups and activity blocks show their content on BuddyBoss sites (they showed 'No members found').
* Fix      - Member and group grids and carousels fit narrow spaces such as sidebars instead of squeezing or clipping cards, and carousel arrows no longer cover the card.
* Fix      - Carousel blocks placed in widget areas or templates load their slider styles, so slides no longer stack into a tall column.
* Fix      - The Elementor editor no longer requests two stylesheets that do not exist.
* Fix      - Corrected misspelled setting labels in the Posts Carousel, Posts Revolution and Groups Lists widgets.
* Fix      - Message links in the Header Bar widget's messages menu no longer raise PHP 8.1 deprecation notices.
* Dev      - Elementor custom controls now register on the current elementor/controls/register hook instead of the deprecated one.
* Dev      - Removed the template library code, its editor button, modal and AJAX actions, and the cached template lists it stored.

= 4.7.0 - October 2026 =

Fixes the EDD checkout after Easy Digital Downloads 3.7, keeps license screens inside the account dashboard, and turns on updates for every install.

* New      - Four checkout section blocks (Progress, Trust Badges, Social Proof and Recommendations) that sit inside EDD's own Checkout block and can be edited, reordered or removed.
* New      - Product Catalog renders its first page of products in the page HTML, so search engines and visitors without JavaScript see real products.
* New      - Customers can update the payment card on a subscription from My Account, on gateways that support it.
* Improve  - Every visible string is now translatable, including Elementor widget options, block editor labels, carousel and catalog messages, block patterns and the admin dashboard.
* Improve  - Every trust badge can be switched off and reworded, and the support badge is off by default.
* Improve  - The money-back guarantee badge defaults to 30 days with generic wording you can edit to match your refund policy.
* Improve  - The trust badge no longer claims "powered by Stripe", and payment method icons start switched off until you choose the cards you accept.
* Improve  - Trustpilot reviews, rating and count start empty, and the section stays hidden until you add your own reviews.
* Improve  - Product Catalog no longer requests its first page again after loading, saving one request on every visit.
* Improve  - The account sidebar now reads "Submit Ticket" and opens the ticket form directly.
* Fix      - Checkout offers login, registration and guest checkout as separate choices instead of stacking the login prompt on the account fields, and existing checkout pages are converted automatically.
* Fix      - Personal Info fields on checkout render at one consistent width, so the Email field no longer truncates the address.
* Fix      - License Upgrade and Manage License open inside the account dashboard instead of replacing the page with an unstyled table.
* Fix      - Upgrade Plan on a subscription now opens the prorated upgrade view, keeping credit for what the customer already paid.
* Fix      - Changing a payment card keeps the customer on the Subscriptions tab and confirms the change.
* Fix      - A payment card can be changed more than once in the same browser session.
* Fix      - The checkout trust badges fill the row without a gap when a badge is switched off.
* Fix      - The checkout progress indicator no longer tells screen readers a step is upcoming while it is on screen.
* Fix      - Product Catalog reports a failed load with a Retry button instead of saying no products matched your filters.
* Fix      - Restored the payment icon checkboxes in the Trust Badges block.
* Fix      - The "Account Dashboard" option on the EDD discount screen lines up with the other settings.
* Fix      - The Forums and Forums Activity widgets no longer print a PHP warning for topics with no replies.
* Fix      - The hover Border control on the WooCommerce Product Tab and Universal Product widgets styles the hovered tab, not the active one.
* Fix      - Pagination bullet size on the Post Carousel and Team Carousel widgets now follows the size setting.
* Fix      - The avatar size control on the Forums widget sets the avatar size, not only a maximum width.
* Fix      - The Site Logo widget keeps its default link value.
* Fix      - Team Carousel animations set to "none" no longer raise a deprecation notice on PHP 8.1 and later.
* Fix      - Translations in the plugin's own languages folder now load; they were bundled but never loaded.
* Fix      - Animation options on the Posts Carousel, Posts Ticker and Posts Revolution widgets showed fade-out, bounce-out and zoom-out as "In" effects.
* Fix      - Updates now download on sites that installed Wbcom Essential from the store zip or a manual upload, with no license key to enter.
* Fix      - The license screen's script and styles load on hosts where the plugin folder is a symlink or sits outside the document root.
* Fix      - Deleting the plugin with its data also removes the stored license status, usage-tracking choice and activation state.
* Security - Password-protected downloads are no longer listed by the Product Catalog block, its public products endpoint, or the account dashboard's What's New, Free Plugins and Recommended sections.
* Security - A password-protected free download can no longer be claimed into a customer's library without its password.
* Security - The Login Form widget only redirects within your site after login, so a crafted link can no longer send members to another website.
* Security - The Product Catalog's embedded product data escapes HTML characters, so a product title cannot break the rest of the page.
* Dev      - New wbcom_essential_edd_free_plugins_top action fires above the grid on the account dashboard's Free Plugins tab.
* Dev      - New wbcom_essential_upgraded action and a version-gated upgrade runner, so migrations run on plugin update and not only on activation.
* Dev      - New wbcom_essential_wp_cron_disabled filter for sites that set DISABLE_WP_CRON but run a real system cron.
* Dev      - Updated the bundled licensing library to 1.0.3, matching BuddyNext, including a fix for a PHP 8 fatal on the plugin details screen.
* Dev      - The legacy EDD Enhanced Checkout block is hidden from the inserter and kept only so pages the migration has not reached still render.
* Dev      - Removed 17 unused Elementor files and the static analysis configuration from the package.
* Dev      - The Header Notification Area widget is documented as requiring the Reign theme.
* Dev      - The plugin passes Plugin Check with no errors, and the translation template includes the block editor and front-end script strings.
* Dev      - Coding standards and static analysis now block the build, and dependency audits run on every push.
* Compat   - Tested with Easy Digital Downloads 3.7.1.1, Recurring 2.13.13, Software Licensing 3.9.7, Stripe 3.0.2 and Elementor 4.2.3.

= 4.6.4 - July 2026 =

Correct renew and upgrade links on the EDD account dashboard, plus a reliability fix for the bundled licensing and update SDK.

* New      - Extend License button on active, non-lifetime license cards, so customers can renew early from the account dashboard.
* Improve  - Upgrade License is hidden on expired licenses, which EDD Software Licensing declines to upgrade until they are renewed.
* Fix      - Renew License now loads checkout with the renewal already in the cart, so the customer's existing key is extended at the renewal price. It previously linked to the product page and sold a second license at full price.
* Fix      - Upgrade License now opens the prorated upgrade view inside the account dashboard instead of an unrelated order history page, and no longer falls back to the site home page when the store's purchase history page setting is empty.
* Fix      - Guard the bundled EDD Software Licensing SDK so an incomplete package (missing its src classes) turns automatic updates off with an admin notice instead of fataling the whole plugin. Every other feature keeps working.

= 4.6.3 - July 2026 =

Carousel and slider reliability fixes across the Elementor widgets and blocks.

* Fix      - Elementor testimonial and slider carousels now initialize correctly, with proper slide layout, arrow positioning, and pagination dots.
* Fix      - The Team carousel no longer shows blank slides, and its pagination dots stay clickable and unclipped.
* Fix      - The WooCommerce Testimonial Slider and Universal Product Slider now work again.
* Fix      - Corrected the BuddyBuilder template hook name used by the BuddyPress grid widgets.
* Fix      - Refreshed the EDD account dashboard block styles so a stale cached stylesheet no longer affects the layout.

= 4.6.2 - June 2026 =

Find downloads and licenses fast on the account dashboard, plus expired-license and multi-order download fixes.

* New      - Search, filter, and sort toolbar on the account Downloads tab so customers with large libraries can find a product by name, narrow to available or expired items, and order by purchase date or name.
* New      - Search, filter, and sort toolbar on the account License Keys tab with name search, active or expired filtering, and sorting by date added, expiry, or status.
* New      - Result count and pagination on both tabs, with instant in-page filtering that falls back to a normal page load when JavaScript is unavailable.
* Improve  - Downloads tab resolves file links only for the items shown on the current page instead of every owned product, keeping the dashboard fast for customers who own 100 or more products.
* Fix      - Account Downloads tab served an HTML error page instead of the file when a product or bundle license was expired; expired items now show a Renew prompt with no broken link.
* Fix      - Customers who own a product through more than one order now get the download link built from an order whose license is still valid, instead of a disabled or expired order that returned "Error 102".
* Fix      - Account Downloads tab builds each file link from the order that actually delivered the product, using EDD's get_items_with_bundles() and is_deliverable() handling, so a renewal or refunded order no longer generates a dead link.
* Fix      - Bundled products are expanded through EDD's native bundle method and honor license expiration per item, matching the EDD download history.
* Dev      - Added wbcom_essential_edd_can_download() to gate download links by per-order license status, independent of subscription cancellation.
* Dev      - Hardened the Downloads tab against fatals when Easy Digital Downloads is deactivated.

= 4.6.0 - June 2026 =

* New      - Free Plugins tab on the EDD account dashboard with one-click claims for logged-in users.
* New      - Special offers banner on the account dashboard driven by flagged EDD discounts.
* New      - What's New and Recommended for You sections with pro-upgrade prioritization.
* New      - Pro Counterpart field on Download Settings powering upsell recommendations.
* Dev      - wbcom_essential_free_claim action and wbcom/v1/edd-account/claim-free REST route.

= 4.5.0 =
* Major: Gutenberg V2 rebuild: 32 production-grade blocks rebuilt from a shared infrastructure (7 shared components, 2 hooks, 3 utils, design tokens)
* Removed: 21 legacy blocks merged/replaced (heading, branding, site-logo, shape, slider, smart-menu, divider, social-icons, star-rating, icon-box, header-bar, mini-cart, dashboard-intro, forums, forums-activity, groups-lists, members-lists, dropdown-button, posts-revolution, post-slider, posts-carousel, counter, cta-box, accordion, advanced-tabs, countdown, post-timeline, testimonial, team-carousel, profile-completion)
* New: Quality standard derived from competitive audit (Kadence, Stackable, Spectra, Otter)
* New: Responsive 3-breakpoint controls on every block (Desktop/Tablet/Mobile)
* New: Per-side spacing, per-corner border-radius, box-shadow, device-visibility controls
* New: Scoped CSS isolation (`.wbe-block-{uniqueId}`), BEM naming (`.wbe-{block}__{element}`)
* New: Design tokens (`--wbe-*`), `prefers-reduced-motion` support, ARIA + keyboard navigation
* New: PHP infrastructure: `WBE_CSS` (per-instance CSS), `WBE_Schema` (JSON-LD), `WBE_Fonts` (Google Fonts)
* New: Auto block registration via `BlockRegistrar.php` scanning `build/blocks/`
* New: EDD-specific blocks (product-catalog, product-filter, edd-account-dashboard, edd-checkout-enhanced, edd-order-success)
* UX: 94-issue audit, 23 fixes shipped (XSS, flip-box touch/keyboard, focus-visible, EDD empty states, BP notices, accessibility)
* Fixed: block styles, Swiper handle, EDD profile, product filter, BoxShadowControl

= 4.3.0 =
* New: Blog Index layouts - choose from Grid, List, Magazine, or Newspaper layouts for your blog and archive pages
* New: Magazine layout with multi-section content areas, each configurable with its own category and display style
* New: Newspaper layout featuring breaking news ticker, hero slider, and dual-column article sections
* New: Category Grid block to showcase your categories in a visual grid with post counts and images
* New: Ready-to-use magazine and blog patterns including News Dashboard, Magazine Homepage, Blog Editorial, and more
* New: Single post templates (Classic, Modern, Magazine, Minimal) with matching patterns for author bios, related posts, and share sections
* New: EDD (Easy Digital Downloads) blocks with enhanced checkout, trust badges, reviews, and product recommendations
* Enhanced: Posts Revolution block now includes an easy-to-use category picker with autocomplete search
* Enhanced: Posts Revolution automatically assigns categories across sections for quick setup
* Enhanced: Smarter post excerpts with proper word-boundary truncation
* Enhanced: WordPress version support headers added for better compatibility checks
* Fixed: PHP deprecated warning for str_replace() in Elementor Forums widget
* Fixed: PHPCS coding standards and internationalization improvements across blocks

= 4.2.1 =
* Fixed: Fatal TypeError in Elementor AJAX handler when source value is non-scalar (PHP 8+)
* Fixed: Missing array validation after json_decode in register_ajax_actions
* Fixed: Missing type checks in insert_inner_template for $_REQUEST values
* Fixed: Null pointer errors in license activation, deactivation, and check APIs
* Fixed: Null pointer in EDD updater cached version info
* Fixed: Type safety in AJAX login handler for non-string POST values
* Security: Replaced esc_attr with sanitize_text_field for source/template validation

= 4.2.0 =
* Major Release: All 45 Gutenberg blocks production-ready
* Added: AJAX handler for Mark as Read notifications in header bar
* Added: Architecture documentation (docs/architecture/)
* Fixed: Header bar dark mode icon visibility
* Fixed: Header bar cart and search UI improvements
* Fixed: Header bar friend list action button UI
* Fixed: CTA box hover secondary button UI
* Fixed: Forum box border styling
* Fixed: Post carousel adaptive height for Slick carousel
* Fixed: Member carousel Slides to Scroll functionality
* Fixed: Icon display after backend settings change
* Fixed: Block build process (npm run build:blocks)
* Updated: Complete block-to-widget mapping (98% coverage)
* Updated: Documentation with manifest files

= 4.0.2 =
* Added: "Use Theme Colors" toggle to all 45 Gutenberg blocks
* Added: 7 bonus blocks (counter, cta-box, divider, icon-box, mini-cart, social-icons, star-rating)
* Added: Theme color CSS variables support
* Fixed: Swiper initialization for all carousel blocks
* Fixed: Profile completion block compatibility
* Updated: Documentation with complete block mapping

= 4.0.1 =
* Fixed: Memory optimization in carousel initialization
* Fixed: Block category registration timing
* Fixed: Console warnings for deprecated block APIs

= 4.0.0 =
* New: 45 Gutenberg blocks with Elementor widget parity
* New: Block editor integration with ServerSideRender
* New: Centralized build system for blocks
* Changed: Minimum PHP version to 8.0
* Changed: Minimum WordPress version to 6.0

= 3.9.4 =
* Added: Member and group carousel arrows in logout mode
* Updated: Login widget user experience
* Fixed: Plugin conflicts with Elementor Pro

= 3.9.3 =
* Fix: Elementor Schemes to Globals migration

= 3.9.2 =
* Fix: Fatal error with Elementor compatibility

For full changelog, see the changelog.md file in the docs folder.

== Upgrade Notice ==

= 4.7.2 =
Blocks follow your theme's colours and spacing, and updates now come from updates.wbcomdesigns.com with signature checks. Blocks you set a colour on keep it.

= 4.7.1 =
Removes the Wbcom prebuilt template library from the Elementor editor. Templates you already imported stay in your Elementor library.

= 4.7.0 =
Converts EDD checkout pages to EDD 3.7's Checkout block automatically on the first visit after updating, keeping your guarantee wording, Trustpilot details and section toggles.

= 4.5.0 =
Major V2 rebuild: 32 production-grade blocks replacing 45 legacy blocks. Clear your cache, re-save any pages using removed blocks (heading, slider, icon-box, header-bar, counter, cta-box, posts-revolution, etc.). See the changelog for the full list. PHP 8.0+ required.

= 4.0.2 =
Major update: Theme color inheritance across all blocks. Clear your cache after updating.

= 4.0.0 =
Breaking changes: PHP 8.0+ required. Full Gutenberg block parity with Elementor widgets.
