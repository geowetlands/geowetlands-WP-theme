# GEO Wetlands — WordPress Block Theme & Companion Core Plugin

Modern, zero-paid-plugin WordPress **Full Site Editing (FSE) Block Theme (`geowetlands`)** and **companion core plugin (`geowetlands-core`)** powering the **GEO Wetlands** knowledge portal (`geowetlands.org`).

---

## Architecture Overview

```text
.
├── themes/
│   └── geowetlands/                 # WordPress Block Theme ("Estuary Modern", theme.json v3)
│       ├── style.css
│       ├── theme.json
│       ├── functions.php
│       ├── parts/                   # header.html, footer.html
│       ├── patterns/                # PHP block patterns (hero-search, portals-cta, kb-overview, etc.)
│       ├── templates/               # 21 FSE templates for pages, posts, search, 404, and all 4 CPTs
│       └── assets/                  # Vanilla CSS, accessible search dialog JS, official GEO brand logos
├── plugins/
│   └── geowetlands-core/            # Companion data-model & dynamic blocks plugin
│       ├── geowetlands-core.php
│       ├── includes/
│       │   ├── post-types.php       # kb_resource, partner, project, event (show_in_rest => true)
│       │   ├── taxonomies.php       # resource_type, wetland_type, region, product_type + default seeder
│       │   ├── meta-boxes.php       # Native WP Admin meta boxes + REST API post meta
│       │   ├── relationships.php    # Auto-synced bidirectional relationships + deletion cleanup
│       │   ├── rest-api.php         # /wp-json/geowetlands/v1/kb-resources & /events
│       │   ├── blocks.php           # Dynamic block registration & shared HTML renderers
│       │   └── demo-seeder.php      # One-click / WP-CLI portal page & sample content seeder
│       └── blocks/                  # 12 server-rendered & progressively enhanced dynamic blocks
├── tests/                           # Deterministic verification suite (relationships, security, WCAG, JSON)
├── .github/workflows/ci.yml         # PHP lint, PHPCS (WPCS), theme.json schema check, ZIP release builds
├── .wp-env.json                     # One-command local WordPress environment (@wordpress/env)
└── docker-compose.yml               # Alternative standalone Docker Compose stack
```

### Key Capabilities
- **Decoupled Content Model (`geowetlands-core`)**: Registers 4 custom post types (`kb_resource`, `partner`, `project`, `event`), 4 shared hierarchical taxonomies (`resource_type`, `wetland_type`, `region`, `product_type`), native meta boxes, and REST-exposed post meta—with zero reliance on ACF, FacetWP, or WP RSS Aggregator.
- **Auto-Synced Bidirectional Relationships**: Keeps `partner ↔ kb_resource`, `partner ↔ project`, and `project ↔ kb_resource` synchronized in both directions via `save_post` and REST callbacks with a strict recursion guard, capability/nonce verification, and automatic `before_delete_post` reciprocal cleanup.
- **Progressive Knowledge Base Explorer (`geowetlands/kb-explorer`)**: Server-renders initial filtered results for SEO and instant first paint, then progressively enhances via `/wp-json/geowetlands/v1/kb-resources` using clean vanilla ES module JavaScript (`AbortController`, `aria-live`, bookmarkable URL query parameters, and browser Back/Forward support).
- **Estuary Modern Design System (`theme.json` v3)**: System UI font stack (zero external font requests), WCAG 2.1 AA compliant color palette and resource type badges, accessible `<dialog>` search modal, and full Block Editor / Site Editor support.

---

## 1. Local Development Startup

Ensure **Docker** is running on your machine, then choose either `@wordpress/env` (recommended) or `docker compose`.

### Option A: Using `@wordpress/env` (`.wp-env.json`)

```bash
# Start WordPress at http://localhost:8888 (admin / password)
npx @wordpress/env start

# Activate the companion plugin, theme, and seed portal pages + sample content
npx @wordpress/env run cli wp plugin activate geowetlands-core
npx @wordpress/env run cli wp theme activate geowetlands
npx @wordpress/env run cli wp geowetlands seed
```

- **Site URL**: `http://localhost:8888`
- **WP Admin**: `http://localhost:8888/wp-admin` (`admin` / `password`)
- **Stop environment**: `npx @wordpress/env stop`

### Option B: Using Docker Compose (`docker-compose.yml`)

```bash
docker compose up -d

# Complete WordPress install, activate theme/plugin, and seed sample data
docker compose run --rm wpcli wp core install \
  --url="http://localhost:8080" \
  --title="GEO Wetlands" \
  --admin_user="admin" \
  --admin_password="password" \
  --admin_email="admin@geowetlands.org" \
  --skip-email

docker compose run --rm wpcli wp plugin activate geowetlands-core
docker compose run --rm wpcli wp theme activate geowetlands
docker compose run --rm wpcli wp rewrite structure '/%postname%/' --hard
docker compose run --rm wpcli wp geowetlands seed
```

