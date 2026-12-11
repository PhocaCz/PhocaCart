# Phoca Cart administration preset guide

## Customize a preset with `user.css`

Add custom rules to the administrator template's `user.css`. For Joomla's default Atum template, use:

~~~text
media/templates/administrator/atum/css/user.css
~~~

For a custom administrator template, use that template's own `user.css`. Do not edit the preset CSS files; component updates can replace them.

Use the global `<body>` classes as the stable extension hook everywhere in the administrator: menu, list views, item edit, order edit, and future views. The body gets one effective preset class:

~~~text
ph-preset-complete
ph-preset-extended
ph-preset-standard
ph-preset-minimal
~~~

The body also gets `ph-group-8`, `ph-group-7`, and/or `ph-group-6` for the user's membership in Super User, Administrator, and Manager. These classes are applied by the preset script on every administrator page. They are the recommended hooks; avoid depending on a view-specific wrapper such as `#item`.

For example, hide the price field on product edit, order edit, or any future view where that field exists, for everyone with the `standard` preset:

~~~css
body.ph-preset-standard .ph-par-price {
    display: none;
}
~~~

Restore the SKU field for Joomla group 6, including when its preset hides it:

~~~css
body.ph-group-6 #item .ph-par-sku {
    display: revert;
}
~~~

Views may also have local CSS classes, but customization using the body hooks works across views. Your selector must have equal or higher specificity than the preset rule. `user.css` is loaded after Phoca Cart CSS. These rules only change visibility; Joomla permissions and direct URL access are unchanged.

## Administration menu links

Menu selectors match links by URL, so reordering menu entries does not affect them. Use this pattern for a Phoca Cart view:

~~~css
body.ph-preset-minimal li:has(> a[href*="option=com_phocacart"][href*="view=items"]) {
    display: none;
}
~~~

For the Phoca Top Menu, add `#phtopmenu` before `li`. These are all four Phoca Cart destinations kept visible by the current `minimal` preset; use `display: flex` for them:

~~~css
body.ph-group-6 #phtopmenu li:has(> a[href*="option=com_phocacart"][href*="view=cp"]),
body.ph-group-6 #phtopmenu li:has(> a[href*="option=com_phocacart"][href*="view=items"]),
body.ph-group-6 #phtopmenu li:has(> a[href*="option=com_phocacart"][href*="view=categories"]),
body.ph-group-6 #phtopmenu li:has(> a[href*="option=com_phocacart"][href*="view=orders"]) {
    display: flex;
}
~~~

The sidebar uses the same selector without `#phtopmenu`. `li:has()` requires a current browser.

Current Phoca Cart menu views (`option=com_phocacart&view=...`):

~~~text
cp
items
categories
specifications
manufacturers
orders
statuses
stockstatuses
shippings
countries
regions
zones
payments
currencies
taxes
users
groups
rewards
formfields
reviews
coupons
discounts
downloads
tags
parameters
parametervalues
feeds
wishlists
contenttypes
questions
times
submititems
statistics
reports
hits
imports
exports
logs
extensions
vendors
sections
units
bulkprices
subscriptions
bookings
bookingslots
info
~~~

Phoca Cart custom Fields use `com_fields`. Include the context so Joomla fields for other components stay unaffected:

~~~css
body.ph-preset-minimal li:has(> a[href*="option=com_fields"][href*="context=com_phocacart.item"]) {
    display: none;
}
~~~

The component configuration link is `option=com_config&view=component&component=com_phocacart`. Keep it visible. Preset rules do not hide the configuration toolbar button.

## Product edit tabs

Tabs are inside `#item`. Hide or restore both the panel and its tab button. This example lists the tabs hidden by the current `minimal` preset (the image tab is intentionally left visible):

~~~css
body.ph-preset-standard #item joomla-tab-element#attributes,
body.ph-preset-standard #item joomla-tab button[aria-controls="attributes"],
body.ph-preset-standard #item joomla-tab-element#specifications,
body.ph-preset-standard #item joomla-tab button[aria-controls="specifications"],
body.ph-preset-standard #item joomla-tab-element#related,
body.ph-preset-standard #item joomla-tab button[aria-controls="related"],
body.ph-preset-standard #item joomla-tab-element#stock,
body.ph-preset-standard #item joomla-tab button[aria-controls="stock"],
body.ph-preset-standard #item joomla-tab-element#discount,
body.ph-preset-standard #item joomla-tab button[aria-controls="discount"],
body.ph-preset-standard #item joomla-tab-element#download,
body.ph-preset-standard #item joomla-tab button[aria-controls="download"],
body.ph-preset-standard #item joomla-tab-element#size,
body.ph-preset-standard #item joomla-tab button[aria-controls="size"],
body.ph-preset-standard #item joomla-tab-element#reward,
body.ph-preset-standard #item joomla-tab button[aria-controls="reward"],
body.ph-preset-standard #item joomla-tab-element#feed,
body.ph-preset-standard #item joomla-tab button[aria-controls="feed"],
body.ph-preset-standard #item joomla-tab-element#metadata,
body.ph-preset-standard #item joomla-tab button[aria-controls="metadata"],
body.ph-preset-standard #item joomla-tab-element#subscription,
body.ph-preset-standard #item joomla-tab button[aria-controls="subscription"],
body.ph-preset-standard #item joomla-tab-element#booking,
body.ph-preset-standard #item joomla-tab button[aria-controls="booking"],
body.ph-preset-standard #item joomla-tab-element#aidata,
body.ph-preset-standard #item joomla-tab button[aria-controls="aidata"],
body.ph-preset-standard #item joomla-tab-element#attrib-scheme,
body.ph-preset-standard #item joomla-tab button[aria-controls="attrib-schema"] {
    display: none;
}
~~~

