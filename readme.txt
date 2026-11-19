=== Amaspace 3D Product Configurator ===
Contributors: amaspace
Tags: customizer, integration, api, product, amaspace
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.2
Stable tag: 1.0.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

3D product configurator for WooCommerce. Customers customize a product in real time and add it to the cart.


== Description ==
Amaspace is a powerful WordPress plugin that integrates your site with the Amaspace platform, providing seamless API connectivity, product integration, and precompose features for workflow automation.

Additionally, this plugin extends WooCommerce by adding a customizable product builder (customizer) that can be embedded on product pages or any other page. This allows your customers to create unique, personalized products in real-time, customize options such as colors, text, images, and other attributes, and then add their custom creations directly to the cart for purchase.

Ideal for businesses selling customizable items like apparel, mugs, phone cases, personalized gifts, and more, Amaspace empowers your customers to design and order products tailored specifically to their needs, enhancing user experience and boosting sales.

== Installation ==
1. Upload the `amaspace` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Configure the plugin settings as needed.

== Frequently Asked Questions ==
= How much does it cost? =
The plugin is free. It connects to an Amaspace account. Plans start from $29 a month, with a 7-day free trial and then $1 a month for the first three months. See https://amaspace.co/pricing

= How do I connect to the AMA platform? =
Go to the plugin settings page and enter your API credentials to connect.

= Where can I get support? =
For support, please contact the plugin author or visit the plugin's documentation.

== Changelog ==
= 1.0.8 =
* Renamed the plugin to Amaspace 3D Product Configurator.
* Tested with WordPress 7.1.
* Updated the Terms of Use and Privacy Policy links.
* Rewrote the short description and completed the list of external services.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==
= 1.0.0 =
First release of AMA Customizer.


== External Services ==

This plugin connects to external services provided by the Amaspace platform to enable product precomposition, integration, and live customization.

**Service: Amaspace API**  
- **Endpoints Used**:
  - `https://integration.amaspace.co/precompose/create-precompose`
    - Sends: product name, description, price, image (base64), Amaspace product ID, configuration date, and access token.
    - Purpose: Checks if a product with the same configuration already exists in Amaspace. If yes, returns existing ID. If not, creates a new product and returns its ID.
  - `https://integration.amaspace.co/precompose/create-integration`
    - Sends: WordPress product ID and Amaspace precompose ID.
    - Purpose: Creates a link between your WooCommerce product and the Amaspace product, so repeated configurations reuse the same precomposed data.
  - `https://integration.amaspace.co/precompose/create-order`
    - Sends: WooCommerce order ID, the customer's billing email, first name and last name, order total, Amaspace precompose ID, quantity, item price, and access token.
    - Purpose: Records an order that contains a configured product in your Amaspace account. Sent when such an order is placed.
  - `https://integration.amaspace.co/main-api/product/{product_id}`
    - Sends: WordPress product ID.
    - Purpose: Looks up the Amaspace product linked to a WooCommerce product, to decide whether the customizer is shown on its product page.
- [Terms of Use](https://amaspace.co/terms-and-conditions)  
- [Privacy Policy](https://amaspace.co/privacy-policy)

**Service: Amaspace Customizer Frontend**  
- **URL Used**:
  - `https://app.amaspace.co/iframe/{access_token}?productID={product_id}&selectedProductID={product_id}`
    - Sends: your Amaspace access token and the Amaspace product ID.
    - Purpose: Loads the visual customizer interface inside an iframe for end-users to interact with and customize the product in real-time.