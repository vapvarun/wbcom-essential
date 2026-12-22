# Community widgets (BuddyPress widgets)

**Also called:** member grid, member directory, group directory, members slider, community header bar, profile progress, forum list, activity widgets.

This page covers the 11 widgets that show your community: members, groups, forums and profile information. Find them in the Elementor panel under the **Wbcom Essential** category.

Every widget in this group needs BuddyPress or BuddyBoss Platform. The three group widgets (Group Carousel, Groups Grid, Groups Lists) also need the BuddyPress Groups component. The two forum widgets (Forums, Forums Activity) also need bbPress. A widget whose plugin is missing does not appear in the panel.

## Dashboard Intro

Use it for a welcome box at the top of a member's dashboard, with their photo and a short message.

### Content settings

| Setting | What it does |
|---------|--------------|
| Position | Places the avatar to the left, above or to the right of the text. |
| Alignment | Aligns the text left, centre or right. |
| Greeting & Description | Greeting text. The default is "Welcome". |
| Description | Text after the member name. The default is "to your Member Dashboard". |

### Style settings

| Setting | What it does |
|---------|--------------|
| Avatar | Size, border, padding, radius, shadow and spacing. |
| Content | Greeting and description colours, plus typography for the greeting, name and description. |

## Forums

Use it to list your forums on a page. Needs bbPress.

### Content settings

| Setting | What it does |
|---------|--------------|
| Layout | Forums Count, Row Space, Show All Forums Link, Show Avatar, Show Meta Data, Show Meta Replies and Show Last Reply. |
| Content | Heading Text and Forum Link Text. |

### Style settings

| Setting | What it does |
|---------|--------------|
| Box | Border, radius, background, and the All Forums link and its colour. |
| Avatar | Size, border, radius, opacity and spacing. |
| Content | Title typography, title and link colours in Normal and Hover states, content typography, meta data colour and last reply colour. |

## Forums Activity

Use it to show the signed-in member's recent forum discussions, with a button to see them all. Needs bbPress.

### Content settings

| Setting | What it does |
|---------|--------------|
| Layout | Show Forum Title, Show Meta Data, Show Excerpt, Show Reply Icon, Show Link with its Button Text, and the My Discussions Button with its text. |
| Content | No Forums Paragraph Text and No Forums Button Text, shown when there is nothing to list. |

### Style settings

| Setting | What it does |
|---------|--------------|
| Box | Border, radius, background and padding. |
| Content | Colour, typography and spacing for the forum title, topic title, meta data and excerpt. |
| Button, My Discussions Button | Colours, border and typography in Normal and Hover states, alignment, padding and spacing. |

## Group Carousel

Use it for a sliding row of your community groups. Needs the Groups component.

### Content settings

| Setting | What it does |
|---------|--------------|
| Settings | Sort, Total groups and the number to scroll. |
| Additional Options | Groups to Show, Groups to Scroll, Navigation, Autoplay, Pause on Hover, Pause on Interaction, Autoplay Speed, Infinite Loop, Effect, Animation Speed and Direction. |

### Style settings

This widget has no Style tab sections.

## Groups Grid

Use it for a grid of your community groups (a group directory block). Needs the Groups component.

On Reign 8.1.1 or later with BuddyPress Nouveau, the cards are Reign's own group directory cards, so the widget matches your Groups page. Older Reign versions keep the widget's previous cards.

### Content settings

| Setting | What it does |
|---------|--------------|
| Sort | Newest, Most Active, Most Popular, Random or Alphabetical. |
| Total groups | How many groups to show. The default is 12. |
| Columns | 3 or 4 columns. |
| Layout | Layout 1 to Layout 4. Only appears when the Reign theme is active. |

### Style settings

This widget has no Style tab sections.

## Groups Lists

Use it for a compact list of groups, with optional filter tabs. Needs the Groups component.

### Content settings

| Setting | What it does |
|---------|--------------|
| Layout | Default Groups Order, Group Types, Groups Count, Show All Groups Link, Show Filter Types, Show Avatar and Show Meta Data. |
| Content | Heading Text and Groups Link Text. |

### Style settings

| Setting | What it does |
|---------|--------------|
| Box | Border, radius, background, and the All Groups link and its colour. |
| Avatar | Size, shadow, border, radius, opacity and spacing. |
| Content | Title and meta data typography and colours. |
| Filter Types | Border, typography, and colours in Normal, Active and Hover states. |

