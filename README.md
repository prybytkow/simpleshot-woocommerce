<p align="center">
  <img src="logo.png" width="112" height="112" alt="Simple Shot"/>
</p>

<h1 align="center">Simple Shot for WordPress / WooCommerce</h1>

<p align="center">
  <strong>Capture once. Publish to your catalog.</strong><br/>
  Bridge between the
  <a href="https://github.com/prybytkow/simple-shot"><strong>Simple Shot</strong></a>
  desktop app and WooCommerce product media.
</p>

<p align="center">
  <a href="https://github.com/prybytkow/simple-shot"><img src="https://img.shields.io/badge/desktop_app-Simple_Shot-47848F?logo=github" alt="Simple Shot"/></a>
  <img src="https://img.shields.io/badge/WordPress-6.0%2B-21759b" alt="WordPress"/>
  <img src="https://img.shields.io/badge/WooCommerce-8%2B-96588a" alt="WooCommerce"/>
  <img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="MIT"/>
  <img src="https://img.shields.io/badge/PHP-8.0%2B-777BB4" alt="PHP"/>
  <a href="https://prybytkow.ru/"><img src="https://img.shields.io/badge/author-prybytkow.ru-111111" alt="prybytkow.ru"/></a>
</p>

---

## Why this plugin exists

WooCommerce product images are powerful — but getting photos from a workstation into the Media Library and onto the right product is still tedious.  
[**Simple Shot**](https://github.com/prybytkow/simple-shot) is a desktop tray app for **region / screen / window capture**, annotations, watermarks, and instant upload.

This plugin is the **WordPress-side connector**: it receives photos from Simple Shot over a secure REST API and attaches them through **native Media Library attachments** and WooCommerce product images (featured image + gallery).

Built for store owners and catalog teams who want to capture, annotate, and publish product photos **without FTP and without opening every product screen by hand**.

## Pair with Simple Shot

| | |
|---|---|
| **Desktop app** | [github.com/prybytkow/simple-shot](https://github.com/prybytkow/simple-shot) |
| **What it does** | Capture, annotate, watermark, upload (SFTP / FTP / S3 / HTTP API) |
| **This plugin** | Authenticates the app and sets cover / gallery images in WooCommerce |

Install Simple Shot on your workstation, activate this plugin on the site, paste the API key — and start uploading.

## Features

- Secure **Bearer API key** (plugin key — not a WordPress application password)
- Upload **JPEG / PNG / WebP** as product **cover** (featured image) or **gallery**
- Native WordPress Media Library + WooCommerce product image fields
- Optional archive copies under `wp-content/uploads/simpleshot/{product_id}/`
- Product lookup by **id**, **SKU**, **name**, and common **EAN / GTIN** metas
- Settings under **WooCommerce → Simple Shot**

## Requirements

- WordPress **6.0+**
- WooCommerce **8+** (required)
- PHP with GD / Imagick as used by WordPress media

## Installation

1. Download **`simpleshot-wordpress-v*.zip`** from **Releases**,  
   or build with `./scripts/build-wordpress-zip.sh` from the monorepo root.  
   The archive root must be the `simpleshot/` plugin folder.
2. WP Admin → **Plugins → Add New → Upload Plugin**.
3. Activate **Simple Shot** (WooCommerce must already be active).
4. Open **WooCommerce → Simple Shot**:
   - copy the **API key**
   - optionally enable **Also save photos by product id**
   - use **Generate new key** to rotate credentials

Source path in this repository: `wordpress/simpleshot/`.

## Connect the desktop app

| Setting | Value |
|--------|--------|
| Site URL | `https://your-shop.com` (no trailing slash) |
| API key | from **WooCommerce → Simple Shot** |

Endpoint:

```text
{siteUrl}/wp-json/simpleshot/v1/api
```

Desktop app: **[Simple Shot on GitHub](https://github.com/prybytkow/simple-shot)**

## API reference

All requests require:

```http
Authorization: Bearer <plugin-api-key>
```

Responses are JSON (`Content-Type: application/json`).

### `GET ?action=ping`

```json
{"ok": true}
```

### `GET ?action=product&id=10`

```json
{"id": "10", "name": "Product name", "sku": "SKU"}
```

### `GET ?action=search&q=chair&by=id,sku,name,ean`

```json
{"products": [{"id": "10", "name": "...", "sku": "..."}]}
```

Max 20 results. Empty `q` → `{"products":[]}`.  
`ean` matches common GTIN/EAN/UPC metas (`_global_unique_id`, `_ean`, `_gtin`, …).

### `POST ?action=image` (`multipart/form-data`)

| Field | Description |
|-------|-------------|
| `image` | jpeg / png / webp file |
| `product_id` | product id |
| `role` | `cover` or `gallery` |

```json
{
  "ok": true,
  "role": "cover",
  "image_id": "15",
  "url": "https://your-shop.com/wp-content/uploads/…/photo.jpg",
  "archive_url": "https://your-shop.com/wp-content/uploads/simpleshot/10/15.jpg"
}
```

`archive_url` is returned only when “save by product id” is enabled.  
If the product has no featured image, a `gallery` upload is promoted to `cover`.  
Unauthorized → HTTP `401` `{"error":"Unauthorized"}`.

## Configuration

| Option | Purpose |
|--------|---------|
| `simpleshot_status` | enable / disable API |
| `simpleshot_api_key` | Bearer token |
| `simpleshot_save_by_product_id` | `1` / `0` — also copy files to `uploads/simpleshot/{id}/` |

## Author & support

**Aliaksei Prybytkou** — consultant and developer focused on e-commerce, catalog tooling, and integrations for retail / aftermarket businesses.

- Email: **[prybytkow@gmail.com](mailto:prybytkow@gmail.com)**
- Website: **[prybytkow.ru](https://prybytkow.ru/)**
- GitHub: **[@prybytkow](https://github.com/prybytkow)**
- Simple Shot app: **[github.com/prybytkow/simple-shot](https://github.com/prybytkow/simple-shot)**
- Issues & contributions: use this repository

Need a custom connector, catalog workflow, or shop integration? Start at [prybytkow.ru](https://prybytkow.ru/).

## License

[MIT](LICENSE.md) — Copyright © 2026 Aliaksei Prybytkou

Logo and product name align with [Simple Shot](https://github.com/prybytkow/simple-shot).
