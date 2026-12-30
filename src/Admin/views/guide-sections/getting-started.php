<?php
/**
 * Guide section: how to use the Fashinola plugin.
 *
 * Merchant documentation for install, account connection, credits, and settings.
 * Describes the screens a store owner uses. It does not describe connection secrets.
 *
 * @package Fashinola
 */

defined( 'ABSPATH' ) || exit;

use Fashinola\Admin\FashinolaAdminNav;
use Fashinola\Admin\GenerationsPage;
use Fashinola\Admin\GuidePage;
use Fashinola\Api\ApiEnvironment;
use Fashinola\WooCommerce\SettingsRegistrar;
?>
<section class="fashinola-guide-section fashinola-guide-section--getting-started">
	<p class="fashinola-guide-intro">
		<?php esc_html_e( 'Fashinola places a garment you already sell onto a model photo or ghost mannequin you already have, then saves a still image in WordPress. Shoppers only see the photos you publish. The plugin does not add a camera to the store, and it does not make a video.', 'fashinola' ); ?>
	</p>
	<p class="fashinola-guide-docs">
		<?php
		echo wp_kses_post(
			sprintf(
				/* translators: %s: link to the Fashinola documentation */
				esc_html__( 'The steps below cover install, connecting the store, and the generation settings. The same steps are in the %s.', 'fashinola' ),
				FashinolaAdminNav::documentation_link()
			)
		);
		?>
	</p>

	<h2><?php esc_html_e( 'What the store needs', 'fashinola' ); ?></h2>
	<?php
	echo wp_kses_post(
		\Fashinola\Admin\GuideContent::render_checklist(
			array(
				__( 'WordPress 6.5 or newer, PHP 7.4 or newer, and WooCommerce 8.2 or newer', 'fashinola' ),
				__( 'HTTPS and pretty permalinks, so the store can finish connecting to Fashinola', 'fashinola' ),
				__( 'A Fashinola account with credits', 'fashinola' ),
				__( 'At least one product image to use as the garment', 'fashinola' ),
				__( 'A model photo or ghost mannequin image you are allowed to use', 'fashinola' ),
			),
			'good'
		)
	);
	?>

	<ol class="fashinola-guide-steps">
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Install WooCommerce, then Fashinola', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'Activate WooCommerce first. Then activate Fashinola. Turning the plugin on does not contact Fashinola and does not send the site address.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Create the account', 'fashinola' ); ?></h2>
				<p>
					<?php
					$fashinola_register_url  = ApiEnvironment::get_register_url();
					$fashinola_register_host = wp_parse_url( $fashinola_register_url, PHP_URL_HOST );
					$fashinola_register_name = is_string( $fashinola_register_host ) && '' !== $fashinola_register_host ? $fashinola_register_host : 'fashinola.com';
					printf(
						/* translators: %s: Fashinola registration URL */
						esc_html__( 'Create the merchant account on %s before you connect the store. Credits and the subscription stay on that account. WordPress does not keep a second credit balance.', 'fashinola' ),
						'<a href="' . esc_url( $fashinola_register_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $fashinola_register_name ) . '</a>'
					);
					?>
				</p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Connect this store', 'fashinola' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: WooCommerce Fashinola settings URL */
						esc_html__( 'Open %s and click Connect Account. Fashinola opens in the browser so you can sign in and approve this website. There is no API key to copy and paste. The site is registered only after that click.', 'fashinola' ),
						'<a href="' . esc_url( SettingsRegistrar::settings_url() ) . '">' . esc_html__( 'WooCommerce → Settings → Fashinola', 'fashinola' ) . '</a>'
					);
					?>
				</p>
				<p><?php esc_html_e( 'When the connection succeeds, the same screen shows the account email, plan, subscription status, and available credits. Someone who can manage WooCommerce connects the account. People who can edit products can run try-ons.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Confirm the email if you want welcome credits', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'A new account receives 15 welcome credits after the email address is confirmed on Fashinola.com. At the current service price of 5 credits per image, that is three try-ons. The product screen shows the cost and balance returned by Fashinola. The settings screen links to pricing for more credits or a plan.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Set the defaults you want for the catalog', 'fashinola' ); ?></h2>
				<p><?php esc_html_e( 'The Generation section on the same settings screen is the store default. Each try-on starts from these values. You can change them for one product without changing the store default. Auto is a sensible start for category and photo type.', 'fashinola' ); ?></p>
			</div>
		</li>
		<li class="fashinola-guide-step">
			<div class="fashinola-guide-step__content">
				<h2><?php esc_html_e( 'Run the first try-on on a saved product', 'fashinola' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: photo shoot guide URL, 2: product try-on guide URL */
						esc_html__( 'Save the product first. Then follow the %1$s, or the button-by-button %2$s if you want every control named.', 'fashinola' ),
						'<a href="' . esc_url( GuidePage::url( 'photo-shoot' ) ) . '">' . esc_html__( 'product photo shoot', 'fashinola' ) . '</a>',
						'<a href="' . esc_url( GuidePage::url( 'product-tryon' ) ) . '">' . esc_html__( 'try-on steps', 'fashinola' ) . '</a>'
					);
					?>
				</p>
			</div>
		</li>
	</ol>

	<h2><?php esc_html_e( 'Generation settings', 'fashinola' ); ?></h2>
	<p class="fashinola-guide-overview-lead">
		<?php esc_html_e( 'These options describe the garment and the file you want back. They do not change prices, stock, or orders.', 'fashinola' ); ?>
	</p>
	<dl class="fashinola-guide-defs">
		<div>
			<dt><?php esc_html_e( 'Garment category', 'fashinola' ); ?></dt>
			<dd><?php esc_html_e( 'Top, Bottom, One-piece, or Auto. This tells Fashinola which part of the outfit to replace. Use the info button in the try-on window for picture examples. Auto is fine when the photo makes the type obvious.', 'fashinola' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Garment photo type', 'fashinola' ); ?></dt>
			<dd><?php esc_html_e( 'Model when the garment photo is already on a person. Flat lay for a flat lay, a hanger, or a ghost mannequin product shot. Auto lets the service decide.', 'fashinola' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Number of images', 'fashinola' ); ?></dt>
			<dd><?php esc_html_e( '1 to 10 variations in one run. One image is enough for a tight catalog pass. More than one gives extra chances in the same run, because results vary.', 'fashinola' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Background', 'fashinola' ); ?></dt>
			<dd><?php esc_html_e( 'Auto leaves the background to the service. Transparent asks for a transparent background. Opaque asks for a solid background.', 'fashinola' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Output format and compression', 'fashinola' ); ?></dt>
			<dd><?php esc_html_e( 'PNG is the highest-quality file. JPEG and WebP can be smaller. Compression (0–100) applies to JPEG and WebP. Higher usually means a sharper file and a larger download. PNG ignores compression.', 'fashinola' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Safety checker', 'fashinola' ); ?></dt>
			<dd><?php esc_html_e( 'When it is on, the garment image is checked for unsafe content before generation. Leave it on unless you have a reason to turn it off for one try-on.', 'fashinola' ); ?></dd>
		</div>
	</dl>

	<h2><?php esc_html_e( 'Credits', 'fashinola' ); ?></h2>
	<p><?php esc_html_e( 'The try-on window shows the cost of that run and the balance the account returns. A finished try-on spends credits. A failed try-on does not keep that charge. When the balance is empty, Fashinola refuses the next generation. Settings, account details, image selection, and earlier results stay available. Credits already on the account can still be used when the subscription is inactive. Buy credits or start a plan on Fashinola.com when you want more try-ons.', 'fashinola' ); ?></p>
	<p>
		<a href="<?php echo esc_url( ApiEnvironment::get_pricing_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See current plans and credit packs', 'fashinola' ); ?></a>
	</p>

	<h2><?php esc_html_e( 'Where to look after you start', 'fashinola' ); ?></h2>
	<div class="fashinola-guide-columns">
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'On the product', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'The Fashinola Try-On box lists recent try-ons for that product and is where you start a new one.', 'fashinola' ); ?></p>
		</div>
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'Across the catalog', 'fashinola' ); ?></h3>
			<p>
				<?php
				printf(
					/* translators: %s: generations screen URL */
					esc_html__( '%s lists every try-on, with the product, the model, the garment, and the status. An in-progress list refreshes while the page stays open.', 'fashinola' ),
					'<a href="' . esc_url( GenerationsPage::list_url() ) . '">' . esc_html__( 'Fashinola → Generations', 'fashinola' ) . '</a>'
				);
				?>
			</p>
		</div>
		<div class="fashinola-guide-callout">
			<h3><?php esc_html_e( 'In the Media Library', 'fashinola' ); ?></h3>
			<p><?php esc_html_e( 'A finished try-on is saved as a normal WordPress image. Adding it to the product gallery is a separate choice.', 'fashinola' ); ?></p>
		</div>
	</div>

	<div class="fashinola-guide-note">
		<h2><?php esc_html_e( 'Disconnecting or removing the plugin', 'fashinola' ); ?></h2>
		<p><?php esc_html_e( 'Disconnect Account on the settings screen unlinks this website from the Fashinola account. Product settings and try-on history stay. You need to connect again before the next try-on. Deactivating the plugin leaves settings in place. Deleting Fashinola removes the plugin settings and the saved try-on records. Pictures already in the Media Library, including ones in product galleries, stay.', 'fashinola' ); ?></p>
		<p><?php esc_html_e( 'A try-on sends the model photo, the garment photo, and the options for that job, then downloads the finished still into the Media Library. Only send photos you have the right to use.', 'fashinola' ); ?></p>
	</div>
</section>
