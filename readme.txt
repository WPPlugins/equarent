=== EquaRent ===
Contributors: equadev
Tags: vacation rental, booking, calendar, ical, stripe
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.29
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build the website of your holiday rental and take direct, Stripe-paid bookings, kept in sync with the OTA calendars.

== Description ==

EquaRent turns a single WordPress site into the complete website of your holiday rental: a public page with your photos, amenities and location, an online booking tunnel paid securely with Stripe, and calendar sync with the big platforms through iCal — so you never get double-booked.

Everything lives on your own site. There is no account to create with us and no commission on your bookings.

**What you get**

* A ready-made public page for your property, via the `[equarent_site]` shortcode — hero, photo gallery, key facts, description, amenities, location map, stay rules and a booking widget.
* A property sheet with over 120 amenities to tick, capacity, beds, check-in/out times and house rules.
* Flexible pricing: nightly and weekend rates, seasonal rules, cleaning fee, extra-guest fee, tourist tax, minimum/maximum stay — with a built-in quote simulator.
* A booking calendar with **reliable anti-double-booking**: a stay atomically claims its nights, so two guests can never book the same dates.
* Direct online booking paid on **Stripe**'s hosted checkout (card data never touches your site), with confirmation emails to the guest and to you.
* **iCal sync**: import your booking platforms' iCal calendars (Airbnb, Booking.com, Vrbo…) so their booked dates are blocked automatically, and export your own feed so the platforms block the dates booked directly on your site.
* A visual layout editor to turn sections on/off and reorder them, your own accent and deep colours, and your logo.
* Privacy-friendly by design: the location map is an OpenStreetMap panel that loads only when a visitor clicks it; nothing third-party loads on your pages before that click.

== Installation ==

1. Upload the plugin to `wp-content/plugins/equarent` and activate it.
2. Open **EquaRent → My property** and fill in your details, photos and amenities.
3. Set your rates in **EquaRent → Pricing**.
4. (Optional) Add your Stripe keys in **EquaRent → Settings → Payments** to take online payments, and one or more platform iCal feeds in **EquaRent → Channels**.
5. Create a page, add the shortcode `[equarent_site]`, and publish.

== Frequently Asked Questions ==

= Do I need a Stripe account? =

Only if you want to collect payment online. Without Stripe, bookings are recorded as requests you confirm yourself.

= How does it avoid double bookings? =

Each stay claims its nights in a single atomic database operation guarded by a unique index. If any night is already taken, the whole booking is refused — two overlapping bookings can never both succeed.

= Does it keep my OTA calendars in sync? =

Yes. Add one or more platform iCal feed URLs under Channels (imported hourly) and give the platforms your EquaRent export URL.

= Where are my Stripe keys stored? =

Encrypted at rest once an `EQUARENT_KEK` key is present in wp-config.php. When you generate the key from the **Encryption key** tab in Settings, EquaRent shows you the exact line to add to wp-config.php and where to add it — pasting it yourself is the recommended path. If wp-config.php is writable, an optional button can add that one line for you after you tick a confirmation box; nothing is written to wp-config.php without that explicit confirmation. The key is kept only in wp-config.php, never in the database. On uninstall, everything EquaRent created is removed unless you turn on "Keep my data" in Settings — but the `EQUARENT_KEK` line is left in wp-config.php: remove it by hand if you no longer need it. A small, time-limited EquaSuite content cache is also left in place (it expires on its own).

== External services ==

This plugin relies on the following external services. None is contacted until you configure it, or until a visitor acts.

