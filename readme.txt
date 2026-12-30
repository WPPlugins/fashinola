=== Fashinola – Virtual Try-On ===
Contributors: fashinola
Tags: woocommerce, ecommerce, products, gallery, images
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI virtual try-on for WooCommerce. Turn product photos into realistic model photos with images of models you choose.

== Description ==

Fashinola helps WooCommerce store owners create realistic on-model product photos using AI virtual try-on. Turn your existing garment photos into new model images without arranging a separate photoshoot for every product.

Choose a model photograph you have the right to use and a garment image from your product. Fashinola places the garment on your selected model photo and generates a new fashion image. You can preview the result, then save it to your WordPress Media Library and add it to your product gallery.

Fashinola works with the model photos you provide. It does not generate new people or replace your original product images.

This plugin uses one external API. Try-on is not generated in WordPress. After you connect an account, the selected photos and options go to the Fashinola API at https://fashinola.com/, and the returned image is imported. No other external API receives store data. Activation does not call the API. Sent data is listed under External services.

Each gallery image and the featured image has a Fashinola Try-On button. Pick the model on the left and the garment on the right, from the Media Library, an upload, a URL, or a photo already on the product. You can swap the sides. For that run you can change the category, photo type, image count (1 to 10), background, format, compression, and safety checker. Defaults are under WooCommerce → Settings → Fashinola.

Close the view while it runs. The product box and Fashinola → Generations show the status. Preview the result, then add it to the gallery if you want it. The featured image is not replaced, and a file already in the gallery is skipped.

A Fashinola account is required at https://fashinola.com. Email confirmation adds 15 welcome credits. One image currently costs 5 credits, so that covers three images. The screen shows the cost and balance the service returns. WordPress does not keep its own credit total. Connect Account registers the site. There is no license key or API key to paste, and this plugin does not take payment. Credits and plans are at https://fashinola.com/pricing. An empty balance is refused. Existing credits still work without an active subscription.

Use a model photo you have the right to use: one standing person, full or half body, and one garment on a plain background. Group shots and busy campaign photos usually come out wrong. Check the preview before you publish. Guidance is in Fashinola → Guide and at https://fashinola.com/docs.

= Requirements =

* WordPress 6.5 or newer. Tested with WordPress 7.2.
* PHP 7.4 or newer.
* WooCommerce 8.2 or newer.
* Declared compatible with High-Performance Order Storage. Fashinola uses products and media. It does not read or write orders.

People who can edit products can run a try-on and add gallery images. Connecting the account and changing settings needs a user who can manage WooCommerce.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the `fashinola` folder to `/wp-content/plugins/`, or install the zip from Plugins → Add New.
3. Activate Fashinola. Activation does not contact the API.
4. Create an account at https://fashinola.com and confirm the email. Confirmation adds 15 welcome credits.
5. Open WooCommerce → Settings → Fashinola and click Connect Account.
6. Edit a product that has an image. Click Fashinola Try-On on the garment photo, choose a model, and generate.
7. Check the preview. Add it to the product gallery if you want it on the product. Finished images are in the Media Library.

== Frequently Asked Questions ==

= Does this plugin use an external API? =

Yes. Images are created by the Fashinola API at https://fashinola.com/. The plugin sends the request and saves the returned image. It does not generate the photo in WordPress and does not call any other external API. The API is contacted when you connect an account, refresh account details, or run a try-on. Activation does not call it. Sent data is listed under External services. Terms: https://fashinola.com/terms. Privacy: https://fashinola.com/privacy.

= Does this plugin create the model? =

No. You choose a photograph you already have, and Fashinola places the garment on that photo.

= Do I paste an API key? =

No. Click Connect Account under WooCommerce → Settings → Fashinola. Activation does not send your email address or site address.

= Can I leave the page while a try-on is running? =

Yes. The job keeps running. The product box and Fashinola → Generations show the status.

= Is the plugin free, and how do credits work? =

The plugin is free under GPLv2 or later and does not take payment. Try-on runs on Fashinola. Email confirmation adds 15 welcome credits. One image currently costs 5 credits, so that covers three images. The plugin shows the cost and balance the service returns. It does not store credits. Buy more at https://fashinola.com/pricing. Existing credits work without an active subscription. An empty balance is refused. Settings and earlier results stay available.

= Where do finished images go? =

Into the Media Library on import, and into the product gallery when you click Add to Product Gallery. The featured image is not replaced. A file already used as the featured image, or already in the gallery, is skipped.

= What data is sent, and how is the account removed? =

Nothing is sent on activation. Later requests are listed under External services. The connection uses an installation token stored in WordPress. It is not a license key and it is not shown in the browser. Disconnect, under WooCommerce → Settings → Fashinola, removes the account record. The token stays so the site can reconnect. Deleting the plugin removes settings and generation records. Media Library files stay. For data held by Fashinola, use the [privacy policy](https://fashinola.com/privacy).

= Which clothes work, and who can use this? =

Tops, bottoms, and one-piece garments such as dresses and jumpsuits. Auto lets the service pick. Small logos may not survive, so check the preview. Users who can edit products can run try-ons and add gallery images. Settings need a user who can manage WooCommerce. Fashinola is compatible with High-Performance Order Storage and does not read or write orders.

== Screenshots ==

1. WooCommerce → Settings → Fashinola, with the account connected and the store defaults.
2. The try-on window, with a model, a garment, and the options for this run.
3. A finished preview. It is added to the gallery only when you choose. The featured image stays.
4. Fashinola → Generations, with the product, model, garment, and status.
5. Fashinola → Guide, covering setup, usable photos, and a try-on on a product.

== External services ==

This plugin uses one external API. Virtual try-on is performed by the Fashinola API at https://fashinola.com/. WordPress does not generate the image. The plugin sends the request and imports the returned file into the Media Library. A Fashinola account is required. Credits and subscriptions stay on that site. The plugin does not charge the store and does not send data to any other external API.

The plugin contacts that API in these cases:

* Activating Fashinola sends no site address, email address, or other data.
* Connect Account, under WooCommerce → Settings → Fashinola, registers this site. That request sends the current user's email (or the site admin email), the site address, the WordPress version, the WooCommerce version, the store country, the site language, the timezone, a short browser label, and installation identifiers created by the plugin. No license key is pasted in. The browser opens fashinola.com so you can approve the connection, then returns here. The plugin exchanges that approval for the connection and sends the site address and the installation identifier. Later requests send the installation token Fashinola issued. That token is stored in WordPress. It is not a license key and it is not shown in the browser.
* While an administrator uses the plugin in a browser, requests also include that person's IP address and user agent for Fashinola's security log. Background status checks do not send that browser IP.
* A try-on sends the model image, the garment image, and the options for that job: category, photo type, image count, background, output format, compression, and whether the safety checker is on. The plugin checks status until the job finishes or fails, then downloads the result into the Media Library.
* Screens that show cost, credits, or subscription status request those figures from the API.
* A model or garment imported from a URL is downloaded by WordPress into the Media Library. You enter the address. It is not sent to Fashinola unless you later use that photo in a try-on.

Only send photos you have the right to use. Shoppers do not get an account, and the plugin does not add try-on to the public shop. No analytics, advertising, or other third-party service is contacted.

Service: https://fashinola.com
Documentation: https://fashinola.com/docs
Terms of service: https://fashinola.com/terms
Privacy policy: https://fashinola.com/privacy

== Changelog ==

= 1.0.0 =
* First release.
