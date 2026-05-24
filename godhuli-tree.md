# Godhuli — Complete Folder & File Structure

**Derived from:** godhuli-spec.md v1.0.4  
**Generated:** 2026-05-24  
**Last updated:** 2026-05-24 (Phase 1 Code Generation — `helper-schema.php` confirmed; spec §30 implementation decisions recorded)  
**Status:** Authoritative file tree for all implementation phases

Annotation key used in this document:

- `[spec §N]`   — Explicitly defined in spec Section N
- `[implied]`   — Not named in spec but required by a spec decision; reason noted
- `[deferred]`  — Created as placeholder; content gated on a deferred decision (D-N)
- `[git-ignore]`— Compiled output; never committed
- `[impl §30-N]`— Confirmed by Phase 1 implementation decision IMP-N (see spec §30)

---

```
godhuli/
│
│   ── ROOT FILES ─────────────────────────────────────────────────
│
├── style.css                      [spec §5]  Theme header comment only. Zero styles.
├── functions.php                  [spec §5]  Bootstrap only. Requires all inc/classes/*.
├── theme.json                     [spec §5]  Design tokens, global styles, block settings.
├── readme.txt                     [spec §5]  WordPress.org required readme.
├── screenshot.png                 [spec §5]  Theme preview 1200×900px.
├── composer.json                  [spec §5]  PHP dev deps: WPCS, PHPUnit, Brain Monkey.
├── package.json                   [spec §5]  Node deps: @wordpress/scripts and build tools.
├── .editorconfig                  [spec §5]  Whitespace and indent consistency.
├── .eslintrc.json                 [spec §5]  JavaScript linting via @wordpress/eslint-plugin.
├── .stylelintrc.json              [spec §5]  CSS linting via @wordpress/stylelint-config.
├── .phpcs.xml                     [spec §5]  PHP CodeSniffer: WordPress + Godhuli rules.
├── .gitignore                     [implied]  Ignores build/ dirs, vendor/, node_modules/.
├── godhuli-spec.md                [spec §4]  Master specification. Source of truth.
│
│   ── CI/CD ─────────────────────────────────────────────────────
│
├── .github/
│   └── workflows/
│       └── ci.yml                 [implied §17-P1]  PHPCS, ESLint, Stylelint, PHPUnit on PRs.
│
│   ── TESTS ──────────────────────────────────────────────────────
│
├── tests/
│   ├── phpunit.xml.dist           [implied §16]  PHPUnit config. Test runner entry point.
│   ├── bootstrap.php              [implied §16]  Test bootstrap: Brain Monkey setup.
│   ├── Unit/
│   │   ├── SetupTest.php          [implied §16]  Tests for Godhuli_Setup class.
│   │   ├── EnqueueTest.php        [implied §16]  Tests for Godhuli_Enqueue class.
│   │   ├── SecurityTest.php       [implied §16]  Tests for Godhuli_Security class.
│   │   └── WooCommerceTest.php    [implied §16]  Tests for Godhuli_WooCommerce class.
│   └── Integration/
│       └── .gitkeep               [implied §16]  Placeholder for future integration tests.
│
│   ── ASSETS ────────────────────────────────────────────────────
│
├── assets/
│   │
│   ├── css/
│   │   │
│   │   ├── src/                   [spec §4]  Source CSS — pre-build, never served directly.
│   │   │   │
│   │   │   ├── main.css           [spec §4]  Entry point. Imports all non-WooCommerce partials.
│   │   │   ├── woocommerce.css    [implied §25-P3]  Separate WC entry → woocommerce.min.css build.
│   │   │   ├── editor.css         [implied §13]  Block editor theme styles. Loaded editor-only.
│   │   │   ├── rtl.css            [implied §17-P7]  RTL overrides. [deferred D-8]
│   │   │   │
│   │   │   ├── base/
│   │   │   │   ├── _reset.css             [spec §4]  Minimal CSS reset.
│   │   │   │   ├── _typography.css        [spec §4]  Base type styles using theme.json tokens.
│   │   │   │   └── _accessibility.css     [spec §4]  Focus styles, skip links, screen-reader utils.
│   │   │   │
│   │   │   ├── components/
│   │   │   │   ├── _alerts.css            [implied §23-WC7]  Base alert/notice component. WC notices inherit.
│   │   │   │   ├── _breadcrumbs.css       [spec §4]  Breadcrumb trail styles.
│   │   │   │   ├── _buttons.css           [spec §4]  Button variants via BEM modifiers.
│   │   │   │   ├── _cards.css             [spec §4]  Generic card shell. WC product card extends.
│   │   │   │   ├── _forms.css             [spec §4]  Form controls, labels, validation states.
│   │   │   │   ├── _modal.css             [implied §10]  Overlay and modal shell for quick view.
│   │   │   │   ├── _navigation.css        [spec §4]  Primary nav, dropdowns, mobile drawer.
│   │   │   │   ├── _pagination.css        [spec §4]  Archive and product grid pagination.
│   │   │   │   └── _topbar.css            [implied §6]  Announcement bar (header topbar zone).
│   │   │   │
│   │   │   ├── layout/
│   │   │   │   ├── _grid.css              [spec §4]  CSS Grid layout system, content/wide/full widths.
│   │   │   │   ├── _header.css            [spec §4]  Header layout zones: topbar, main, sticky states.
│   │   │   │   └── _footer.css            [spec §4]  Footer column layout, bottom bar.
│   │   │   │
│   │   │   ├── utilities/
│   │   │   │   ├── _spacing.css           [spec §4]  Spacing utility classes using theme.json scale.
│   │   │   │   └── _visually-hidden.css   [spec §4]  .screen-reader-text, .sr-only utilities.
│   │   │   │
│   │   │   └── woocommerce/
│   │   │       ├── _badges.css            [spec §4]  Sale / New / Featured badge overlays.
│   │   │       ├── _cart.css              [spec §4]  Full cart page table and totals.
│   │   │       ├── _checkout.css          [spec §4]  Checkout form, steps, payment section.
│   │   │       ├── _mini-cart.css         [implied §10]  Mini cart drawer: slide-in, items, totals.
│   │   │       ├── _my-account.css        [spec §4]  My account dashboard and sub-pages.
│   │   │       ├── _notices.css           [spec §4]  WooCommerce-specific notice overrides.
│   │   │       ├── _product-card.css      [spec §4]  Product card BEM component in grids.
│   │   │       └── _product-gallery.css   [spec §4]  Single product gallery, thumbnails, zoom.
│   │   │
│   │   └── build/                 [spec §4]  [git-ignore]  Compiled output. Never committed.
│   │       ├── main.css                   [git-ignore]  Unminified dev build.
│   │       ├── main.min.css               [git-ignore]  Production minified.
│   │       ├── main.min.css.map           [git-ignore]  Source map.
│   │       ├── woocommerce.min.css        [git-ignore]  WC-only styles. Loaded conditionally.
│   │       ├── woocommerce.min.css.map    [git-ignore]  Source map.
│   │       ├── editor.min.css             [git-ignore]  Block editor theme styles.
│   │       ├── rtl.min.css                [git-ignore]  RTL overrides. [deferred D-8]
│   │       └── rtl.min.css.map            [git-ignore]  Source map.
│   │
│   ├── js/
│   │   │
│   │   ├── src/                   [spec §4]  Source JS — pre-build ES6 modules.
│   │   │   ├── navigation.js      [spec §4]  Mobile nav, hamburger, keyboard trap. Interactivity API.
│   │   │   ├── cart-sidebar.js    [spec §4]  Mini cart drawer open/close. Interactivity API.
│   │   │   ├── search.js          [spec §4]  Search modal or inline expand. Interactivity API.
│   │   │   ├── sticky-header.js   [spec §4]  Scroll-direction show/hide for sticky header.
│   │   │   ├── product-gallery.js [spec §4]  Gallery zoom/lightbox. Single product only.
│   │   │   ├── quick-view.js      [spec §4]  Product quick view modal. Lazy-loaded on demand.
│   │   │   ├── wishlist.js        [spec §4]  Wishlist button toggle. Optional feature flag.
│   │   │   └── back-to-top.js     [spec §4]  Scroll-to-top button. Interactivity API.
│   │   │
│   │   └── build/                 [spec §4]  [git-ignore]  Compiled output. Never committed.
│   │       └── .gitkeep
│   │
│   ├── fonts/                     [spec §4]  Self-hosted webfonts. Empty until D-3 resolved.
│   │   └── .gitkeep               [deferred D-2, D-3]  Populated after font selection.
│   │
│   └── images/
│       ├── placeholder-product.svg        [spec §4]  Fallback for products with no image.
│       ├── placeholder-post.svg           [spec §4]  Fallback for posts with no featured image.
│       ├── logo-placeholder.svg           [spec §4]  Default logo before store branding set.
│       ├── icons/                 [implied §6]  UI icon SVGs for header action buttons.
│       │   ├── account.svg                [implied §6]  Account / My Account icon.
│       │   ├── cart.svg                   [implied §6]  Shopping cart icon.
│       │   ├── close.svg                  [implied §6]  Close / X for drawer and modal.
│       │   ├── hamburger.svg              [implied §6]  Mobile nav toggle icon.
│       │   ├── heart.svg                  [implied §10]  Wishlist heart icon. Optional.
│       │   └── search.svg                 [implied §6]  Search magnifier icon.
│       └── payment/               [implied §7]  Static payment method SVG icons for footer.
│           ├── amex.svg                   [implied §7]
│           ├── mastercard.svg             [implied §7]
│           ├── paypal.svg                 [implied §7]
│           ├── stripe.svg                 [implied §7]
│           └── visa.svg                   [implied §7]
│
│   ── CUSTOM BLOCKS ───────────────────────────────────────────────
│
├── blocks/                        [spec §4]  Custom Gutenberg blocks. Each is its own package.
│   │
│   ├── icon-box/                  [spec §4, §17-P3]  Phase 3 block.
│   │   ├── block.json             [spec §4]  Block metadata: name, title, attributes, supports.
│   │   ├── edit.js                [spec §4]  Block editor React component.
│   │   ├── save.js                [spec §4]  Serialised save output.
│   │   ├── render.php             [spec §4]  Server-side render callback.
│   │   ├── style.css              [spec §4]  Frontend styles. Enqueued when block is used.
│   │   └── editor.css             [spec §4]  Editor-only styles. Never on frontend. [Rule P-9]
│   │
│   ├── mega-menu/                 [spec §4, §17-P5]  Phase 5 block.
│   │   ├── block.json             [spec §4]  Block metadata. Inner blocks: nav items.
│   │   ├── edit.js                [spec §4]  Editor component with flyout preview.
│   │   ├── save.js                [spec §4]  Serialised save. Dynamic: delegates to render.php.
│   │   ├── render.php             [spec §4]  Server-rendered markup. Uses transient for categories.
│   │   ├── view.js                [implied §A7]  Interactivity API store for dropdown behavior.
│   │   ├── style.css              [spec §4]  Frontend flyout, column layout, animations.
│   │   └── editor.css             [spec §4]  Editor preview styles.
│   │
│   ├── product-countdown/         [spec §4, §17-P5]  Phase 5 block. Sale countdown timer.
│   │   ├── block.json             [spec §4]  Block metadata. Attributes: end_date, labels.
│   │   ├── edit.js                [spec §4]  Date picker and preview in editor.
│   │   ├── save.js                [spec §4]  Saved output with data attributes for view.js.
│   │   ├── render.php             [spec §4]  Server-renders initial countdown markup.
│   │   ├── view.js                [implied §A7]  Interactivity API store: live countdown timer.
│   │   ├── style.css              [spec §4]  Countdown display, digit styling.
│   │   └── editor.css             [spec §4]  Editor UI styles.
│   │
│   ├── product-slider/            [spec §4, §17-P5]  Phase 5 block. Product carousel.
│   │   ├── block.json             [spec §4]  Block metadata. Attributes: query, columns, autoplay.
│   │   ├── edit.js                [spec §4]  Editor component with product preview grid.
│   │   ├── save.js                [spec §4]  Serialised output with slide structure.
│   │   ├── render.php             [spec §4]  Server-rendered slider markup and product data.
│   │   ├── view.js                [implied §A7]  Interactivity API store: slide prev/next, autoplay.
│   │   ├── style.css              [spec §4]  Slider track, arrows, dots, responsive layout.
│   │   └── editor.css             [spec §4]  Static grid preview in editor.
│   │
│   └── testimonial/               [spec §4, §17-P3]  Phase 3 block.
│       ├── block.json             [spec §4]  Block metadata. Attributes: quote, author, avatar, rating.
│       ├── edit.js                [spec §4]  InnerBlocks editor for quote and attribution.
│       ├── save.js                [spec §4]  Serialised save with schema markup hooks.
│       ├── render.php             [spec §4]  Server render. Applies godhuli_schema_markup filter.
│       ├── style.css              [spec §4]  Quote styling, avatar, star rating.
│       └── editor.css             [spec §4]  Editor layout styles.
│
│   ── PHP SUPPORT LAYER ──────────────────────────────────────────
│
├── inc/
│   │
│   ├── classes/                   [spec §4, §5]
│   │   ├── class-godhuli-setup.php          [spec §5]  after_setup_theme: supports, menus, image sizes.
│   │   ├── class-godhuli-enqueue.php        [spec §5]  wp_enqueue_scripts + block editor assets.
│   │   ├── class-godhuli-blocks.php         [spec §5]  Custom block registration and categories.
│   │   ├── class-godhuli-patterns.php       [spec §5]  Block pattern and pattern category registration.
│   │   ├── class-godhuli-woocommerce.php    [spec §5]  WC theme supports, hook bridge, HPOS rules.
│   │   ├── class-godhuli-performance.php    [spec §5]  Resource hints, prefetch, defer/async logic.
│   │   ├── class-godhuli-security.php       [spec §5]  HTTP headers, nonce helpers, escaping utils.
│   │   └── class-godhuli-accessibility.php  [spec §5]  Skip links, ARIA injection, focus management.
│   │
│   ├── hooks/                     [spec §4, §5]
│   │   ├── hooks-header.php       [spec §5, impl §30-IMP1]  godhuli_header_* / godhuli_topbar_* via render_block + wp_body_open.
│   │   ├── hooks-footer.php       [spec §5, impl §30-IMP1]  godhuli_footer_* via render_block; newsletter form default callback.
│   │   ├── hooks-woocommerce.php  [spec §5, impl §30-IMP8]  WC wrapper replacement; breadcrumb hook; shop/product/cart hooks.
│   │   └── hooks-admin.php        [spec §5]  Admin editor styles, update notices (AJAX dismiss), dashboard widget, body class.
│   │
│   └── helpers/                   [spec §4, §5]
│       ├── helper-template.php    [spec §5]  body_class filter, post meta output, excerpt, pagination, godhuli_icon(), placeholders.
│       ├── helper-woocommerce.php [spec §5]  Cart count/total/URL, product badge/image/price, mini-cart HTML, WC page guard.
│       └── helper-schema.php      [impl §30-IMP9]  Schema.org JSON-LD builders. Dispatches by page context. godhuli_schema_markup filter bridges to WC product schema.
│
│   ── TRANSLATIONS ───────────────────────────────────────────────
│
├── languages/
│   └── godhuli.pot                [spec §4]  Translatable strings template. Generated by WP-CLI.
│
│   ── TEMPLATE PARTS (parts/) ────────────────────────────────────
│
├── parts/
│   │
│   ├── header/                    [spec §3, §4, §6]
│   │   ├── header.html            [spec §3]  Default header. Topbar + main row + nav.
│   │   ├── header-minimal.html    [spec §3]  Checkout/login: logo only, no nav, no cart drawer.
│   │   ├── header-centered.html   [spec §3]  Logo centred, nav below. Brand-heavy variant.
│   │   └── header-sticky.html     [spec §3]  Sticky behaviour class applied. JS-enhanced.
│   │
│   ├── footer/                    [spec §3, §4, §7]
│   │   ├── footer.html            [spec §3]  Default: 4-column widgets + bottom bar.
│   │   ├── footer-minimal.html    [spec §3]  Checkout/order confirmation: copyright only.
│   │   └── footer-dark.html       [spec §3]  Dark background surface-inverse variant.
│   │
│   ├── content/                   [spec §3, §4]
│   │   ├── content-post.html      [spec §3]  Single post body: meta, content, tags, author.
│   │   ├── content-page.html      [spec §3]  Static page body: title and content blocks.
│   │   ├── content-none.html      [spec §3]  Empty state: no results message block.
│   │   └── content-search.html    [spec §3]  Search result item template part. [gap §3 vs §4]
│   │
│   ├── sidebar/                   [spec §3, §4]
│   │   ├── sidebar-shop.html      [spec §3]  Shop sidebar: filter widgets, category list.
│   │   └── sidebar-blog.html      [spec §3]  Blog sidebar: recent posts, categories, tags.
│   │
│   └── woocommerce/               [spec §3, §4]
│       ├── product-card.html      [spec §3]  Product card inner-block template for query grid.
│       ├── product-gallery.html   [spec §3]  Single product gallery: main image + thumbnails. [gap §3 vs §4]
│       └── breadcrumbs.html       [spec §3]  WooCommerce breadcrumb trail block template.
│
│   ── BLOCK PATTERNS (patterns/) ────────────────────────────────
│
├── patterns/
│   │
│   ├── homepage/                  [spec §4, §8]
│   │   ├── hero-fullwidth.php     [spec §4]  Full-width hero: image, headline, CTA. LCP-optimised.
│   │   ├── hero-split.php         [spec §4]  50/50 split hero: image left, text right.
│   │   ├── featured-categories.php [spec §4]  Category grid 3–4 columns with images.
│   │   ├── featured-products.php  [spec §4]  Product Query Block: newest/featured 4-up grid.
│   │   ├── best-sellers.php       [implied §8]  Product Query Block filtered by best-seller tag.
│   │   ├── promo-banner.php       [spec §4]  Full-width promotional strip with CTA.
│   │   ├── brand-logos.php        [spec §4]  Brand logo grid or marquee row.
│   │   ├── testimonials-grid.php  [spec §4]  3-column testimonial block composition.
│   │   └── newsletter-signup.php  [spec §4]  Email signup section. Fires godhuli_newsletter_form.
│   │
│   ├── shop/                      [spec §4]
│   │   ├── product-grid-2col.php  [spec §4]  Product Query Block: 2-column grid layout.
│   │   ├── product-grid-3col.php  [spec §4]  Product Query Block: 3-column grid layout.
│   │   ├── product-grid-4col.php  [spec §4]  Product Query Block: 4-column grid layout.
│   │   ├── product-list.php       [spec §4]  Product Query Block: horizontal list layout.
│   │   └── product-highlight.php  [spec §4]  Single featured product spotlight layout.
│   │
│   ├── blog/                      [spec §4]
│   │   ├── blog-grid.php          [spec §4]  Post Query Block: card grid layout.
│   │   ├── blog-list.php          [spec §4]  Post Query Block: horizontal list with excerpt.
│   │   └── blog-featured.php      [spec §4]  Latest posts preview. Used on homepage §8 Section 8.
│   │
│   ├── cta/                       [spec §4]
│   │   ├── cta-simple.php         [spec §4]  Centered headline + button on solid background.
│   │   ├── cta-with-image.php     [spec §4]  CTA with background or side image.
│   │   └── cta-fullwidth.php      [spec §4]  Full-width CTA with cover image overlay.
│   │
│   └── general/                   [spec §4]
│       ├── page-header.php        [spec §4]  Archive/page title hero bar with breadcrumbs.
│       ├── breadcrumb.php         [spec §4]  Standalone breadcrumb trail pattern.
│       └── 404-content.php        [spec §4]  404 page content: message, search, home link.
│
│   ── BLOCK TEMPLATES (templates/) ──────────────────────────────
│
├── templates/
│   │
│   ├── index.html                 [spec §3]  Fallback template for all uncaught content.
│   ├── front-page.html            [spec §3]  Static homepage. Pre-populated with homepage patterns.
│   ├── home.html                  [spec §3]  Blog index. Uses blog-grid or blog-list patterns.
│   ├── single.html                [spec §3]  Generic single post fallback.
│   ├── single-post.html           [spec §3]  Blog post: explicit post type template.
│   ├── page.html                  [spec §3]  Static page with title and content.
│   ├── page-no-title.html         [spec §3]  Static page with no page-header hero section.
│   ├── archive.html               [spec §3]  Generic archive index fallback.
│   ├── author.html                [spec §3]  Author archive with author bio block.
│   ├── category.html              [spec §3]  Category archive with page-header pattern.
│   ├── tag.html                   [spec §3]  Tag archive with page-header pattern.
│   ├── search.html                [spec §3]  Search results with content-search part.
│   ├── 404.html                   [spec §3]  Not found. Uses 404-content pattern.
│   │
│   └── woocommerce/               [spec §3, §10]
│       ├── single-product.html    [spec §3]  Product detail: gallery, summary, tabs.
│       ├── archive-product.html   [spec §3]  Shop listing with filters and product grid.
│       ├── taxonomy-product-cat.html [spec §3]  Category archive. Inherits archive-product layout.
│       ├── taxonomy-product-tag.html [spec §3]  Tag archive. Inherits archive-product layout.
│       ├── cart.html              [spec §3]  Cart Block. Minimal header/footer variant applied.
│       ├── checkout.html          [spec §3]  Checkout Block. Minimal header/footer via filter.
│       ├── order-confirmation.html [spec §3]  Order received / thank you page.
│       └── my-account.html        [spec §3]  My Account Block and sub-page navigation.
│
│   ── CHILD THEME STARTER ────────────────────────────────────────
│
└── child-theme/                   [implied §A5]  Child theme starter package. In scope per spec.
    ├── style.css                  [implied §A5]  Child theme header. Template: Godhuli.
    ├── functions.php              [implied §A5]  Minimal bootstrap. Enqueues parent + child styles.
    └── theme.json                 [implied §A5]  Empty deep-merge shell. Add only overridden tokens.
```

