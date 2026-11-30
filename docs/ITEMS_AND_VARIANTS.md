# Items, aliases, and variants

## Item pages

- `/items` is the list, search, import/export, and stock-log entry point.
- **Create Item** opens `/items/create`. Saving returns to the list.
- **Edit** on the list opens the existing edit dialog. Both forms use the same
  item validation, pricing, barcode, variant, stock, and alias-saving logic.
- The desktop table no longer has an Image column. Image upload on the form and
  mobile-card thumbnails remain available.
- The catalog Owner module has been removed from forms, filters, reports, menus,
  permissions, routes, imports, demo data, and application models/components.
  Historical Owner tables/columns are retained so upgrading does not delete old
  records or cascade-delete their items. They are no longer used by the app.

## Aliases

On create or edit, type one alias and press **Add alias** or Enter. Each alias is
a separate list entry with a Remove button. Saving the item saves the list. A
pending single alias in the input is also added on Save. Commas are never parsed
into separate aliases. Up to 30 aliases of 120 characters each can be stored.

Aliases belong to an item and its tenant. Case, whitespace, and Zawgyi/Unicode
normalization are used for matching and duplicate checks. The same alias can be
used for several items; the Telegram bot then offers choices. Another shop's
aliases are never included.

Items list search includes aliases. Telegram searches names/codes and aliases
before the existing AI fallback, so an alias match uses no AI request. English
aliases are matched at word boundaries; Burmese aliases can be embedded in a
question with attached Burmese endings. Misspelling suggestions also consider
aliases. Removing an item removes its aliases.

## Existing variant behavior

A variant is one size/color combination belonging to an item, such as `M / Blue`.
The Sizes / Colours page uses the shop's enabled options; size and color are both
optional. Each combination has its own stock, optional barcode, buy price, low
stock alert, and selling prices by unit/price level.

- The parent item's `left_stock` is the sum of its variants. Items without
  variants keep stock directly on the item.
- When an existing plain item gets sizes/colors, its old stock stays on a
  default **No size (stock from before)** row. It is not copied to every size.
- Invoices select the variant and then its price level. Selling deducts that
  variant's stock; refunding adds it back to that variant. Different
  item/variant/unit combinations are separate lines.
- A missing variant buy/sell price falls back to the parent item price.
- A scan can identify a variant barcode, or the parent item barcode/code and then
  let the seller choose its size/color.
- A variant with stock cannot simply be removed. Used variants are deactivated
  to preserve invoice, purchase, and stock-log history.
- The current stock rule still deducts the entered quantity only. A unit named
  dozen does not automatically multiply the quantity by 12.

This change does not redesign variant accounting or stock conversion.

## Deployment

After the change is pushed, pull `claude/jolly-hamilton-fhcpi9`, run
`php artisan migrate --force` to create `item_aliases`, then `npm run build` and
`php artisan optimize:clear && php artisan optimize`. No new packages are needed.
Existing items start with an empty alias list; normal creation no longer requires
an Owner record.

## CartCraft design

The repository root contains the original `cartcraft-DESIGN.md`. Shared app and
authentication styles use its green primary actions, blue secondary actions,
neutral surfaces, 8px controls/cards, 12px dialogs, and subtle elevation.
Manrope headings, Inter body text, and Roboto Mono codes use the existing
Bunny Fonts service; local Myanmar font fallbacks are retained. Font loading
fails safely to the system fonts.

The navigation and header remain neutral, with the active destination
highlighted. Items has a separate primary Create action, a search/filter
toolbar, and the new alias list on both forms. Shared layouts and components
apply the style to other admin pages. Printing templates keep their own styles.
This is an admin POS application; storefront features mentioned in the design
reference (checkout, promotions, comparison) are not added.
