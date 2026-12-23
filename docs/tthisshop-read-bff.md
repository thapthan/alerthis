# TTHIS Shop read-side BFF

## Status

Backend read-side BFF implemented. The public Shop frontend is intentionally unchanged pending frontend approval.

## Browser contract

`GET /api/tthisshop/catalog` returns only public product fields, sizes, price, and an Alertthis `image_url`. It never exposes the TTHIS base URL, encrypted payload, token, image hash, or image bytes.

## Upstream contract

Alertthis sends encrypted JSON server-to-server to:

- `POST /api/tthisshop/external/catalog`, operation `catalog`
- `POST /api/tthisshop/external/products/{product_id}/image`, operation `product_image_get`

The shared encryption and token are read only from existing server configuration: `TTHIS_SHOP_API_BASE_URL`, `TTHIS_SHOP_EXTERNAL_TOKEN`, `TTHIS_SHOP_API_ALLOWED_HOSTS`, and `ENCRYPT_KEY`.

## Image lifecycle

The catalog `image_version` must be a SHA-256 hex digest. Alertthis verifies the downloaded image bytes against it, stores verified JPEG/PNG/WebP on the configured public disk, and returns only the local public URL. Catalog entries without an image remove the current local mapping. Image download failures do not hide the product.

## Changelog

- Added server-side catalog cache (60 seconds), validated image fetch, versioned public-media mapping, and `GET /api/tthisshop/catalog`.
