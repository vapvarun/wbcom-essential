# BuddyPress Blocks (Activity feed, member grid, forums, header bar)

**Also called:** activity feed, community stream, member grid, member directory, members slider, group list, group slider, groups directory, forum list, recent topics, profile progress, community header, notification bell.

This page covers eight blocks that show your community. Seven are in the block inserter under **Essential - BuddyPress**: **Activity Feed**, **Community Header Bar**, **Group Carousel** (a group slider), **Groups Grid**, **Members Carousel** (a member slider), **Members Grid** and **Profile Completion**. They need BuddyPress or BuddyBoss Platform. The eighth, **Forums**, is under **Essential - Forums** and needs bbPress.

If BuddyPress is not active, these blocks show a notice that says "BuddyPress is required for this block". Only administrators see the notice. The Community Header Bar is the exception: it still shows search and Sign in without BuddyPress.

Every block here also has the Spacing and Visibility settings described in [Blocks Overview](blocks-overview.md).

## Activity Feed

A BuddyPress activity stream with cards, type icons, relative timestamps and interaction counts.

**What it is for:** Use it to show what members are doing in your community.

### Add it

1. Open the block inserter.
2. Search for **Activity Feed**.
3. Select it to insert it into the page.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Content | Number of Activities | How many items to load at first. | 10 |
| Content | Activity Type | All Activity, Status Updates, New Members, Friendships, Joined Group, Created Group or New Blog Post. | All Activity |
| Layout | Layout Style | Cards, Timeline or Compact. | Cards |
| Display | Show Avatar | Shows the member avatar. | On |
| Display | Avatar Size | Size of the avatar. Shown when Show Avatar is on. | 44 |
| Display | Show Type Icon | Shows an icon for the activity type. | On |
| Display | Show Action Text | Shows the action line, such as who did what. | On |
| Display | Show Content | Shows the activity text. | On |
| Display | Show Media Preview | Shows attached photos and videos, up to 360px tall. Turn it off to hide them. | On |
| Display | Show Timestamp | Shows how long ago it happened. | On |
| Display | Show Favorite Button | Shows the favorite button to logged-in members. | On |
| Display | Show Comment Count | Shows the number of comments. | On |
| Colors | Accent Color | Accent for icons and links. | Theme accent |
| Colors | Card Background | Card background. | Theme surface |
| Colors | Name Color | Color of member names. | Theme text |
| Colors | Content Color | Color of the activity text. | Theme text |
| Colors | Timestamp Color | Color of the timestamp. | Theme muted text |
| Colors | Border Color | Color of the card border. | Theme border |
| Colors | Icon Background | Background of the type icon. | Theme accent, tinted |

### Tips

- The block says "No activity to show yet" if there is no activity to show.
- The feed includes a Load More button for older items.
- The first page of activity is printed with the page itself, so nothing jumps when the page loads. Load More fetches the next page.
- Activity follows BuddyPress privacy: each visitor sees only what BuddyPress lets them see.
- Post images without a set size sit in a 3:2 frame, so photos do not push the text down as they load.
- An activity whose member account has been deleted shows "Someone" as the author.

## Group Carousel

BuddyPress groups in a Swiper carousel with autoplay, arrows, dots and a join button.

**What it is for:** Use it to show your groups in a slider, with a button to join.

### Add it

1. Open the block inserter.
2. Search for **Group Carousel**.
3. Select it to insert it into the page.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Content | Total Groups | How many groups to load. | 12 |
| Content | Sort By | Most Active, Newest, Most Members, Alphabetical or Random. | Most Active |
| Content | Show Member Count | Shows the member count. | On |
| Content | Show Description | Shows the group description. | Off |
| Content | Show Join Button | Shows a join button to logged-in members: Join Group for public groups, Request Membership for private groups, and none for hidden groups. | On |
| Carousel | Slides Per View (Desktop) | Cards visible on desktop. | 3 |
| Carousel | Slides Per View (Tablet) | Cards visible on tablets. | 2 |
| Carousel | Slides Per View (Mobile) | Cards visible on phones. | 1 |
| Carousel | Space Between (px) | Space between cards. | 24 |
| Carousel | Autoplay | Moves slides automatically. | On |
| Carousel | Autoplay Delay (ms) | Time between slides. | 3000 |
| Carousel | Loop | Returns to the first slide after the last. | On |
| Carousel | Show Navigation Arrows | Shows the arrows. | On |
| Carousel | Show Pagination Dots | Shows the dots. | On |
| Style | Avatar Size (px) | Size of the group avatar. | 80 |
| Style | Card Background | Card background. | Theme surface |
| Style | Group Name Color | Color of the group name. | Theme text |
| Style | Border Radius, Box Shadow | Rounds the corners and adds a shadow. | Shadow off |

