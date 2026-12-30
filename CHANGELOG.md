# Changelog

All notable changes to the Rivian Accessory Guide plugin.

## 1.15.2 - 2026-12-29

### Changed
- Sort matches the tire guide's: the down arrow is larger and easier to see, and the box border goes gray on hover instead of gold.
- The accessory count uses the same font as the word next to it.

## 1.15.1 - 2026-12-29

### Fixed
- The magnifier in the search field was drawn about 12px wide. It is now 15px with the same line weight and position as the tire guide's.

## 1.15.0 - 2026-12-29

Design system review fixes.

### Changed
- Vehicle filter is a gold segmented control (it changes what the list shows, like the tire guide's R1/R2 switch). Categories are filter chips: neutral pills with a gold tint when picked.
- Card titles and the store line wrap instead of being cut off, so "(Gen 1)" and "(Gen 2)" stay visible on phones.
- Price tiers, price ranges and the result count use the number style (mono).
- Partner store list: heading at the 20px section size, Shop buttons without the outbound icon.
- Cards are 16px apart on phones, the card Buy button uses the control edge color, and every hover runs 0.15s.
- Local colors point at site tokens (`--rtc-gold-tint`, `--rtc-callout-line`, `--rtc-raised`, `--rtc-line`). Unused variables removed.

## 1.14.0 - 2026-12-29

### Changed
- Partner store codes moved from above the filters to under the grid, as "Shopping a partner store directly?", closed by default. Every card now shows its own code, so the products come first.
- The list is plain rows with hairlines between them: store name, what the code gets you, the code chip (tap to copy) and a labeled Shop link. No letter badges, and names and offers wrap instead of being cut off. Two columns from 900px; on small phones the code and Shop drop under the name.
- Stores already in the "More on …" line under the grid (Amazon) are left out of the list.

### Removed
- The one-line codes panel above the filters (`render_compact_panel`). `affiliates_layout="full"` still shows the full panel at the top, and `[rivian_affiliate_links]` is unchanged.

## 1.13.2 - 2026-12-24

### Changed
- The search field is 16px, up from 15px, so iPhones don't zoom in when you tap it. The sort menu stays a 14px chip on desktop and goes to 16px on touch screens.

## 1.13.1 - 2026-12-23

### Fixed
- The search field now looks like the tire guide search: filled, 48px, 10px corners, magnifier inside, the same light and dark fills. Blocksy's form styles (`input:is([type=search])`) outranked the plugin's rule, so the live field showed the theme's plain outlined box; the rules now carry `.rag-container`.

## 1.13.0 - 2026-12-23

### Added
- Search field above the filters: narrows the cards as you type, matching every word against the name, store, category and vehicles ("flaps" also finds "flap", "full size" finds "Full-Size"). Esc clears it.
- Search, filters and sort live in the page address (`?q=`, `?vehicle=`, `?category=`, `?sort=`), so a filtered view can be linked and shared. Defaults are left out of the address.
- Site search: when a search on the site matches guide products, the results page opens with one line, "N products in the accessory guide match this search. See them in the guide", linking to the guide with the search filled in. Hooked on Blocksy's `blocksy:archive:top` (works with no article results too), with `loop_start` as a fallback. The guide page is found by its shortcode; override with the `rag_guide_url` filter.

### Changed
- Whole-store links (an accessory with no category and no price range, like the Amazon shop links) sit in one line under the grid, "More on Amazon: R1S, R1T, R2", instead of cards. They follow the vehicle filter. The "Other" category pill is gone while every uncategorized item is a store link.
- No matches now shows the empty state from the design system: a heading, one sentence and a "Clear search and filters" button.

## 1.12.0 - 2026-12-23

### Added
- "Newest" sort, now the default: most recently published first, ties in the featured order. Cards are rendered newest first on the server, so the order holds before the script runs. "Featured" keeps the curated order (categories by name, then menu order and title).

## 1.11.0 - 2026-12-22

### Added
- Accessories published in the last 30 days show a small "New" label on the top left of the photo: 12px/600 in an ink chip (heading color fill, card color text), not gold, so the discount stays the card's one tinted pill. Change the window with the `rag_new_days` filter, or return 0 to turn the label off.

## 1.10.4 - 2026-12-15

### Changed
- Affiliate codes use the site's code chip: raised gray with a 1px line, 8px corners, 14px/700 mono code and a small "Copy" hint in 12px muted text, in place of the dashed gold chip and copy icon. Focus is the 2px `--rag-focus` ring.
- Admin table headers in sentence case (no uppercase or tracking).

## 1.10.3 - 2026-12-15

### Changed
- Sort menu and the partner stores button use the site's control border (`--rtc-control-line`, 3:1 in both modes), and focus rings use `--rtc-focus`: brass in light, gold in dark.
- Colors come from the site's `--rtc-*` tokens, with the dark value as fallback, so a palette change on riviantrackr.com reaches the guide without a release. The light block keeps only the values with no site token (input, divider, filter track, selected filter, popover shadow).
- Vehicle and category filters are 40px tall on phones (were 36px).
- No text under 12px: the store count and offer notes were 11.5 to 11.8px.
- Admin: dashboard stat labels in sentence case, the Required badge at 12px without caps.

## 1.10.2 - 2026-12-14

### Changed
- Admin pages use the full width like the tire guide admin, instead of a narrow centered column.
- Admin labels, headings, buttons and menu entries are in sentence case ("Add accessory", "Price range").
- The red Required pills are gone. The fields are still required by the form.
- Price tier choices read "$ · Budget (under $50)" instead of using em dashes.

## 1.10.1 - 2026-12-14

### Changed
- The grid sits straight on the page, lined up with the page header, without the gray panel behind it.
- The Buy cue on each card drops its outbound arrow.
- Admin screens use the tire guide admin palette (gold buttons with ink text, brass links) instead of Apple blue.
- Mono text starts with `ui-monospace` so it doesn't fall back to Courier on iPhone.
- The unfilled $ in a price tier is about 3:1 instead of 1.6:1, so it reads as dimmed rather than missing.

## 1.10.0 - 2026-11-25

### Changed
- Cards are redesigned: a large product image on a light plate, then the category, any discount, the name, vendor and fit, the $ to $$$$ tier with its range, the promo code, and a Buy cue. The whole card stays the link. Images load the `medium_large` size instead of the 150px thumbnail.
- All accessories sit in one grid instead of category sections. Featured keeps the old order (categories by name, then Other), and an accessory in two categories shows once.
- Filters are two always-visible pill rows, vehicle and category. The selected pill is white on gray, not gold. On phones each row scrolls sideways. The Filters toggle and the price filter are gone. Sort covers price.
- Sort is a small menu beside the count: Featured, price low to high, price high to low, name A to Z.
- Phones show two compact columns with a full-width Buy.
- The affiliate panel above the guide is one line, "Codes and links for N partner stores", with a Show codes button that opens the full list in place. `affiliates_layout="full"` on `[rivian_accessories]` brings back the old panel. `[rivian_affiliate_links]` is unchanged.

### Removed
- Card descriptions and vehicle badges (fit is now plain text under the name).

## 1.9.1 - 2026-11-17

### Changed
- Labels in sentence case: section titles, filter and sort labels, vendor names, discount and vehicle badges, the "Copied" note and the affiliate panel title no longer use uppercase with wide letter spacing. Anything under 12px moves to 12px. Coupon code values stay as typed.
- The affiliate panel's default title is "Affiliate links and codes".
- Cards no longer lift on hover; the border, shadow and background change stays.

## 1.9.0 - 2026-11-16

### Added
- Site light mode. When RivianTrackr's color modes set `data-rt-theme="light"` on `<html>`, the guide switches to light surfaces and ink text. Without the attribute nothing changes.
- `--rag-accent-text` and `--rag-accent-text-hover`. Gold used as text goes through them, so light mode swaps it for brass (`#8a5800`) while buttons and badges keep the gold fill.
- `--rag-shadow-pop` for the one hard-coded shadow, softer in light mode.

## 1.8.2 - 2026-10-31

### Changed
- Muted text moves from `#79766f` (3.9:1 on cards) to `#8f8c85` (at least 4.75:1 on every surface).
- Card discounts and vehicle badges move from 10.4px to 11px.
- Affiliate code and shop buttons reach 40px tall.
- Price tier labels drop their em dashes.

## 1.8.1 — 2026-10-07

### Changed
- Affiliate panel redesigned as compact rows (1 column on phones, 2 on
  tablets, 3 on desktop) with a single anatomy for every partner: monogram
  tile, name, offer line, then actions. Partners without an offer note show
  "Use code at checkout" or "Affiliate link" so rows never collapse to a
  different shape. Rows are about half the height of the previous cards.
- The promo code is now the only highlighted element in each row. Shop is a
  quiet icon button that fills on hover, and only gets a text label when the
  partner has no code.
- Codes display in uppercase for consistency; the copy button still copies
  the exact text entered in admin.
- Panel header gains a subtitle ("Tap a code to copy it, then enter it at
  checkout", plus the shared code when most partners use the same one) and
  a partner count. Override with `affiliates_subtitle="..."` on
  `[rivian_accessories]` or `subtitle="..."` on `[rivian_affiliate_links]`;
  pass an empty string to hide it.
- On phones the panel shows four partners and a "Show all N partners"
  button when there are more than five.

### Fixed
- The Filters button showed a "0" badge when no filters were active. The
  badge's `display: inline-flex` rule overrode the `hidden` attribute.

## 1.8.0 — 2026-10-07

### Added
- Affiliate Links & Codes: a new admin page (Accessories → Affiliate Links)
  for site-wide vendor links and promo codes that are not tied to a single
  accessory. Each entry has a name, affiliate URL, promo code, short offer
  note, and display order.
- The guide now shows those entries in a highlighted panel above the filters
  so readers can find them without hunting through cards. Codes get a
  one-click copy button; links open in a new tab with `rel="sponsored"`.
  Hide the panel with `[rivian_accessories affiliates="false"]` or retitle
  it with `affiliates_title="..."`.
- New `[rivian_affiliate_links]` shortcode renders the same panel on its own
  anywhere on the site (accepts `title` and `subtitle`).
- Per-accessory Promo Code field, shown as a code chip on the card next to
  the discount badge.

### Changed
- Uninstall now removes the stored affiliate list.

## 1.7.3 — 2026-07-04

### Fixed
- Bulk Actions dropdown now matches the Apply button height (40px), using
  the same `appearance: none` + custom chevron treatment as the filter
  dropdowns.

## 1.7.2 — 2026-07-04

### Fixed
- Admin list filter controls (search field, category/vehicle dropdowns,
  Filter/Clear buttons) now share a uniform 44px height and sit on one
  row. Previously the global `width: 100%; max-width: 400px` input rule
  made each control balloon to 400px and wrap, and native select chrome
  rendered a different height than the search field. Selects now use a
  custom chevron with `appearance: none`.

## 1.7.1 — 2026-07-04

### Fixed
- Admin accessory list thumbnails now render as uniform framed tiles.
  Mixed source images (white-background product shots, tight dark photos,
  originals smaller than the WordPress thumbnail size) previously read as
  different sizes; thumbnails now use a consistent 56px bordered box with
  `object-fit: contain` so nothing is cropped or oversized.

## 1.7.0 — 2026-07-04

### Changed
- Accessory post type and its taxonomies are no longer public. The single
  `/accessory/{slug}/` pages, `/accessory-category/` and `/accessory-vehicle/`
  archives were orphaned thin content — nothing linked to them (cards link
  directly to affiliate URLs), yet they appeared in `wp-sitemap.xml`. They are
  now removed from permalinks, sitemaps, site search, and the REST API.
- Rewrite rules now flush automatically once per plugin update, so the stale
  `/accessory/` rules clear without deactivating/reactivating.
- Removed the "View" row action from the admin accessory list (it pointed at
  the now-removed public pages).

### Fixed
- Uninstall now deletes vehicle taxonomy terms and the plugin version option.

## 1.6.1 — 2026-06-15

### Changed
- Collapse filters by default on desktop too.

## 1.6.0 — 2026-06-15

### Added
- Collapsible filters behind a toggle on mobile.

## 1.5.1 — 2026-06-15

### Changed
- Suppress the shortcode heading by default.

## 1.5.0 — 2026-06-15

### Added
- Price filter, sort control, and result count.

### Changed
- Denser desktop card grid.

## 1.4.0 — 2026-06-15

### Added
- Price-range tiers ($–$$$$) on accessories.
- Category filter bar.

## 1.3.0 — 2026-06-14

### Changed
- Restyled frontend to the ink & brass theme.

## Earlier

Initial development: custom post type and shortcode rendering, custom admin
panel (dashboard, accessory list/edit, categories, vehicles), vehicle
taxonomy with multi-select and frontend filtering, vendor/discount fields,
responsive card grid.
