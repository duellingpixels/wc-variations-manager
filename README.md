# Variations Manager for WooCommerce

A WordPress plugin that lists WooCommerce product variations on one admin page, where prices, stock, SKU and status can be edited in place.

Version 1.0.0.

## What it does

The plugin adds a page called Variations Manager to the Products menu in the WordPress admin. The page lists the enabled and disabled variations of all products in one table. These are variations with the WordPress status `publish` (enabled) or `private` (disabled). Variations with any other status, for example those in the bin, are not listed.

- Shows a table with these columns: image, parent product, variation, SKU, regular price, sale price, stock, status and date.
- Click a regular price or sale price to change it in the table. Stock quantity can be changed the same way when the variation manages its own stock. The stock status badge in the row updates after a quantity change.
- Quick Edit opens a panel under a row to change regular price, sale price, stock status, stock quantity, SKU and enabled or disabled status together. Only the fields changed in the panel are saved. If nothing was changed, the panel closes without saving.
- Filter by stock status, by parent product, or by enabled or disabled.
- Search by variation title, parent product name, SKU or variation description.
- Sort by variation title, parent product, SKU, regular price, sale price, stock quantity or date.
- Links above the table show counts for All, In stock, Out of stock and On backorder.
- "Variations per page" in Screen Options sets how many rows are shown, from 1 to 200. The default is 20. The choice is saved for each user.

## How it works

- Edits are sent in the background and the table updates without reloading the page. Filtering, searching, sorting and changing pages reload the page.
- Edits are saved through WooCommerce product objects (`wc_get_product()`, the product setters and `save()`).
- The table, the counts, search and sorting read the WordPress posts and post meta tables directly with `WP_Query`. The parent product filter is filled with `wc_get_products()`.
- Each save checks a security nonce and checks that the user is allowed to edit that variation.
- Users need the `edit_products` capability to open the page.
- The plugin does not read or write orders. It declares itself compatible with WooCommerce High-Performance Order Storage (HPOS).
- The only data the plugin stores itself is each user's "Variations per page" choice. It is deleted when the plugin is deleted from the Plugins page.

## What it needs

These are the minimums stated in the plugin header:

- WordPress 6.0 or later
- PHP 7.4 or later
- WooCommerce 8.0 or later, installed and active

If WooCommerce is not active, the plugin shows a notice in the admin and does nothing else.

The header also has a `Requires Plugins: woocommerce` line. WordPress reads that line from version 6.5 on. Earlier versions ignore it.

## How to install

1. On the GitHub page of this repository, choose Code > Download ZIP.
2. In WordPress, go to Plugins > Add New Plugin > Upload Plugin, choose the zip and install it.
3. Activate the plugin.
4. Go to Products > Variations Manager.

No build step is needed. The repository contains the finished plugin files.

## Limits

- One cell can be open at a time, and one Quick Edit panel. Opening another cell closes the first cell without saving it. Opening another Quick Edit panel closes the first panel without saving it. A cell and a Quick Edit panel can be open together.
- The stock status chosen in Quick Edit is kept only when stock is not managed for the variation. When stock is managed, WooCommerce works out the stock status from the quantity each time the variation is saved, so the choice is replaced.
- There are no bulk actions. The tick boxes in the first column do nothing.
- Only prices, stock status, stock quantity, SKU and enabled or disabled status can be edited. Attributes, images, descriptions, weight, dimensions, shipping class, tax settings and sale dates cannot.
- Variations cannot be added or deleted.
- The plugin does not check that the sale price is lower than the regular price.
- Stock quantity is saved as a whole number.
- Stock quantity can be changed only for a variation that manages its own stock. When the quantity comes from the parent product it is shown but cannot be changed here, and the Quick Edit quantity field is switched off.
- In Quick Edit, emptying the quantity field means no change.
- The SKU column shows the parent product's SKU when a variation has none of its own. The Quick Edit SKU field shows only the variation's own SKU.
- Clearing a stock quantity by clicking it in the table saves 0.
- Each kind of search match (title, SKU, description) returns at most 500 variations. Search by parent product name looks at published products only, and at most 500 of them.
- Sorting by parent product sorts by the product ID, not by name.
- Sorting by the Variation column uses the title WooCommerce stores for the variation. It does not use the label shown in the column, which is the variation ID followed by its attributes.
- Sorting by SKU, price or stock relies on stored values. Variations with no stored value for that field may be left out of the list while that sort is active.
- The counts above the table always cover all variations. They do not change with the other filters or with search.
- Each page load counts variations four times and loads the full list of variable products for the filter. This may be slow on a large catalogue.
- The translation template in `languages` has no strings yet.

## Licence

Copyright (C) 2026 Duelling Pixels.

This plugin is free software. You can redistribute it and modify it under the terms of the GNU General Public License, version 2 or later. The `LICENSE` file holds a short licence notice. The full licence text is at https://www.gnu.org/licenses/gpl-2.0.html.

## Bugs

The plugin is provided as is. Report bugs as GitHub issues at https://github.com/duellingpixels/wc-variations-manager/issues