### Tips

- The block says "No groups found" if no group is found.
- The join button needs the Groups component to be active.

## Groups Grid

BuddyPress groups in a responsive grid.

**What it is for:** Use it to list your groups in a grid on any page.

### Add it

1. Open the block inserter.
2. Search for **Groups Grid**.
3. Select it to insert it into the page.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Content | Total Groups | How many groups to load. | 12 |
| Content | Sort By | Most Active, Newest, Most Popular or Alphabetical. | Most Active |
| Content | Show Description | Shows the group description. | On |
| Content | Show Member Count | Shows the member count. | On |
| Content | Show Last Active | Shows when the group was last active. | On |
| Content | Show Join Button | Shows a join button to logged-in members: Join Group for public groups, Request Membership for private groups, and none for hidden groups. | On |
| Layout | Layout | Grid shows cards in columns. List shows one group per row. | Grid |
| Layout | Columns (Desktop) | Columns on desktop. Hidden when Layout is List. | 3 |
| Layout | Columns (Tablet) | Columns on tablets. Hidden when Layout is List. | 2 |
| Layout | Columns (Mobile) | Columns on phones. Hidden when Layout is List. | 1 |
| Layout | Gap (px) | Space between cards. | 24 |
| Layout | Avatar Size (px) | Size of the group avatar. | 80 |
| Style | Card Border Radius (px) | Roundness of each card. | 12 |
| Style | Card Background | Card background. | Theme surface |
| Style | Name Color | Color of the group name. | Theme text |
| Style | Description / Meta Color | Color of the description and details. | Theme muted text |

## Members Carousel

BuddyPress members in a Swiper carousel.

**What it is for:** Use it to show your members in a slider.

### Add it

1. Open the block inserter.
2. Search for **Members Carousel**.
3. Select it to insert it into the page.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Content | Total Members | How many members to load. | 12 |
| Content | Sort By | Newest, Most Active, Most Popular or Alphabetical. | Newest |
| Content | Show Last Active | Shows when the member was last active. | On |
| Content | Show Friend Button | Shows a friend button to logged-in members. | On |
| Carousel | Slides Per View (Desktop) | Cards visible on desktop. | 4 |
| Carousel | Slides Per View (Tablet) | Cards visible on tablets. | 2 |
| Carousel | Slides Per View (Mobile) | Cards visible on phones. | 1 |
| Carousel | Space Between (px) | Space between cards. | 24 |
| Carousel | Autoplay | Moves slides automatically. | On |
| Carousel | Autoplay Delay (ms) | Time between slides. | 3000 |
| Carousel | Loop | Returns to the first slide after the last. | On |
| Carousel | Show Navigation Arrows | Shows the arrows. | On |
| Carousel | Show Pagination Dots | Shows the dots. | On |
| Style | Avatar Size (px) | Size of the member avatar. | 80 |
| Style | Card Border Radius (px) | Roundness of each card. | 12 |
| Style | Card Background | Card background. | Theme surface |
| Style | Name Color | Color of the member name. | Theme text |
| Style | Meta Color | Color of the details. | Theme muted text |

### Tips

- The friend button needs the Friends component to be active.
- The block says "No members found" if no member is found.
## Members Grid

BuddyPress members in a responsive grid.

**What it is for:** Use it to list your members in a grid on any page, such as a directory.

### Add it

