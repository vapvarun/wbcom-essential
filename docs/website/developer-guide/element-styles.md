# Per-part Block Styles (wbeElements)

Each Essential block lists the parts of its markup that site owners can style, such as a title or a button. You list them once in `block.json` under `wbeElements`. The plugin then adds the attributes, the editor panels and the front-end CSS. For the owner's view, see [Style each part of a block](../blocks/blocks-overview.md#style-each-part-of-a-block).

## Declare the parts

Add a `wbeElements` object to the block's `block.json`. Each key is a part id. Each value says which element it styles.

```json
"wbeElements": {
	"title": { "selector": ".wbe-forums__title", "hover": true, "color": true },
	"meta": { "selector": ".wbe-forums__meta", "color": true }
}
```

| Key | Type | What it does |
|-----|------|--------------|
| `selector` | string | CSS selector for the part, inside the block. Separate several selectors with a comma. Use `&` for the block's own wrapper. |
| `color` | bool | Adds a text colour setting. |
| `hover` | bool | Adds hover colours for text and background. Use it for links and buttons. |

Every part gets text settings. Wbcom Essential registers the attributes for you when the block loads, so do not add them to `attributes`. If the block already has an attribute with the same name, yours wins.

| Attribute | Type | Set by |
|-----------|------|--------|
| `{part}FontFamily` | string | Always |
| `{part}FontSize`, `{part}FontSizeTablet`, `{part}FontSizeMobile` | number | Always |
| `{part}FontSizeUnit` | string | Always |
| `{part}FontWeight` | string | Always |
| `{part}LineHeight` | number | Always |
| `{part}LetterSpacing` | number | Always |
| `{part}TextTransform` | string | Always |
| `{part}Color` | string | `"color": true` |
| `{part}HoverColor`, `{part}HoverBg` | string | `"hover": true` |

## Show the panels in the editor

In the block's `edit.js`, import the shared component and render it next to the other controls.

```js
import ElementStyles from '../../shared/components/ElementStyles';
import metadata from './block.json';

<ElementStyles elements={ metadata.wbeElements } attributes={ attributes } setAttributes={ setAttributes } />
```

It adds one panel per part to the **Styles** tab of the block sidebar and a `<style>` tag with the same CSS for the editor preview. The panel title comes from a fixed list of part ids in `ElementStyles.js` (`title`, `heading`, `text`, `meta`, `button`, `link` and others). A part id that is not in the list shows its id as the panel title. Pick an id from the list where you can.

## What the server prints

`includes/class-wbe-elements.php` (`WBCOM_ESSENTIAL\Gutenberg\WBE_Elements`) hooks two filters.

| Hook | Priority | What it does |
|------|----------|--------------|
| `block_type_metadata` | 10 | Reads `wbeElements` from blocks named `wbcom-essential/*` and adds the attributes above. |
| `render_block` | 11 | Prints a `<style>` tag before the block when any part has a value. It runs after the filter that gives an old block with no `uniqueId` its own scope. |

The CSS is scoped to `.wbe-block-{uniqueId}`, so two blocks on a page never affect each other. Example output for a title set to 20px, bold, with a hover colour:

```css
.wbe-block-a1b2c3 .wbe-forums__title{font-size:20px;font-weight:700;}
.wbe-block-a1b2c3 .wbe-forums__title:hover,.wbe-block-a1b2c3 .wbe-forums__title:focus-visible{color:#cc0000!important;}
```

- Tablet sizes go in `@media (max-width:1024px)` and mobile sizes in `@media (max-width:767px)`.
- Hover colours use `!important`, because blocks set their normal colours inline.
- Static blocks keep their saved markup unchanged, so existing pages stay valid. The CSS lives outside the saved HTML.
- Block attributes can be written by any author, so every value is checked before it is printed.

| Value | Accepted |
|-------|----------|
| Colour | Hex, `rgb()`, `rgba()`, `hsl()`, `hsla()` or a theme preset variable such as `var(--wp--preset--color--primary)`. |
| Font family | A theme font preset variable such as `var(--wp--preset--font-family--serif)`. |
| Font weight | `100` to `900` in steps of 100. |
| Size unit | `px`, `em`, `rem` or `vw`. |
| Letter case | `none`, `uppercase`, `lowercase` or `capitalize`. |
| Size, line height, letter spacing | Numbers. |

Anything else is dropped. The static helper `WBE_Elements::is_color( $value )` runs the colour check. Use it when your block's `render.php` prints a colour setting of its own.

## Related

- [Blocks Overview](../blocks/blocks-overview.md)
- [Hooks and Filters](hooks-and-filters.md)
