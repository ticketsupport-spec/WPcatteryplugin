# Sage Cattery

A self-contained WordPress cattery plugin with an elegant sage-green storefront, cat family trees, and a private inquiry inbox. Requires WordPress 6.5+ and PHP 8.0+.

## Installation

1. Copy this directory into `wp-content/plugins/sage-cattery` (or ZIP the directory and upload it under **Plugins > Add New > Upload Plugin**).
2. Activate **Sage Cattery**. The plugin replaces the site's front page without changing your theme or WordPress Reading settings.
3. Open **Cattery > Appearance & Settings** to upload a logo and hero image, set the cattery name and introduction, choose colors, adjust image spacing, and optionally add custom CSS.
4. Add cats under **Cattery > Add Cat**. Use the title for their name, the editor for an optional short bio, and **Cat photo** to choose or upload a portrait. Publish mothers and fathers first, then select them on kitten profiles.
5. Edit and publish the **About Us** and **Terms of Sale** drafts under **Pages**. Review your own sale terms before publishing; the draft is not legal advice. Existing pages with those titles are reused rather than overwritten.

No separate database, custom tables, or manual SQL setup is needed. Activation initializes the plugin settings and draft pages in your existing WordPress database. Cats and inquiries use WordPress posts and post metadata; settings use WordPress options.

## Cat profiles & family trees

Profiles include role, availability, date of birth, color, breed, price (free text including currency), and mother/father relationships. Mothers and fathers are automatically unavailable and have no date of birth or price; saving a parent clears any previously saved values for those fields. Add shared field labels, one per line, in **Appearance & Settings**; they become editable fields on every cat. Removing a shared label hides its values without deleting them; renaming it creates a new field. On an individual cat, use **Information for this cat** to add label/value pairs such as Eye color: Green, Toe count: 24, or Paw type: Polydactyl. Clear both boxes or use Remove to delete a detail.

Published kittens are grouped by their mother/father pair. Parents appear above their offspring with connecting lines and names below the portraits. Kittens without known parents still appear, and parents without listed kittens have their own section. Draft/private cats never appear. Different litters with the same parents share a family group; dates of birth distinguish the kittens.

Mark kittens **Sold** or **Pending** in their profile and update it: the portrait stays visible with the status overlaid. All cats, including sold/pending kittens and parents, keep their **Inquire** button.

## Inquiries

Each inquiry button opens an accessible contact dialog with the selected cat's name as the subject. Without JavaScript, the contact form remains usable below the listings. Visitors enter their name, email, message, and consent. The subject is generated from the published cat server-side, not from visitor input.

Messages are stored privately under **Cattery > Inquiries**, including the sender's email and a **Reply by email** link. Email notifications go to the configured address with the sender as Reply-To. A saved inquiry counts as received even if email fails; the inbox shows notification failures explicitly. WordPress accepting an email does not guarantee delivery: configure and test your host's mail service or an SMTP plugin.

The form uses a WordPress nonce, a honeypot, input validation, and a one-minute per-IP cooldown (only a temporary keyed hash is stored for rate limiting). Avoid full-page caching on the storefront, or ensure cached pages expire before WordPress form nonces do. For high-volume abuse, use your host's firewall/rate limiting as well.

Before launch, publish a privacy policy in **Settings > Privacy**, describe your inquiry retention policy, and review the suggested privacy-policy text supplied by this plugin. Inquiries contain personal data: restrict administrator access, serve your site over HTTPS, and permanently delete old messages from the inbox Trash and your email system when no longer needed. Inquiry management and cattery settings are restricted to users with `manage_options`.

## Linked pages & theme compatibility

Create additional WordPress pages, then select them and set their navigation titles under **Cattery > Appearance & Settings**. Publish them to make their links visible. Navigation follows WordPress page order, then title; set the **Order** in the page editor to reorder links. Selected pages use the same cattery layout, with normal WordPress page content and password protection.

The plugin replaces only the front page and selected pages. Other pages, archives, and posts retain your theme. It calls standard WordPress head, body, and footer hooks; theme CSS or other plugins may still need site-specific adjustments. Fonts are system fonts; no external font or image service is required. Add your own licensed photographs through the media library.

Custom CSS in **Appearance & Settings** is loaded after the plugin's CSS on the storefront and selected pages only. Enter CSS without `<style>` tags; it does not apply to other theme pages.

Uncheck **Replace the WordPress front page** to restore your theme's rendering. Deactivating or deleting the plugin retains cats, inquiries, pages, and settings; no customer data is automatically removed.

## Development checks

Run `php -l` on the PHP files and `node --check` on the JavaScript files. The integration checks use a real, **disposable** WordPress installation with this plugin activated:

```sh
SAGE_TEST_ALLOW_WRITE=1 WP_ROOT=/path/to/wordpress php tests/integration.php
```

Set `WP_BASE_URL` to that installation's running local web server to also check rendered pages, the admin settings screen, inquiry submission, privacy permissions, rate limiting, and restoring theme rendering. These tests create temporary profiles, an image, a page, a subscriber, and inquiries, then remove them and restore plugin settings. They require PHP's cURL and DOM extensions for HTTP checks. Do not run against a live site.