* Stripe (payment processing) — contacted only after you add your Stripe API keys: your server calls Stripe to validate the key (api.stripe.com/v1/account) and to open a hosted Checkout session (api.stripe.com/v1/checkout/sessions), which carries the booking reference, the amount and currency, the property name, your site's return URLs and the guest's email; the guest then pays on Stripe's hosted page (card data never transits through, nor is stored by, your site). Terms: https://stripe.com/legal — Privacy: https://stripe.com/privacy
* Platform iCal URL (Airbnb, Booking.com, Vrbo and similar) — only the feed URLs you enter yourself are fetched by your server, hourly by default (or when you click "Sync now"), to read their booked dates. Only the request itself is sent: your server's IP address and site URL (in the standard WordPress user-agent). No guest or booking data is sent. These feeds are provided by whichever platform you choose; EquaRent integrates with none of them specifically, so each feed you enter is governed by the terms of service and privacy policy of that platform, available on the platform's own website.
* OpenStreetMap (map display) — the location map is an embedded OpenStreetMap panel (openstreetmap.org/export/embed.html) loaded by the visitor's browser only after they click to load the map. When the visitor clicks, their browser requests the map from openstreetmap.org, sending the property's map coordinates (in the embed URL) and, as with any web request, the visitor's IP address and browser user-agent. Terms: https://wiki.osmfoundation.org/wiki/Terms_of_Use — Privacy: https://osmfoundation.org/wiki/Privacy_Policy
* EquaSuite content service (marketing.equadev.fr) — optional. Only contacted after you opt in (the "Yes" button of the welcome banner, or Settings → EquaSuite; OFF by default); it then loads EquaSuite news/offers over HTTPS to display inside the admin. The only data transmitted is technical and used solely for this feature: the plugin identifier, a content-set key (which set of news/offers to return), the admin display language, and — as with any web request — your site URL and IP. Nothing is stored or used for unsolicited communication. Revocable at any time. The news/offers are shown only inside the WordPress admin, never on your public site; the returned content is authored by EquaSuite and may reference images that your browser loads from the EquaSuite content host (marketing.equadev.fr). Before displaying it, EquaRent filters that content so every asset it references stays on the EquaSuite host: it drops any image, video or other media element that points to another host, removes inline styles that load a background image, and neutralises off-host links. Terms: https://equasuite.equadev.fr/conditions-generales-de-vente/ — Privacy: https://equasuite.equadev.fr/declaration-de-confidentialite/

Note: EquaRent sends its emails through WordPress (wp_mail). It does not contact any email provider itself; if you install an SMTP or Brevo plugin, that plugin handles delivery under its own terms.

== Screenshots ==

1. The public rental page: hero, key facts, photo gallery, amenities, availability calendar with booking request, guest reviews, location and house rules.
2. Reservations list: filter by status, validate or cancel booking requests.
3. Availability calendar: booked and blocked days at a glance, block or unblock date ranges manually.
4. Site layout builder: compose each page from drag-and-drop elements and arrange the menu.

== Source code ==

EquaRent bundles two small JavaScript libraries (used by the admin layout configurator, in minified form) and a set of SVG amenity icons. For each, the source at the exact version shipped is identified below and in the matching README (assets/js/vendor/README.txt, assets/img/amenities/README.txt), and the full license text ships alongside the files. All three licenses are compatible with this plugin's "GPLv2 or later" license.

* Preact 10.29.8 — MIT (assets/js/vendor/LICENSE-preact.txt) — source: https://github.com/preactjs/preact/tree/10.29.8/src
* htm 3.1.1 — Apache-2.0 (assets/js/vendor/LICENSE-htm.txt) — source: https://github.com/developit/htm/tree/3.1.1/src
* Lucide 1.50.0 (amenity icons, SVG) — ISC (MIT for Feather-derived icons) (assets/img/amenities/LICENSE-lucide.txt) — source: https://github.com/lucide-icons/lucide/tree/1.50.0/icons

== Changelog ==

= 1.0.29 =
* Hardening: the admin content panel's off-host asset filter now reads each tag's attributes with the WordPress HTML attribute parser instead of a regular expression, so a decoy attribute value can no longer desynchronise the match and hide an off-host media URL. Inline styles that load a background image are dropped rather than rewritten.

= 1.0.28 =
* Hardening: the admin content panel now resolves its asset URLs solely through the plugins API, with no reference to internal path constants.
* Hardening: the admin content panel's off-host asset filter now anchors each attribute name and checks every occurrence, so a prefixed look-alike attribute can no longer slip an off-host media URL past the check.

