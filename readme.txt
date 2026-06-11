=== DAMA Store Finder ===
Requires at least: 5.6
Tested up to: 6.5
Requires PHP: 7.2
License: GPLv2 or later

Location-based shop/retailer finder with a Leaflet map, country/region filtering
and detail popups — modelled on the DAMA Couture store-finder UI. Shop providers
are managed from the WordPress dashboard and appear automatically on the front end.

== What you get ==

* A "Store Finder" admin menu with a "Shop Provider" post type.
  Add a provider, fill in its address + contact details, click
  "Find coordinates from address" (or type lat/lng), publish — done.
* A front-end page rendered by the [dama_store_finder] shortcode:
  - left column: "Countries and regions" filter list (regions nest under
    each country and expand with a + toggle)
  - middle column: scrollable list of retailer cards for the current filter
  - right: a Leaflet map with clustered, branded markers and a styled
    detail popup (name, address, phone, email, website, "VIEW FULL MAP")
* Settings page (Store Finder → Settings):
  - upload/select the marker image from the Media Library (changeable any time)
  - marker size, map tile style, default centre/zoom, accent + background colours
* One-click importer (Store Finder → Import customers) that loads your existing
  ~90 customers (bundled from the supplied Excel sheet) and geocodes each address.

== Install ==

1. Upload the `dama-store-finder` folder to `/wp-content/plugins/`
   (or upload the zip via Plugins → Add New → Upload Plugin).
2. Activate it.
3. (Optional) Go to Store Finder → Import customers and click "Start import"
   to load the existing customer list. Geocoding ~90 addresses takes a couple
   of minutes; you can re-run it safely.
4. Go to Store Finder → Settings to set your marker image and colours.
5. Create a page and add the shortcode:  [dama_store_finder]
   In Elementor, drop a "Shortcode" widget and paste the same code.

== Shortcode options ==

[dama_store_finder]
[dama_store_finder title="Store finder." show_title="yes" enquiry_url="/contact"]

== Notes ==

* The map uses Leaflet (loaded from unpkg CDN) with the marker-cluster plugin.
* Coordinates are required for a provider to appear on the map. Providers
  without coordinates are simply not plotted.
* All front-end markup is namespaced under `.dama-sf` and all CSS is scoped,
  so the finder will not affect your theme or Elementor styles, and they will
  not affect it.
* Geocoding uses the free OpenStreetMap Nominatim service. For very large
  catalogues consider a paid geocoder; you can always enter coordinates manually.

== Changelog ==

= 1.0.0 =
* Initial release.
