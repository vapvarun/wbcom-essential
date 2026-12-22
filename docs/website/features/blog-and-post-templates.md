# Blog page and post layouts (Blog layouts and post templates)

**Also called:** blog layout, news page, post template, single post layout, magazine layout, newspaper layout, archive layout, table of contents.

## What this does

Wbcom Essential can change how your blog page, archives and single posts look, without a page builder. You choose a layout in the plugin settings. You can also override the post layout on any one post.

## Steps

1. In the admin menu, go to **Wbcom Designs > Essential**.
2. In the menu on the left of the page, open **Single posts** for the post layout, or **Blog page** for the blog layout.
3. Choose your layouts, as described below.
4. Click **Save changes** at the top of the page.

Each choice shows a small drawing of the layout. The rest of the panel is described in [Manage blocks, widgets and settings](essential-panel.md).

![The Single posts page with the Default post template choices](../images/blog-settings-post-templates-blog-index.webp)

## Post layout for every post

On **Single posts**, **Default post template** sets the layout every blog post uses.

| Choice | What visitors see |
|--------|-------------------|
| Theme default | Your theme's own single post layout. This is the default. |
| Classic | The post with your theme's right sidebar (the sidebar that holds your widgets on Reign, BuddyX and BuddyX Pro), followed by author bio, related posts and previous/next links. With no widgets in that sidebar, the post uses the full width. |
| Magazine | A full-width hero image with the title over it, share buttons, author bio, related posts and previous/next links. |
| Minimal | A centered, clean reading layout with author bio, related posts and previous/next links. |
| Modern | A reading progress bar, a table of contents sidebar, a share bar, author bio, related posts and previous/next links. |

![A single post in the Classic template](../images/single-post-template-classic.webp)

![A single post in the Magazine template with a full-width hero image](../images/single-post-template-magazine.webp)

![A single post in the Minimal template with a centered reading layout](../images/single-post-template-minimal.webp)

![A single post in the Modern template with a table of contents sidebar](../images/single-post-template-modern.webp)

![The Modern template at phone width, with the table of contents above the text](../images/single-post-template-modern-mobile.webp)

The templates apply to the standard **Post** type only. Pages and other post types keep your theme's layout.

### Change the layout of one post

1. Edit the post.
2. Find the **Post Template** box on the post edit screen.
3. Choose one of **Global Default**, **Classic**, **Magazine**, **Minimal**, **Modern** or **None**. **Global Default** follows the site setting. **None** uses the theme default for this post, even if a site default is set.
4. Update the post.

The box shows the current site default so you can see what **Global Default** means.

![The Post Template box on the post edit screen with its six options](../images/post-template-metabox.webp)

### How does the table of contents work in the Modern layout?

The table of contents lists the post's headings. When two headings have the same text, each link goes to its own heading.

## Blog page layout

On **Blog page**, set how your posts page and archives look. The page shows only the settings for the layout you pick.

| Setting | What it does |
|---------|--------------|
| Blog layout | Theme default, Grid, List, Magazine or Newspaper. Applies to the main blog page and to category, tag, author and date archives. Magazine and Newspaper are built for the main blog page. On archives they show that archive's posts as a grid. |
| Posts per page | Grid and List only. How many posts per page, 0 to 50. 0 uses the number in **Settings > Reading**. Also applies to archives. In Magazine and Newspaper each section sets its own count, and the last section carries the page numbers. |
| Magazine page parts, Newspaper page parts | Extra parts above the sections, described below. |
| Post details on cards | Every layout except Theme default. Which details each post card shows: Category, Author, Date, Comments and Reading time. Category, Author and Date are on by default. Every layout and card size shows the same details in the same order. Comments are left out on a post with comments closed and none posted. Reading time is worked out from the post's length at 250 words a minute, the same as on single posts, in any language. |
| Sections | The sections of a Magazine or Newspaper layout, described below. |

Every layout keeps your theme's sidebar, the same as the theme's own blog page:

- **Reign** (8.1.4 and later): Reign's sidebar setting for archives decides which side it is on, or whether there is one. To give Magazine or Newspaper the full page width, set that sidebar setting to full width.
- **BuddyX and BuddyX Pro**: the theme's sidebar setting decides, and on BuddyX Pro its Blog archive sidebar setting comes first when set.
- **Other classic themes with a sidebar**: the theme's sidebar shows beside the posts, and below them on screens narrower than 1024px. The theme's own blog sidebar setting is followed: no sidebar keeps the posts full width, a left sidebar shows on the left, and GeneratePress's two-sidebar layouts show both sidebars in its order. On screens narrower than 1024px the posts come first. Themes without one, such as Twenty Twenty-One (its widgets sit in the footer), keep the posts full width.
- **Block themes** (such as Twenty Twenty-Five) have no sidebar, so the posts use the full width.

### Page parts

| Layout | Option | What it does |
|--------|--------|--------------|
| Magazine | Category bar | Shows a bar of category links above the sections. On by default. |
| Newspaper | Breaking news ticker | Shows a scrolling ticker of the latest headlines. On by default. |
| Newspaper | Hero slider | Shows a large slider of top stories. On by default. |

### What each layout looks like

![Blog page in the Grid layout: post cards in three columns with image, category, title, date and excerpt](../images/blog-layout-grid.webp)

![Blog page in the List layout: each post as an image beside its title, date, author and excerpt](../images/blog-layout-list.webp)

![Blog page in the Magazine layout: category bar, then sections such as a lead post beside headlines and a grid of cards](../images/blog-layout-magazine.webp)

![Blog page in the Newspaper layout: breaking news ticker above a hero slider, then the first two sections side by side](../images/blog-layout-newspaper.webp)

Every layout follows the theme's colours, including dark mode. On phones, every layout stacks to one column.

![The Blog page settings with Magazine picked, showing Magazine page parts and the Sections rows](../images/blog-settings-magazine-layout.webp)

![The Blog page settings with Newspaper picked, showing the ticker and hero slider switches](../images/blog-settings-newspaper-layout.webp)

### Sections (Magazine and Newspaper)

Magazine and Newspaper build the page from sections. Each section is a row with:

- **Title**: the heading above the section. Leave it empty to use the category name.
- **Category**: **Auto (random with posts)**, **All Categories (Latest)** or one of your categories.
- **Display Style**: Hero + Sidebar, Featured + List, Grid (Columns), Side by Side, Hero + Text Sidebar, Magazine (1+3+Rest) or Two Featured + List.
- **Posts**: how many posts the section shows, 1 to 20.

Click **Add Section** to add a row. Drag a row by its handle to reorder it. Use the bin icon to remove it. With **Auto**, the plugin picks categories that have posts, so the sections are never empty. Each layout starts with a ready set of sections you can edit.

## You'll know it worked when

Your blog page shows the layout you picked, and a single post shows its template. Reload the page after you save.

## Related

- [Ready-made page sections (Block patterns)](block-patterns.md) for ready-made blog and post sections
- [Blog blocks](../blocks/blog-blocks.md)
- [Theme colours](theme-colors.md)