---

## 2. Production Installation & Initial Portal Setup

1. **Install & Activate Plugin First**:
   - Upload `geowetlands-core-plugin.zip` via **Plugins → Add New → Upload Plugin** and click **Activate**.
   - On activation, `geowetlands-core` automatically registers all CPTs, seeds the default terms for `resource_type`, `wetland_type`, `region`, `product_type`, and `News`/`Blog` post categories, and flushes rewrite rules.
2. **Install & Activate Theme**:
   - Upload `geowetlands-theme.zip` via **Appearance → Themes → Add New → Upload Theme** and click **Activate**.
3. **Configure Permalinks**:
   - Go to **Settings → Permalinks**, select **Post name** (`/%postname%/`), and click **Save Changes**.
4. **Provision Static Pages (Automatic or Manual)**:
   - **One-Click Automatic Setup**: Go to **Tools → GEO Wetlands Setup** and click **Create / Verify Portal Pages Only** (or **Seed Full Sample Portal Content** on staging).
   - **Manual Page Setup**: Create pages with the following slugs so automatic template hierarchy and header/footer links resolve cleanly:
     - `home` (*Home*) — assigned as **Homepage** under **Settings → Reading**
     - `news-blogs` (*News & Blogs*) — assigned as **Posts page** under **Settings → Reading**
     - `about` (*About GEO Wetlands*) — uses `page-about.html` (insert the *About GEO Wetlands Overview* pattern)
     - `work-programme` (*Work Programme*) — uses `page-work-programme.html` (insert the *Work Programme Tasks & Streams* pattern)
     - `community` (*Community*) — automatically uses `page-community.html` with the dynamic **Coordination Committee** block
     - `contact` (*Contact*) — automatically uses `page-contact.html` with the 2-column Secretariat & Fluent Forms layout
     - `privacy-policy` (*Privacy Policy*) & `cookie-policy` (*Cookie Policy*) — linked in the site footer and rendered with clean editorial prose via `page.html`

---

## 3. Configuring Global Wetland Watch & Wetland Atlas Portal URLs

You can update the external geospatial portal URLs in two ways:

1. **Centralized Reading Settings**:
   - Navigate to **Settings → Reading → GEO Wetlands Geospatial Portals**.
   - Update **Global Wetland Watch URL** (default: `https://www.globalwetlandwatch.org`) and **Wetland Atlas URL** (default: `https://atlas.geowetlands.org`).
   - Both the homepage showcase pattern and footer links read these settings dynamically.
2. **Visual Customization in Site Editor**:
   - Navigate to **Appearance → Editor → Templates → Front Page**.
   - Click directly on the **Global Wetland Watch** or **Wetland Atlas** cards to customize titles, descriptions, badge labels, or button URLs visually.

---

## 4. Setting Up the Contact Form (Fluent Forms)

The Contact page (`page-contact.html`) uses the `geowetlands/fluent-contact-box` block, which renders a graceful Secretariat email fallback until **Fluent Forms** is installed:

1. In **WP Admin → Plugins → Add New**, search for **Fluent Forms** (free plugin by Contact Form – WPManageNinja) and click **Install Now → Activate**.
2. Go to **Fluent Forms → New Form** and create a **Contact Form** (e.g., *Name*, *Email*, *Organization*, *Subject*, *Message*).
3. Note the generated Form ID (the first form created in Fluent Forms has ID `1`, which works automatically with zero configuration).
4. If your form uses a different ID (e.g., `3`), open **Pages → Contact** (or **Appearance → Editor → Templates → Contact Page**), select the **Fluent Forms Contact Container** block, and set **Fluent Forms Form ID** to `3` in the block sidebar.

---

## 5. Linting, Testing & Packaging Releases

```bash
# 1. PHP syntax check across all theme, plugin, and test files
composer lint:php

# 2. Install WPCS dev dependencies and run WordPress Coding Standards check
composer install
composer phpcs

# 3. Run automated verification suite (relationships, security, schema, WCAG contrast)
composer test

# 4. Build installable release ZIPs locally
mkdir -p dist
(cd themes && zip -r ../dist/geowetlands-theme.zip geowetlands)
(cd plugins && zip -r ../dist/geowetlands-core-plugin.zip geowetlands-core)
```

Pushing a semantic version tag (for example `git tag v1.0.0 && git push origin v1.0.0`) triggers `.github/workflows/ci.yml` to run all checks and automatically publish `geowetlands-theme.zip` and `geowetlands-core-plugin.zip` onto a GitHub Release.