---

## Gaps Resolved (Section 3 vs Section 4 discrepancies)

The following files appear in the **Section 3 Component Hierarchy** but were absent from the **Section 4 Folder Structure** in the spec. These are not new decisions — they are inclusions implied by the component hierarchy itself. No spec amendment is required.

| File | Spec Citation | Resolution |
|---|---|---|
| `parts/content/content-search.html` | Listed in §3 Component Tree | Added to `parts/content/` |
| `parts/woocommerce/product-gallery.html` | Listed in §3 Component Tree | Added to `parts/woocommerce/` |

---

## Implied Additions (Justified by existing spec decisions)

These files are not named in the spec's folder structure but are directly required by named spec rules or roadmap items. No architectural decisions were changed.

| File / Directory | Justifying Spec Reference | Reason |
|---|---|---|
| `assets/css/src/woocommerce.css` | Rule P-3 names `woocommerce.min.css` as the build output | A separate entry point is required to produce a separate build artifact |
| `assets/css/src/editor.css` | §13 Performance: "Block editor CSS — Loaded in editor only" | Theme-level editor styles need an entry point |
| `assets/css/src/rtl.css` | §17 Phase 7: "RTL stylesheet (rtl.css) generation" | Source file for RTL build output |
| `assets/css/src/components/_alerts.css` | Rule WC-7: "WooCommerce notices inherit from the theme's alert/notice CSS component" | Base alert component must exist for WC to inherit |
| `assets/css/src/components/_modal.css` | §10 Quick view modal architecture | Modal shell component required by quick-view.js |
| `assets/css/src/components/_topbar.css` | §6 Header zones: TOPBAR is a named logical zone | Topbar has distinct layout and dismissal behavior |
| `assets/css/src/woocommerce/_mini-cart.css` | §10 Mini Cart Architecture (separate from cart page) | Drawer component is distinct from full cart page styles |
| `assets/css/build/woocommerce.min.css` | Rule P-3 explicitly names this file | Build output of the separate WC entry point |
| `assets/css/build/editor.min.css` | §13 block editor CSS loading strategy | Build output for editor CSS entry point |
| `assets/css/build/rtl.min.css` | §17 Phase 7 RTL generation | Build output for RTL overrides |
| `assets/images/icons/` | §6 Header: cart, account, search, hamburger icons needed | UI icons for header action buttons |
| `assets/images/payment/` | §7 Footer: "Static SVG sprites (Visa, Mastercard, PayPal, etc.)" | Payment icons are named in footer spec |
| `blocks/mega-menu/view.js` | §A7 Interactivity API for all client-side behavior | Dropdown open/close requires Interactivity API store |
| `blocks/product-countdown/view.js` | §A7 Interactivity API | Live countdown timer requires reactive state |
| `blocks/product-slider/view.js` | §A7 Interactivity API | Slide navigation requires reactive state |
| `inc/helpers/helper-schema.php` | §15 Filter: `godhuli_schema_markup` / IMP-9 | Schema builder helpers confirmed in helpers layer. Context-dispatched JSON-LD via `godhuli_build_schema()`. ✅ Implemented |
| `patterns/homepage/best-sellers.php` | §8 Homepage Section 5: "BEST SELLERS — Product Query Block" | Section 5 is a distinct pattern, not a variant of featured-products |
| `child-theme/` | §A5: "A child theme starter is in scope" | Explicit roadmap item §17 Phase 8 |
| `.github/workflows/ci.yml` | §17 Phase 1: "CI pipeline setup (GitHub Actions: PHPCS, ESLint, PHPUnit)" | CI pipeline requires a workflow file |
| `.gitignore` | Implied by git-ignored `build/` directories | Build artifacts must be excluded from version control |
| `tests/` | §16: PHPUnit listed as a Composer dependency | PHPUnit requires test files to run |