1. Open the block inserter.
2. Search for **Members Grid**.
3. Select it to insert it into the page.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Content | Total Members | How many members to load. | 12 |
| Content | Sort By | Newest, Most Active, Most Popular or Alphabetical. | Newest |
| Content | Show Last Active | Shows when the member was last active. | On |
| Content | Show Friend Button | Shows a friend button to logged-in members. | On |
| Layout | Layout | Grid shows cards in columns. List shows one member per row. | Grid |
| Layout | Columns (Desktop) | Columns on desktop. Hidden when Layout is List. | 4 |
| Layout | Columns (Tablet) | Columns on tablets. Hidden when Layout is List. | 2 |
| Layout | Columns (Mobile) | Columns on phones. Hidden when Layout is List. | 2 |
| Layout | Gap (px) | Space between cards. | 24 |
| Layout | Avatar Size (px) | Size of the member avatar. | 80 |
| Style | Card Border Radius (px) | Roundness of each card. | 12 |
| Style | Card Background | Card background. | Theme surface |
| Style | Name Color | Color of the member name. | Theme text |
| Style | Meta Color | Color of the details. | Theme muted text |

### Tips

- The friend button needs the Friends component to be active.
- The block says "No members found" if no member is found.

## Profile Completion

Shows a signed-in member how much of their profile is filled in, as a bar or a ring, with a link to each missing part.

**What it is for:** Use it on a dashboard or sidebar to nudge new members to add a photo and fill in their profile.

### Add it

1. Open the block inserter.
2. Search for **Profile Completion**.
3. Select it to insert it into the page.

The block is hidden from the inserter when BuddyNext is active, because BuddyNext has its own profile completion block. A copy already on a page keeps working.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Content | Style | Bar shows a progress bar and the percentage. Ring shows a circle, the steps left and a button. | Bar |
| Content | Heading | The title above the progress. | Complete your profile |
| Content | Button text | Label of the button. Shown when Style is Ring. | Finish profile |
| Content | Show the step list | Lists each step with an Add or Edit link until it is done. | On |
| Content | Hide when the profile is complete | Hides the block once the member reaches 100%. The editor keeps showing it so you can style it. | On |
| Steps counted | Profile photo | Counts the profile photo. Shown only when BuddyPress allows profile photo uploads. | On |
| Steps counted | Cover photo | Counts the cover photo. Shown only when BuddyPress allows cover photo uploads. | On |
| Steps counted | One box per profile field group | Counts the fields of that group. Untick a group to leave it out. | All groups on |
| Style | Progress colour | Colour of the filled part. | Theme accent |
| Style | Track colour | Colour of the unfilled part. | Theme border |
| Style | Card background | Background of the block. | Theme surface |

