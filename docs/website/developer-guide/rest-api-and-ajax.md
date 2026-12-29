# REST API, AJAX and Shortcode

The plugin registers a few REST routes, one AJAX action and one shortcode. There are no WP-CLI commands.

## REST routes

| Route | Method | Who can call it | What it does |
|-------|--------|-----------------|--------------|
| `/wbcom-essential/v1/xprofile-groups` | GET | Users who can edit posts | Lists BuddyPress profile field groups and photo choices for the block editor, as `fieldGroups` (`id`, `name`) and `photoOptions` (`id`, `name`). The lists are empty when BuddyPress is not active. |
| `/wbcom-essential/v1/forums` | GET | Users who can edit posts | Lists bbPress forums for the Forums block's forum picker, as `id` and `title`, by title, up to 200. Public, private and hidden forums are included. Returns an empty list when bbPress is not active. |
| `/wbcom-essential/v1/ai-draft` | POST | Users who can edit pages | Writes the text of a Hero, Call to action, FAQ accordion or Pricing table block from a brief. See [Write with AI](#write-with-ai). |
| `/wbcom-essential/v1/activity-feed` | GET | Public. BuddyPress checks what each visitor may see | Returns the next page of Activity Feed cards as `html` and `totalPages`. Parameters: `page`, `per_page` (1 to 100, default 10), `type`, `avatarSize` (0 to 512, default 44) and the switches `showAvatar`, `showTime`, `showAction`, `showContent`, `showTypeIcon`, `showFavoriteBtn`, `showCommentCount`. Exists only when BuddyPress Activity is active. |
| `/wbcom/v1/products` | GET | Public by default | Returns EDD products for the Product Catalog block. Parameters: `category`, `search`, `orderby` (`title`, `date`, `price`, `popular`), `order` (`ASC`, `DESC`), `per_page` (default 12), `page` and `price_range` (`all`, `free`, `under25`, `25to99`, `100plus`). |
| `/wbcom/v1/product-categories` | GET | Public by default | Lists EDD download categories for the catalog filter. |
| `/wbcom/v1/edd-account/{tab}` | GET | Logged-in users | Returns the HTML of one Account Dashboard tab. `tab` is one of `dashboard`, `subscriptions`, `downloads`, `free-plugins`, `licenses`, `purchases`, `profile`. |
| `/wbcom/v1/edd-account/states/{country}` | GET | Logged-in users | Lists the states for a two-letter country code, for the profile form. |
| `/wbcom/v1/edd-account/claim-free` | POST | Logged-in users | Claims a free download for the current user. Takes `download_id`. |

The two `/wbcom/v1/edd-account` routes and the catalog routes exist only when Easy Digital Downloads is active.

To restrict the catalog routes, filter `wbcom_essential_product_catalog_public_permission`. See [Hooks and Filters](hooks-and-filters.md).

### Examples

List free products, five per page.

```bash
curl 'https://example.com/wp-json/wbcom/v1/products?price_range=free&per_page=5'
```

```json
{
  "products": [
    {
      "id": 128,
      "title": "Starter guide",
      "excerpt": "",
      "url": "https://example.com/downloads/starter-guide/",
      "image": "",
      "price": "Free",
      "is_free": true
    }
  ],
  "total": 1,
  "total_pages": 1,
  "page": 1
}
```

Read the profile field groups from block editor code. `wp.apiFetch` sends the REST nonce for you.

```js
wp.apiFetch( { path: '/wbcom-essential/v1/xprofile-groups' } ).then( ( data ) => {
	console.log( data.fieldGroups ); // [ { id: 1, name: 'Base' } ]
} );
```

### Claiming a free download

`POST /wp-json/wbcom/v1/edd-account/claim-free` with `download_id`. It succeeds only for a published, flat-price, free download that is not password-protected. If the user already owns it, no new order is made. A user can make 10 new claims per hour (filterable). It returns:

| Status | Code | Message |
|--------|------|---------|
| 400 | `wbcom_invalid_download` | This product cannot be claimed. |
| 429 | `wbcom_claim_limit` | Claim limit reached. Please try again later. |
| 500 | `wbcom_claim_failed` | Could not record your claim. Please try again. |

From a logged-in page that loads `wp-api-fetch`.

```js
wp.apiFetch( {
	path: '/wbcom/v1/edd-account/claim-free',
	method: 'POST',
	data: { download_id: 128 },
} ).then( ( result ) => console.log( result.message ) );
```

A successful claim returns `{ "claimed": true, "download_url": "...", "message": "Added to your library!" }`. `download_url` is empty when the download has no file.

### Write with AI

`POST /wp-json/wbcom-essential/v1/ai-draft` asks the WordPress AI client (WordPress 7.0) for new block text, through the provider connected in **Settings > Connectors**. The plugin has no keys of its own. It is the only route that calls an AI model.

| Parameter | Type | Description |
|-----------|------|-------------|
| `block` | string, required | `hero`, `cta`, `faq` or `pricing`. |
| `brief` | string, required | What the section is about, 3 to 1000 characters. |
| `current` | object | The block's current text, for tone. Hero: `heading`, `subheading`, `buttonOneText`, `buttonTwoText`. CTA: `heading`, `description`, `buttonText`. FAQ: `faqs` (`question`, `answer`). Pricing: `plans`. |

It returns `{ "attributes": { ... } }`: block attributes you can pass to `setAttributes`. Only the text fields listed above come back, as plain text. For `pricing` the plans you sent come back with new `name`, `features` and `buttonText`, and every other plan key, such as price, period, link and featured, unchanged. Extra keys in the model's answer are dropped. The route changes no post: the editor applies the result. The needed capability and the hourly limit have [filters](hooks-and-filters.md#write-with-ai).

| Status | Code | Meaning |
|--------|------|---------|
| 503 | `ai_unavailable` | WordPress is older than 7.0, or no AI provider that can write text is connected. |
| 429 | `ai_limit` | This person used it 20 times in this clock hour. |
| 502 | `ai_failed` | The provider did not answer. |
| 502 | `ai_bad_answer` | The answer did not match the block's text fields. |

```js
wp.apiFetch( {
	path: '/wbcom-essential/v1/ai-draft',
	method: 'POST',
	data: {
		block: 'cta',
		brief: 'Weekend woodworking classes for beginners',
		current: { heading: 'Join us', description: '', buttonText: 'Book' },
	},
} ).then( ( result ) => console.log( result.attributes ) );
```

## AJAX

| Action | Who | What it does |
|--------|-----|--------------|
| `wbcom_ajax_login` | Logged-out visitors | Signs a visitor in from the Elementor Login Form widget. It needs the widget's nonce and answers with a success or error message. It applies the [login lockout](../features/login-security.md). The action is not registered when Paid Memberships Pro is active. |
| `wbcom_essential_dismiss_elementor_notice` | Admins | Dismisses the notice that Elementor is not installed. The dismissal is stored for the whole site. |

`wbcom_ajax_login` expects `log`, `pwd`, optional `rememberme` and `redirect_to`, and the nonce in `security`. The widget prints that nonce in `wbcom_ajax_login_params.security`. The reply is plain JSON, not the `success` and `data` shape:

```bash
curl -X POST https://example.com/wp-admin/admin-ajax.php \
  -d 'action=wbcom_ajax_login&security=NONCE&log=admin&pwd=wrong'
```

```json
{"loggedin":false,"message":"The username or password is incorrect. Please try again."}
```

On success it returns `"loggedin": true` and a `redirect` URL on your own site. A missing or old nonce gets `-1` with status `403`.

## Shortcode

`[wbcombtn url="https://example.com" target="_blank"]Button text[/wbcombtn]` prints a styled link button. `url` is the link, `target` is `_self` by default, and `style` adds a style class. Wbcom Essential also stops WordPress from wrapping this shortcode in stray paragraph tags.

## Related

- [Hooks and Filters](hooks-and-filters.md)
- [Login Security](../features/login-security.md)
