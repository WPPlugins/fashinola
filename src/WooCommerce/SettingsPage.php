<?php
/**
 * Fashinola WooCommerce settings tab.
 *
 * @package Fashinola
 */

namespace Fashinola\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Fashinola under WooCommerce → Settings.
 */
class SettingsPage extends \WC_Settings_Page {

	/**
	 * Settings tab ID.
	 */
	const TAB_ID = 'fashinola';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = self::TAB_ID;
		$this->label = __( 'Fashinola', 'fashinola' );

		parent::__construct();

		add_action( 'woocommerce_settings_' . $this->id, array( $this, 'render_docs_intro' ), 9 );
	}

	/**
	 * Short pointer to the public documentation, above the settings fields.
	 *
	 * @return void
	 */
	public function render_docs_intro() {
		echo '<p class="fashinola-settings-docs">';
		echo wp_kses_post(
			sprintf(
				/* translators: %s: link to the Fashinola documentation */
				esc_html__( 'Setup, the options on this screen, and choosing photos are explained in the %s.', 'fashinola' ),
				\Fashinola\Admin\FashinolaAdminNav::documentation_link()
			)
		);
		echo '</p>';
	}

	/**
	 * Setting page icon.
	 *
	 * @var string
	 */
	public $icon = 'camera';

	/**
	 * Get settings for the default section.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function get_settings_for_default_section() {
		$settings     = \Fashinola\Settings\Settings::all();
		$option       = \Fashinola\Settings\Settings::OPTION_NAME;
		$account_desc = '';

		if ( ! \Fashinola\Account\AccountStore::is_connected() ) {
			$account_desc = __( 'Click Connect Account to register this store with Fashinola and link your merchant account. No API key to copy or paste.', 'fashinola' );
		}

		return array(
			array(
				'title' => __( 'Fashinola Account', 'fashinola' ),
				'type'  => 'title',
				'desc'  => $account_desc,
				'id'    => 'fashinola_account',
			),
			array(
				'type' => 'fashinola_account',
				'id'   => 'fashinola_account_panel',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'fashinola_account',
			),
			array(
				'title' => __( 'Generation', 'fashinola' ),
				'type'  => 'title',
				'desc'  => __( 'Configure how Fashinola generates fashion photography for your WooCommerce products.', 'fashinola' ),
				'id'    => 'fashinola_generation',
			),
			array(
				'title'   => __( 'Garment Category', 'fashinola' ),
				'id'      => $option . '[category]',
				'type'    => 'select',
				'value'   => $settings['category'],
				'default' => 'auto',
				'options' => array(
					'auto'       => __( 'Auto', 'fashinola' ),
					'top'        => __( 'Top', 'fashinola' ),
					'bottom'     => __( 'Bottom', 'fashinola' ),
					'one-piece'  => __( 'One-piece', 'fashinola' ),
				),
				'desc'    => \Fashinola\Settings\Settings::get_field_description( 'category' ),
			),
			array(
				'title'   => __( 'Garment photo type', 'fashinola' ),
				'id'      => $option . '[garment_photo_type]',
				'type'    => 'select',
				'value'   => $settings['garment_photo_type'],
				'default' => 'auto',
				'options' => array(
					'auto'     => __( 'Auto', 'fashinola' ),
					'model'    => __( 'Model', 'fashinola' ),
					'flat-lay' => __( 'Flat lay', 'fashinola' ),
				),
				'desc'    => \Fashinola\Settings\Settings::get_field_description( 'garment_photo_type' ),
			),
			array(
				'title'             => __( 'Number of images', 'fashinola' ),
				'id'                => $option . '[num_images]',
				'type'              => 'number',
				'value'             => (string) $settings['num_images'],
				'default'           => '1',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '10',
					'step' => '1',
				),
				'desc'              => \Fashinola\Settings\Settings::get_field_description( 'num_images' ),
			),
			array(
				'title'   => __( 'Background', 'fashinola' ),
				'id'      => $option . '[background]',
				'type'    => 'select',
				'value'   => $settings['background'],
				'default' => 'auto',
				'options' => array(
					'auto'        => __( 'Auto', 'fashinola' ),
					'transparent' => __( 'Transparent', 'fashinola' ),
					'opaque'      => __( 'Opaque', 'fashinola' ),
				),
				'desc'    => \Fashinola\Settings\Settings::get_field_description( 'background' ),
			),
			array(
				'title'   => __( 'Output format', 'fashinola' ),
				'id'      => $option . '[output_format]',
				'type'    => 'select',
				'class'   => 'fashinola-output-format',
				'value'   => $settings['output_format'],
				'default' => 'png',
				'options' => array(
					'png'  => __( 'PNG', 'fashinola' ),
					'jpeg' => __( 'JPEG', 'fashinola' ),
					'webp' => __( 'WebP', 'fashinola' ),
				),
				'desc'    => \Fashinola\Settings\Settings::get_field_description( 'output_format' ),
			),
			array(
				'title'             => __( 'Output compression', 'fashinola' ),
				'id'                => $option . '[output_compression]',
				'type'              => 'number',
				'class'             => 'fashinola-output-compression-row',
				'value'             => (string) $settings['output_compression'],
				'default'           => '80',
				'custom_attributes' => array(
					'min'  => '0',
					'max'  => '100',
					'step' => '1',
				),
				'desc'              => \Fashinola\Settings\Settings::get_field_description( 'output_compression' ),
			),
			array(
				'title'   => __( 'Safety checker', 'fashinola' ),
				'desc'    => \Fashinola\Settings\Settings::get_field_description( 'enable_safety_checker' ),
				'id'      => $option . '[enable_safety_checker]',
				'type'    => 'checkbox',
				'value'   => $settings['enable_safety_checker'] ? 'yes' : 'no',
				'default' => 'yes',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'fashinola_generation',
			),
		);
	}

	/**
	 * Save Fashinola settings through the plugin sanitizer.
	 *
	 * @return void
	 */
	public function save() {
		$option = \Fashinola\Settings\Settings::OPTION_NAME;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WC_Admin_Settings::save() checks the woocommerce-settings nonce before this runs. Sanitizer::sanitize() cleans the option array.
		$input = isset( $_POST[ $option ] ) ? wp_unslash( $_POST[ $option ] ) : null;

		if ( ! is_array( $input ) ) {
			return;
		}

		\Fashinola\Settings\Settings::update(
			\Fashinola\Settings\Sanitizer::sanitize( $input )
		);
	}
}