= 1.0.27 =
* Security: the payment-result page now shows a booking's details only to the guest returning on the signed link from the checkout, not to anyone who knows the booking reference.
* Compatibility: the admin content panel now resolves its own asset URLs through the plugins API, so it works on installations with a moved or renamed plugins directory.
* Hardening: the admin content panel's off-host asset filter now also neutralises backslash-escaped URLs.
* Documentation: the iCal entry in External services no longer hard-codes third-party legal URLs; each platform's own terms and privacy policy apply to the feed you enter.

= 1.0.26 =
* Internationalization: the remaining interface strings in the admin media pickers and the public photo lightbox are now translatable, like the rest of the plugin.
* Documentation: credited the bundled Lucide amenity icons (ISC) in the Source code section; aligned the Encryption key and EquaSuite help text with the actual behaviour.

= 1.0.25 =
* Housekeeping: internal tidy-up of the booking amount calculation. No change to prices, payments or behaviour.

= 1.0.24 =
* Maintenance release.

= 1.0.23 =
* Payment settings: any unrecognised stored payment mode is now safely read back as "no online payment"; removed a stray reference to an old value and a comment that no longer applied. No change to how you take payments.
* Housekeeping: removed a dead helper that generated an unused value when the Payments screen loaded.

= 1.0.22 =
* Maintenance and compatibility improvements.

= 1.0.21 =
* Licensing: corrected the license of the bundled htm library to Apache-2.0 (it was wrongly labelled MIT) and shipped the full Apache-2.0 and MIT license texts. Both are compatible with GPLv2 or later.
* Docs: the encryption-key documentation now matches the plugin — EquaRent shows the line to add to wp-config.php (recommended) and only writes it after you tick a confirmation box; nothing is written automatically.
* Privacy: EquaRent now restricts the remote assets that the optional EquaSuite admin content can reference (images, and URLs in image/style/link attributes) to the EquaSuite host.
* Housekeeping: dropped an unused parameter from the amount-due calculation.

= 1.0.20 =
* Encryption key: the setup screen now always shows the exact line to add to wp-config.php and where to add it; an optional, clearly-labelled button can add it for you after you tick a confirmation box. Nothing is ever written to wp-config.php without your explicit go-ahead.
* Admin: the banner "Hide" buttons use a delegated listener in the enqueued admin script instead of inline scripts.
* Reviews: a booking's review link can now be used only once (one review per reservation).
* Docs: the External services section now states exactly what data each service receives; added a Source code section for the bundled libraries, with their license text.
* Housekeeping: `esc_url()` for mailto:/tel: links, neutralised an internal content-set label, English-only code comments, and other minor clean-ups.

= 1.0.19 =
* Security: output is now escaped at the point it is printed everywhere in the plugin, with no escaping suppressed by annotations.
* Admin: confirmation prompts and "select on focus" fields use delegated event listeners instead of inline handlers.
* Housekeeping: removed unused styles and settings, clearer code comments.

= 1.0.18 =
* Activation: the sync schedule and the database tables now set up cleanly on every environment, including SQLite-based test installs, with no notices under WP_DEBUG.
* Security: the encryption-key setup writes the wp-config.php line in a single direct operation through WordPress's filesystem API (no temporary file); when the file is not writable it still shows the exact line to add by hand.
* Housekeeping: internal code-quality and documentation refinements.

= 1.0.17 =
* Channels: import several platform iCal calendars (Airbnb, Booking.com, Vrbo…), each synced on your chosen schedule, and export your own calendar back to them.
* Security: the encryption-key setup now writes to wp-config.php only through WordPress's filesystem API when it can do so safely, and otherwise shows the exact line for you to add by hand — it never writes directly to protected locations.
* Payments: the Stripe return page now loads its stylesheet through WordPress's standard asset handling.

