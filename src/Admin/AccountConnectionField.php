<?php
/**
 * Fashinola account connection panel on the WooCommerce settings tab.
 *
 * @package Fashinola
 */

namespace Fashinola\Admin;

use Fashinola\Account\ConnectionStatus;
use Fashinola\Account\CreditNoticePolicy;
use Fashinola\Account\EmailConfirmationNoticePolicy;
use Fashinola\Account\PricingPortal;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the connect and connected states inside WooCommerce settings.
 */
class AccountConnectionField {

	/**
	 * @param array<string, mixed> $field Field definition.
	 * @return void
	 */
	public static function render( array $field ) {
		unset( $field );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$view = ConnectionStatus::get( false );

		echo '<tr class="fashinola-account-row"><td colspan="2">';
		echo '<div class="fashinola-account">';

		self::render_heading( $view );
		self::render_state_notice( $view );
		self::render_meta( $view );
		self::render_actions( $view );

		echo '</div>';
		echo '</td></tr>';
	}

	/**
	 * @param array<string, mixed> $view Connection view.
	 * @return void
	 */
	private static function render_heading( array $view ) {
		$connected = self::is_connected_state( $view );

		if ( $connected ) {
			return;
		}

		echo '<h3>' . esc_html__( 'Connect Your Fashinola Account', 'fashinola' ) . '</h3>';
		echo '<p>' . esc_html__( 'Connect your WordPress store to your Fashinola account to manage your subscription, credits and AI fashion photography generation.', 'fashinola' ) . '</p>';
	}

	/**
	 * @param array<string, mixed> $view Connection view.
	 * @return void
	 */
	private static function render_state_notice( array $view ) {
		$state   = isset( $view['state'] ) ? (string) $view['state'] : '';
		$credits = CreditNoticePolicy::normalize_credits( isset( $view['credits'] ) ? $view['credits'] : null );

		if ( 'api_unavailable' === $state ) {
			self::render_inline_notice(
				'warning',
				__( 'Fashinola could not be reached. The saved connection was kept.', 'fashinola' ),
				false
			);
		} elseif ( 'revoked' === $state ) {
			self::render_inline_notice(
				'warning',
				__( 'This WordPress installation was revoked in Fashinola.', 'fashinola' ),
				false
			);
		} elseif ( 'token_invalid' === $state ) {
			self::render_inline_notice(
				'warning',
				__( 'Fashinola rejected the installation credentials. Try connecting again.', 'fashinola' ),
				false
			);
		}

		if ( EmailConfirmationNoticePolicy::should_show_notice( $view ) ) {
			$dashboard = EmailConfirmationNoticePolicy::dashboard_url();
			echo '<div class="notice notice-info inline fashinola-account__notice"><p>';
			echo esc_html( EmailConfirmationNoticePolicy::notice_message() );
			echo ' ';
			echo wp_kses_post(
				sprintf(
					'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
					esc_url( $dashboard ),
					esc_html__( 'Open your Fashinola dashboard', 'fashinola' )
				)
			);
			echo ' ';
			echo esc_html__( 'to resend the confirmation email.', 'fashinola' );
			echo '</p></div>';
		}

		if ( CreditNoticePolicy::should_show_pricing_cta_for_subscription( $state ) ) {
			$subscription_copy = null !== $credits && $credits > 0
				? __( 'Your Fashinola subscription is not active. Try-ons can still use the credits already on this account. Start a plan from your Fashinola dashboard when you want a subscription.', 'fashinola' )
				: __( 'Your Fashinola subscription is not active. Start a plan on Fashinola.com when you want a subscription.', 'fashinola' );
			self::render_inline_notice(
				'warning',
				$subscription_copy,
				true
			);
		} elseif ( CreditNoticePolicy::should_show_no_credits_notice( $state, $credits ) ) {
			self::render_inline_notice(
				'warning',
				__( 'This account has no available credits. Subscribe or buy credits on Fashinola.com to run try-on generations.', 'fashinola' ),
				true
			);
		} elseif ( CreditNoticePolicy::should_show_low_balance_notice( $state, $credits ) ) {
			self::render_inline_notice(
				'info',
				sprintf(
					/* translators: %d: remaining Fashinola credits */
					__( 'Your Fashinola credit balance is low (%d credits left). Buy more credits before you run out.', 'fashinola' ),
					$credits
				),
				true
			);
		}
	}

