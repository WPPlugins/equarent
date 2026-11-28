<?php
/**
 * Email transport. Sends rich HTML through wp_mail with a configured sender (From)
 * identity. Bodies are wrapped in a lightly-branded responsive shell.
 *
 * Delivery itself is left to WordPress: if the site has the Brevo (or any SMTP)
 * plugin installed, it intercepts wp_mail and routes the message — EquaRent does
 * NOT talk to any email API directly. Only the sender name/email are configured here.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Mailer {

	const OPTION = 'equarent_brevo';

	/**
	 * Sender identity (From name/email). Stored in the equarent_brevo option (kept
	 * for backward compatibility; no API key is stored any more).
	 *
	 * @return array{sender_name:string,sender_email:string}
	 */
	public static function settings() {
		$o = get_option( self::OPTION, array() );
		$o = is_array( $o ) ? $o : array();
		return wp_parse_args(
			$o,
			array(
				'sender_name'  => '',
				'sender_email' => '',
			)
		);
	}

	private static function sender() {
		$s     = self::settings();
		$email = is_email( $s['sender_email'] ) ? $s['sender_email'] : get_option( 'admin_email' );
		$name  = '' !== trim( (string) $s['sender_name'] ) ? $s['sender_name'] : get_bloginfo( 'name' );
		return array( 'name' => $name, 'email' => $email );
	}

	/** Send an HTML email; returns true on success. */
	public static function send( $to, $subject, $body_html ) {
		if ( ! is_email( $to ) ) {
			return false;
		}
		$html   = self::wrap( $subject, $body_html );
		$sender = self::sender();
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			sprintf( 'From: %s <%s>', $sender['name'], $sender['email'] ),
		);
		return wp_mail( $to, $subject, $html, $headers );
	}

	/** Wrap a body fragment in a branded, responsive HTML shell (inline styles for email clients). */
	public static function wrap( $subject, $body_html ) {
		$appearance = EquaRent_Front::appearance();
		$accent     = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $appearance['accent'] ) ? $appearance['accent'] : '#1981de';
		$navy       = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $appearance['deep'] ) ? $appearance['deep'] : '#0c3a66';
		$name       = get_bloginfo( 'name' );
		$listing    = EquaRent_Listing::get();
		if ( '' !== trim( (string) $listing->name ) ) {
			$name = $listing->name;
		}
		$head  = '<div style="background:' . esc_attr( $navy ) . ';color:#fff;padding:20px 24px;font-size:18px;font-weight:700;border-radius:10px 10px 0 0">' . esc_html( $name ) . '</div>';
		$foot  = '<div style="padding:16px 24px;color:#8a95a5;font-size:12px">' . esc_html( home_url() ) . '</div>';
		$style = 'font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;max-width:600px;margin:0 auto;border:1px solid #e2ebf3;border-radius:10px;overflow:hidden;color:#1d2327;line-height:1.6';
		$inner = '<div style="padding:4px 24px">' . $body_html . '</div>';
		// Apply the accent to links inside the body.
		$inner = str_replace( '<a ', '<a style="color:' . esc_attr( $accent ) . '" ', $inner );
		return '<div style="background:#f3f8fd;padding:20px"><div style="' . $style . '">' . $head . $inner . $foot . '</div></div>';
	}
}