Current tab IDs:

~~~text
general
image
attributes
specifications
related
stock
discount
download
size
reward
publishing
feed
metadata
subscription
booking
aidata
associations
attrib-schema
~~~

`associations` is shown only when multilingual associations are enabled and the form is not modal. `subscription` and `booking` content depends on their respective plugins. If `user.css` restores a hidden tab, ensure the active tab is visible too; the preset script moves away from a remembered hidden tab.

## Product edit fields

Each product field wrapper uses the class `ph-par-NAME`. Target the wrapper under `#item`, not the input ID. This example lists every base field hidden by the current `minimal` preset:

~~~css
body.ph-preset-standard #item .ph-par-alias,
body.ph-preset-standard #item .ph-par-title_long,
body.ph-preset-standard #item .ph-par-sku,
body.ph-preset-standard #item .ph-par-upc,
body.ph-preset-standard #item .ph-par-jan,
body.ph-preset-standard #item .ph-par-isbn,
body.ph-preset-standard #item .ph-par-mpn,
body.ph-preset-standard #item .ph-par-serial_number,
body.ph-preset-standard #item .ph-par-registration_key,
body.ph-preset-standard #item .ph-par-external_id,
body.ph-preset-standard #item .ph-par-external_key,
body.ph-preset-standard #item .ph-par-external_link,
body.ph-preset-standard #item .ph-par-external_text,
body.ph-preset-standard #item .ph-par-external_link2,
body.ph-preset-standard #item .ph-par-external_text2,
body.ph-preset-standard #item .ph-par-manufacturer_id,
body.ph-preset-standard #item .ph-par-price_original,
body.ph-preset-standard #item .ph-par-tax_id,
body.ph-preset-standard #item .ph-par-access,
body.ph-preset-standard #item .ph-par-group,
body.ph-preset-standard #item .ph-par-featured,
body.ph-preset-standard #item .ph-par-featured_background_image,
body.ph-preset-standard #item .ph-par-video,
body.ph-preset-standard #item .ph-par-public_download_file,
body.ph-preset-standard #item .ph-par-public_download_text,
body.ph-preset-standard #item .ph-par-public_play_file,
body.ph-preset-standard #item .ph-par-public_play_text,
body.ph-preset-standard #item .ph-par-condition,
body.ph-preset-standard #item .ph-par-type_feed,
body.ph-preset-standard #item .ph-par-type_category_feed,
body.ph-preset-standard #item .ph-par-special_parameter,
body.ph-preset-standard #item .ph-par-special_image,
body.ph-preset-standard #item .ph-par-description,
body.ph-preset-standard #item .ph-par-description_long,
body.ph-preset-standard #item .ph-par-features,
body.ph-preset-standard #item .ph-par-catid,
body.ph-preset-standard #item .ph-par-owner_id,
body.ph-preset-standard #item .ph-par-internal_comment,
body.ph-preset-standard #item .ph-par-redirect_product_id,
body.ph-preset-standard #item .ph-par-redirect_url,
body.ph-preset-standard #item .ph-par-created_by,
body.ph-preset-standard #item .ph-par-modified,
body.ph-preset-standard #item .ph-par-modified_by,
body.ph-preset-standard #item .ph-par-hits,
body.ph-preset-standard #item .ph-par-sales,
body.ph-preset-standard #item .ph-par-gift_types {
    display: none;
}
~~~

Base field names from `administrator/components/com_phocacart/forms/item.xml`:

~~~text
id
title
alias
title_long
sku
upc
ean
jan
isbn
mpn
serial_number
registration_key
external_id
external_key
external_link
external_text
external_link2
external_text2
featured
featured_background_image
price
price_original
tax_id
catid_multiple
catid
manufacturer_id
ordering
access
group
description
description_long
features
stock
stock_calculation
min_quantity
min_multiple_quantity
min_quantity_calculation
max_quantity
max_quantity_calculation
stockstatus_a_id
stockstatus_n_id
related
related2
image
special_parameter
special_image
public_download_file
public_download_text
public_play_file
public_play_text
video
download_folder
download_file
download_days
download_token
download_hits
unit_amount
unit_unit
length
width
height
weight
volume
points_needed
points_received
condition
type_feed
type_category_feed
delivery_date
metatitle
metakey
metadesc
additional_images
attributes
specifications
discounts
additional_download_files
published
redirect_product_id
redirect_url
type
language
date
date_update
tags
taglabels
created
created_by
modified
modified_by
hits
sales
gift_types
internal_comment
owner_id
robots
ai_keywords
~~~

Booking, subscription, and third-party plugins can add fields that are not in this base list. They use the same `ph-par-NAME` wrapper pattern; inspect the field's HTML to find its name. Do not hide required fields unless the save workflow supplies their values another way.