= 1.0.16 =
* Compatibility: encrypting payment secrets now works on hosts without the native PHP sodium extension (WordPress's bundled polyfill), instead of erroring when saving a Stripe key.
* Reviews: the review form opens from the personal link sent after a stay (a short note shows otherwise), so a submission is never silently refused; standalone placements of the form also work from that link.
* Payments: online checkout is card payments only; the Encryption key and Payments settings tabs appear only to administrators who can use them.
* Channels: fixed saving an iCal feed URL that contains percent-encoding (e.g. some Google Calendar links).
* Emails: custom templates that referenced a now-removed merge tag render cleanly.
* Compatibility and conformity: "Tested up to" set to the current WordPress version, documentation corrected, and further security and robustness hardening.

= 1.0.12 =
* Channels: iCal calendar sync — connect your platform feeds and export your own calendar.
* Security: the encryption key, the Stripe keys and the security settings are now restricted to full administrators; the encryption-key file write is hardened against web exposure.
* Documentation: the "External services" section and the encryption-key FAQ now match the plugin's exact behaviour.
* Hardening: stricter validation on the public quote, booking and review endpoints, a Checkout session expiry aligned with the hold time, and a stricter payment webhook.

= 1.0.11 =
* Maintenance and compatibility improvements.

= 1.0.10 =
* Reservations: you can now permanently delete a finished reservation (cancelled, expired, or a past stay) to keep the history from growing — a per-row Delete button frees its dates and removes the row. A still-active, upcoming booking must be cancelled first.

= 1.0.9 =
* The "Back up your encryption key" reminder now sits just below the header and above the page content on every admin screen, instead of appearing inside the first block.

= 1.0.8 =
* Channels: fixed saving the iCal feed — a webcal:// address is now accepted (read as https), and an empty, local or private address is refused with a clear message instead of silently doing nothing. "Save channel" now reliably stores the feed, which stays in the fields on reload, and "Remove channel" clears it.
* Removed a redundant sentence from the Channels screen.

= 1.0.7 =
* Channels: the iCal feed editor stores and removes feeds reliably — "Save channel" keeps what you entered in the fields on reload, "Remove channel" clears it.
* Help: completed the in-plugin help so every free feature is documented (location map, beds, stay rules, fees and taxes, guests and currency, free cancellation, quote simulator, manual calendar blocks, owner validation, footer and social links).

= 1.0.6 =
* Maintenance and compatibility improvements.

= 1.0.5 =
* Maintenance and compatibility improvements.

= 1.0.4 =
* Pricing: the "Save pricing" button now sits at the very bottom of the screen, below the Seasons and Quote simulator blocks.
* The "free cancellation until …" line is shown only when the stay is paid in full online, and only while the deadline is still in the future for the chosen dates.

= 1.0.3 =
* The price breakdown now shows its line labels (Accommodation, Cleaning fee, Tourist tax…) in the visitor's language instead of always in English.
* The booking button reads "Book and pay" when the stay is paid in full online, and "Book" when it is a no-payment request.
* Changing the dates or the number of guests after a quote sends the form back to the availability step, so a new quote is made for the new dates.
* New Pricing option: offer free cancellation up to a chosen number of days before check-in; the deadline date is shown with the quoted price.
* Site layout editor: the elements palette now stays in view while scrolling, and the Pages and Menu sections (and each page) fold away as accordions.

= 1.0.2 =
* Fixed the front booking-conditions consent, which showed a mix of English and the chosen language (a stray escape in a translation key); it now reads fully in the selected language.
* The booking form no longer shows the browser's own (device-language) "required field" popup: dates are validated in-page with EquaRent's localised messages.
* Front translation pass: added the missing strings ("View full screen", review consent) and polished wording and term consistency across French, German, Spanish and Portuguese.

= 1.0.1 =
* The availability calendar and the booking form now initialise reliably on sites built with a page builder that defers or late-injects scripts (e.g. Kubio): the front configuration is attached at script registration, so it is always present when the scripts run.
* Settings → General: new "Require owner validation" toggle — keep every booking pending for manual validation, or auto-confirm no-payment bookings (online payments always wait for the payment).

= 1.0.0 =
* First stable release.
* Online payment is all-or-nothing: pay the full stay with Stripe, or take no online payment (a booking request you confirm). Stripe is connection-tested; "Pay in full" is disabled until a valid key is connected.
* Booking tunnel with an availability calendar, real-time date check and the required booking consents.
* Reservations: confirm a booking request by hand, with a paginated list and status tabs.
* A payment-result page shows the guest the outcome on return from Stripe.
* Appearance: personalise your accent and deep colours and your logo.