## Header Bar

Use it for the bar at the top of your site with search, messages, notifications, cart and the member's profile menu. Visitors who are not signed in see sign-in and sign-up buttons.

### Content settings

| Setting | What it does |
|---------|--------------|
| Content | Show or hide Profile Dropdown, Menu, Separator, Search, Messages, Connections, Notifications and Cart. |
| Icons | Choose the icon for Search, Messages, Connections, Notifications, Cart, Dark Mode and Toggle Sidebar. |

### Style settings

| Setting | What it does |
|---------|--------------|
| Header Bar Layout | Alignment, spacing, separator width and colour, and the counter badge colour and shadow. |
| Icons | Size, shadow, and colours for all icons or for each icon. |
| Profile Dropdown | Display name typography and colours, avatar size and border, and the dropdown typography, background and menu item colours. |
| Logged Out | Typography and colours for the sign-in and sign-up buttons. |

### Tips

- Messages, Connections and Notifications show only when the matching BuddyPress component is active.
- The cart shows only when WooCommerce is active.
- On the Reign, BuddyX and BuddyX Pro themes, the logged-out buttons use the theme's own header parts. On other themes they link to the standard WordPress login and registration pages.

## Members Carousel

Use it for a sliding row of your community members.

### Content settings

| Setting | What it does |
|---------|--------------|
| Settings | Sort, Total members, Hide member last active info and the number to scroll. |
| Additional Options | Members to Show, Members to Scroll, Navigation, Autoplay, Pause on Hover, Pause on Interaction, Autoplay Speed, Infinite Loop, Effect, Animation Speed and Direction. |

### Style settings

This widget has no Style tab sections.

## Members Grid

Use it for a grid of members (a member directory block).

On Reign 8.1.1 or later with BuddyPress Nouveau, the cards are Reign's own member directory cards, so the widget matches your Members page. Older Reign versions keep the widget's previous cards.

### Content settings

| Setting | What it does |
|---------|--------------|
| Sort | How members are ordered. |
| Total members | How many members to show. The default is 12. |
| Columns | 3 or 4 columns. |
| Layout | Layout 1 to Layout 4. Only appears when the Reign theme is active. |

### Style settings

This widget has no Style tab sections.

## Members Lists

Use it for a compact list of members, with optional filter tabs.

### Content settings

| Setting | What it does |
|---------|--------------|
| Layout | Default Members Order, Profile Types, Members Count, Row Space, Alignment, Show All Members Link, Show Filter Types, Show Avatar, Show Name and Show Online Status. |
| Content | Heading Text and Member Link Text. |

### Style settings

| Setting | What it does |
|---------|--------------|
| Box | Border, radius, background, the All Members link and its colour, and filter type border and colours. |
| Avatar | Size, border, radius, opacity and spacing. |
| Online Status | Colour, size, border and radius of the online indicator. |
| Name | Colour and typography. |

## Profile Completion

Use it to show a member how much of their profile is filled in, with a button to finish it.

The list under the progress shows one row for each profile field group, plus the profile photo and cover photo when uploads for them are on. Each row links to that part of the profile. With **Show Completion Status** on, it also shows how many of its fields are filled in. The same count is used by the Profile Completion block. See [BuddyPress Blocks](../blocks/buddypress-blocks.md#profile-completion).

### Content settings

| Setting | What it does |
|---------|--------------|
| Layout | Skin (Circle or Linear), Alignment and Hide Widget. |
| Profile Complete Button | Heading Text, Completion Text, Complete Profile Button Text and Edit Profile Button Text. |

### Style settings

| Setting | What it does |
|---------|--------------|
| Box | Width, background, border and radius. |
| Progress Graph | Spacing, border width and typography for the heading, value, info and data. |
| Colors | Heading, completion, incomplete, border, number and text colours. |
| Details Dropdown | Show Header, Show Completion Icon, Show Completion Status, shadow and typography. |
| Button | Colours, border and typography in Normal and Hover states, padding, border and spacing. |

## Related

- [Widgets Overview](widgets-overview.md)
- [General Widgets](general-widgets.md)
- [BuddyPress Blocks](../blocks/buddypress-blocks.md)
