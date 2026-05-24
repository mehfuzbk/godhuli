# Godhuli Theme — Master Specification

**Version:** 1.0.4  
**Status:** Approved Architecture — Phase 1 Implementation Decisions Recorded  
**Date:** 2026-05-24  
**Author:** Architecture Phase / Phase 1 Code Generation  
**Source of Truth:** This document supersedes all other planning artifacts.

---

## Table of Contents

1. [Project Overview & Assumptions](#1-project-overview--assumptions)
2. [Overall Architecture](#2-overall-architecture)
3. [Theme Component Hierarchy](#3-theme-component-hierarchy)
4. [Folder Structure](#4-folder-structure)
5. [File Structure & Purpose](#5-file-structure--purpose)
6. [Header Architecture](#6-header-architecture)
7. [Footer Architecture](#7-footer-architecture)
8. [Homepage Architecture](#8-homepage-architecture)
9. [Customization Architecture](#9-customization-architecture)
10. [WooCommerce Architecture](#10-woocommerce-architecture)
11. [Responsive Architecture](#11-responsive-architecture)
12. [Database Usage](#12-database-usage)
13. [Performance Strategy](#13-performance-strategy)
14. [Security Strategy](#14-security-strategy)
15. [Hooks and Filters Plan](#15-hooks-and-filters-plan)
16. [Dependencies and Libraries](#16-dependencies-and-libraries)
17. [Development Roadmap](#17-development-roadmap)
18. [Design System Decisions](#18-design-system-decisions)
19. [Customization System Rules](#19-customization-system-rules)
20. [Header Builder Rules](#20-header-builder-rules)
21. [Footer Builder Rules](#21-footer-builder-rules)
22. [Homepage System Rules](#22-homepage-system-rules)
23. [WooCommerce Integration Rules](#23-woocommerce-integration-rules)
24. [Responsive System Rules](#24-responsive-system-rules)
25. [Performance Rules](#25-performance-rules)
26. [Security Rules](#26-security-rules)
27. [Naming Conventions](#27-naming-conventions)
28. [Coding Standards](#28-coding-standards)
29. [Architecture Review Checklist](#29-architecture-review-checklist)

---

## 1. Project Overview & Assumptions

### Project Identity

| Field | Value |
|---|---|
| Theme Name | Godhuli |
| Text Domain | `godhuli` |
| Theme Slug | `godhuli` |
| Theme URI | TBD (to be set before release) |
| License | GPL-2.0-or-later |
| Minimum PHP | 8.2 |
| Minimum WordPress | 7.0 |
| WooCommerce Version | 10.7.0 |
| Theme Type | Full Site Editing (FSE) Block Theme |

### Explicit Assumptions

The following assumptions are documented because the target platform versions (WordPress 7.x, WooCommerce 10.7.0) had not been released at architecture time. These assumptions must be validated before each implementation phase.

**Assumption A1:** WordPress 7.x preserves the FSE block theme API established in WordPress 6.x. The template, template part, and `theme.json` schema introduced in 6.x is assumed to be forward-compatible.

**Assumption A2:** WooCommerce 10.7.0 retains the WooCommerce Blocks system (Cart Block, Checkout Block, Product Query Block) established in WooCommerce 8–9.x. The hooks `woocommerce_before_main_content`, `woocommerce_after_main_content`, and all standard action/filter APIs are assumed to be preserved.

**Assumption A3:** PHP 8.2+ is the minimum. No PHP 7.x or 8.0/8.1 compatibility shims will be written. Readonly properties, fibers, and intersection types may be used where appropriate.

**Assumption A4:** The Gutenberg plugin track is assumed to be merged progressively into WordPress core at WordPress 7.x. Block Bindings API, Interactivity API (stable), and Data Views are assumed to be core-stable by WordPress 7.x.

**Assumption A5:** This theme is a standalone block theme, not a child theme. However, it is designed to be childed by end-users or agencies. A child theme starter is in scope.

**Assumption A6:** WooCommerce High-Performance Order Storage (HPOS) is assumed to be the default in WooCommerce 10.7.0. All WooCommerce code must be HPOS-compatible.

**Assumption A7:** The Interactivity API (WordPress core, stable) will be used for client-side interactivity instead of standalone React or Vue. This decision must be re-evaluated if Interactivity API limitations are encountered during implementation.

**Assumption A8:** The theme targets multi-lingual readiness via standard WordPress translation functions. RTL CSS will be provided. Active multilingual plugin support (WPML, Polylang) is a known integration concern but plugin-specific code will not be bundled.

**Assumption A9:** The theme ships without a page builder dependency. Compatibility with Elementor or Bricks is not in scope for v1.0.

**Assumption A10:** WooCommerce Blocks templates (block-based Cart, Checkout) are the target, not shortcode-based legacy templates.

### Assumption Resolution Protocol

If any unresolved assumptions remain at any point during architectural or implementation work, apply the following protocol:

1. **Document, do not block.** Record the unresolved assumption explicitly in this file (`godhuli-spec.md`) under the relevant section — either in the Explicit Assumptions list above or in the Missing Architecture Decisions table in §29. Architectural and development work continues in parallel; an open assumption is never a reason to halt progress.
2. **Use placeholders.** Where a decision is pending, use a clearly named placeholder value or stub. Placeholders must be identifiable by name (e.g., `PLACEHOLDER_COLOR_PRIMARY`, `TBD`) and must be replaced before the phase in which the deferred decision is due (see §29 deferred decision deadlines).
3. **Record the resolution.** When an assumption is resolved, update this document with the confirmed decision, remove the placeholder marker, and increment the Document Control version.

---

## 2. Overall Architecture

### Architecture Pattern

Godhuli is a **Full Site Editing (FSE) block theme** built on the WordPress block editor ecosystem. It follows a composition-over-inheritance model: layouts are assembled from block templates, template parts, and block patterns rather than PHP template hierarchies.

```
┌─────────────────────────────────────────────────────────────┐
│                        Site Editor                          │
│  ┌─────────────┐  ┌──────────────┐  ┌───────────────────┐  │
│  │  Templates  │  │ Template Parts│  │  Global Styles    │  │
│  │  (.html)    │  │   (.html)     │  │  (theme.json)     │  │
│  └──────┬──────┘  └──────┬───────┘  └────────┬──────────┘  │
└─────────┼────────────────┼───────────────────┼─────────────┘
          │                │                   │
          ▼                ▼                   ▼
┌─────────────────────────────────────────────────────────────┐
│                    Block Pattern Library                     │
│  Homepage / Product Grid / Hero / CTA / Testimonials / etc  │
└─────────────────────────────────────────────────────────────┘
          │
          ▼
┌─────────────────────────────────────────────────────────────┐
│                   WordPress Block System                     │
│  Core Blocks + WooCommerce Blocks + Custom Theme Blocks      │
└─────────────────────────────────────────────────────────────┘
          │
          ▼
┌─────────────────────────────────────────────────────────────┐
│              PHP Support Layer (inc/)                        │
│  Setup / Enqueue / WooCommerce / Security / Performance      │
└─────────────────────────────────────────────────────────────┘
```

### Theme Type Decision

| Criterion | Decision |
|---|---|
| Template engine | Block templates (.html files) |
| PHP templates | Not used for layout; PHP used for registration and hooks only |
| CSS architecture | Design tokens via `theme.json` + BEM utility CSS |
| JavaScript | WordPress Interactivity API + vanilla ES6 modules |
| Build pipeline | `@wordpress/scripts` (webpack-based) |
| Customization entry point | Site Editor (Global Styles) + `theme.json` |
| PHP customizer usage | Minimal — only for features not supportable in Site Editor |

### Layer Separation

```
Layer 1 — Design Tokens      : theme.json (colors, typography, spacing, shadows)
Layer 2 — Layout Templates   : templates/*.html
Layer 3 — Reusable Sections  : parts/*.html
Layer 4 — Compositions       : patterns/*.php
Layer 5 — Interactivity      : assets/js/ (Interactivity API)
Layer 6 — Support PHP        : inc/ (hooks, setup, WooCommerce bridge)
Layer 7 — Build Artifacts    : assets/css/, assets/js/ (compiled)
```

---

## 3. Theme Component Hierarchy

### Component Tree

```
Godhuli Theme
│
├── TEMPLATES (Full Page Layouts)
│   ├── index.html            — Fallback for all content
│   ├── front-page.html       — Static homepage
│   ├── home.html             — Blog index
│   ├── single.html           — Single post
│   ├── single-post.html      — Single post (explicit)
│   ├── page.html             — Static page
│   ├── page-no-title.html    — Page without hero title
│   ├── archive.html          — Archive index
│   ├── author.html           — Author archive
│   ├── category.html         — Category archive
│   ├── tag.html              — Tag archive
│   ├── search.html           — Search results
│   ├── 404.html              — Not found
│   └── woocommerce/
│       ├── single-product.html
│       ├── archive-product.html
│       ├── taxonomy-product-cat.html
│       ├── taxonomy-product-tag.html
│       ├── cart.html
│       ├── checkout.html
│       ├── order-confirmation.html
│       └── my-account.html
│
├── TEMPLATE PARTS (Reusable Sections)
│   ├── header/
│   │   ├── header.html           — Default header
│   │   ├── header-minimal.html   — Minimal header (checkout)
│   │   ├── header-centered.html  — Logo-centered layout
│   │   └── header-sticky.html    — Sticky variant
│   ├── footer/
│   │   ├── footer.html           — Default footer
│   │   ├── footer-minimal.html   — Minimal footer
│   │   └── footer-dark.html      — Dark background footer
│   ├── content/
│   │   ├── content-post.html
│   │   ├── content-page.html
│   │   ├── content-none.html
│   │   └── content-search.html
│   ├── sidebar/
│   │   ├── sidebar-shop.html
│   │   └── sidebar-blog.html
│   └── woocommerce/
│       ├── product-card.html
│       ├── product-gallery.html
│       └── breadcrumbs.html
│
└── PATTERNS (Block Compositions)
    ├── homepage/
    ├── shop/
    ├── blog/
    ├── cta/
    └── general/
```

### Component Ownership Rules

- Templates own page-level layout decisions only.
- Template parts own section-level layout decisions.
- Patterns own content-level compositions.
- No template may embed layout logic that belongs in a pattern.
- No pattern may reference a template or template part by ID.

---

## 4. Folder Structure

```
godhuli/
│
├── assets/
│   ├── css/
│   │   ├── src/                    — Source CSS (pre-build)
│   │   │   ├── base/
│   │   │   │   ├── _reset.css
│   │   │   │   ├── _typography.css
│   │   │   │   └── _accessibility.css
│   │   │   ├── components/
│   │   │   │   ├── _buttons.css
│   │   │   │   ├── _forms.css
│   │   │   │   ├── _cards.css
│   │   │   │   ├── _navigation.css
│   │   │   │   ├── _breadcrumbs.css
│   │   │   │   └── _pagination.css
│   │   │   ├── layout/
│   │   │   │   ├── _grid.css
│   │   │   │   ├── _header.css
│   │   │   │   └── _footer.css
│   │   │   ├── woocommerce/
│   │   │   │   ├── _product-card.css
│   │   │   │   ├── _product-gallery.css
│   │   │   │   ├── _cart.css
│   │   │   │   ├── _checkout.css
│   │   │   │   ├── _my-account.css
│   │   │   │   ├── _notices.css
│   │   │   │   └── _badges.css
│   │   │   ├── utilities/
│   │   │   │   ├── _spacing.css
│   │   │   │   └── _visually-hidden.css
│   │   │   └── main.css            — Entry point, imports all
│   │   └── build/                  — Compiled output (git-ignored)
│   │       ├── main.css
│   │       ├── main.min.css
│   │       └── main.min.css.map
│   │
│   ├── js/
│   │   ├── src/
│   │   │   ├── navigation.js       — Mobile nav, keyboard traps
│   │   │   ├── search.js           — Search modal / inline
│   │   │   ├── cart-sidebar.js     — Mini cart drawer
│   │   │   ├── sticky-header.js    — Scroll-based sticky behavior
│   │   │   ├── product-gallery.js  — Gallery lightbox/zoom
│   │   │   ├── quick-view.js       — Product quick view modal
│   │   │   ├── wishlist.js         — Wishlist toggle (optional)
│   │   │   └── back-to-top.js
│   │   └── build/                  — Compiled output (git-ignored)
│   │
│   ├── fonts/
│   │   └── (self-hosted webfonts, if any)
│   │
│   └── images/
│       ├── placeholder-product.svg
│       ├── placeholder-post.svg
│       └── logo-placeholder.svg
│
├── blocks/                         — Custom Gutenberg blocks
│   ├── product-slider/
│   │   ├── block.json
│   │   ├── edit.js
│   │   ├── save.js
│   │   ├── render.php
│   │   ├── style.css
│   │   └── editor.css
│   ├── mega-menu/
│   ├── product-countdown/
│   ├── testimonial/
│   └── icon-box/
│
├── inc/
│   ├── classes/
│   │   ├── class-godhuli-setup.php
│   │   ├── class-godhuli-enqueue.php
│   │   ├── class-godhuli-blocks.php
│   │   ├── class-godhuli-patterns.php
│   │   ├── class-godhuli-woocommerce.php
│   │   ├── class-godhuli-performance.php
│   │   ├── class-godhuli-security.php
│   │   └── class-godhuli-accessibility.php
│   ├── hooks/
│   │   ├── hooks-header.php
│   │   ├── hooks-footer.php
│   │   ├── hooks-woocommerce.php
│   │   └── hooks-admin.php
│   └── helpers/
│       ├── helper-template.php
│       ├── helper-woocommerce.php
│       └── helper-schema.php
│
├── languages/
│   ├── godhuli.pot
│   └── (locale .po / .mo files)
│
├── parts/
│   ├── header/
│   │   ├── header.html
│   │   ├── header-minimal.html
│   │   ├── header-centered.html
│   │   └── header-sticky.html
│   ├── footer/
│   │   ├── footer.html
│   │   ├── footer-minimal.html
│   │   └── footer-dark.html
│   ├── content/
│   │   ├── content-post.html
│   │   ├── content-page.html
│   │   ├── content-none.html
│   │   └── content-search.html
│   ├── sidebar/
│   │   ├── sidebar-shop.html
│   │   └── sidebar-blog.html
│   └── woocommerce/
│       ├── product-card.html
│       ├── product-gallery.html
│       └── breadcrumbs.html
│
├── patterns/
│   ├── homepage/
│   │   ├── hero-fullwidth.php
│   │   ├── hero-split.php
│   │   ├── featured-categories.php
│   │   ├── featured-products.php
│   │   ├── promo-banner.php
│   │   ├── brand-logos.php
│   │   ├── testimonials-grid.php
│   │   └── newsletter-signup.php
│   ├── shop/
│   │   ├── product-grid-2col.php
│   │   ├── product-grid-3col.php
│   │   ├── product-grid-4col.php
│   │   ├── product-list.php
│   │   └── product-highlight.php
│   ├── blog/
│   │   ├── blog-grid.php
│   │   ├── blog-list.php
│   │   └── blog-featured.php
│   ├── cta/
│   │   ├── cta-simple.php
│   │   ├── cta-with-image.php
│   │   └── cta-fullwidth.php
│   └── general/
│       ├── page-header.php
│       ├── breadcrumb.php
│       └── 404-content.php
│
├── templates/
│   ├── index.html
│   ├── front-page.html
│   ├── home.html
│   ├── single.html
│   ├── single-post.html
│   ├── page.html
│   ├── page-no-title.html
│   ├── archive.html
│   ├── author.html
│   ├── category.html
│   ├── tag.html
│   ├── search.html
│   ├── 404.html
│   └── woocommerce/
│       ├── single-product.html
│       ├── archive-product.html
│       ├── taxonomy-product-cat.html
│       ├── taxonomy-product-tag.html
│       ├── cart.html
│       ├── checkout.html
│       ├── order-confirmation.html
│       └── my-account.html
│
├── .editorconfig
├── .eslintrc.json
├── .phpcs.xml
├── .stylelintrc.json
├── composer.json
├── functions.php
├── godhuli-spec.md               — This file
├── package.json
├── readme.txt
├── screenshot.png
├── style.css                     — Theme header only, no styles
└── theme.json
```

---

## 5. File Structure & Purpose

### Root Files

| File | Purpose |
|---|---|
| `style.css` | WordPress theme header comment only. Zero styles. |
| `functions.php` | Bootstraps the theme. Requires all `inc/classes/` files. No logic here. |
| `theme.json` | Design system tokens, global styles, block settings. Central configuration. |
| `readme.txt` | WordPress.org required readme. |
| `screenshot.png` | Theme preview image (1200×900px). |
| `composer.json` | PHP dependency management (PHPUnit, PHPCS). |
| `package.json` | Node.js build dependencies via `@wordpress/scripts`. |
| `.phpcs.xml` | PHP CodeSniffer ruleset (WordPress + Godhuli overrides). |
| `.eslintrc.json` | JavaScript linting rules. |
| `.stylelintrc.json` | CSS linting rules. |
| `.editorconfig` | Editor whitespace/indent consistency. |

### `inc/classes/` Files

| File | Responsibility |
|---|---|
| `class-godhuli-setup.php` | `after_setup_theme` actions: `add_theme_support`, menu registration, image sizes. |
| `class-godhuli-enqueue.php` | `wp_enqueue_scripts` and `enqueue_block_editor_assets`. Asset versioning. |
| `class-godhuli-blocks.php` | Custom block registration, block categories, block variations. |
| `class-godhuli-patterns.php` | Block pattern registration, pattern categories. |
| `class-godhuli-woocommerce.php` | WooCommerce setup, template overrides, hook modifications. |
| `class-godhuli-performance.php` | Resource hints, lazy loading config, script defer/async logic. |
| `class-godhuli-security.php` | Output escaping utilities, nonce helpers, header hardening. |
| `class-godhuli-accessibility.php` | Skip links, ARIA enhancements, focus management utilities. |

### `inc/hooks/` Files

| File | Responsibility |
|---|---|
| `hooks-header.php` | All `godhuli_header_*` action callbacks. |
| `hooks-footer.php` | All `godhuli_footer_*` action callbacks. |
| `hooks-woocommerce.php` | WooCommerce hook removals and additions. |
| `hooks-admin.php` | Admin-side enqueues and customizations. |

### `inc/helpers/` Files

| File | Responsibility |
|---|---|
| `helper-template.php` | Template utility functions: `get_template_part` wrappers, body classes, post meta output, excerpt, pagination, SVG icons, placeholder images. |
| `helper-woocommerce.php` | WooCommerce helpers: cart count/total/URL, product badge/image/price, stock status, mini-cart HTML, WC page detection. |
| `helper-schema.php` | Schema.org JSON-LD builders: `godhuli_build_schema()` dispatcher, per-context schema assemblers (WebSite, Article, Product stub, BreadcrumbList, WebPage), Organization fragment. Outputs via `wp_head` priority 1. |

---

## 6. Header Architecture

### Header Design System

The header is implemented as a **block template part**, not a PHP-rendered widget area. This makes it fully editable in the Site Editor.

### Header Variants

| Variant | File | Use Case |
|---|---|---|
| Default | `parts/header/header.html` | Standard pages |
| Minimal | `parts/header/header-minimal.html` | Checkout, login |
| Centered | `parts/header/header-centered.html` | Brand-heavy stores |
| Sticky | `parts/header/header-sticky.html` | Long-scroll pages |

### Header Structure (Logical Zones)

```
┌──────────────────────────────────────────────────────────────┐
│  TOPBAR (optional)                                           │
│  [Announcement text] [Phone] [Email] [Social] [Currency]    │
├──────────────────────────────────────────────────────────────┤
│  MAIN HEADER                                                 │
│  [Logo] ─────── [Primary Nav] ─────── [Search][Acct][Cart]  │
├──────────────────────────────────────────────────────────────┤
│  MEGA MENU / NAVIGATION DRAWER (when open)                  │
└──────────────────────────────────────────────────────────────┘
```

### Header Functional Requirements

- Logo: Site Logo block, SVG or raster, with width/height constraints.
- Navigation: Navigation block with mega menu capability via custom block variation.
- Search: Search block or custom modal search triggered by icon button.
- Account: WooCommerce My Account link + login state awareness.
- Cart: WooCommerce Mini Cart block (side drawer behavior via Interactivity API).
- Topbar: Optional row, dismissible via cookie (JS + localstorage).
- Sticky behavior: CSS `position: sticky` with optional JS enhancement for show/hide on scroll direction.

### Header Accessibility Requirements

- `<header>` element with `role="banner"` (implicit via HTML5 `<header>` as top-level).
- Skip-to-content link as first focusable element.
- Mobile navigation: focus trap when open, `aria-expanded` on toggle, `aria-controls` linkage.
- Logo `alt` text managed by WordPress core Site Logo block.

### Mobile Header

- Below `768px`: Collapse primary navigation into hamburger drawer.
- Hamburger: `aria-expanded`, `aria-controls`, `aria-label="Open menu"`.
- Drawer: Full-screen or slide-in panel, overlay with close button and Escape key handling.

---

## 7. Footer Architecture

### Footer Design System

The footer is implemented as a **block template part**, fully editable in the Site Editor.

### Footer Variants

| Variant | File | Use Case |
|---|---|---|
| Default | `parts/footer/footer.html` | Standard pages |
| Minimal | `parts/footer/footer-minimal.html` | Checkout, landing pages |
| Dark | `parts/footer/footer-dark.html` | High contrast stores |

### Footer Structure (Logical Zones)

```
┌──────────────────────────────────────────────────────────────┐
│  FOOTER WIDGETS AREA                                         │
│  [Column 1: Brand/About] [Column 2: Links] [Column 3: Links] │
│  [Column 4: Newsletter / Contact]                           │
├──────────────────────────────────────────────────────────────┤
│  FOOTER BOTTOM BAR                                           │
│  [Copyright] ─────────────────── [Payment Icons] [Social]   │
└──────────────────────────────────────────────────────────────┘
```

### Footer Functional Requirements

- Columns: 1–4 configurable column layouts via Row/Column blocks.
- Payment icons: Static SVG sprites (Visa, Mastercard, PayPal, etc.) — no live payment processing in footer.
- Social links: Social Icons block (core).
- Copyright: Paragraph block with `[year]` dynamic text via Block Bindings API.
- Newsletter: Optional — block pattern with email form, integrates with theme hook `godhuli_newsletter_form`.
- Back-to-top: Button rendered via pattern, animated via Interactivity API.

---

## 8. Homepage Architecture

### Homepage System

The homepage uses the `front-page.html` template, assembled from a curated set of **block patterns**. The homepage is fully editable in the Site Editor.

### Recommended Default Homepage Sections

```
Section 1:  HERO                    — Full-width banner, headline, CTA
Section 2:  FEATURED CATEGORIES     — Category grid (3–4 cols)
Section 3:  FEATURED PRODUCTS       — Product Query Block, 4-up grid
Section 4:  PROMO BANNER            — Full-width promotional strip
Section 5:  BEST SELLERS            — Product Query Block with "best-seller" tag
Section 6:  BRAND LOGOS             — Logo marquee or grid
Section 7:  TESTIMONIALS            — Review/testimonial grid
Section 8:  BLOG PREVIEW            — Latest 3 posts
Section 9:  NEWSLETTER CTA          — Email signup section
```

### Homepage Architecture Rules

- Each section corresponds to one registered block pattern.
- Patterns are composable and individually removable.
- No section is mandatory in the template — the default template pre-populates them, but they can be cleared.
- Hero image is lazy-loaded EXCEPT if marked as LCP candidate (first image is `loading="eager"`).
- All homepage Product Query Blocks use WooCommerce's `woocommerce/product-query` block.

---

## 9. Customization Architecture

### Customization Layers (in priority order)

```
Priority 1 — theme.json defaults
Priority 2 — Child theme theme.json overrides
Priority 3 — Global Styles (Site Editor) user overrides
Priority 4 — Per-block style overrides in Site Editor
Priority 5 — Per-pattern inline style overrides
```

### What theme.json Controls

- Color palette (preset colors with semantic names)
- Typography scale (font families, font sizes, line heights)
- Spacing scale (named spacing values)
- Border radius presets
- Shadow presets
- Layout widths (contentSize, wideSize)
- Block-level default settings
- Element defaults (links, headings, buttons)

### What PHP Customizer Controls

The PHP Customizer (`WP_Customize_Manager`) is used **only** for:

- Store-wide settings not representable in `theme.json` or Site Editor
- Any third-party API key settings (e.g., map API — if integrated)
- Features requiring server-side logic (e.g., custom fonts from a font service)

Customizer usage must be reviewed each sprint and minimized. The goal is zero Customizer dependency in v2.0.

### Child Theme Compatibility

- All PHP functions must check `function_exists()` before declaration, or use a hook-based architecture where child themes unhook and re-hook.
- `theme.json` values in a child theme's `theme.json` are deeply merged by WordPress core. This is the preferred child theme customization path.
- Asset loading uses `get_template_directory_uri()` for parent theme assets and `get_stylesheet_directory_uri()` for child theme assets.
- All hooks are documented in Section 15.

---

## 10. WooCommerce Architecture

### WooCommerce Integration Approach

Godhuli integrates WooCommerce via three mechanisms:

1. **Block Templates** — FSE-compatible WooCommerce block templates in `templates/woocommerce/`.
2. **WooCommerce Blocks** — Using official WooCommerce blocks (Product Query, Cart Block, Checkout Block, Mini Cart, etc.).
3. **Hook Bridge** — PHP hooks in `inc/classes/class-godhuli-woocommerce.php` and `inc/hooks/hooks-woocommerce.php` for behavior that cannot be expressed in blocks.

### WooCommerce Template Map

| WooCommerce Context | Template File | Notes |
|---|---|---|
| Shop archive | `templates/woocommerce/archive-product.html` | Product Query Block |
| Category archive | `templates/woocommerce/taxonomy-product-cat.html` | Inherits archive-product |
| Tag archive | `templates/woocommerce/taxonomy-product-tag.html` | Inherits archive-product |
| Single product | `templates/woocommerce/single-product.html` | WC product blocks |
| Cart | `templates/woocommerce/cart.html` | WooCommerce Cart Block |
| Checkout | `templates/woocommerce/checkout.html` | WooCommerce Checkout Block |
| Order confirmation | `templates/woocommerce/order-confirmation.html` | WC order confirmation block |
| My Account | `templates/woocommerce/my-account.html` | WC My Account block |

### WooCommerce Setup Declaration

`class-godhuli-woocommerce.php` declares:

```
- add_theme_support( 'woocommerce' )
- add_theme_support( 'wc-product-gallery-zoom' )
- add_theme_support( 'wc-product-gallery-lightbox' )
- add_theme_support( 'wc-product-gallery-slider' )
```

### WooCommerce Hook Modifications

**Removals** (hooks removed from default WooCommerce output to allow block-based rendering):

- `woocommerce_before_main_content` — wrapper divs removed (not needed with FSE)
- `woocommerce_after_main_content` — wrapper divs removed
- `woocommerce_sidebar` — sidebar removed (handled via template parts)
- `woocommerce_breadcrumb` — replaced with WooCommerce Breadcrumbs block

**Additions** (theme-specific hooks added):

- `godhuli_product_card_badges` — output sale/new/featured badges on product cards
- `godhuli_before_product_summary` — above product title area
- `godhuli_after_product_summary` — below add-to-cart section
- `godhuli_mini_cart_header` — mini cart drawer header area
- `godhuli_mini_cart_footer` — mini cart drawer footer (totals, checkout button)

### HPOS Compatibility

- All order queries use `wc_get_orders()` — no direct `wp_query` on shop_order post type.
- No direct `get_post_meta()` calls on order IDs — use WooCommerce Order object methods.
- Admin order screens use WooCommerce HPOS admin APIs.

### Product Card Architecture

Product cards (used in grids and sliders) are rendered via WooCommerce's `woocommerce/product-query` block with inner block template. Additional styling is applied via CSS. Custom PHP fallback is not used.

Product card functional elements:

- Product image (lazy loaded, with aspect-ratio CSS to prevent layout shift)
- Product title
- Price (regular and sale)
- Star rating
- Add to cart button
- Quick view trigger (Interactivity API)
- Wishlist toggle (optional feature flag)
- Sale / New / Featured badges

### Mini Cart Architecture

- Trigger: Cart icon in header (WooCommerce Mini Cart block or custom icon button).
- Behavior: Slides in from right as a drawer (CSS transform + Interactivity API).
- Content: Cart items, subtotal, View Cart link, Checkout button.
- Accessibility: Focus trap, `aria-modal`, `role="dialog"`, `aria-label="Shopping cart"`.
- Close: Click outside, X button, Escape key.

### Checkout Architecture

- Uses WooCommerce Checkout Block (not shortcode).
- Minimal header variant (`header-minimal.html`) is applied.
- Minimal footer variant (`footer-minimal.html`) is applied.
- No sidebar on checkout.
- Custom CSS for checkout step indicators and form styling.

---

## 11. Responsive Architecture

### Breakpoint System

Breakpoints are defined as CSS custom properties and replicated in JavaScript constants. They are also declared in `theme.json` under the custom tokens namespace so they are accessible in the editor.

| Name | Value | Context |
|---|---|---|
| `xs` | `< 480px` | Small mobile |
| `sm` | `480px` | Mobile landscape |
| `md` | `768px` | Tablet portrait |
| `lg` | `1024px` | Tablet landscape / small desktop |
| `xl` | `1280px` | Desktop |
| `2xl` | `1536px` | Wide desktop |
| `3xl` | `1920px` | Ultra-wide |

### Layout System

- Content width: `min(100% - 2rem, var(--wp--style--global--content-size))`
- Wide width: `var(--wp--style--global--wide-size)`
- Full width: `100vw`
- Gutters: CSS `gap` on grid containers (not margins on items)
- Columns: CSS Grid with `auto-fill` and `minmax()` for intrinsic responsive grids

### Product Grid Responsive Behavior

| Viewport | Columns |
|---|---|
| `< 480px` | 1 column |
| `480px–767px` | 2 columns |
| `768px–1023px` | 2–3 columns (context-dependent) |
| `1024px+` | 3–4 columns (context-dependent) |

### Mobile-First CSS Rule

All CSS is written mobile-first. Desktop styles override via `@media (min-width: ...)`. No `max-width` media queries are used unless there is a documented exception with a comment.

### Fluid Typography

Font sizes use `clamp()` for fluid scaling between minimum and maximum sizes. The fluid range is defined in `theme.json` under `typography.fluid`.

### Touch Targets

All interactive elements (buttons, links, form controls) have a minimum touch target size of 44×44px per WCAG 2.5.8.

---

## 12. Database Usage

### Theme's Own Database Footprint

The theme stores **no custom database tables**. All persistence is via WordPress standard APIs.

### Options API Usage

| Option Key | Type | Purpose | Autoload |
|---|---|---|---|
| `godhuli_version` | string | Installed version (for upgrade routines) | yes |
| `godhuli_dismissed_notices` | array | Admin notice dismissal state | no |

**Rule:** No option may be created without a corresponding cleanup function on `switch_theme`.

### Transients

| Transient Key | Expiry | Purpose |
|---|---|---|
| `godhuli_product_categories` | 12 hours | Cached category list for mega menu |
| `godhuli_featured_brands` | 6 hours | Cached brand list |

**Rule:** All transients must be cleared on `woocommerce_product_object_updated_props` and `edited_term`.

### Post Meta

The theme reads but does not write arbitrary post meta. WooCommerce product meta is read via WooCommerce API methods, not `get_post_meta()` directly.

### User Meta

No user meta is written by the theme. WooCommerce wishlist functionality (if enabled) defers user meta storage to a WooCommerce extension, not theme code.

---

## 13. Performance Strategy

### Core Web Vitals Targets

| Metric | Target | Threshold |
|---|---|---|
| LCP (Largest Contentful Paint) | < 2.5s | < 4.0s |
| INP (Interaction to Next Paint) | < 200ms | < 500ms |
| CLS (Cumulative Layout Shift) | < 0.1 | < 0.25 |
| FCP (First Contentful Paint) | < 1.8s | — |
| TTFB (Time to First Byte) | < 800ms | — |

### Asset Loading Strategy

| Asset | Strategy |
|---|---|
| Main theme CSS | `<link rel="stylesheet">` in `<head>`, minified |
| WooCommerce CSS | Loaded only on WooCommerce pages |
| Navigation JS | Deferred, loaded on all pages |
| Product gallery JS | Deferred, loaded on single product only |
| Mini cart JS | Deferred, loaded on all pages |
| Quick view JS | Lazy loaded on demand (import()) |
| Block editor CSS | Loaded in editor only |

### Image Optimization

- All `<img>` tags include explicit `width` and `height` attributes to prevent CLS.
- Hero image: `loading="eager"`, `fetchpriority="high"`.
- All other images: `loading="lazy"`.
- AVIF/WebP served via WordPress core's `add_image_support` for `avif`.
- Images use `object-fit: cover` with explicit aspect-ratio containers.
- WordPress `srcset` and `sizes` attributes used on all images.

### JavaScript Strategy

- No jQuery usage in theme JS (WooCommerce may still load jQuery; that is acceptable).
- All custom JS uses native Fetch API, `IntersectionObserver`, and WordPress Interactivity API.
- JS files are code-split per feature (no monolithic bundle).
- Scripts are registered with `defer` attribute by default.
- Only critical interactivity (navigation toggle) may use `async`.

### CSS Strategy

- Critical CSS is not inlined manually (server-side critical CSS extraction is a hosting/caching-plugin concern, documented in the deployment guide).
- CSS is scoped to avoid cascade bleed from WooCommerce styles.
- CSS custom properties are used for all design tokens (no hardcoded values).
- Unused CSS is removed during the build process via PurgeCSS configuration.

### Caching Strategy (Theme-Level)

- No full-page caching is implemented in the theme (delegated to caching plugins: WP Rocket, W3 Total Cache, LiteSpeed Cache).
- Transients are used for expensive PHP computations as documented in Section 12.
- Asset file names include content hashes for cache busting.

### Third-Party Script Management

- No third-party scripts are loaded unconditionally.
- Any required third-party scripts (analytics, chat, maps) are documented as hooks that can be filled by child themes or plugins.
- Godhuli provides a `godhuli_after_body_open` hook for GTM / analytics snippets.

---

## 14. Security Strategy

### PHP Security

| Concern | Approach |
|---|---|
| Output escaping | `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses()` — mandatory at all output points |
| Input sanitization | `sanitize_text_field()`, `absint()`, `wp_unslash()` before any use |
| Nonce verification | All AJAX and form submissions verify a nonce |
| Capability checks | `current_user_can()` before any privileged action |
| SQL queries | `$wpdb->prepare()` for all raw queries; prefer WP_Query |
| File inclusion | No dynamic file includes; no user-supplied path fragments |
| `eval()` | Banned. No usage anywhere in theme. |

### JavaScript Security

- No use of `innerHTML` with unsanitized content. Use `textContent` or DOM methods.
- AJAX nonces passed via `wp_localize_script()` or Interactivity API context.
- No `eval()` or `Function()` constructor.

### HTTP Headers

The theme hooks into `send_headers` to add:

```
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
Referrer-Policy: strict-origin-when-cross-origin
```

**Note:** Content-Security-Policy (CSP) is NOT set by the theme because it requires server-environment awareness. CSP is documented as a deployment requirement.

### File System Security

- No file write operations in the theme.
- Upload handling is delegated to WordPress core and WooCommerce.
- `.htaccess` files in `assets/` directories prevent PHP execution (Apache only; documented for Nginx).

### Dependency Security

- Composer dependencies are pinned to exact versions.
- `npm audit` is run in CI on each pull request.
- No npm packages are bundled in the production theme distribution.

### Sensitive Data

- No API keys are stored in theme code or version control.
- API key storage (if required) uses WordPress encrypted options or environment variables.

---

## 15. Hooks and Filters Plan

### Hook Naming Convention

All theme hooks use the prefix `godhuli_`. Actions use verb-based names. Filters use noun-based names.

```
godhuli_{location}_{action}     — Actions
godhuli_{entity}_{attribute}    — Filters
```

### Action Hooks

#### Global Layout

| Hook | Location | Arguments | Priority |
|---|---|---|---|
| `godhuli_body_open` | After `<body>` | none | 10 |
| `godhuli_before_header` | Before header template part | none | 10 |
| `godhuli_after_header` | After header template part | none | 10 |
| `godhuli_before_footer` | Before footer template part | none | 10 |
| `godhuli_after_footer` | After footer template part | none | 10 |
| `godhuli_before_main_content` | Before `<main>` | none | 10 |
| `godhuli_after_main_content` | After `</main>` | none | 10 |

#### Header

| Hook | Location | Arguments |
|---|---|---|
| `godhuli_topbar_start` | Start of topbar | none |
| `godhuli_topbar_end` | End of topbar | none |
| `godhuli_header_start` | Start of main header | none |
| `godhuli_header_end` | End of main header | none |
| `godhuli_before_navigation` | Before nav block area | none |
| `godhuli_after_navigation` | After nav block area | none |
| `godhuli_header_actions` | Header icon row (search/cart/account) | none |

#### WooCommerce

| Hook | Location | Arguments |
|---|---|---|
| `godhuli_before_product_card` | Before each product card | `$product` (WC_Product) |
| `godhuli_after_product_card` | After each product card | `$product` (WC_Product) |
| `godhuli_product_card_badges` | Product image overlay area | `$product` (WC_Product) |
| `godhuli_before_product_summary` | Before product title | `$product_id` (int) |
| `godhuli_after_product_summary` | After add-to-cart | `$product_id` (int) |
| `godhuli_mini_cart_header` | Top of mini cart drawer | none |
| `godhuli_mini_cart_footer` | Bottom of mini cart drawer | none |
| `godhuli_before_checkout_form` | Before checkout form | none |
| `godhuli_after_checkout_form` | After checkout form | none |

### Filter Hooks

| Filter | Returns | Arguments | Description |
|---|---|---|---|
| `godhuli_header_variant` | string | `$variant, $context` | Override header template part slug |
| `godhuli_footer_variant` | string | `$variant, $context` | Override footer template part slug |
| `godhuli_product_card_image_size` | string | `$size, $product` | Control image size used in cards |
| `godhuli_product_grid_columns` | int | `$columns, $context` | Filter product grid column count |
| `godhuli_breadcrumb_args` | array | `$args` | Modify breadcrumb display arguments |
| `godhuli_mini_cart_fragment_args` | array | `$args` | Modify mini cart AJAX fragment data |
| `godhuli_social_links` | array | `$links` | Override social link configuration |
| `godhuli_payment_icons` | array | `$icons` | Override footer payment icons |
| `godhuli_enqueue_styles` | bool | `$enqueue, $handle` | Conditionally disable specific stylesheets |
| `godhuli_schema_markup` | array | `$schema, $context` | Modify Schema.org markup output |

### WooCommerce Hook Modifications

All WooCommerce hook changes are in `inc/hooks/hooks-woocommerce.php`. Each removal is documented with a comment explaining why the hook was removed and what replaces it.

---

## 16. Dependencies and Libraries

### Required WordPress Plugins

| Plugin | Version Minimum | Why Required |
|---|---|---|
| WooCommerce | 10.7.0 | Core eCommerce functionality |

### Optional / Recommended Plugins

These plugins are compatible and enhance the theme but are not required:

| Plugin | Purpose |
|---|---|
| Yoast SEO / RankMath | Enhanced SEO (theme provides basic schema) |
| WooCommerce Subscriptions | Subscription products |
| WooCommerce Memberships | Membership-gated content |
| Contact Form 7 / Gravity Forms | Contact forms |
| WP Super Cache / WP Rocket | Full-page caching |
| Smush / ShortPixel | Image optimization |

### PHP Development Dependencies (Composer)

| Package | Purpose |
|---|---|
| `wp-coding-standards/wpcs` | WordPress PHP coding standards |
| `phpcompatibility/php-compatibility` | PHP version compatibility checks |
| `phpunit/phpunit` | Unit testing |
| `brain/monkey` | WordPress function mocking for tests |

### JavaScript Build Dependencies (npm / `@wordpress/scripts`)

| Package | Purpose |
|---|---|
| `@wordpress/scripts` | Build pipeline (webpack, babel, eslint) |
| `@wordpress/blocks` | Block registration utilities |
| `@wordpress/interactivity` | Interactivity API for client-side behavior |
| `@wordpress/i18n` | JavaScript internationalization |
| `@wordpress/dom-ready` | DOM ready utility |

### JavaScript Runtime Dependencies

**Zero external JavaScript runtime libraries** are loaded on the frontend. All functionality uses:

- WordPress Interactivity API (bundled with WordPress 7.x)
- Native browser APIs (Fetch, IntersectionObserver, ResizeObserver, matchMedia)

### CSS Dependencies

**Zero CSS frameworks** are bundled. Godhuli uses:

- Custom CSS with CSS custom properties
- Design tokens from `theme.json`
- A minimal CSS reset (based on `@wordpress/base-styles` reset patterns, not imported as a dependency)

### Font Strategy

- **Default:** System font stack (`system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif`)
- **Optional:** Google Fonts or Bunny Fonts loaded via WordPress Font Library (core, WordPress 6.5+)
- **Self-hosted fonts:** If used, stored in `assets/fonts/` with `font-display: swap`
- **Decision Pending:** Final font selection is a design decision for Phase 2.

---

## 17. Development Roadmap

### Phase 1 — Foundation (Weeks 1–3)

- [ ] Repository setup, `.editorconfig`, `.phpcs.xml`, `composer.json`, `package.json`
- [ ] `style.css` (header only), `functions.php` (bootstrap only)
- [ ] `theme.json` v1 — color palette, typography scale, spacing scale, layout widths
- [ ] `class-godhuli-setup.php` — theme supports, image sizes, menu registration
- [ ] `class-godhuli-enqueue.php` — basic CSS/JS registration
- [ ] `class-godhuli-security.php` — header hooks, nonce helpers
- [ ] Base `templates/index.html`
- [ ] Base template parts: `parts/header/header.html`, `parts/footer/footer.html`
- [ ] Base CSS: reset, typography, buttons, forms
- [ ] CI pipeline setup (GitHub Actions: PHPCS, ESLint, PHPUnit)

### Phase 2 — Design System (Weeks 4–5)

- [ ] Full `theme.json` — all tokens finalized
- [ ] Complete CSS design system (all `assets/css/src/` files)
- [ ] All template parts (all header/footer variants)
- [ ] All base templates (non-WooCommerce)
- [ ] `class-godhuli-accessibility.php` — skip links, ARIA
- [ ] Responsive CSS implementation

### Phase 3 — Block Patterns & Homepage (Weeks 6–7)

- [ ] `class-godhuli-patterns.php` — pattern registration
- [ ] All `patterns/homepage/*.php`
- [ ] All `patterns/general/*.php`
- [ ] `front-page.html` template using homepage patterns
- [ ] `class-godhuli-blocks.php` — custom block scaffolding
- [ ] Custom blocks: `icon-box`, `testimonial`

### Phase 4 — WooCommerce Integration (Weeks 8–10)

- [ ] `class-godhuli-woocommerce.php` — WooCommerce setup and hook bridge
- [ ] `inc/hooks/hooks-woocommerce.php` — all hook modifications
- [ ] All `templates/woocommerce/*.html`
- [ ] All `patterns/shop/*.php`
- [ ] WooCommerce CSS (`assets/css/src/woocommerce/`)
- [ ] Mini cart drawer (JS + Interactivity API)
- [ ] Product gallery enhancements
- [ ] Quick view modal

### Phase 5 — Advanced Custom Blocks (Weeks 11–12)

- [ ] `blocks/mega-menu/`
- [ ] `blocks/product-slider/`
- [ ] `blocks/product-countdown/`

### Phase 6 — Performance & SEO (Week 13)

- [ ] Schema.org markup via `godhuli_schema_markup` filter
- [ ] `class-godhuli-performance.php` — resource hints, prefetch
- [ ] Asset build optimization (PurgeCSS, minification)
- [ ] Core Web Vitals audit and remediation

### Phase 7 — Accessibility & QA (Week 14)

- [ ] Full WCAG 2.2 Level AA audit
- [ ] Screen reader testing (NVDA, VoiceOver)
- [ ] Keyboard navigation audit
- [ ] RTL stylesheet (`rtl.css`) generation
- [ ] Cross-browser testing (Chrome, Firefox, Safari, Edge)
- [ ] WooCommerce compatibility testing

### Phase 8 — Documentation & Release (Week 15)

- [ ] Child theme starter package
- [ ] Developer documentation
- [ ] `readme.txt` finalization
- [ ] Version tagging and changelog
- [ ] Screenshot and demo content

---

## 18. Design System Decisions

> **Token Authority:** This section defines the resolved global design language for Godhuli. Every visual value used in `theme.json`, CSS files, FSE templates, header/footer builder, homepage sections, WooCommerce components, and responsive layouts must trace back to a token defined here. No visual value may be introduced in implementation without first being documented in this section.

---

### Design Philosophy

#### Style Direction

| Property | Decision |
|---|---|
| Visual style | Modern, premium, clean |
| Layout character | Compact eCommerce — minimal vertical space waste |
| Loading priority | Fast-loading, performance-first |
| Readability | High contrast, balanced white space |
| Motion | Soft shadows, subtle animations only |
| Overall tone | Professional |

#### Layout Character Principles

| Principle | Detail |
|---|---|
| Information density | Compact — no unnecessary vertical padding |
| Visual hierarchy | Clear, deliberate, consistent throughout |
| Interactive targets | Large clickable and tappable areas (44×44px minimum) |
| Spacing rhythm | Consistent named-scale spacing only |
| Development approach | Mobile-first |

---

### Color System

Colors are registered in `theme.json` under `settings.color.palette`. WordPress automatically generates `--wp--preset--color--{slug}` for each entry. All CSS must reference the generated variable — never a raw hex value.

**Status: D-1 RESOLVED.** Hex values are defined below and supersede the previous "Decision Pending" placeholder.

#### Brand Colors

| Token Name | Value | Slug | Generated CSS Variable | Use Case |
|---|---|---|---|---|
| Primary | `#2D7CC4` | `primary` | `--wp--preset--color--primary` | Primary actions, links, focus rings |
| Primary Hover | `#2569A6` | `primary-hover` | `--wp--preset--color--primary-hover` | Hover state on primary elements |
| Primary Active | `#1E578A` | `primary-active` | `--wp--preset--color--primary-active` | Active/pressed state on primary elements |
| Secondary | `#0F2942` | `secondary` | `--wp--preset--color--secondary` | Dark brand anchors, headings, footer background |
| Secondary Hover | `#1A3856` | `secondary-hover` | `--wp--preset--color--secondary-hover` | Hover state on secondary elements |
| Accent | `#F4A940` | `accent` | `--wp--preset--color--accent` | Highlights, promotional badges, star ratings |
| Success | `#22A06B` | `success` | `--wp--preset--color--success` | Confirmed states, Featured badge |
| Warning | `#E9A23B` | `warning` | `--wp--preset--color--warning` | Warning states, caution notices |
| Error | `#DC4C4C` | `error` | `--wp--preset--color--error` | Errors, sale badges, discount prices |
| Info | `#3B82F6` | `info` | `--wp--preset--color--info` | Informational notices |

#### Neutral Colors

| Token Name | Value | Slug | Generated CSS Variable | Use Case |
|---|---|---|---|---|
| White | `#FFFFFF` | `white` | `--wp--preset--color--white` | Pure white surfaces, text on dark backgrounds |
| Background | `#F7FAFC` | `background` | `--wp--preset--color--background` | Page background |
| Surface | `#FFFFFF` | `surface` | `--wp--preset--color--surface` | Card and component backgrounds |
| Surface Secondary | `#F0F5F9` | `surface-secondary` | `--wp--preset--color--surface-secondary` | Alternate section backgrounds |
| Border | `#D8E2EC` | `border` | `--wp--preset--color--border` | Standard input and container borders |
| Divider | `#C8D4DF` | `divider` | `--wp--preset--color--divider` | Subtle dividers between elements |
| Text Primary | `#172A3A` | `text-primary` | `--wp--preset--color--text-primary` | Main body text |
| Text Secondary | `#4B6072` | `text-secondary` | `--wp--preset--color--text-secondary` | Supporting and muted text |
| Text Tertiary | `#738496` | `text-tertiary` | `--wp--preset--color--text-tertiary` | Placeholder text, captions |
| Disabled | `#A5B3C0` | `disabled` | `--wp--preset--color--disabled` | Disabled control states |

#### Dark Mode Tokens

| Token Name | Value | Slug | Generated CSS Variable | Use Case |
|---|---|---|---|---|
| Dark Background | `#0B1622` | `dark-background` | `--wp--preset--color--dark-background` | Dark mode page background |
| Dark Surface | `#132333` | `dark-surface` | `--wp--preset--color--dark-surface` | Dark mode card and component surfaces |
| Dark Border | `#294154` | `dark-border` | `--wp--preset--color--dark-border` | Dark mode borders |
| Dark Text Primary | `#F8FAFC` | `dark-text-primary` | `--wp--preset--color--dark-text-primary` | Dark mode primary text |
| Dark Text Secondary | `#D5E0EA` | `dark-text-secondary` | `--wp--preset--color--dark-text-secondary` | Dark mode secondary text |

#### UI Support & Badge Colors

Badge and UI support colors are semantic aliases of existing brand tokens. No new hex values are introduced for these roles.

| Token Name | Alias Of | Hex Value | Use Case |
|---|---|---|---|
| Badge New | `primary` | `#2D7CC4` | "New" product badge background |
| Badge Sale | `error` | `#DC4C4C` | "Sale" product badge background |
| Badge Hot | `accent` | `#F4A940` | "Hot" product badge background |
| Badge Featured | `success` | `#22A06B` | "Featured" product badge background |
| Rating Star | `accent` | `#F4A940` | Star rating fill colour |
| Price Highlight | `primary` | `#2D7CC4` | Regular price emphasis |
| Discount Price | `error` | `#DC4C4C` | Sale / discounted price display |

#### Gradient Tokens

Gradients are defined as CSS custom properties on `:root`. They are not registered in `theme.json` (which does not support gradient custom properties). Declared in `assets/css/src/base/_reset.css`.

| Token Name | CSS Variable | Value | Use Case |
|---|---|---|---|
| Primary Gradient | `--godhuli-gradient-primary` | `linear-gradient(135deg, #2D7CC4 0%, #3D92DE 100%)` | Button fills, section accents |
| Hero Gradient | `--godhuli-gradient-hero` | `linear-gradient(135deg, #0F2942 0%, #2D7CC4 100%)` | Hero section image overlays |
| Accent Gradient | `--godhuli-gradient-accent` | `linear-gradient(135deg, #F4A940 0%, #F8C15C 100%)` | Promotional banners, highlights |

---

### Typography System

**Status: D-2 RESOLVED.** Font family is Inter with system sans-serif fallback.

#### Font Families

Registered in `theme.json` under `settings.typography.fontFamilies`.

| Role | Family Stack | Slug | Generated CSS Variable |
|---|---|---|---|
| Heading | `Inter, sans-serif` | `heading` | `--wp--preset--font-family--heading` |
| Body | `Inter, sans-serif` | `body` | `--wp--preset--font-family--body` |

**Note:** D-3 (loading mechanism — WordPress Font Library vs. self-hosted) remains pending. `@font-face` declaration or Font Library registration is deferred until D-3 is resolved. See §29 deferred decisions.

#### Font Size Scale

Defined in `theme.json` under `settings.typography.fontSizes`. Fluid variants use `clamp()`. Base ratio: 1.25.

| Token | Slug | Value | Generated CSS Variable | Use Case |
|---|---|---|---|---|
| Small | `sm` | `14px` | `--wp--preset--font-size--sm` | Labels, captions, fine print |
| Base | `base` | `16px` | `--wp--preset--font-size--base` | Default body text |
| Large | `lg` | `18px` | `--wp--preset--font-size--lg` | Large body, lead paragraphs |
| XL | `xl` | `20px` | `--wp--preset--font-size--xl` | Subheadings |
| 2XL | `2xl` | `24px` | `--wp--preset--font-size--2xl` | H4-level headings |
| 3XL | `3xl` | `30px` | `--wp--preset--font-size--3xl` | H3-level headings |
| 4XL | `4xl` | `36px` | `--wp--preset--font-size--4xl` | H2-level headings |
| 5XL | `5xl` | `48px` | `--wp--preset--font-size--5xl` | H1-level headings, display |

#### Font Weight System

Defined as CSS custom properties on `:root` in `assets/css/src/base/_typography.css`.

| Token | CSS Variable | Value | Use Case |
|---|---|---|---|
| Light | `--godhuli-font-weight-light` | `300` | Decorative, large display text |
| Regular | `--godhuli-font-weight-regular` | `400` | Default body text |
| Medium | `--godhuli-font-weight-medium` | `500` | Button labels, UI emphasis |
| SemiBold | `--godhuli-font-weight-semibold` | `600` | Subheadings, card titles, prices |
| Bold | `--godhuli-font-weight-bold` | `700` | Section headings |
| ExtraBold | `--godhuli-font-weight-extrabold` | `800` | Hero headlines, display text |

#### Line Heights

| Token | CSS Variable | Value | Use Case |
|---|---|---|---|
| Tight | `--godhuli-line-height-tight` | `1.2` | Headings, large display text |
| Normal | `--godhuli-line-height-normal` | `1.5` | Default body text |
| Relaxed | `--godhuli-line-height-relaxed` | `1.8` | Long-form reading content |

#### Letter Spacing

| Token | CSS Variable | Value | Use Case |
|---|---|---|---|
| Tight | `--godhuli-letter-spacing-tight` | `-0.02em` | Large headings, display text |
| Normal | `--godhuli-letter-spacing-normal` | `0` | Default body text |
| Wide | `--godhuli-letter-spacing-wide` | `0.02em` | Uppercase labels, badge text |

---

### Spacing System

Base unit: `4px`. Named tokens are defined in `theme.json` under `settings.spacing.spacingSizes`. All layout and component spacing must reference a named token — no arbitrary pixel values in implementation.

**Reconciliation note:** The previous numeric scale (`1–32`) is superseded by the named token system below as the canonical design language. The numeric scale remains available as fine-grained CSS utility references where intermediate values are required, but it does not constitute a design token.

#### Named Spacing Tokens

| Token | Slug | Value | Generated CSS Variable | Use Case |
|---|---|---|---|---|
| XS | `xs` | `4px` | `--wp--preset--spacing--xs` | Icon padding, micro gaps |
| SM | `sm` | `8px` | `--wp--preset--spacing--sm` | Compact element gaps |
| MD | `md` | `16px` | `--wp--preset--spacing--md` | Default element gap, card padding |
| LG | `lg` | `24px` | `--wp--preset--spacing--lg` | Section gaps, card content padding |
| XL | `xl` | `32px` | `--wp--preset--spacing--xl` | Large component spacing |
| 2XL | `2xl` | `48px` | `--wp--preset--spacing--2xl` | Section padding, footer padding |
| 3XL | `3xl` | `64px` | `--wp--preset--spacing--3xl` | Large section vertical gaps |
| 4XL | `4xl` | `80px` | `--wp--preset--spacing--4xl` | Maximum section vertical padding |

#### Section Vertical Spacing

| Viewport | Value | Nearest Token |
|---|---|---|
| Desktop | `48px` | `2xl` |
| Tablet | `40px` | Between `xl` (32px) and `2xl` (48px) — use `40px` explicitly |
| Mobile | `32px` | `xl` |

#### Element Gap Defaults

| Context | Value | Token |
|---|---|---|
| Default gap | `16px` | `md` |
| Compact gap | `8px` | `sm` |
| Large gap | `24px` | `lg` |

---

### Layout System

#### Container & Content Widths

| Token | Value | CSS Variable | Purpose |
|---|---|---|---|
| Container Width | `1440px` | `--godhuli-layout-container` | Outer page boundary |
| Content Width | `1200px` | `--wp--style--global--content-size` | Main readable content column |
| Sidebar Width | `300px` | `--godhuli-layout-sidebar` | Shop and blog sidebar |
| Wide Width | Derived | `--wp--style--global--wide-size` | Wide-aligned blocks, set in `theme.json` |

#### Grid Columns

| Viewport | Columns |
|---|---|
| Desktop (`1024px+`) | 12 |
| Tablet (`768px–1023px`) | 8 |
| Mobile (`0–767px`) | 4 |

#### Design Tier Breakpoints

The full 7-point CSS breakpoint map (defined in §11) governs CSS implementation. Three semantic tiers define the design language used in token documentation:

| Design Tier | Range | CSS Breakpoints Spanned |
|---|---|---|
| Mobile | `0–767px` | `xs` (< 480px), `sm` (480px) |
| Tablet | `768px–1023px` | `md` (768px) |
| Desktop | `1024px+` | `lg` (1024px), `xl` (1280px), `2xl` (1536px), `3xl` (1920px) |

---

### Border Radius System

Defined in `theme.json` under `settings.custom.borderRadius` and referenced via CSS custom properties declared in `assets/css/src/base/_reset.css`.

**Updated values:** `xl` is changed from the previous `24px` to `16px`. `full` is renamed to `round` with value `999px` (functionally equivalent to the prior `9999px`).

#### Radius Scale

| Token | Slug | Value | CSS Variable | Use Case |
|---|---|---|---|---|
| None | `none` | `0px` | `--godhuli-border-radius-none` | Sharp corners, table cells |
| Small | `sm` | `4px` | `--godhuli-border-radius-sm` | Tags, small inline badges |
| Medium | `md` | `8px` | `--godhuli-border-radius-md` | Inputs, buttons, cards (default) |
| Large | `lg` | `12px` | `--godhuli-border-radius-lg` | Product cards, modals, drawers |
| XL | `xl` | `16px` | `--godhuli-border-radius-xl` | Hero sections, large containers |
| Round | `round` | `999px` | `--godhuli-border-radius-round` | Pills, avatar circles, badge labels |

#### Component Radius Defaults

| Component | Token | Value |
|---|---|---|
| Default (all elements) | `md` | `8px` |
| Buttons | `md` | `8px` |
| Form inputs | `md` | `8px` |
| Product cards | `lg` | `12px` |
| Badges | `round` | `999px` |

---

### Shadow System

Defined as CSS custom properties on `:root` in `assets/css/src/base/_reset.css`.

**Updated naming:** Previous tokens (`sm`, `base`, `md`, `lg`, `xl`, `inner`) are replaced by the four tokens below, which include resolved values. The previous names are deprecated.

| Token | CSS Variable | Value | Use Case |
|---|---|---|---|
| SM | `--godhuli-shadow-sm` | `0 1px 2px rgba(0,0,0,0.05)` | Cards at rest, subtle elevation |
| MD | `--godhuli-shadow-md` | `0 4px 8px rgba(0,0,0,0.08)` | Dropdowns, popovers, tooltips |
| LG | `--godhuli-shadow-lg` | `0 8px 24px rgba(0,0,0,0.12)` | Modals, drawers, overlays |
| Hover | `--godhuli-shadow-hover` | `0 12px 30px rgba(0,0,0,0.15)` | Card hover lift effect |

---

### Animation System

Defined as CSS custom properties on `:root` in `assets/css/src/base/_reset.css`.

#### Duration Tokens

| Token | CSS Variable | Value | Use Case |
|---|---|---|---|
| Fast | `--godhuli-duration-fast` | `150ms` | Colour changes, icon toggles, micro-interactions |
| Normal | `--godhuli-duration-normal` | `250ms` | Standard hover and focus transitions |
| Slow | `--godhuli-duration-slow` | `350ms` | Drawer slides, modal opens |

#### Easing Token

| Token | CSS Variable | Value | Use Case |
|---|---|---|---|
| Default | `--godhuli-easing-default` | `ease-in-out` | All standard transitions |

#### Animation Rules

- Hover animations use subtle CSS `transform` (e.g., `translateY(-2px)`) combined with a shadow transition only.
- Maximum animation duration: `500ms`. No animation may exceed this value.
- Excessive or distracting motion is prohibited.
- All animated elements must respect `prefers-reduced-motion: reduce`.

---

### Button System

| Property | Value | Token Reference |
|---|---|---|
| Primary style | Filled — background: `primary`, text: `white` | `--wp--preset--color--primary` |
| Secondary style | Outline — border: `primary`, text: `primary` | `--wp--preset--color--primary` |
| Minimum height | `44px` | WCAG 2.5.8 touch target minimum (see §11) |
| Padding | `14px 24px` | Vertical between `sm` and `md`; horizontal: `lg` |
| Font weight | Medium | `--godhuli-font-weight-medium` (`500`) |
| Border radius | `md` | `--godhuli-border-radius-md` (`8px`) |
| Hover transition | Colour shift + shadow | `--godhuli-duration-normal`, `--godhuli-shadow-md` |

---

### Product Card System

| Property | Value | Token Reference |
|---|---|---|
| Card style | Clean minimal — no heavy borders | `--godhuli-shadow-sm` at rest |
| Image aspect ratio | `1:1` | `aspect-ratio: 1 / 1` in CSS |
| Hover effect | Subtle upward lift | `--godhuli-shadow-hover` + `translateY(-2px)` |
| Content alignment | Left | — |
| Card padding | `16px` | `--wp--preset--spacing--md` |
| Card border radius | `lg` | `--godhuli-border-radius-lg` (`12px`) |
| Badge border radius | `round` | `--godhuli-border-radius-round` (`999px`) |

---

### Header System Tokens

| Property | Value | CSS Variable |
|---|---|---|
| Desktop height | `80px` | `--godhuli-header-height-desktop` |
| Tablet height | `72px` | `--godhuli-header-height-tablet` |
| Mobile height | `64px` | `--godhuli-header-height-mobile` |
| Sticky header | Enabled | Controlled via CSS `position: sticky` + JS enhancement |
| Transparent header | Supported | Variant body class applied per template |

---

### Footer System Tokens

| Property | Value | Token Reference | CSS Variable |
|---|---|---|---|
| Background | `#0F2942` | `secondary` | `--wp--preset--color--secondary` |
| Text | `#FFFFFF` | `white` | `--wp--preset--color--white` |
| Section padding | `48px` | `2xl` | `--wp--preset--spacing--2xl` |

---

### Token Implementation Rules

The following rules are binding across all implementation phases. Violations must be caught in code review and PHPCS/Stylelint checks.

1. **No hardcoded colours.** Every colour in CSS, block HTML, and `theme.json` must reference a token slug or generated CSS variable. Raw hex values are prohibited in implementation files.
2. **No hardcoded typography values.** Font size, weight, line height, and letter spacing must reference a defined token CSS variable.
3. **No hardcoded spacing values.** Margin, padding, and gap values must reference a named spacing token via `--wp--preset--spacing--{slug}` or the equivalent custom property.
4. **Use the correct variable type.**
   - Colours (palette) → `var(--wp--preset--color--{slug})`
   - Font sizes → `var(--wp--preset--font-size--{slug})`
   - Spacing → `var(--wp--preset--spacing--{slug})`
   - Gradients, shadows, durations, weights → `var(--godhuli-{category}-{token})`
5. **Document before implementing.** Any new visual value not covered by an existing token must be added to this section and approved before it appears in any implementation file.
6. **Responsive coverage required.** Every configurable token (typography, spacing, layout) must support all three design tiers — Mobile, Tablet, Desktop — per §24 Responsive System Rules.

---

## 19. Customization System Rules

1. **Rule C-1:** All design token customization must be achievable via Global Styles in the Site Editor. No token may require PHP customizer access for basic modification.

2. **Rule C-2:** Color palette changes propagate automatically to all blocks via CSS custom properties. No manual CSS overrides are needed for color theme changes.

3. **Rule C-3:** `theme.json` is the single source of truth for design tokens. Values must not be duplicated in CSS files — CSS files reference CSS custom properties only.

4. **Rule C-4:** Child themes override design tokens by providing a `theme.json` with only changed values. Deep merge is handled by WordPress core. Child theme `theme.json` must not duplicate unchanged values.

5. **Rule C-5:** PHP-level customization (customizer, plugin integration) must use the `godhuli_*` action and filter hooks documented in Section 15. Modifying `functions.php` directly is not required for any standard customization.

6. **Rule C-6:** Template parts may be overridden in a child theme by placing the same file path under the child theme directory. Child theme template parts completely replace (not extend) parent template parts.

7. **Rule C-7:** Block patterns in child themes override parent patterns of the same slug. Child themes may deregister parent patterns using `unregister_block_pattern()`.

8. **Rule C-8:** Custom CSS added via Site Editor's Additional CSS or child theme `style.css` is the supported method for CSS-level overrides. Theme CSS uses sufficient specificity to be overridable by single-class selectors.

9. **Rule C-9:** Where a final design token value has not yet been approved (see deferred decisions D-1, D-2, D-3 in §29), use a clearly named placeholder design token. Placeholder token values must be identifiable by a `PLACEHOLDER_` prefix in source files (e.g., `PLACEHOLDER_COLOR_PRIMARY`) and replaced before the phase deadline of the relevant deferred decision. Placeholder tokens must never ship to a production environment.

---

## 20. Header Builder Rules

1. **Rule H-1:** The header is a block template part. It is edited in the Site Editor under Patterns > Template Parts.

2. **Rule H-2:** Four header variants are pre-built as separate template parts. Switching between variants replaces the header template part.

3. **Rule H-3:** The variant used on WooCommerce Checkout and Cart pages must always be `header-minimal.html`. This is enforced via the `godhuli_header_variant` filter, not via the Site Editor.

4. **Rule H-4:** The sticky header behavior is CSS-first (`position: sticky`). JavaScript enhancement (show/hide on scroll direction) is opt-in via a body class toggled by a Customizer setting or block attribute.

5. **Rule H-5:** The topbar (announcement bar) is a separate Row block at the top of the header template part. It can be deleted by the user in the Site Editor to remove it entirely. Its dismiss functionality requires JavaScript.

6. **Rule H-6:** The cart icon and account icon are always present in the header. Their visibility on specific page types may be controlled via CSS, not by removing them from the template part.

7. **Rule H-7:** Navigation depth is unlimited in data, but the mega menu block only renders up to 2 levels. Third-level items are accessible but not displayed in the mega menu flyout.

---

## 21. Footer Builder Rules

1. **Rule F-1:** The footer is a block template part, edited in the Site Editor.

2. **Rule F-2:** Three footer variants are pre-built. Switching between variants is done in the Site Editor.

3. **Rule F-3:** The footer widget areas are implemented as Column blocks inside the footer template part. Column count and width are adjustable in the Site Editor.

4. **Rule F-4:** The copyright year is rendered as dynamic content using the WordPress Block Bindings API, bound to the current year. This must not be a hardcoded string.

5. **Rule F-5:** Payment icons are a static SVG set delivered as a block pattern. They do not reflect the store's actual active payment methods. The store owner is responsible for keeping payment icons accurate.

6. **Rule F-6:** The minimal footer variant (`footer-minimal.html`) is automatically applied on Checkout and Order Confirmation pages via the `godhuli_footer_variant` filter.

---

## 22. Homepage System Rules

1. **Rule HP-1:** The homepage template (`front-page.html`) ships with pre-populated block patterns as default content. These patterns are editable in the Site Editor.

2. **Rule HP-2:** Each homepage section corresponds to exactly one registered block pattern. Patterns are composable units.

3. **Rule HP-3:** The hero section is the first element and its primary image must have `loading="eager"` and `fetchpriority="high"` to optimize LCP.

4. **Rule HP-4:** Product grids on the homepage use the `woocommerce/product-query` block. Manual product curation (selecting specific products) is supported via WooCommerce block filtering controls.

5. **Rule HP-5:** The homepage must function correctly when any individual section is deleted by the user. No section may be a dependency of another.

6. **Rule HP-6:** Homepage section patterns must be available in the Pattern Library so users can re-add removed sections.

---

## 23. WooCommerce Integration Rules

1. **Rule WC-1:** All WooCommerce templates use block templates (`.html` files in `templates/woocommerce/`). No PHP template overrides in `woocommerce/` directory.

2. **Rule WC-2:** `add_theme_support( 'woocommerce' )` must be declared before WooCommerce initializes. This is in `class-godhuli-setup.php` hooked to `after_setup_theme`.

3. **Rule WC-3:** WooCommerce hook removals must be documented with a comment explaining the removal reason and the replacement mechanism.

4. **Rule WC-4:** All order data access uses WooCommerce Order object APIs. Direct `get_post_meta()` on order IDs is prohibited.

5. **Rule WC-5:** The mini cart uses WooCommerce's standard AJAX cart fragment system. Custom cart calculation logic in the theme is prohibited.

6. **Rule WC-6:** The Checkout page must use the WooCommerce Checkout Block. Shortcode-based checkout (`[woocommerce_checkout]`) is not supported.

7. **Rule WC-7:** WooCommerce notices (success, error, info) inherit styles from the theme's alert/notice CSS component. WooCommerce default notice CSS may be partially dequeued if themes notices fully replace them.

8. **Rule WC-8:** Product image gallery enhancements (zoom, lightbox) are implemented via WooCommerce's built-in theme support declarations, not via third-party libraries.

9. **Rule WC-9:** The theme does not implement its own wishlist system. Wishlist functionality is delegated to a compatible WooCommerce plugin (e.g., TI WooCommerce Wishlist). The theme provides the `godhuli_product_card_badges` hook for plugins to inject a wishlist button.

10. **Rule WC-10:** All WooCommerce CSS is loaded conditionally — only on WooCommerce pages. This is enforced in `class-godhuli-enqueue.php` using `is_woocommerce()`, `is_cart()`, `is_checkout()`, and `is_account_page()`.

---

## 24. Responsive System Rules

1. **Rule R-1:** All CSS is written mobile-first. Base styles target the smallest viewport. Larger viewports are addressed with `@media (min-width: ...)` queries.

2. **Rule R-2:** `max-width` media queries are prohibited except in documented exceptions (each exception must have an inline comment explaining why).

3. **Rule R-3:** Breakpoint values match the system defined in Section 11. No ad-hoc breakpoint values may be used.

4. **Rule R-4:** Product grids use CSS Grid with `auto-fill` and `minmax()` for intrinsic responsiveness where possible, reducing explicit breakpoint overrides.

5. **Rule R-5:** All touch targets are a minimum of 44×44px. This applies to buttons, links, form controls, and icon-only controls.

6. **Rule R-6:** The mobile navigation drawer must be tested with keyboard-only navigation, screen readers, and touch devices before each release.

7. **Rule R-7:** Responsive images use WordPress `srcset` and `sizes` attributes. Godhuli defines custom image sizes appropriate for product cards, hero images, and blog thumbnails in `class-godhuli-setup.php`.

8. **Rule R-8:** No horizontal scrollbar is permitted at any breakpoint. Overflowing content must be clipped or contained.

---

## 25. Performance Rules

1. **Rule P-1:** The hero image (first above-the-fold image) must always have `loading="eager"` and `fetchpriority="high"`. All other images default to `loading="lazy"`.

2. **Rule P-2:** No render-blocking JavaScript is permitted. All `<script>` tags must have `defer` or `async`. Scripts added to `wp_enqueue_scripts` must use the `defer` strategy.

3. **Rule P-3:** WooCommerce CSS (`assets/css/build/woocommerce.min.css`) is enqueued only on WooCommerce-related pages. General theme CSS does not include WooCommerce styles.

4. **Rule P-4:** No Google Fonts or external font requests are made without explicit user opt-in. Default typography uses the system font stack.

5. **Rule P-5:** All JavaScript files are code-split by feature. No single JavaScript bundle may exceed 30KB (gzipped) unless documented and justified.

6. **Rule P-6:** CSS custom properties are used for all design tokens. No inline style attributes with hardcoded values are permitted in HTML templates.

7. **Rule P-7:** Transients are used for any PHP computation that queries the database more than once per page load. Transient keys follow the naming convention `godhuli_{description}`.

8. **Rule P-8:** The `woocommerce_enqueue_styles` filter may be used to dequeue unused WooCommerce stylesheets if the theme fully replaces their functionality.

9. **Rule P-9:** Each custom block's editor stylesheet (`editor.css`) is loaded only in the block editor, not on the frontend.

10. **Rule P-10:** A performance budget check is run as part of CI. Any PR that increases the main CSS bundle by more than 5KB (unminified) or the main JS bundle by more than 10KB (unminified) requires documented justification.

---

## 26. Security Rules

1. **Rule S-1:** Every output to the HTML document must pass through an appropriate escaping function. No exceptions. The correct function depends on context:
   - HTML content: `esc_html()`
   - HTML attributes: `esc_attr()`
   - URLs: `esc_url()`
   - JavaScript strings: `esc_js()`
   - Rich HTML: `wp_kses()` with an explicit allowed tags array

2. **Rule S-2:** Every input from `$_GET`, `$_POST`, `$_REQUEST`, or `$_COOKIE` must be sanitized before use. Sanitization function depends on expected format (string, integer, email, URL, etc.).

3. **Rule S-3:** All AJAX handlers must verify a nonce using `check_ajax_referer()` or `wp_verify_nonce()` before processing.

4. **Rule S-4:** All AJAX handlers and REST API endpoints must verify user capability using `current_user_can()` before executing privileged operations.

5. **Rule S-5:** `eval()` is banned. `preg_replace()` with `/e` modifier is banned. `create_function()` is banned. Dynamic code execution is prohibited.

6. **Rule S-6:** `$wpdb->prepare()` is required for all raw SQL queries. String interpolation in SQL queries is prohibited.

7. **Rule S-7:** No user-provided data may be used in file paths or `include`/`require` statements.

8. **Rule S-8:** Security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`) are added via a `send_headers` hook in `class-godhuli-security.php`.

9. **Rule S-9:** All options written to the database use appropriate sanitization callbacks registered with `register_setting()`.

10. **Rule S-10:** The theme's PHPCS configuration enforces WordPress security rules. Any PHPCS violation of a security rule fails the CI pipeline.

---

## 27. Naming Conventions

### PHP

| Entity | Convention | Example |
|---|---|---|
| Classes | `PascalCase`, prefixed `Godhuli_` | `Godhuli_WooCommerce` |
| Functions | `snake_case`, prefixed `godhuli_` | `godhuli_get_template_part()` |
| Constants | `UPPER_SNAKE_CASE`, prefixed `GODHULI_` | `GODHULI_VERSION` |
| Hooks (actions) | `snake_case`, prefixed `godhuli_` | `godhuli_before_header` |
| Hooks (filters) | `snake_case`, prefixed `godhuli_` | `godhuli_header_variant` |
| File names | `class-godhuli-{descriptor}.php` | `class-godhuli-setup.php` |
| Template parts | `kebab-case` | `header-minimal.html` |

### CSS / BEM

```
Block:     .godhuli-{component}
Element:   .godhuli-{component}__{element}
Modifier:  .godhuli-{component}--{modifier}

Examples:
  .godhuli-product-card
  .godhuli-product-card__image
  .godhuli-product-card__title
  .godhuli-product-card--featured
  .godhuli-product-card--on-sale
```

### CSS Custom Properties

```
--godhuli-{category}-{property}: value;

Examples:
  --godhuli-color-primary-600
  --godhuli-font-size-lg
  --godhuli-spacing-8
  --godhuli-border-radius-base
  --godhuli-shadow-md
```

### JavaScript

| Entity | Convention | Example |
|---|---|---|
| Variables | `camelCase` | `cartItemCount` |
| Functions | `camelCase` | `openMiniCart()` |
| Classes | `PascalCase` | `MiniCartDrawer` |
| Constants | `UPPER_SNAKE_CASE` | `CART_ENDPOINT` |
| Data attributes | `data-godhuli-{name}` | `data-godhuli-action="open-cart"` |
| Interactivity context | `godhuli/{context-name}` | `godhuli/navigation` |

### Block Slugs

```
godhuli/{block-name}

Examples:
  godhuli/mega-menu
  godhuli/product-slider
  godhuli/product-countdown
  godhuli/testimonial
  godhuli/icon-box
```

### Pattern Slugs

```
godhuli/{category}-{descriptor}

Examples:
  godhuli/homepage-hero-fullwidth
  godhuli/shop-product-grid-4col
  godhuli/cta-fullwidth
```

### Image Sizes

```
godhuli-{context}-{width}x{height}

Examples:
  godhuli-product-card-600x600
  godhuli-product-gallery-1200x1200
  godhuli-blog-thumbnail-800x600
  godhuli-hero-1920x800
```

---

## 28. Coding Standards

### PHP

- **Standard:** WordPress Coding Standards (WPCS) via PHP CodeSniffer
- **Strict types:** `declare(strict_types=1);` in all PHP files
- **PHP version:** 8.2+ features are permitted; no 7.x compatibility
- **Namespace:** Not used (WordPress convention; class prefix used instead)
- **Class structure:** One class per file; file name matches class name per WPCS convention
- **DocBlocks:** Required for all public class methods. Format: PHPDoc with `@param`, `@return`, `@throws` where applicable. Multi-paragraph docblocks are prohibited (one-sentence description maximum).
- **Inline comments:** Only when the reason is non-obvious. No restating what the code does.
- **Hook documentation:** Every `do_action()` and `apply_filters()` must have a PHPDoc comment above it documenting the hook name, arguments, and intended use.
- **PHP syntax check:** Run `php -l` (syntax check) only on newly created or modified files. Do not re-run syntax checks on unchanged files. This applies during local development and in CI — the check is scoped to the diff, not the full theme.

### CSS

- **Standard:** `@wordpress/stylelint-config` with Godhuli overrides
- **Methodology:** BEM for component CSS; utility classes are minimal and scoped
- **Properties:** Grouped logically (positioning, box model, typography, visual, transitions)
- **No `!important`:** Prohibited except for utility classes and documented exceptions
- **Vendor prefixes:** Handled by PostCSS Autoprefixer in the build pipeline; do not write manually
- **Units:** `rem` for typography; `px` for borders and shadows; `%` or `fr` for layout; `ch` for text-width constraints; `vw`/`vh` only for full-viewport elements

### JavaScript

- **Standard:** `@wordpress/eslint-plugin` config
- **Module system:** ES6 modules (`import`/`export`)
- **Async:** `async`/`await` preferred over `.then()` chains
- **No jQuery:** jQuery is not used in any theme JavaScript
- **Interactivity API:** Used for all frontend state management that requires reactivity
- **Accessibility-first:** All JS that shows/hides elements must update `aria-*` attributes accordingly

### Git

- **Commit messages:** Conventional Commits format (`feat:`, `fix:`, `chore:`, `docs:`, `refactor:`, `test:`)
- **Branches:** `main` (stable), `develop` (integration), `feature/{name}`, `fix/{name}`
- **PR reviews:** All PRs require one review before merge to `develop`
- **CI required:** PHPCS, ESLint, Stylelint, PHPUnit must pass on all PRs

---

## 29. Architecture Review Checklist

### Missing Architecture Decisions (Documented)

The following items are **deferred decisions** that must be resolved before the affected phase begins:

| Item | Decision Needed | Deadline | Status |
|---|---|---|---|
| D-1 | Final color palette hex values | Before Phase 2 starts | ✅ **RESOLVED** — Full palette defined in §18 Color System |
| D-2 | Final font family selection | Before Phase 2 starts | ✅ **RESOLVED** — Inter / sans-serif, defined in §18 Typography System |
| D-3 | Whether to use WordPress Font Library or self-hosted fonts | Before Phase 2 starts | ⏳ Pending |
| D-4 | Mega menu data source (nav menus API vs custom block) | Before Phase 5 starts | ⏳ Pending |
| D-5 | Wishlist plugin recommendation (bundled note vs leave open) | Before Phase 4 starts | ⏳ Pending |
| D-6 | Whether to include a demo content XML file | Before Phase 8 starts | ⏳ Pending |
| D-7 | Pricing and licensing model (free/premium) | Before Phase 8 starts | ⏳ Pending |
| D-8 | Whether RTL support ships in v1.0 or v1.1 | Before Phase 7 starts | ⏳ Pending |
| D-9 | Whether quick view ships in v1.0 | Before Phase 4 starts | ⏳ Pending |

### WooCommerce Compatibility Review

- [x] `add_theme_support( 'woocommerce' )` declared
- [x] WooCommerce Blocks used (not shortcodes)
- [x] HPOS compatibility enforced by rule
- [x] WooCommerce CSS loaded conditionally
- [x] Gallery theme supports declared
- [x] Cart/Checkout use Block Cart/Block Checkout
- [x] Hook removals documented
- [x] WooCommerce template directory uses `.html` block templates
- [x] Mini cart uses WooCommerce fragment system
- [x] Order data accessed via WooCommerce API, not raw post meta

### Scalability Review

- [x] No global state in PHP (class-based, instantiated once)
- [x] Database queries use transients for expensive operations
- [x] Asset loading is conditional (WooCommerce CSS not loaded on non-WC pages)
- [x] Block patterns are registered lazily (WordPress loads on demand)
- [x] Custom blocks are code-split (each block has its own JS/CSS)
- [x] Child theme architecture allows full customization without modifying parent
- [x] Hook system allows feature extension without file modification

### Maintainability Review

- [x] Single responsibility per class file
- [x] All hooks documented with PHPDoc
- [x] BEM prevents CSS specificity wars
- [x] `theme.json` is the single source for design tokens
- [x] No magic numbers in CSS (all values use custom properties)
- [x] Naming conventions enforced by linting
- [x] PHPCS enforces WordPress Coding Standards in CI
- [x] Development roadmap provides clear phase sequencing

### Performance Concerns (Flagged)

| Concern | Mitigation |
|---|---|
| WooCommerce loads many scripts by default | `woocommerce_enqueue_styles` filter to dequeue unused styles; audit in Phase 6 |
| Product grids with images can cause CLS | Enforce explicit `width`/`height` + aspect-ratio CSS on all product images |
| Mini cart AJAX fragments can be slow | Standard WooCommerce fragment system; investigate selective hydration in Phase 4 |
| Mega menu with many categories may be slow | Transient caching for category query; lazy render on mobile |
| Third-party plugins injecting scripts | Documented as a hosting/optimization concern; theme cannot control this |
| Large number of block patterns slowing editor | Patterns organized by category; editor performance audit in Phase 7 |

---

## 30. Implementation Decisions (Phase 1 Code Generation)

The following decisions were made during Phase 1 PHP file generation and are recorded here as amendments to the architectural specification. All decisions are reflected in the generated files.

### IMP-1 — FSE Hook Strategy (Header & Footer)

**Decision:** All `godhuli_header_*` and `godhuli_footer_*` action hooks are fired via the `render_block_core/template-part` WordPress filter. Early hooks (`godhuli_body_open`, `godhuli_before_header`) use `wp_body_open` because the FSE pipeline provides no earlier native hook point. Template-part hooks detect the active template part via `str_starts_with($slug, 'header')` and `str_starts_with($slug, 'footer')`. Hook output is captured with `ob_start()`/`ob_get_clean()` and concatenated around `$block_content`.

**Files:** `inc/hooks/hooks-header.php`, `inc/hooks/hooks-footer.php`

**Rationale:** FSE block themes have no PHP template files (no `header.php`, `footer.php`). The `render_block_core/template-part` filter is the only reliable point to inject PHP output around rendered template parts in the FSE pipeline.

---

### IMP-2 — WooCommerce Class Instantiation Timing

**Decision:** `class_exists('WooCommerce')` is not reliable in `functions.php` (plugins not fully loaded). `class-godhuli-woocommerce.php` is `require_once`'d unconditionally (the class definition is harmless without WooCommerce). Instantiation and `hooks-woocommerce.php` inclusion are gated behind a `plugins_loaded` callback (priority 10) where `class_exists('WooCommerce')` is reliable.

```php
add_action('plugins_loaded', static function(): void {
    if (!class_exists('WooCommerce')) { return; }
    new Godhuli_WooCommerce();
    require_once GODHULI_INC_DIR . '/hooks/hooks-woocommerce.php';
}, 10);
```

**Files:** `functions.php`, `class-godhuli-woocommerce.php`

**Rationale:** Prevents fatal errors in environments where WooCommerce is deactivated. The class file is always parsed (no syntax errors at any time), but side effects (hook registrations) only occur when WooCommerce is active.

---

### IMP-3 — Content Width

**Decision:** `$content_width` global is set to `1200` (matching the `content` layout width token in `theme.json`). Set in `Godhuli_Setup::setup()` via `$GLOBALS['content_width'] = 1200;`.

**Files:** `class-godhuli-setup.php`

---

### IMP-4 — Script Loading Strategies

**Decision:** `navigation.js` uses the `async` loading strategy because it must be available as early as possible (mobile nav may be needed before DOM-ready). All other JavaScript modules use `defer`. The Interactivity API (`wp-interactivity`) is declared as a dependency for `navigation.js` and `cart-sidebar.js`, ensuring WordPress loads the runtime before these modules execute.

**Files:** `class-godhuli-enqueue.php`

| Script | Strategy | Dependency |
|---|---|---|
| `navigation.js` | `async` | `wp-interactivity` |
| `cart-sidebar.js` | `defer` | `wp-interactivity` |
| `search.js` | `defer` | — |
| `sticky-header.js` | `defer` | — |
| `back-to-top.js` | `defer` | — |
| `product-gallery.js` | `defer` | — (product pages only) |

---

### IMP-5 — Widget Areas Scope

**Decision:** Two widget areas (`godhuli-sidebar-shop`, `godhuli-sidebar-blog`) are registered in `Godhuli_Setup::register_widget_areas()` for **plugin compatibility only**. They are not used in any FSE block template. Classic plugins that call `dynamic_sidebar()` or `is_active_sidebar()` can still target these widget areas. FSE layout is handled entirely by block template parts.

**Files:** `class-godhuli-setup.php`

---

### IMP-6 — CSS Dependency Chain

**Decision:** `godhuli-style` (the main compiled stylesheet) declares `wp-block-library` as its only dependency. This ensures WordPress's core block styles are loaded and available before Godhuli's component CSS. `godhuli-woocommerce` declares `godhuli-style` as its dependency.

**Dependency chain:** `wp-block-library` → `godhuli-style` → `godhuli-woocommerce`

**Files:** `class-godhuli-enqueue.php`

---

### IMP-7 — Asset Version Strategy

**Decision:** Asset versions are determined at runtime by `Godhuli_Enqueue::get_asset_version(string $path): string`:
- **Debug mode** (`WP_DEBUG === true`): Returns `filemtime($path)` as a string — ensures cache-busting on every file save during development.
- **Production** (`WP_DEBUG === false`): Returns the `GODHULI_VERSION` constant — stable version string avoids unnecessary cache invalidation on CDN.

All `wp_enqueue_style()` and `wp_enqueue_script()` calls are wrapped in a `file_exists()` guard. If the compiled asset does not exist (e.g., build not yet run), the enqueue is silently skipped — no fatal errors.

**Files:** `class-godhuli-enqueue.php`

---

### IMP-8 — WooCommerce Wrapper Replacement Strategy

**Decision:** The default WooCommerce content wrappers (`woocommerce_output_content_wrapper` / `woocommerce_output_content_wrapper_end`) are removed and replaced with a lightweight `<div class="godhuli-woocommerce-wrap">` wrapper. This is required because WooCommerce's internal JS (add-to-cart, notices, fragments) relies on the `woocommerce_before_main_content` / `woocommerce_after_main_content` hook pair being present. A completely empty hook pair causes WooCommerce UI features to misfire.

The WooCommerce breadcrumb is also removed from its default position at `woocommerce_before_main_content` priority 20. A `godhuli_breadcrumbs` action hook fires at the same position, allowing child themes to supply custom breadcrumb implementations.

**Files:** `inc/hooks/hooks-woocommerce.php`

---

### IMP-9 — Schema.org Output Architecture

**Decision:** JSON-LD structured data is output on `wp_head` at priority 1 (before other head output) via a single `godhuli_build_schema()` dispatcher. Context detection uses WordPress conditional tags (`is_front_page()`, `is_singular('post')`, `is_product()`, etc.) mapped to schema type builders. The `godhuli_schema_markup` filter bridges to `Godhuli_WooCommerce::add_product_schema()` for product-specific data, preserving clean separation between the core schema system and WooCommerce integration.

| Context | Schema Type | Builder |
|---|---|---|
| Front page | `WebSite` | `godhuli_schema_website()` |
| Single post | `Article` | `godhuli_schema_article()` |
| Product (WC) | `Product` | `godhuli_schema_product_stub()` + filter |
| Archive/Tax | `BreadcrumbList` | `godhuli_schema_breadcrumb()` |
| Other singular | `WebPage` | `godhuli_schema_webpage()` |

**Files:** `inc/helpers/helper-schema.php`, `inc/classes/class-godhuli-woocommerce.php`

---

*End of Godhuli Theme Master Specification v1.0.4*

*This document is the sole source of truth for all implementation phases. Any deviation from this specification must be recorded as an amendment with version increment and rationale.*

---

**Document Control**

| Version | Date | Author | Changes |
|---|---|---|---|
| 1.0 | 2026-05-24 | Architecture Phase | Initial specification |
| 1.0.1 | 2026-05-24 | Folder Structure Phase | Corrected §4 Folder Structure to match §3 Component Hierarchy: added `parts/content/content-search.html` and `parts/woocommerce/product-gallery.html`, which were listed in §3 but omitted from §4. No architectural decisions changed. |
| 1.0.2 | 2026-05-24 | Architecture Phase | Added PHP syntax check scope rule to §28 Coding Standards (PHP). Added Assumption Resolution Protocol subsection to §1. Added Rule C-9 (placeholder design tokens) to §19 Customization System Rules. |
| 1.0.3 | 2026-05-24 | Design Token Phase | Replaced §18 Design System Decisions with fully resolved Global Design Token system. Resolved D-1 (color palette — full semantic + neutral + dark mode + badge + gradient tokens defined). Resolved D-2 (font family — Inter / sans-serif). Added Design Philosophy, Animation System, Button System, Product Card System, Header System Tokens, Footer System Tokens, and Token Implementation Rules. Updated shadow token naming (deprecated sm/base/md/lg/xl/inner; replaced with sm/md/lg/hover with resolved values). Updated border radius xl from 24px→16px and renamed full→round. Superseded numeric spacing scale with named t-shirt token system as canonical design language. Updated §29 deferred decisions table with resolved/pending status. |
| 1.0.4 | 2026-05-24 | Phase 1 Code Generation | Added §30 Implementation Decisions recording 9 architectural choices made during PHP code generation: IMP-1 (FSE hook strategy via render_block filter), IMP-2 (WC instantiation on plugins_loaded), IMP-3 (content width 1200px), IMP-4 (script loading strategies — navigation async, others defer), IMP-5 (widget areas for plugin compat only), IMP-6 (CSS dependency chain), IMP-7 (asset versioning — filemtime in debug, GODHULI_VERSION in production), IMP-8 (WC wrapper replacement strategy), IMP-9 (Schema.org output architecture). Updated §4 folder structure to add `helper-schema.php`. Added `inc/helpers/` table to §5. |