---

## Pre-Completion Checks

### Missing Files Check

- [x] All 13 non-WooCommerce templates present
- [x] All 8 WooCommerce block templates present
- [x] All 4 header template part variants present
- [x] All 3 footer template part variants present
- [x] All 4 content template parts present (including `content-search.html`)
- [x] All 2 sidebar template parts present
- [x] All 3 WooCommerce template parts present (including `product-gallery.html`)
- [x] All 8 homepage patterns present (including `best-sellers.php`)
- [x] All 5 shop patterns present
- [x] All 3 blog patterns present
- [x] All 3 CTA patterns present
- [x] All 3 general patterns present
- [x] All 5 custom blocks present with full file sets
- [x] All 8 `inc/classes/` files present
- [x] All 4 `inc/hooks/` files present
- [x] All 3 `inc/helpers/` files present (including `helper-schema.php`)
- [x] All source CSS partials present: 3 base, 9 components, 3 layout, 8 WooCommerce, 2 utilities
- [x] All source CSS entry points present: `main.css`, `woocommerce.css`, `editor.css`, `rtl.css`
- [x] All source JS files present: 8 feature modules
- [x] `view.js` present for all Interactivity-API-dependent blocks (mega-menu, product-countdown, product-slider)
- [x] `theme.json`, `functions.php`, `style.css` present
- [x] All tooling config files present: `.editorconfig`, `.eslintrc.json`, `.stylelintrc.json`, `.phpcs.xml`
- [x] `composer.json`, `package.json`, `.gitignore` present
- [x] CI workflow file present
- [x] `languages/godhuli.pot` present
- [x] `child-theme/` starter present
- [x] `tests/` directory scaffolded
- [x] `godhuli-spec.md` present at root