	/**
	 * @param string $level  notice-info|warning|error mapped to WP notice class.
	 * @param string $text   Notice text.
	 * @param bool   $pricing_cta Whether to append the pricing page link.
	 * @return void
	 */
	private static function render_inline_notice( $level, $text, $pricing_cta ) {
		$level = in_array( $level, array( 'info', 'warning', 'error' ), true ) ? $level : 'info';

		echo '<div class="notice notice-' . esc_attr( $level ) . ' inline fashinola-account__notice"><p>';
		echo esc_html( $text );

		if ( $pricing_cta ) {
			echo wp_kses_post( self::pricing_link_markup() );
		}

		echo '</p></div>';
	}

	/**
	 * @return string
	 */
	private static function pricing_link_markup() {
		$url = PricingPortal::link_url();

		if ( '' === $url ) {
			return '';
		}

		return ' <a class="fashinola-account__pricing-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View pricing and buy credits', 'fashinola' ) . '</a>';
	}

	/**
	 * @param array<string, mixed> $view Connection view.
	 * @return void
	 */
	private static function render_meta( array $view ) {
		$rows = array();

		if ( self::is_connected_state( $view ) || ( ! empty( $view['preserved'] ) && ! empty( $view['account_email'] ) ) ) {
			$rows[] = array( __( 'Status', 'fashinola' ), self::connection_label( $view ) );
			$rows[] = array( __( 'Account email', 'fashinola' ), self::email_link( isset( $view['account_email'] ) ? (string) $view['account_email'] : '' ) );
			$rows[] = array( __( 'Connected website', 'fashinola' ), self::website_link( isset( $view['connected_site_url'] ) ? (string) $view['connected_site_url'] : '' ) );
			$rows[] = array( __( 'Plan', 'fashinola' ), self::plain( isset( $view['plan'] ) ? (string) $view['plan'] : '' ) );
			$rows[] = array( __( 'Subscription status', 'fashinola' ), self::plain( self::subscription_label( isset( $view['subscription_status'] ) ? (string) $view['subscription_status'] : '' ) ) );
			$rows[] = array( __( 'Available credits', 'fashinola' ), self::credits( isset( $view['credits'] ) ? $view['credits'] : null ) );
			$rows[] = array( __( 'Connection date', 'fashinola' ), self::plain( self::format_date( isset( $view['connected_at'] ) ? (string) $view['connected_at'] : '' ) ) );
		} else {
			$rows[] = array( __( 'Website', 'fashinola' ), self::website_link( isset( $view['site_url'] ) ? (string) $view['site_url'] : '' ) );
			$rows[] = array( __( 'Registration status', 'fashinola' ), 'registered' === ( isset( $view['registration_status'] ) ? $view['registration_status'] : '' ) ? esc_html__( 'Registered', 'fashinola' ) : esc_html__( 'Not registered', 'fashinola' ) );
			$rows[] = array( __( 'Administrator email', 'fashinola' ), self::email_link( isset( $view['admin_email'] ) ? (string) $view['admin_email'] : '' ) );
			$rows[] = array( __( 'Account connection', 'fashinola' ), self::connection_label( $view ) );
		}

		echo '<dl class="fashinola-account__meta">';

		foreach ( $rows as $row ) {
			echo '<div><dt>' . esc_html( $row[0] ) . '</dt><dd>' . wp_kses_post( $row[1] ) . '</dd></div>';
		}

		echo '</dl>';
	}

	/**
	 * @param array<string, mixed> $view Connection view.
	 * @return void
	 */
	private static function render_actions( array $view ) {
		$action = admin_url( 'admin-post.php' );

		wp_nonce_field( 'fashinola_account_connection', 'fashinola_account_nonce', false );

		if ( ! empty( $view['show_connect'] ) ) {
			printf(
				'<button type="submit" class="button button-primary" name="action" value="fashinola_connect_account" formaction="%1$s">%2$s</button>',
				esc_url( $action ),
				esc_html__( 'Connect Account', 'fashinola' )
			);
			echo '<p class="description">' . esc_html__( 'You will be redirected to Fashinola.com to register or sign in and authorize this website.', 'fashinola' ) . '</p>';
		}

		if ( ! empty( $view['show_retry'] ) ) {
			printf(
				'<button type="submit" class="button" name="action" value="fashinola_refresh_account" formaction="%1$s">%2$s</button> ',
				esc_url( $action ),
				esc_html__( 'Retry', 'fashinola' )
			);
		}

		if ( ! empty( $view['show_disconnect'] ) ) {
			echo '<details class="fashinola-account__confirm">';
			echo '<summary class="button">' . esc_html__( 'Disconnect Account', 'fashinola' ) . '</summary>';
			echo '<p>' . esc_html__( 'Disconnect this website from your Fashinola account? The plugin installation, product settings, and generation history stay in place.', 'fashinola' ) . '</p>';
			printf(
				'<button type="submit" class="button" name="action" value="fashinola_disconnect_account" formaction="%1$s">%2$s</button>',
				esc_url( $action ),
				esc_html__( 'Disconnect', 'fashinola' )
			);
			echo '</details>';
		}
	}

	/**
	 * @param array<string, mixed> $view Connection view.
	 * @return bool
	 */
	private static function is_connected_state( array $view ) {
		$state = isset( $view['state'] ) ? (string) $view['state'] : '';

		return in_array( $state, array( 'connected', 'subscription_inactive' ), true );
	}

	/**
	 * @param array<string, mixed> $view Connection view.
	 * @return string
	 */
	private static function connection_label( array $view ) {
		$state = isset( $view['state'] ) ? (string) $view['state'] : '';

		switch ( $state ) {
			case 'connected':
				return esc_html__( 'Connected', 'fashinola' );
			case 'subscription_inactive':
				return esc_html__( 'Connected, subscription inactive', 'fashinola' );
			case 'disconnected':
				return esc_html__( 'Disconnected', 'fashinola' );
			case 'revoked':
				return esc_html__( 'Installation revoked', 'fashinola' );
			case 'api_unavailable':
				return esc_html__( 'Temporarily unavailable', 'fashinola' );
			case 'token_invalid':
				return esc_html__( 'Credentials rejected', 'fashinola' );
			case 'not_registered':
				return esc_html__( 'Not connected', 'fashinola' );
			default:
				return esc_html__( 'Not connected', 'fashinola' );
		}
	}

	/**
	 * @param string $status Subscription status slug.
	 * @return string
	 */
	private static function subscription_label( $status ) {
		switch ( $status ) {
			case 'active':
				return __( 'Active', 'fashinola' );
			case 'trialing':
			case 'trial':
				return __( 'Trial', 'fashinola' );
			case 'inactive':
				return __( 'Inactive', 'fashinola' );
			case '':
				return '';
			default:
				return ucfirst( str_replace( '_', ' ', $status ) );
		}
	}

	/**
	 * @param string $email Email address.
	 * @return string
	 */
	private static function email_link( $email ) {
		$email = sanitize_email( $email );

		if ( ! is_email( $email ) ) {
			return esc_html__( 'Not available', 'fashinola' );
		}

		return '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
	}

	/**
	 * @param string $url Website URL.
	 * @return string
	 */
	private static function website_link( $url ) {
		$url = esc_url( $url );

		if ( '' === $url ) {
			return esc_html__( 'Not available', 'fashinola' );
		}

		return '<a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a>';
	}

	/**
	 * @param string $value Plain text.
	 * @return string
	 */
	private static function plain( $value ) {
		$value = trim( $value );

		if ( '' === $value ) {
			return esc_html__( 'Not available', 'fashinola' );
		}

		return esc_html( $value );
	}

	/**
	 * @param mixed $credits Credit count.
	 * @return string
	 */
	private static function credits( $credits ) {
		if ( ! is_int( $credits ) && ! ( is_string( $credits ) && is_numeric( $credits ) ) ) {
			return esc_html__( 'Not available', 'fashinola' );
		}

		return esc_html( (string) (int) $credits );
	}

	/**
	 * @param string $value Date string from the API.
	 * @return string
	 */
	private static function format_date( $value ) {
		$timestamp = strtotime( $value );

		if ( ! $timestamp ) {
			return '';
		}

		$date_format = get_option( 'date_format' );
		$time_format = get_option( 'time_format' );
		$format      = trim( ( is_string( $date_format ) ? $date_format : '' ) . ' ' . ( is_string( $time_format ) ? $time_format : '' ) );

		if ( '' === $format ) {
			$format = 'Y-m-d H:i';
		}

		if ( function_exists( 'wp_date' ) ) {
			return wp_date( $format, $timestamp );
		}

		return date_i18n( $format, $timestamp );
	}
}