The Styles tab also has panels for the heading, percentage, step names, step links and button. See [Style each part of a block](blocks-overview.md#style-each-part-of-a-block).

### Tips

- Visitors who are not signed in see nothing.
- The percentage is the number of filled fields divided by all counted fields. Each photo counts as one. A repeating field group counts its first set only.
- If every step is turned off, or there are no profile fields, administrators see a note and members see nothing.
- The Ring button opens the first step that is not done. When all steps are done it opens the profile edit page.

## Community Header Bar

A row of account items for your site header: search, messages, friend requests, notifications, cart and the member menu. Visitors get Sign in and Register.

**What it is for:** Use it in a header template or a header pattern when your theme has no community header of its own.

### Add it

1. Open the Site Editor, or any page where you want the bar.
2. Open the block inserter.
3. Search for **Community Header Bar**.
4. Select it to insert it.

The block is hidden from the inserter on Reign, BuddyX and BuddyX Pro, because those themes print their own header bar. A copy already on a page keeps working.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Items | Search | Shows a search button that opens a search box. | On |
| Items | Messages | Shows the five latest conversations and an unread count. Needs the BuddyPress Private Messaging component. | On |
| Items | Friend requests | Shows pending requests with Accept and Decline links. Needs the BuddyPress Friend Connections component. | On |
| Items | Notifications | Shows the latest unread notifications. Needs the BuddyPress Notifications component. | On |
| Items | Cart | Shows the WooCommerce mini cart. Needs WooCommerce. | On |
| Items | Member menu | Shows the member's avatar and a menu with their BuddyPress profile pages and Log out. | On |
| Items | Show the member name | Shows the name next to the avatar. Shown when Member menu is on. | Off |
| Items | Register button for visitors | Shows Register next to Sign in. Shown only while sign-up is open. | On |
| Layout and colours | Alignment | Start, Center or End of the row. | End |
| Layout and colours | Icon colour | Colour of the icons. | Theme text |
| Layout and colours | Count badge colour | Colour of the unread count badge. | Red |

The Styles tab also has panels for the icons, the member name, the panel titles and the Register button.

### Tips

- Each item opens a panel. Opening one closes the others.
- On a phone (640px wide or less) a panel opens as a full-width sheet under the bar.
- Items whose plugin or BuddyPress component is off are left out.
- Without BuddyPress, the member menu shows Edit profile and Log out.
- On a site with BuddyNext, the member menu is BuddyNext's own. The notification bell is BuddyNext's own when BuddyPress is not active.
- Signed-in members never see Sign in or Register.

## Forums

Lists your bbPress forums, the latest topics or the latest replies, with page numbers.

**What it is for:** Use it to show recent discussions on a home page or a community landing page.

> **Needs bbPress.** The block is in the **Essential - Forums** category. Without bbPress it shows a notice to administrators and nothing to visitors.

### Add it

1. Open the block inserter.
2. Search for **Forums**.
3. Select it to insert it into the page.

### Settings

| Panel | Setting | What it does | Default |
|-------|---------|--------------|---------|
| Content | Show | Forums, Recent topics or Recent replies. | Recent topics |
| Content | Forum | Limits topics or replies to one forum. When Show is Forums, this setting is called Sub-forums of and lists the child forums of the forum you pick. | All forums (Top level) |
| Content | Items per page | How many rows to show, 1 to 50. | 10 |
| Content | Paging | Shows page numbers below the list. | On |
| Content | Show avatar | Shows the author's avatar. Not shown when Show is Forums. | On |
| Content | Show excerpt | Shows a short text under the title. | Off |
| Content | Show forum name | Shows which forum a topic or reply belongs to. Not shown when Show is Forums, and left out when you pick one forum. | On |
| Content | Show counts | Shows topic and reply counts. Not shown when Show is Recent replies. | On |
| Style | Row background | Background of each row. | None |
| Style | Divider colour | Colour of the line between rows. | Theme border |

The Styles tab also has panels for the title, excerpt, details and page numbers.

### Tips

- Visitors see only the forums, topics and replies bbPress lets them see. Private and hidden forums stay out.
- Two Forums blocks on one page page separately.
- If the forum you picked is deleted, the block shows all forums and tells administrators.
- The block says "No topics yet." (or forums, or replies) when there is nothing to show. Members who can post see a Start a discussion link.
- The forum picker in the editor lists up to 200 forums.

## You'll know it worked when

View the page while BuddyPress is active. You see real members, groups or activity from your site. The Forums block shows your bbPress topics while bbPress is active.

## Good to know

### Why does the block show a notice instead of members?

BuddyPress or BuddyBoss Platform is not active. Turn it on and reload.

### Why is there no friend or join button?

The Friends or Groups component must be active in BuddyPress, and the visitor must be logged in.

## For developers

Each block has an internal name, used in block markup and code.

| Block | Internal name |
|-------|---------------|
| Activity Feed | `wbcom-essential/activity-feed` |
| Community Header Bar | `wbcom-essential/community-bar` |
| Forums | `wbcom-essential/forums` |
| Group Carousel | `wbcom-essential/group-carousel` |
| Groups Grid | `wbcom-essential/groups-grid` |
| Members Carousel | `wbcom-essential/members-carousel` |
| Members Grid | `wbcom-essential/members-grid` |
| Profile Completion | `wbcom-essential/profile-completion` |

The Forums block loads its forum list from the REST route `/wbcom-essential/v1/forums`, and Profile Completion loads its field groups from `/wbcom-essential/v1/xprofile-groups`. See [REST API, AJAX and Shortcode](../developer-guide/rest-api-and-ajax.md). To change the numbers Profile Completion shows, use the `wbcom_essential_profile_progress` filter in [Hooks and Filters](../developer-guide/hooks-and-filters.md).