### Scalability Check

- [x] CSS is split into separate build artifacts (main vs WooCommerce) — WC styles never loaded on non-WC pages
- [x] JS is code-split per feature — no monolithic bundle
- [x] Blocks are individually registered packages — each has its own `style.css` / `editor.css` loaded only when used
- [x] `view.js` only loaded on pages where the block renders (WordPress handles this automatically)
- [x] Patterns are lazy-registered — WordPress loads pattern files on demand, not all at once
- [x] Template parts are loaded only when referenced by an active template
- [x] Helper files are side-effect-free function libraries — adding more helpers does not affect load time
- [x] New custom blocks added to `blocks/` and registered in `class-godhuli-blocks.php` — zero friction to extend

### Maintainability Check

- [x] Single responsibility per class file in `inc/classes/`
- [x] Hook callbacks isolated to `inc/hooks/` — not mixed with class logic
- [x] Helper functions isolated to `inc/helpers/` — reusable, no side effects
- [x] CSS partials named after their scope (underscore-prefixed, kebab-case) — immediately locatable
- [x] Each block is self-contained in its own subdirectory — can be added or removed without touching other files
- [x] Pattern files are self-registering PHP files — adding a pattern does not require editing any other file
- [x] Template parts follow a consistent `{context}/{variant}.html` naming — predictable override path for child themes
- [x] `godhuli-spec.md` at root — always visible, always first reference
- [x] `child-theme/` starter eliminates child theme setup friction
- [x] `tests/` directory scaffolded from day one — testing is not bolted on later

---

*End of Godhuli Folder Structure v1.0*
```
