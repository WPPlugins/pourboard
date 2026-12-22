=== PourBoard: Tap List & Drink Menu Board ===
Contributors: paduaworks
Tags: tap list, beer menu, drink menu, wine list, coffee menu
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A live tap list, wine and zero-proof list or coffee menu for your site. Mark a keg kicked in one tap; the menu updates. QR code and print included.

== Description ==

PourBoard puts a menu that changes every week on your own site: what is on tap, what wine is open, which coffees just came out of the roaster. Staff update it from a phone in seconds, and guests see it on your site or on a printed QR code at the table.

**Made for three kinds of venue**

* **Taproom & Cider:** tap number, brewery, style, ABV, IBU, tasting notes, pour sizes and prices (5 oz, 16 oz, flight). Status Full → Half → Low → Kicked → On deck.
* **Wine & Zero-Proof Bar:** producer, grape or base, region, glass, carafe and bottle prices, pairing, zero-proof and low-ABV tags.
* **Coffee & Tea Roaster:** origin, farm, roast, process, cup and bag prices, decaf and caffeine-free tags, "Fresh batch" and "Next roast".

**What you get, free**

* Unlimited drinks on your board.
* One-tap status button: tap once to move a keg from Full to Half to Low to Kicked. Kicked or sold-out drinks leave the menu on their own; "On deck" drinks show under "Coming soon".
* The "PourBoard menu" block and the `[pourboard]` shortcode, in a cards or compact layout, with a light and a dark taproom look.
* A QR code for your menu page, made in your browser (SVG or PNG), for table tents and the bar.
* A printable menu (print or save as PDF) with the QR code on it.
* Sample drinks for each venue type to start from.
* No account, no tracking, no ads, no external requests. Your menu is stored in your own WordPress database.

**PourBoard Pro (separate add-on, optional)**

A separate paid add-on adds a full-screen TV wall for the screen behind the bar (with promo slides), up to 20 boards (draft, cans, zero-proof...), guest search and filters, two more looks, your logo, font and colours, and CSV import/export. It is sold at https://paduaworks.com/pourboard/ and is not needed for anything listed above.

== Installation ==

1. Install and activate PourBoard.
2. Open **PourBoard** in the dashboard menu. Pick your venue type, then add your drinks or load the samples.
3. Add the **PourBoard menu** block to a page (or paste `[pourboard]`), and publish.
4. Enter that page's address under "Menu page address" so the QR code and the printed menu point to it.

== Frequently Asked Questions ==

= Who can edit the board? =

Editors and administrators. A developer can change this with the `pourboard_capability` filter.

= Does it send data anywhere? =

No. PourBoard makes no requests to other sites, loads no fonts or scripts from other sites, and sets no cookies. The QR code is generated in your browser.

= Can I show the menu in a sidebar or a narrow column? =

Yes. Use the "Compact list" layout in the block settings, or `[pourboard layout="compact"]`.

= Why do kicked or sold-out drinks disappear? =

Guests only see what they can order. Kicked drinks stay in your list in the dashboard, so one tap puts them back when the keg is replaced.

== Screenshots ==

1. The menu on a taproom site, dark look.
2. The board editor on a phone: one tap changes a keg's status.
3. The printable menu with its QR code.

== Changelog ==

= 1.0.0 =
* First release.
