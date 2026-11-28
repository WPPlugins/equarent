<?php
/**
 * Admin shell: menu + assets.
 *
 * @package EquaRent
 */

defined( 'ABSPATH' ) || exit;

final class EquaRent_Admin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_equarent_save_listing', array( $this, 'save_listing' ) );
		add_action( 'admin_post_equarent_save_pricing', array( $this, 'save_pricing' ) );
		add_action( 'admin_post_equarent_add_season', array( $this, 'add_season' ) );
		add_action( 'admin_post_equarent_delete_season', array( $this, 'delete_season' ) );
		add_action( 'admin_post_equarent_calendar', array( $this, 'calendar_action' ) );
		add_action( 'admin_post_equarent_cancel_reservation', array( $this, 'cancel_reservation' ) );
		add_action( 'admin_post_equarent_confirm_reservation', array( $this, 'confirm_reservation' ) );
		add_action( 'admin_post_equarent_delete_reservation', array( $this, 'delete_reservation' ) );
		add_action( 'admin_post_equarent_review_action', array( $this, 'review_action' ) );
		add_action( 'admin_post_equarent_save_payments', array( $this, 'save_payments' ) );
		add_action( 'admin_notices', array( $this, 'kek_notice' ) );
		add_action( 'admin_post_equarent_save_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_equarent_kek_generate', array( $this, 'handle_kek_generate' ) );
		add_action( 'admin_post_equarent_kek_write', array( $this, 'handle_kek_write' ) );
		add_action( 'admin_post_equarent_kek_backup', array( $this, 'handle_kek_backup' ) );
		add_action( 'admin_post_equarent_kek_restore', array( $this, 'handle_kek_restore' ) );
		add_action( 'admin_post_equarent_kek_restore_confirm', array( $this, 'handle_kek_restore_confirm' ) );
		add_action( 'admin_post_equarent_kek_snooze_backup', array( $this, 'handle_kek_snooze_backup' ) );
		add_action( 'admin_post_equarent_add_channel', array( $this, 'add_channel' ) );
		add_action( 'admin_post_equarent_remove_channel', array( $this, 'remove_channel' ) );
		add_action( 'admin_post_equarent_sync_channels', array( $this, 'sync_channels' ) );
		add_action( 'admin_post_equarent_save_sync_interval', array( $this, 'save_sync_interval' ) );
		add_action( 'wp_ajax_equarent_preview_email', array( $this, 'preview_email' ) );
		add_action( 'admin_post_equarent_save_footer', array( $this, 'save_footer' ) );
		add_action( 'admin_post_equarent_save_review_settings', array( $this, 'save_review_settings' ) );
		add_action( 'admin_post_equarent_save_appearance', array( $this, 'save_appearance' ) );
		add_action( 'admin_post_equarent_save_seo', array( $this, 'save_seo' ) );
		add_action( 'admin_post_equarent_language_default', array( $this, 'language_default' ) );
		add_action( 'admin_post_equarent_language_active', array( $this, 'language_active' ) );
		add_action( 'admin_post_equarent_texts_save', array( $this, 'texts_save' ) );
		add_action( 'admin_post_equarent_save_legal', array( $this, 'save_legal' ) );
		add_action( 'admin_post_equarent_add_legal', array( $this, 'add_legal' ) );
		add_action( 'admin_post_equarent_delete_legal', array( $this, 'delete_legal' ) );
		add_action( 'admin_post_equarent_save_emails', array( $this, 'save_emails' ) );
	}

	public function menu() {
		$equarent_icon = 'data:image/svg+xml;base64,' . base64_encode( self::menu_icon_svg() );
		add_menu_page( __( 'EquaRent', 'equarent' ), __( 'EquaRent', 'equarent' ), EQUARENT_CAP, 'equarent', array( $this, 'page_dashboard' ), $equarent_icon, 56 );
		add_submenu_page( 'equarent', __( 'Dashboard', 'equarent' ), __( 'Dashboard', 'equarent' ), EQUARENT_CAP, 'equarent', array( $this, 'page_dashboard' ) );
		add_submenu_page( 'equarent', __( 'Reservations', 'equarent' ), __( 'Reservations', 'equarent' ), EQUARENT_CAP, 'equarent-reservations', array( $this, 'page_reservations' ) );
		add_submenu_page( 'equarent', __( 'Reviews', 'equarent' ), __( 'Reviews', 'equarent' ), EQUARENT_CAP, 'equarent-reviews', array( $this, 'page_reviews' ) );
		add_submenu_page( 'equarent', __( 'Calendar', 'equarent' ), __( 'Calendar', 'equarent' ), EQUARENT_CAP, 'equarent-calendar', array( $this, 'page_calendar' ) );
		add_submenu_page( 'equarent', __( 'My property', 'equarent' ), __( 'My property', 'equarent' ), EQUARENT_CAP, 'equarent-listing', array( $this, 'page_listing' ) );
		add_submenu_page( 'equarent', __( 'Pricing', 'equarent' ), __( 'Pricing', 'equarent' ), EQUARENT_CAP, 'equarent-pricing', array( $this, 'page_rates' ) );
		add_submenu_page( 'equarent', __( 'Channels', 'equarent' ), __( 'Channels', 'equarent' ), EQUARENT_CAP, 'equarent-channels', array( $this, 'page_channels' ) );
		add_submenu_page( 'equarent', __( 'Site layout', 'equarent' ), __( 'Site layout', 'equarent' ), EQUARENT_CAP, 'equarent-layout', array( $this, 'page_layout' ) );
		add_submenu_page( 'equarent', __( 'Footer', 'equarent' ), __( 'Footer', 'equarent' ), EQUARENT_CAP, 'equarent-footer', array( $this, 'page_footer' ) );
		add_submenu_page( 'equarent', __( 'Appearance', 'equarent' ), __( 'Appearance', 'equarent' ), EQUARENT_CAP, 'equarent-appearance', array( $this, 'page_appearance' ) );
		add_submenu_page( 'equarent', __( 'SEO', 'equarent' ), __( 'SEO', 'equarent' ), EQUARENT_CAP, 'equarent-seo', array( $this, 'page_seo' ) );
		add_submenu_page( 'equarent', __( 'Legal pages', 'equarent' ), __( 'Legal pages', 'equarent' ), EQUARENT_CAP, 'equarent-legal', array( $this, 'page_legal' ) );
		add_submenu_page( 'equarent', __( 'Help', 'equarent' ), __( 'Help', 'equarent' ), EQUARENT_CAP, 'equarent-help', array( $this, 'page_help' ) );
		add_submenu_page( 'equarent', __( 'Settings', 'equarent' ), __( 'Settings', 'equarent' ), EQUARENT_CAP, 'equarent-settings', array( $this, 'page_settings' ) );
		// The "EquaSuite" showcase submenu is registered by EquaRent_Content at priority 99,
		// but only once the content opt-in is ON (no dead/empty menu item otherwise).
		add_submenu_page( 'equarent', __( 'Upgrade to Pro', 'equarent' ), __( 'Upgrade to Pro', 'equarent' ), EQUARENT_CAP, 'equarent-upgrade', array( $this, 'page_upgrade' ) );
	}

	/**
	 * Who may manage the encryption key. On multisite the key lives in the network wp-config.php, so only
	 * a Super Admin may generate, back up or restore it — a single-site administrator must not reach it.
	 *
	 * @return bool
	 */
	private static function can_manage_keys() {
		return is_multisite() ? is_super_admin() : current_user_can( 'manage_options' );
	}

	/** Admin banner: KEK setup (when absent) or a back-up reminder (when set but not backed up). */
	public function kek_notice() {
		if ( ! self::can_manage_keys() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'equarent' ) ) {
			return; // only on EquaRent screens — no suite-wide nagging.
		}
		$settings_url = admin_url( 'admin.php?page=equarent-settings&tab=security' );

		if ( ! EquaRent_Kek::is_configured() ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Set your encryption key', 'equarent' ) . '</strong><br/>';
			echo esc_html__( 'No encryption key is configured, so payment secrets are not encrypted at rest.', 'equarent' );
			echo ' <a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Generate it in Settings', 'equarent' ) . '</a>.';
			echo '</p></div>';
			return;
		}
		// Configured: remind to back up until a backup is triggered (snoozable ~1 day).
		if ( get_option( 'equarent_kek_backed_up' ) || get_transient( 'equarent_kek_backup_snooze_' . get_current_user_id() ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Back up your encryption key', 'equarent' ) . '</strong><br/>';
		echo esc_html__( 'You have not backed up your encryption key yet. If it were lost, your encrypted payment secrets could not be read. Save a copy off-site now — it takes a few seconds.', 'equarent' ) . '</p><p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
		echo '<input type="hidden" name="action" value="equarent_kek_backup" />';
		wp_nonce_field( 'equarent_kek_backup' );
		echo '<button type="submit" class="button button-primary">' . esc_html__( 'Download the backup now', 'equarent' ) . '</button></form> ';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
		echo '<input type="hidden" name="action" value="equarent_kek_snooze_backup" />';
		wp_nonce_field( 'equarent_kek_snooze_backup' );
		echo '<button type="submit" class="button-link">' . esc_html__( 'Remind me later', 'equarent' ) . '</button></form>';
		echo '</p></div>';
	}

	/** Settings page URL (KEK actions redirect here). */
	private function kek_url() {
		return admin_url( 'admin.php?page=equarent-settings&tab=security' );
	}

	private function kek_backup_reset() {
		delete_option( 'equarent_kek_backed_up' );
		delete_transient( 'equarent_kek_backup_snooze_' . get_current_user_id() );
	}

	/**
	 * Generate a key and present the setup screen: the exact line to paste by hand (always), plus an
	 * opt-in to let EquaRent write it. The plugin NEVER writes wp-config.php here — the write only
	 * happens later, from handle_kek_write(), after the operator ticks the confirmation box.
	 */
	public function handle_kek_generate() {
		if ( ! self::can_manage_keys() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_kek_generate' );
		if ( EquaRent_Kek::is_configured() ) {
			wp_safe_redirect( add_query_arg( 'kek', 'exists', $this->kek_url() ) );
			exit;
		}
		$this->render_kek_setup( EquaRent_Kek::generate() );
	}

	/**
	 * Write the KEK to wp-config.php — ONLY from the setup screen, ONLY when the operator ticked the
	 * explicit confirmation box, and ONLY when no key is configured yet. Capability + nonce checked.
	 * If the write fails (e.g. the file turned read-only), fall back to the manual-paste screen.
	 */
	public function handle_kek_write() {
		if ( ! self::can_manage_keys() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_kek_write' );
		if ( EquaRent_Kek::is_configured() ) {
			wp_safe_redirect( add_query_arg( 'kek', 'exists', $this->kek_url() ) );
			exit;
		}
		if ( empty( $_POST['equarent_kek_confirm'] ) ) {
			wp_safe_redirect( add_query_arg( 'kek', 'needconfirm', $this->kek_url() ) );
			exit;
		}
		// The generated key round-trips in a hidden field (base64). It is validated below; it is never
		// stored server-side and only lives in wp-config.php once this write succeeds.
		$kek = isset( $_POST['equarent_kek_value'] ) ? base64_decode( (string) wp_unslash( $_POST['equarent_kek_value'] ), true ) : false; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- strict base64 decode then validated by EquaRent_Kek::valid_kek().
		if ( false === $kek || ! EquaRent_Kek::valid_kek( $kek ) ) {
			wp_safe_redirect( add_query_arg( 'kek', 'badkey', $this->kek_url() ) );
			exit;
		}
		$this->kek_backup_reset();
		if ( EquaRent_Kek::write_to_wpconfig( $kek ) ) {
			wp_safe_redirect( add_query_arg( 'kek', 'generated', $this->kek_url() ) );
			exit;
		}
		$this->render_kek_manual( $kek );
	}

	/** Stream the current KEK as a downloadable backup (never stored). */
	public function handle_kek_backup() {
		if ( ! self::can_manage_keys() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_kek_backup' );
		if ( ! EquaRent_Kek::is_configured() ) {
			wp_safe_redirect( $this->kek_url() );
			exit;
		}
		update_option( 'equarent_kek_backed_up', time() );
		nocache_headers();
		// Offer the payload as a download, then let wp_send_json() set the JSON Content-Type and emit the
		// body through the WordPress core (so the plugin itself never echoes the data). wp_send_json() exits.
		header( 'Content-Disposition: attachment; filename="' . EquaRent_Kek::backup_filename() . '"' );
		wp_send_json( EquaRent_Kek::backup_data( EquaRent_Kek::current() ), 200, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	/** Import a backup: write directly if no active key, no-op if identical, else confirm. */
	public function handle_kek_restore() {
		if ( ! self::can_manage_keys() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_kek_restore' );
		$equarent_tmp  = isset( $_FILES['backup']['tmp_name'] ) ? sanitize_text_field( wp_unslash( $_FILES['backup']['tmp_name'] ) ) : '';
		$equarent_size = isset( $_FILES['backup']['size'] ) ? (int) $_FILES['backup']['size'] : 0;
		if ( '' === $equarent_tmp || ! is_uploaded_file( $equarent_tmp ) ) {
			wp_safe_redirect( add_query_arg( 'kek', 'nofile', $this->kek_url() ) );
			exit;
		}
		if ( $equarent_size > 65536 ) {
			wp_safe_redirect( add_query_arg( 'kek', 'badfile', $this->kek_url() ) );
			exit;
		}
		$raw = file_get_contents( $equarent_tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading an uploaded backup file validated by is_uploaded_file + size cap.
		$b   = EquaRent_Kek::parse_backup( (string) $raw );
		if ( null === $b ) {
			wp_safe_redirect( add_query_arg( 'kek', 'badfile', $this->kek_url() ) );
			exit;
		}
		if ( ! EquaRent_Kek::is_configured() ) {
			// No active key: present the same setup screen as a fresh generate — the line to paste plus
			// the opt-in write. The plugin does not write wp-config.php on its own here either.
			$this->render_kek_setup( $b['kek'] );
		}
		if ( EquaRent_Kek::matches_current( $b['kek'] ) ) {
			wp_safe_redirect( add_query_arg( 'kek', 'identical', $this->kek_url() ) );
			exit;
		}
		$this->render_kek_confirm( $b );
	}

	/** Second step of a DIFFERENT-key restore: requires the confirmation word. */
	public function handle_kek_restore_confirm() {
		if ( ! self::can_manage_keys() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_kek_restore_confirm' );
		$word = isset( $_POST['confirm_word'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm_word'] ) ) : '';
		$dec  = isset( $_POST['imported_kek'] ) ? base64_decode( (string) wp_unslash( $_POST['imported_kek'] ), true ) : false; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- strict base64 decode then validated by EquaRent_Kek::valid_kek() below.
		if ( false === $dec || ! EquaRent_Kek::valid_kek( $dec ) ) {
			wp_safe_redirect( add_query_arg( 'kek', 'badfile', $this->kek_url() ) );
			exit;
		}
		if ( EquaRent_Kek::CONFIRM_WORD !== $word ) {
			wp_safe_redirect( add_query_arg( 'kek', 'badword', $this->kek_url() ) );
			exit;
		}
		$this->kek_backup_reset();
		if ( EquaRent_Kek::write_to_wpconfig( $dec ) ) {
			wp_safe_redirect( add_query_arg( 'kek', 'restored', $this->kek_url() ) );
			exit;
		}
		$this->render_kek_manual( $dec );
	}

	public function handle_kek_snooze_backup() {
		if ( ! self::can_manage_keys() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_kek_snooze_backup' );
		set_transient( 'equarent_kek_backup_snooze_' . get_current_user_id(), 1, DAY_IN_SECONDS );
		$ref = wp_get_referer();
		wp_safe_redirect( $ref ? $ref : $this->kek_url() );
		exit;
	}

	/** Standalone plugin-styled interstitial (manual paste / confirm), emitted from admin-post.php. */
	private function render_kek_standalone( $title, $body ) {
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		wp_register_style( 'equarent-admin-standalone', EQUARENT_URL . 'assets/css/equarent-admin.css', array(), equarent_asset_ver( 'assets/css/equarent-admin.css' ) );
		wp_enqueue_style( 'equarent-admin-standalone' );
		wp_add_inline_style( 'equarent-admin-standalone', 'body{background:#f0f0f1;margin:0;padding:28px;font-family:"Plus Jakarta Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#1d2327}.equarent-standalone{max-width:780px;margin:0 auto}.equarent-standalone pre{background:#0c3a66;color:#dff0ff;padding:14px;border-radius:8px;overflow:auto;user-select:all;word-break:break-all}.equarent-kek-option{border:1px solid #dce3ea;border-radius:8px;padding:2px 18px 14px;margin:16px 0;background:#fff}.equarent-kek-option label{display:inline-flex;align-items:flex-start;gap:8px;line-height:1.4}' );
		echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
		echo '<title>' . esc_html( $title ) . '</title>';
		wp_print_styles( 'equarent-admin-standalone' );
		echo '</head><body><div class="equarent-standalone equarent-admin">';
		// $body is assembled by render_kek_manual()/render_kek_confirm() with every leaf escaped; we escape
		// again at output with wp_kses() and an allow-list restricted to the tags those builders emit.
		echo wp_kses(
			$body,
			array(
				'div'    => array( 'class' => true, 'style' => true ),
				'h2'     => array( 'class' => true ),
				'p'      => array(),
				'pre'    => array(),
				'code'   => array(),
				'strong' => array(),
				'a'      => array( 'class' => true, 'href' => true ),
				'form'   => array( 'method' => true, 'action' => true, 'style' => true ),
				'input'  => array(
					'type'         => true,
					'name'         => true,
					'value'        => true,
					'autocomplete' => true,
					'required'     => true,
					'id'           => true,
				),
				'button' => array( 'type' => true, 'class' => true ),
				'label'  => array(),
			)
		);
		echo '</div></body></html>';
		exit;
	}

	/**
	 * KEK setup screen shown right after a key is generated (or a backup is restored with no active
	 * key). It ALWAYS shows the exact define() line to add to wp-config.php by hand (option ①). When
	 * wp-config.php is writable it ALSO offers option ②: an explicit, checkbox-confirmed button that
	 * lets EquaRent write that one line for the operator. Nothing is written from this screen; the
	 * write happens only when the operator submits option ②'s form (handle_kek_write), which re-checks
	 * the confirmation box server-side. The key is shown only in this response and never stored.
	 */
	private function render_kek_setup( $kek ) {
		$line     = EquaRent_Kek::define_line( $kek );
		$writable = EquaRent_Kek::wpconfig_writable();

		$b  = '<div class="equarent-card"><h2 class="equarent-admin__title">' . esc_html__( 'Your encryption key is ready', 'equarent' ) . '</h2>';
		$b .= '<p>' . esc_html__( 'This key encrypts your payment secrets. For security it must live in your site’s wp-config.php file — never in the database. Choose one of the two options below.', 'equarent' ) . '</p>';

		// Option ① — add it by hand. Always shown; this is the method WordPress recommends.
		$b .= '<div class="equarent-kek-option"><h2 class="equarent-admin__title">' . esc_html__( '① Add it yourself (recommended)', 'equarent' ) . '</h2>';
		$b .= '<p>' . esc_html__( 'Copy this line into the wp-config.php file of your WordPress hosting, just before the line “/* That’s all, stop editing! */”:', 'equarent' ) . '</p>';
		$b .= '<pre><code>' . esc_html( $line ) . '</code></pre>';
		$b .= '<p>' . esc_html__( 'Not sure how? wp-config.php sits at the root of your WordPress site. Open it with your host’s file manager or over SFTP, paste the line, and save.', 'equarent' ) . '</p></div>';

		// Option ② — let EquaRent write it, behind an explicit checkbox. Only when the file is writable.
		if ( $writable ) {
			$b .= '<div class="equarent-kek-option"><h2 class="equarent-admin__title">' . esc_html__( '② Let EquaRent add it for you', 'equarent' ) . '</h2>';
			$b .= '<p>' . esc_html__( 'Prefer not to edit files yourself? EquaRent can write this single line into wp-config.php for you. It writes only this line, only when you tick the box and click the button below, and never at any other time.', 'equarent' ) . '</p>';
			$b .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			$b .= '<input type="hidden" name="action" value="equarent_kek_write" />' . wp_nonce_field( 'equarent_kek_write', '_wpnonce', true, false );
			$b .= '<input type="hidden" name="equarent_kek_value" value="' . esc_attr( base64_encode( $kek ) ) . '" />';
			$b .= '<p><label><input type="checkbox" name="equarent_kek_confirm" value="1" required /> ' . esc_html__( 'I confirm I want EquaRent to write the encryption key into my wp-config.php.', 'equarent' ) . '</label></p>';
			$b .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Write the key to wp-config.php', 'equarent' ) . '</button></p></form></div>';
		} else {
			$b .= '<p class="equarent-hint">' . esc_html__( 'wp-config.php is not writable on your server, so EquaRent cannot add the line for you — please use option ① above.', 'equarent' ) . '</p>';
		}

		$b .= '<p><strong>' . esc_html__( 'Keep this key safe.', 'equarent' ) . '</strong> ' . esc_html__( 'It is shown only on this screen and is not stored anywhere by EquaRent. Once the line is in place, reload Settings and download a backup.', 'equarent' ) . '</p>';
		$b .= '<p><a class="button" href="' . esc_url( $this->kek_url() ) . '">' . esc_html__( 'I’m done — reload Settings', 'equarent' ) . '</a></p></div>';

		$this->render_kek_standalone( __( 'Encryption key — setup', 'equarent' ), $b );
	}

	/** Manual-paste fallback (wp-config not writable, or the opt-in write failed). Key shown only in this response. */
	private function render_kek_manual( $kek ) {
		$line = EquaRent_Kek::define_line( $kek );
		$b  = '<div class="equarent-card"><h2 class="equarent-admin__title">' . esc_html__( 'Finish setting your encryption key', 'equarent' ) . '</h2>';
		$b .= '<p>' . esc_html__( 'Add this line to your wp-config.php, just before “/* That’s all, stop editing! */”, then reload Settings. (EquaRent did not write the file — either it is not writable, or the one-click write did not complete.)', 'equarent' ) . '</p>';
		$b .= '<pre><code>' . esc_html( $line ) . '</code></pre>';
		$b .= '<p><strong>' . esc_html__( 'Keep this key safe.', 'equarent' ) . '</strong> ' . esc_html__( 'It is shown only on this screen and is not stored anywhere by EquaRent.', 'equarent' ) . '</p>';
		$b .= '<p><a class="button button-primary" href="' . esc_url( $this->kek_url() ) . '">' . esc_html__( 'I have added it — reload', 'equarent' ) . '</a></p></div>';
		$this->render_kek_standalone( __( 'Encryption key — manual step', 'equarent' ), $b );
	}

	/** Guarded overwrite confirmation (a DIFFERENT key is replacing the active one). */
	private function render_kek_confirm( $b ) {
		$foreign = EquaRent_Kek::is_foreign( $b['hostname'] );
		$body  = '<div class="equarent-card"><h2 class="equarent-admin__title">' . esc_html__( 'Replace your encryption key?', 'equarent' ) . '</h2>';
		$body .= '<div class="notice notice-error" style="padding:12px;"><p><strong>' . esc_html__( 'Warning:', 'equarent' ) . '</strong> ' . esc_html__( 'the imported key is different from the active one. Replacing it makes any secrets encrypted with the current key unreadable. Download your current key first (button below).', 'equarent' ) . '</p>';
		if ( $foreign ) {
			$body .= '<p>' . esc_html__( 'This backup was exported from a different site.', 'equarent' ) . '</p>';
		}
		$body .= '<p>' . esc_html__( 'If wp-config.php is writable, confirming replaces the EQUARENT_KEK line in your wp-config.php in a single write (direct filesystem method only, no temporary file); if it is not writable, EquaRent shows you the exact line to paste yourself.', 'equarent' ) . '</p>';
		$body .= '</div>';
		$body .= '<p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
		$body .= '<input type="hidden" name="action" value="equarent_kek_backup" />' . wp_nonce_field( 'equarent_kek_backup', '_wpnonce', true, false );
		$body .= '<button type="submit" class="button">' . esc_html__( 'Download my current key first', 'equarent' ) . '</button></form></p>';
		$body .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$body .= '<input type="hidden" name="action" value="equarent_kek_restore_confirm" />' . wp_nonce_field( 'equarent_kek_restore_confirm', '_wpnonce', true, false );
		$body .= '<input type="hidden" name="imported_kek" value="' . esc_attr( base64_encode( $b['kek'] ) ) . '" />';
		/* translators: %s: the confirmation word to type. */
		$body .= '<p><label>' . esc_html( sprintf( __( 'Type %s to confirm:', 'equarent' ), EquaRent_Kek::CONFIRM_WORD ) ) . ' <input type="text" name="confirm_word" autocomplete="off" /></label></p>';
		$body .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Replace the key', 'equarent' ) . '</button> ';
		$body .= '<a class="button-link" href="' . esc_url( $this->kek_url() ) . '">' . esc_html__( 'Cancel', 'equarent' ) . '</a></p></form></div>';
		$this->render_kek_standalone( __( 'Replace encryption key', 'equarent' ), $body );
	}

	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'equarent' ) ) {
			return;
		}
		wp_enqueue_style( 'equarent-admin', EQUARENT_URL . 'assets/css/equarent-admin.css', array(), equarent_asset_ver( 'assets/css/equarent-admin.css' ) );
		wp_enqueue_script( 'equarent-admin', EQUARENT_URL . 'assets/js/equarent-admin.js', array(), equarent_asset_ver( 'assets/js/equarent-admin.js' ), true );
		// Translatable strings used by the admin scripts (admin/media/footer). equarent-admin is enqueued on
		// every EquaRent screen, so this object is always available to the conditionally-loaded media/footer
		// scripts too; each reader falls back to English if it is somehow absent.
		wp_localize_script(
			'equarent-admin',
			'equarentAdmin',
			array(
				'i18n' => array(
					'previewUnavailable' => __( 'Preview unavailable.', 'equarent' ),
					'logo'               => __( 'Logo', 'equarent' ),
					'photos'             => __( 'Photos', 'equarent' ),
					'image'              => __( 'Image', 'equarent' ),
					'footerImage'        => __( 'Footer image', 'equarent' ),
					'useImage'           => __( 'Use this image', 'equarent' ),
					'addToGallery'       => __( 'Add to gallery', 'equarent' ),
					'remove'             => __( 'Remove', 'equarent' ),
				),
			)
		);
		// Anchor admin notices just below the logo header and above the cards (WordPress would
		// otherwise hoist them into the first card — the KEK reminder lands mid-block). Footer-
		// enqueued so the wrap is parsed; runs before the core notice relocation.
		wp_enqueue_script( 'equarent-admin-anchor', EQUARENT_URL . 'assets/js/equarent-admin-anchor.js', array(), equarent_asset_ver( 'assets/js/equarent-admin-anchor.js' ), true );
		if ( false !== strpos( (string) $hook, 'equarent-appearance' ) ) {
			wp_localize_script( 'equarent-admin', 'equarentAmbiance', EquaRent_Front::ambiance_palettes() );
		}

		if ( false !== strpos( (string) $hook, 'equarent-appearance' ) || false !== strpos( (string) $hook, 'equarent-listing' ) || false !== strpos( (string) $hook, 'equarent-seo' ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'equarent-media', EQUARENT_URL . 'assets/js/equarent-media.js', array( 'media-editor' ), equarent_asset_ver( 'assets/js/equarent-media.js' ), true );
		}

		if ( false !== strpos( (string) $hook, 'equarent-footer' ) ) {
			// Footer builder handles its own image picking (delegated), so it needs
			// the media library but NOT equarent-media.js (which would double-bind).
			wp_enqueue_media();
			wp_enqueue_script( 'equarent-footer', EQUARENT_URL . 'assets/js/equarent-footer.js', array( 'media-editor' ), equarent_asset_ver( 'assets/js/equarent-footer.js' ), true );
		}

		if ( false !== strpos( (string) $hook, 'equarent-layout' ) ) {
			wp_enqueue_script( 'equarent-preact', EQUARENT_URL . 'assets/js/vendor/preact.umd.js', array(), equarent_asset_ver( 'assets/js/vendor/preact.umd.js' ), true );
			wp_enqueue_script( 'equarent-preact-hooks', EQUARENT_URL . 'assets/js/vendor/preact-hooks.umd.js', array( 'equarent-preact' ), equarent_asset_ver( 'assets/js/vendor/preact-hooks.umd.js' ), true );
			wp_enqueue_script( 'equarent-htm', EQUARENT_URL . 'assets/js/vendor/htm.umd.js', array(), equarent_asset_ver( 'assets/js/vendor/htm.umd.js' ), true );
			wp_enqueue_script( 'equarent-configurator', EQUARENT_URL . 'assets/js/equarent-configurator.js', array( 'equarent-preact', 'equarent-preact-hooks', 'equarent-htm' ), equarent_asset_ver( 'assets/js/equarent-configurator.js' ), true );

			$equarent_types = array();
			foreach ( EquaRent_Sections::types() as $equarent_type ) {
				$equarent_types[] = array(
					'type'  => $equarent_type,
					'label' => EquaRent_Sections::label( $equarent_type ),
				);
			}
			wp_localize_script(
				'equarent-configurator',
				'equarentConfig',
				array(
					'rest'      => esc_url_raw( rest_url( 'equarent/v1/' ) ),
					'nonce'     => wp_create_nonce( 'wp_rest' ),
					'types'     => $equarent_types,
					'structure' => EquaRent_Front::structure(),
					'i18n'      => array(
						'save'       => __( 'Save site structure', 'equarent' ),
						'saved'      => __( 'Saved.', 'equarent' ),
						'error'      => __( 'Could not save.', 'equarent' ),
						'pages'      => __( 'Pages', 'equarent' ),
						'addPage'    => __( 'Add a page', 'equarent' ),
						'newPage'    => __( 'New page', 'equarent' ),
						'menuPage'   => __( 'Page', 'equarent' ),
						'menuLink'   => __( 'Link', 'equarent' ),
						'sections'   => __( 'Drag elements here', 'equarent' ),
						'palette'    => __( 'Available elements', 'equarent' ),
						'menu'       => __( 'Menu', 'equarent' ),
						'addLink'    => __( 'Add page link', 'equarent' ),
						'addUrl'     => __( 'Add URL link', 'equarent' ),
						'title'      => __( 'Title', 'equarent' ),
						'label'      => __( 'Label', 'equarent' ),
						'url'        => __( 'URL', 'equarent' ),
						'remove'     => __( 'Remove', 'equarent' ),
						'up'         => __( 'Up', 'equarent' ),
						'down'       => __( 'Down', 'equarent' ),
						'emptyHint'  => __( 'Drag an element from the right into this page.', 'equarent' ),
						'spacerHeight' => __( 'Height', 'equarent' ),
						'sepStyle'     => __( 'Style', 'equarent' ),
						'sepThickness' => __( 'Thickness', 'equarent' ),
						'sepWidth'     => __( 'Width', 'equarent' ),
						'sepColor'     => __( 'Colour', 'equarent' ),
						'sepSolid'     => __( 'Solid', 'equarent' ),
						'sepDashed'    => __( 'Dashed', 'equarent' ),
						'sepDotted'    => __( 'Dotted', 'equarent' ),
						'sepDouble'    => __( 'Double', 'equarent' ),
					),
				)
			);
		}
	}

	public function page_dashboard() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_listing  = EquaRent_Listing::get();
		$equarent_settings = EquaRent_Rates::settings_normalized();
		$equarent_menu     = admin_url( 'admin.php?page=' );

		$equarent_has_site = (bool) get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				's'              => '[equarent_site]',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$equarent_checklist = array(
			array(
				'label' => __( 'Describe your property', 'equarent' ),
				'done'  => '' !== trim( (string) $equarent_listing->name ),
				'url'   => $equarent_menu . 'equarent-listing',
			),
			array(
				'label' => __( 'Add photos', 'equarent' ),
				'done'  => count( EquaRent_Listing::gallery_ids( $equarent_listing ) ) > 0,
				'url'   => $equarent_menu . 'equarent-listing',
			),
			array(
				'label' => __( 'Set your nightly price', 'equarent' ),
				'done'  => (int) $equarent_settings['base_price'] > 0,
				'url'   => $equarent_menu . 'equarent-pricing',
			),
		);
		// The payments step targets the Payments tab, which only a full administrator can open — omit it
		// for a Rental manager (or a multisite subsite admin) who would otherwise land on a hidden tab.
		if ( current_user_can( 'manage_options' ) ) {
			$equarent_checklist[] = array(
				'label' => __( 'Connect online payments (optional)', 'equarent' ),
				'done'  => EquaRent_Stripe::is_configured(),
				'url'   => $equarent_menu . 'equarent-settings&tab=payments',
			);
		}
		$equarent_checklist[] = array(
			'label' => __( 'Sync your platform calendars (optional)', 'equarent' ),
			'done'  => count( EquaRent_Channels::feeds() ) > 0,
			'url'   => $equarent_menu . 'equarent-channels',
		);
		$equarent_checklist[] = array(
			'label' => __( 'Publish your site (add [equarent_site] to a page)', 'equarent' ),
			'done'  => $equarent_has_site,
			'url'   => admin_url( 'post-new.php?post_type=page' ),
		);

		$equarent_upcoming = array();
		$equarent_today    = current_time( 'Y-m-d' );
		foreach ( EquaRent_Reservation::recent( 100, 'confirmed' ) as $equarent_res ) {
			if ( $equarent_res->checkin >= $equarent_today ) {
				$equarent_upcoming[] = $equarent_res;
			}
		}
		usort(
			$equarent_upcoming,
			static function ( $a, $b ) {
				return strcmp( $a->checkin, $b->checkin );
			}
		);
		$equarent_upcoming = array_slice( $equarent_upcoming, 0, 5 );
		$equarent_pending  = count( EquaRent_Reservation::recent( 100, 'pending' ) );

		require EQUARENT_DIR . 'admin/views/dashboard.php';
	}

	public function page_listing() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_listing = EquaRent_Listing::get();
		$equarent_saved   = isset( $_GET['updated'] ) && '1' === $_GET['updated']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only "saved" flag set by our own post/redirect; no state change.
		require EQUARENT_DIR . 'admin/views/listing.php';
	}

	/** Persist the property from the "My property" form (admin-post target). */
	public function save_listing() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_listing' );

		$equarent_pets = isset( $_POST['pets_policy'] ) ? sanitize_key( wp_unslash( $_POST['pets_policy'] ) ) : 'no';
		if ( ! in_array( $equarent_pets, array( 'no', 'on_request', 'yes' ), true ) ) {
			$equarent_pets = 'no';
		}

		// Beds: a {type: count} map, keys restricted to the known bed types.
		$equarent_beds     = array();
		$equarent_beds_raw = isset( $_POST['beds'] ) && is_array( $_POST['beds'] ) ? wp_unslash( $_POST['beds'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cast to absint below; keys are intersected with the known bed-type whitelist.
		foreach ( EquaRent_Listing::bed_types() as $equarent_bt ) {
			$equarent_n = isset( $equarent_beds_raw[ $equarent_bt ] ) ? absint( $equarent_beds_raw[ $equarent_bt ] ) : 0;
			if ( $equarent_n > 0 ) {
				$equarent_beds[ $equarent_bt ] = $equarent_n;
			}
		}

		// Spoken languages: CSV of codes restricted to the known choices.
		$equarent_langs     = array();
		$equarent_langs_raw = isset( $_POST['spoken_languages'] ) && is_array( $_POST['spoken_languages'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['spoken_languages'] ) ) : array();
		foreach ( EquaRent_Listing::language_choices() as $equarent_lang ) {
			if ( in_array( $equarent_lang, $equarent_langs_raw, true ) ) {
				$equarent_langs[] = $equarent_lang;
			}
		}

		// Amenities: array of catalog keys; unknown keys dropped.
		$equarent_amenities_raw = isset( $_POST['amenities'] ) && is_array( $_POST['amenities'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['amenities'] ) ) : array();
		$equarent_amenities     = EquaRent_Amenities::sanitize_selection( $equarent_amenities_raw );

		// Custom amenities: remove selected, then add a new one if provided.
		if ( isset( $_POST['custom_remove'] ) && is_array( $_POST['custom_remove'] ) ) {
			EquaRent_Amenities::remove_custom( array_map( 'sanitize_key', wp_unslash( $_POST['custom_remove'] ) ) );
		}
		$equarent_add_labels = array();
		if ( isset( $_POST['custom_add_i18n'] ) && is_array( $_POST['custom_add_i18n'] ) ) {
			foreach ( wp_unslash( $_POST['custom_add_i18n'] ) as $equarent_lc => $equarent_lv ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per entry below.
				$equarent_add_labels[ EquaRent_I18n::normalize_code( $equarent_lc ) ] = sanitize_text_field( $equarent_lv );
			}
		}
		$equarent_add_default = EquaRent_I18n::default_code();
		$equarent_custom_label = isset( $equarent_add_labels[ $equarent_add_default ] ) ? $equarent_add_labels[ $equarent_add_default ] : '';
		if ( '' !== $equarent_custom_label ) {
			$equarent_custom_cat = isset( $_POST['custom_add_category'] ) ? sanitize_key( wp_unslash( $_POST['custom_add_category'] ) ) : 'essentials';
			$equarent_new_key    = EquaRent_Amenities::add_custom( $equarent_custom_label, $equarent_custom_cat );
			// Store the other languages' labels (set_content skips the default + inactive langs).
			if ( $equarent_new_key ) {
				EquaRent_I18n::set_content( 'amenity.custom.' . $equarent_new_key, $equarent_add_labels, false );
			}
		}

		// Gallery: CSV of attachment IDs.
		$equarent_gallery = array();
		if ( isset( $_POST['gallery'] ) ) {
			foreach ( explode( ',', sanitize_text_field( wp_unslash( $_POST['gallery'] ) ) ) as $equarent_gid ) {
				$equarent_gid = absint( $equarent_gid );
				if ( $equarent_gid > 0 && ! in_array( $equarent_gid, $equarent_gallery, true ) ) {
					$equarent_gallery[] = $equarent_gid;
				}
			}
		}

		$equarent_lat = isset( $_POST['latitude'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['latitude'] ) ) : 0;
		$equarent_lng = isset( $_POST['longitude'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['longitude'] ) ) : 0;

		$equarent_data = array(
			'name'                => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'tagline'             => isset( $_POST['tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['tagline'] ) ) : '',
			'short_description'   => isset( $_POST['short_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['short_description'] ) ) : '',
			'long_description'    => isset( $_POST['long_description'] ) ? wp_kses_post( wp_unslash( $_POST['long_description'] ) ) : '',
			'commune'             => isset( $_POST['commune'] ) ? sanitize_text_field( wp_unslash( $_POST['commune'] ) ) : '',
			'registration_number' => isset( $_POST['registration_number'] ) ? sanitize_text_field( wp_unslash( $_POST['registration_number'] ) ) : '',
			'classification'      => isset( $_POST['classification'] ) ? min( 5, absint( $_POST['classification'] ) ) : 0,
			'max_guests'          => isset( $_POST['max_guests'] ) ? absint( $_POST['max_guests'] ) : 0,
			'adults_max'          => isset( $_POST['adults_max'] ) ? absint( $_POST['adults_max'] ) : 0,
			'children_max'        => isset( $_POST['children_max'] ) ? absint( $_POST['children_max'] ) : 0,
			'infants_max'         => isset( $_POST['infants_max'] ) ? absint( $_POST['infants_max'] ) : 0,
			'bedrooms'            => isset( $_POST['bedrooms'] ) ? absint( $_POST['bedrooms'] ) : 0,
			'bathrooms'           => isset( $_POST['bathrooms'] ) ? absint( $_POST['bathrooms'] ) : 0,
			'wc_separate'         => isset( $_POST['wc_separate'] ) ? absint( $_POST['wc_separate'] ) : 0,
			'surface_sqm'         => isset( $_POST['surface_sqm'] ) ? absint( $_POST['surface_sqm'] ) : 0,
			'levels'              => isset( $_POST['levels'] ) ? max( 1, absint( $_POST['levels'] ) ) : 1,
			'pets_policy'         => $equarent_pets,
			'beds'                => wp_json_encode( $equarent_beds ),
			'address'             => isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '',
			'address_public'      => isset( $_POST['address_public'] ) ? 1 : 0,
			'latitude'            => $equarent_lat,
			'longitude'           => $equarent_lng,
			'checkin_from'        => isset( $_POST['checkin_from'] ) ? $this->sanitize_time( sanitize_text_field( wp_unslash( $_POST['checkin_from'] ) ) ) : '',
			'checkin_until'       => isset( $_POST['checkin_until'] ) ? $this->sanitize_time( sanitize_text_field( wp_unslash( $_POST['checkin_until'] ) ) ) : '',
			'checkout_until'      => isset( $_POST['checkout_until'] ) ? $this->sanitize_time( sanitize_text_field( wp_unslash( $_POST['checkout_until'] ) ) ) : '',
			'house_rules'         => isset( $_POST['house_rules'] ) ? sanitize_textarea_field( wp_unslash( $_POST['house_rules'] ) ) : '',
			'contact_name'        => isset( $_POST['contact_name'] ) ? sanitize_text_field( wp_unslash( $_POST['contact_name'] ) ) : '',
			'contact_email'       => isset( $_POST['contact_email'] ) ? sanitize_email( wp_unslash( $_POST['contact_email'] ) ) : '',
			'contact_phone'       => isset( $_POST['contact_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['contact_phone'] ) ) : '',
			'spoken_languages'    => implode( ',', $equarent_langs ),
			'amenities'           => wp_json_encode( $equarent_amenities ),
			'gallery'             => wp_json_encode( $equarent_gallery ),
		);

		EquaRent_Listing::save( $equarent_data );

		$this->save_i18n_fields(
			array(
				'listing.name'              => false,
				'listing.tagline'           => false,
				'listing.short_description' => false,
				'listing.long_description'  => true,
				'listing.house_rules'       => true,
			)
		);

		// Gallery style lives in the appearance option but is edited here (Photos tab).
		if ( isset( $_POST['gallery_mode'] ) ) {
			$equarent_gm = sanitize_key( wp_unslash( $_POST['gallery_mode'] ) );
			if ( in_array( $equarent_gm, EquaRent_Front::gallery_modes(), true ) ) {
				$equarent_app                 = EquaRent_Front::appearance();
				$equarent_app['gallery_mode'] = $equarent_gm;
				update_option( 'equarent_appearance', $equarent_app );
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-listing',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Persists submitted per-language content for the given fields.
	 *
	 * @param array<string,bool> $map field key => allow-HTML.
	 * @return void
	 */
	private function save_i18n_fields( array $map ) {
		if ( ! isset( $_POST['i18n'] ) || ! is_array( $_POST['i18n'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- caller already verified the form nonce.
			return;
		}
		// Each value is sanitised inside EquaRent_I18n::set_content (sanitize_textarea_field or wp_kses_post).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked by caller; values sanitised downstream.
		$raw = wp_unslash( $_POST['i18n'] );
		foreach ( $map as $field => $html ) {
			if ( isset( $raw[ $field ] ) && is_array( $raw[ $field ] ) ) {
				EquaRent_I18n::set_content( $field, $raw[ $field ], (bool) $html );
			}
		}
	}

	/**
	 * Renders the per-language "Translations" accordion for a content field
	 * (admin, English UI). Empty when fewer than two active languages.
	 *
	 * @param string $field Field key (e.g. 'listing.name').
	 * @param bool   $html  Use a textarea sized for HTML content.
	 * @return string
	 */
	public static function i18n_translations_field( $field, $html = false ) {
		$others = array();
		$default = EquaRent_I18n::default_code();
		foreach ( EquaRent_I18n::active() as $l ) {
			if ( $l['code'] !== $default ) {
				$others[] = $l;
			}
		}
		if ( empty( $others ) ) {
			return '';
		}
		$out  = '<details class="equarent-i18n"><summary class="equarent-i18n__summary">' . esc_html__( 'Translations', 'equarent' ) . '</summary><div class="equarent-i18n__grid">';
		foreach ( $others as $l ) {
			$val   = EquaRent_I18n::content_raw( $field, $l['code'] );
			$name  = 'i18n[' . $field . '][' . $l['code'] . ']';
			$label = $l['label'] . ' (' . strtoupper( $l['code'] ) . ')';
			$out  .= '<div class="equarent-i18n__row"><label>' . esc_html( $label ) . '</label>';
			if ( $html ) {
				$out .= '<textarea name="' . esc_attr( $name ) . '" rows="4" class="large-text">' . esc_textarea( $val ) . '</textarea>';
			} else {
				$out .= '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="large-text" />';
			}
			$out .= '</div>';
		}
		$out .= '</div></details>';
		return $out;
	}

	/**
	 * Is a content group fully filled for a language? (all fields non-empty).
	 *
	 * @param array  $fields  Field specs.
	 * @param string $lang    Language code.
	 * @param string $default Default language code.
	 * @return bool
	 */
	private static function group_complete( array $fields, $lang, $default ) {
		foreach ( $fields as $f ) {
			$val = ( $lang === $default ) ? (string) $f['base'] : EquaRent_I18n::content_raw( $f['field'], $lang );
			if ( '' === trim( $val ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Renders a per-language content group as EquaShop-style language pills + panels.
	 * Each $fields entry: [ field (i18n key), name (base POST name), label, base (default-lang value),
	 * type ('text'|'textarea'), rows?, hint? ]. The default language writes the base columns;
	 * other languages write i18n[field][lang]. All panels render (no-JS = stacked).
	 *
	 * @param array $fields Field specs.
	 * @return string
	 */
	/**
	 * Allow-list for wp_kses() when echoing i18n_content_group() output — exactly the tags/attributes that
	 * method emits. Callers escape at output with: echo wp_kses( self::i18n_content_group( $f ), self::content_group_allowed() ).
	 *
	 * @return array
	 */
	public static function content_group_allowed() {
		return array(
			'div'      => array(
				'class'                     => true,
				'data-equarent-i18n-group'  => true,
				'data-equarent-langpills'   => true,
				'data-lang'                 => true,
				'hidden'                    => true,
			),
			'label'    => array(),
			'textarea' => array( 'name' => true, 'rows' => true, 'class' => true ),
			'input'    => array( 'type' => true, 'name' => true, 'value' => true, 'class' => true ),
			'p'        => array( 'class' => true ),
			'button'   => array( 'type' => true, 'class' => true, 'data-lang' => true ),
			'span'     => array( 'class' => true, 'data-equarent-dot' => true ),
			'em'       => array(),
		);
	}

	public static function i18n_content_group( array $fields ) {
		$active  = EquaRent_I18n::active();
		$default = EquaRent_I18n::default_code();
		$multi   = count( $active ) > 1;

		$render_field = static function ( $f, $lang, $isdef ) {
			$name = $isdef ? $f['name'] : 'i18n[' . $f['field'] . '][' . $lang . ']';
			$val  = $isdef ? (string) $f['base'] : EquaRent_I18n::content_raw( $f['field'], $lang );
			$out  = '<div class="equarent-field"><label>' . esc_html( $f['label'] ) . '</label>';
			if ( isset( $f['type'] ) && 'textarea' === $f['type'] ) {
				$out .= '<textarea name="' . esc_attr( $name ) . '" rows="' . (int) ( isset( $f['rows'] ) ? $f['rows'] : 4 ) . '" class="large-text">' . esc_textarea( $val ) . '</textarea>';
			} else {
				$out .= '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="large-text" />';
			}
			if ( ! empty( $f['hint'] ) ) {
				$out .= '<p class="equarent-hint">' . esc_html( $f['hint'] ) . '</p>';
			}
			$out .= '</div>';
			return $out;
		};

		$out = '<div class="equarent-i18n-group" data-equarent-i18n-group>';
		if ( $multi ) {
			$out .= '<div class="equarent-langpills" data-equarent-langpills>';
			foreach ( $active as $l ) {
				$complete = self::group_complete( $fields, $l['code'], $default );
				$out     .= sprintf(
					'<button type="button" class="equarent-langpill equarent-lang-tab%s" data-lang="%s">%s%s<span class="equarent-langpill__dot%s" data-equarent-dot></span></button>',
					$l['code'] === $default ? ' is-active' : '',
					esc_attr( $l['code'] ),
					esc_html( strtoupper( $l['code'] ) ),
					$l['code'] === $default ? ' <em>*</em>' : '',
					$complete ? '' : ' is-default'
				);
			}
			$out .= '</div>';
		}
		foreach ( $active as $l ) {
			$isdef  = ( $l['code'] === $default );
			$hidden = ( $multi && ! $isdef ) ? ' hidden' : '';
			$out   .= '<div class="equarent-lang-panel" data-lang="' . esc_attr( $l['code'] ) . '"' . $hidden . '>';
			foreach ( $fields as $f ) {
				$out .= $render_field( $f, $l['code'], $isdef );
			}
			$out .= '</div>';
		}
		$out .= '</div>';
		return $out;
	}

	public function page_rates() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_settings = EquaRent_Rates::settings_normalized();
		$equarent_rules    = EquaRent_Rates::rules();
		$equarent_notice   = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag set by our own redirect.

		// Read-only quote simulator (GET; no state change, so no nonce — inputs still sanitised).
		$equarent_sim = null;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only simulator reading GET query args; computes nothing persistent.
		if ( isset( $_GET['sim_checkin'], $_GET['sim_checkout'] ) && '' !== $_GET['sim_checkin'] && '' !== $_GET['sim_checkout'] ) {
			$equarent_sim = EquaRent_Rates::quote_for(
				sanitize_text_field( wp_unslash( $_GET['sim_checkin'] ) ),
				sanitize_text_field( wp_unslash( $_GET['sim_checkout'] ) ),
				isset( $_GET['sim_guests'] ) ? absint( $_GET['sim_guests'] ) : 1
			);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		require EQUARENT_DIR . 'admin/views/rates.php';
	}

	public function page_layout() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		require EQUARENT_DIR . 'admin/views/layout.php';
	}

	public function page_appearance() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_appearance = EquaRent_Front::appearance();
		$equarent_ambiances  = EquaRent_Front::ambiances();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag set by our own redirect.
		$equarent_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		require EQUARENT_DIR . 'admin/views/appearance.php';
	}

	/** Save appearance settings. */
	public function save_appearance() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_appearance' );

		$equarent_ambiance = isset( $_POST['ambiance'] ) ? sanitize_key( wp_unslash( $_POST['ambiance'] ) ) : 'signature';
		if ( ! in_array( $equarent_ambiance, EquaRent_Front::ambiances(), true ) ) {
			$equarent_ambiance = 'signature';
		}
		$equarent_accent = isset( $_POST['accent'] ) ? sanitize_hex_color( wp_unslash( $_POST['accent'] ) ) : '';
		$equarent_deep   = isset( $_POST['deep'] ) ? sanitize_hex_color( wp_unslash( $_POST['deep'] ) ) : '';
		// Store accent/deep only when they differ from the ambiance palette, so the
		// ambiance keeps driving the colours unless the owner truly customises them.
		$equarent_palettes = EquaRent_Front::ambiance_palettes();
		$equarent_pal      = isset( $equarent_palettes[ $equarent_ambiance ] ) ? $equarent_palettes[ $equarent_ambiance ] : $equarent_palettes['signature'];
		if ( strtolower( (string) $equarent_accent ) === strtolower( $equarent_pal['accent'] ) ) {
			$equarent_accent = '';
		}
		if ( strtolower( (string) $equarent_deep ) === strtolower( $equarent_pal['deep'] ) ) {
			$equarent_deep = '';
		}
		// Gallery style (set under My property → Photos) and review display (Reviews →
		// Settings) are no longer edited here — preserve their current values.
		$equarent_cur    = EquaRent_Front::appearance();
		$equarent_gmode  = in_array( $equarent_cur['gallery_mode'], EquaRent_Front::gallery_modes(), true ) ? $equarent_cur['gallery_mode'] : 'grid';
		$equarent_rmode  = in_array( $equarent_cur['reviews_mode'], EquaRent_Front::reviews_modes(), true ) ? $equarent_cur['reviews_mode'] : 'cards';

		$equarent_social = array();
		if ( isset( $_POST['social'] ) && is_array( $_POST['social'] ) ) {
			$equarent_social_raw = wp_unslash( $_POST['social'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each URL is esc_url_raw'd below; keys are intersected with the known-network whitelist.
			foreach ( array( 'website', 'instagram', 'facebook', 'airbnb', 'booking' ) as $equarent_net ) {
				$equarent_u = isset( $equarent_social_raw[ $equarent_net ] ) ? esc_url_raw( $equarent_social_raw[ $equarent_net ] ) : '';
				if ( '' !== $equarent_u ) {
					$equarent_social[ $equarent_net ] = $equarent_u;
				}
			}
		}

		update_option(
			'equarent_appearance',
			array(
				'ambiance'     => $equarent_ambiance,
				'accent'       => $equarent_accent ? $equarent_accent : '',
				'deep'         => $equarent_deep ? $equarent_deep : '',
				'logo_id'      => isset( $_POST['logo_id'] ) ? absint( $_POST['logo_id'] ) : 0,
				'footer_text'  => isset( $_POST['footer_text'] ) ? sanitize_text_field( wp_unslash( $_POST['footer_text'] ) ) : '',
				'social'       => $equarent_social,
				'gallery_mode' => $equarent_gmode,
				'reviews_mode' => $equarent_rmode,
			)
		);

		$this->save_i18n_fields( array( 'appearance.footer_text' => false ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-appearance',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function page_channels() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_feeds      = EquaRent_Channels::feeds();
		$equarent_export_url = EquaRent_Channels::export_url();
		$equarent_intervals  = EquaRent_Channels::intervals();
		$equarent_interval   = EquaRent_Channels::interval();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag set by our own redirect.
		$equarent_notice = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : '';
		require EQUARENT_DIR . 'admin/views/channels.php';
	}

	public function add_channel() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_add_channel' );
		$equarent_label = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		// Capture the raw URL (only unslashed + trimmed): a webcal(s):// scheme must survive, and
		// sanitize_text_field() would strip percent-encoding (e.g. %40 in a Google Calendar feed). The URL
		// is rewritten and escaped (esc_url_raw) and validated (wp_http_validate_url) in normalize_feed_url().
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalized + validated in add_feed()/normalize_feed_url().
		$equarent_url   = isset( $_POST['url'] ) ? trim( (string) wp_unslash( $_POST['url'] ) ) : '';
		// Add an iCal channel (EquaRent imports every connected feed). A failed add (empty/invalid URL, or a
		// duplicate of an already-connected feed) redirects with an error flag so the screen explains it.
		$equarent_ok = EquaRent_Channels::add_feed( $equarent_label, $equarent_url );
		$this->redirect_channels( $equarent_ok ? 'saved' : 'invalid' );
	}

	public function remove_channel() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_remove_channel' );
		if ( isset( $_POST['id'] ) ) {
			EquaRent_Channels::remove_feed( sanitize_text_field( wp_unslash( $_POST['id'] ) ) );
		}
		$this->redirect_channels( 'removed' );
	}

	public function sync_channels() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_sync_channels' );
		EquaRent_Channels::instance()->sync_all();
		$this->redirect_channels( 'synced' );
	}

	public function save_sync_interval() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_sync_interval' );
		$equarent_key = isset( $_POST['sync_interval'] ) ? sanitize_key( wp_unslash( $_POST['sync_interval'] ) ) : 'hourly';
		EquaRent_Channels::set_interval( $equarent_key );
		$this->redirect_channels( 'interval' );
	}

	private function redirect_channels( $flag ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-channels',
					'updated' => $flag,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function page_payments() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$equarent_settings    = EquaRent_Stripe::settings();
		$equarent_has_secret  = '' !== EquaRent_Stripe::secret_key();
		$equarent_has_webhook = '' !== EquaRent_Stripe::webhook_secret();
		$equarent_has_kek      = EquaRent_Crypto::has_key();
		$equarent_webhook_url  = EquaRent_Stripe::webhook_url();
		$equarent_unreadable   = EquaRent_Stripe::secrets_unreadable();
		$equarent_needs_whsec  = EquaRent_Stripe::is_configured() && '' === EquaRent_Stripe::webhook_secret();
		$equarent_stripe_verified = EquaRent_Stripe::connection_verified();
		$equarent_stripe_blocked  = EquaRent_Stripe::payments_blocked();
		$equarent_stripe_conn     = EquaRent_Stripe::connection_status();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag set by our own redirect.
		$equarent_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		require EQUARENT_DIR . 'admin/views/settings-payments.php';
	}

	/** Save Stripe credentials (secrets sealed via EquaRent_Crypto; blank keeps the stored value). */
	public function save_payments() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_payments' );

		$current = EquaRent_Stripe::settings();
		$next    = array(
			'publishable_key' => isset( $_POST['publishable_key'] ) ? sanitize_text_field( wp_unslash( $_POST['publishable_key'] ) ) : '',
			'secret_key'      => isset( $current['secret_key'] ) ? $current['secret_key'] : '',
			'webhook_secret'  => isset( $current['webhook_secret'] ) ? $current['webhook_secret'] : '',
		);

		$secret_in = isset( $_POST['secret_key'] ) ? sanitize_text_field( wp_unslash( $_POST['secret_key'] ) ) : '';
		if ( '' !== $secret_in ) {
			$next['secret_key'] = EquaRent_Crypto::protect( $secret_in );
		}
		$webhook_in = isset( $_POST['webhook_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['webhook_secret'] ) ) : '';
		if ( '' !== $webhook_in ) {
			$next['webhook_secret'] = EquaRent_Crypto::protect( $webhook_in );
		}

		update_option( EquaRent_Stripe::OPTION, $next );

		// Test the stored credentials so the Stripe card can show a verified state and the pricing page
		// can grey the online-payment mode when the key is missing or rejected. Informational only — the
		// save itself always succeeds.
		EquaRent_Stripe::refresh_connection();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-settings',
					'tab'     => 'payments',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function page_reservations() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_statuses = array( '', 'pending', 'confirmed', 'cancelled', 'expired' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status filter from a GET link; no state change.
		$equarent_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		if ( ! in_array( $equarent_filter, $equarent_statuses, true ) ) {
			$equarent_filter = '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page number from a GET link; no state change.
		$equarent_paged        = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$equarent_per_page     = 20;
		$equarent_page         = EquaRent_Reservation::page( $equarent_per_page, $equarent_paged, $equarent_filter );
		$equarent_reservations = $equarent_page['rows'];
		$equarent_total        = (int) $equarent_page['total'];
		$equarent_paged        = (int) $equarent_page['paged'];
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag set by our own redirect.
		$equarent_notice = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : '';
		require EQUARENT_DIR . 'admin/views/reservations.php';
	}

	/** Cancel a reservation (releases its nights). */
	public function cancel_reservation() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_cancel_reservation' );
		$equarent_ref = isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '';
		if ( '' !== $equarent_ref ) {
			EquaRent_Reservation::cancel( $equarent_ref );
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-reservations',
					'updated' => 'cancelled',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/** Owner confirms a pending booking request by hand (used for the no-online-payment flow). */
	public function confirm_reservation() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_confirm_reservation' );
		$equarent_ref = isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '';
		if ( '' !== $equarent_ref ) {
			EquaRent_Reservation::confirm( $equarent_ref );
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-reservations',
					'updated' => 'confirmed',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Permanently delete a FINISHED reservation (frees any held nights, removes the row). Refused for a
	 * still-active booking (pending/confirmed with a stay not yet over): those must be cancelled first.
	 */
	public function delete_reservation() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_delete_reservation' );
		$equarent_ref  = isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '';
		$equarent_flag = 'delete_active';
		if ( '' !== $equarent_ref ) {
			$equarent_res = EquaRent_Reservation::get( $equarent_ref );
			if ( $equarent_res && EquaRent_Reservation::is_deletable( $equarent_res ) ) {
				EquaRent_Reservation::delete( $equarent_ref );
				$equarent_flag = 'deleted';
			}
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-reservations',
					'updated' => $equarent_flag,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function page_reviews() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_statuses = array( '', 'pending', 'approved', 'rejected' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status filter.
		$equarent_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		if ( ! in_array( $equarent_filter, $equarent_statuses, true ) ) {
			$equarent_filter = '';
		}
		$equarent_reviews = EquaRent_Reviews::recent( 200, $equarent_filter );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.
		$equarent_notice = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sub-view selector.
		$equarent_view = isset( $_GET['view'] ) && 'settings' === $_GET['view'] ? 'settings' : 'list';
		$equarent_rev_settings   = EquaRent_Settings::get();
		$equarent_rev_appearance = EquaRent_Front::appearance();
		require EQUARENT_DIR . 'admin/views/reviews.php';
	}

	/** Save the review settings (moderation policy + display style). */
	public function save_review_settings() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_review_settings' );
		EquaRent_Settings::set_reviews_moderation( isset( $_POST['reviews_moderation'] ) );
		$equarent_rmode = isset( $_POST['reviews_mode'] ) ? sanitize_key( wp_unslash( $_POST['reviews_mode'] ) ) : 'cards';
		if ( in_array( $equarent_rmode, EquaRent_Front::reviews_modes(), true ) ) {
			$equarent_app                 = EquaRent_Front::appearance();
			$equarent_app['reviews_mode'] = $equarent_rmode;
			update_option( 'equarent_appearance', $equarent_app );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-reviews', 'view' => 'settings', 'updated' => 'settings' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Approve / reject / delete a review. */
	public function review_action() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_review_action' );
		$equarent_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$equarent_op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		if ( $equarent_id > 0 ) {
			if ( 'approve' === $equarent_op ) {
				EquaRent_Reviews::set_status( $equarent_id, EquaRent_Reviews::STATUS_APPROVED );
			} elseif ( 'reject' === $equarent_op ) {
				EquaRent_Reviews::set_status( $equarent_id, EquaRent_Reviews::STATUS_REJECTED );
			} elseif ( 'delete' === $equarent_op ) {
				EquaRent_Reviews::delete( $equarent_id );
			}
		}
		$this->redirect_reviews( 'done' );
	}

	private function redirect_reviews( $flag ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-reviews', 'updated' => $flag ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function page_calendar() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_today = current_time( 'Y-m-d' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only month navigation from a GET link; no state change.
		$equarent_month = isset( $_GET['cal_month'] ) ? sanitize_text_field( wp_unslash( $_GET['cal_month'] ) ) : '';
		// Accept only a real YYYY-MM (month 01-12): rejects 00 (would underflow to the prior December)
		// and 13-99 (would throw an uncaught exception below).
		if ( ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $equarent_month ) ) {
			$equarent_month = substr( $equarent_today, 0, 7 );
		}
		try {
			$equarent_first = new DateTimeImmutable( $equarent_month . '-01 00:00:00', new DateTimeZone( 'UTC' ) );
		} catch ( Exception $e ) {
			$equarent_month = substr( $equarent_today, 0, 7 );
			$equarent_first = new DateTimeImmutable( $equarent_month . '-01 00:00:00', new DateTimeZone( 'UTC' ) );
		}
		$equarent_last  = $equarent_first->modify( 'last day of this month' );
		$equarent_occ   = EquaRent_Availability::occupied( $equarent_first->format( 'Y-m-d' ), $equarent_last->format( 'Y-m-d' ) );
		$equarent_prev  = $equarent_first->modify( '-1 month' )->format( 'Y-m' );
		$equarent_next  = $equarent_first->modify( '+1 month' )->format( 'Y-m' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag set by our own redirect.
		$equarent_notice = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : '';
		require EQUARENT_DIR . 'admin/views/calendar.php';
	}

	/** Block or unblock a date range from the calendar. */
	public function calendar_action() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_calendar' );

		$equarent_mode  = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		$equarent_from  = isset( $_POST['date_from'] ) ? $this->sanitize_date( sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) ) : '';
		$equarent_to    = isset( $_POST['date_to'] ) ? $this->sanitize_date( sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) ) : '';
		$equarent_month = ( '' !== $equarent_from ) ? substr( $equarent_from, 0, 7 ) : current_time( 'Y-m' );

		if ( '' === $equarent_from || '' === $equarent_to || $equarent_to < $equarent_from ) {
			$this->redirect_calendar( $equarent_month, 'range_error' );
		}

		if ( 'unblock' === $equarent_mode ) {
			EquaRent_Availability::unblock_range( $equarent_from, $equarent_to );
			$this->redirect_calendar( $equarent_month, 'unblocked' );
		}

		$equarent_note = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
		EquaRent_Availability::block_range( $equarent_from, $equarent_to, $equarent_note );
		$this->redirect_calendar( $equarent_month, 'blocked' );
	}

	/** Redirect back to the calendar on a given month with a notice flag. */
	private function redirect_calendar( $month, $flag ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'      => 'equarent-calendar',
					'cal_month' => $month,
					'updated'   => $flag,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/** Save the base pricing settings. */
	public function save_pricing() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_pricing' );

		$equarent_mode = isset( $_POST['tourist_tax_mode'] ) ? sanitize_key( wp_unslash( $_POST['tourist_tax_mode'] ) ) : 'none';
		if ( ! in_array( $equarent_mode, array( 'none', 'per_person_night', 'percent' ), true ) ) {
			$equarent_mode = 'none';
		}
		// In percent mode the value is a whole percentage; otherwise it is money (cents).
		$equarent_tax_raw = isset( $_POST['tourist_tax_value'] ) ? sanitize_text_field( wp_unslash( $_POST['tourist_tax_value'] ) ) : '';
		$equarent_tax_val = 'percent' === $equarent_mode ? absint( $equarent_tax_raw ) : EquaRent_Pricing::cents_from_input( $equarent_tax_raw );

		$equarent_weekend_days = array();
		$equarent_wd_raw       = isset( $_POST['weekend_days'] ) && is_array( $_POST['weekend_days'] ) ? array_map( 'absint', wp_unslash( $_POST['weekend_days'] ) ) : array();
		foreach ( range( 0, 6 ) as $equarent_day ) {
			if ( in_array( $equarent_day, $equarent_wd_raw, true ) ) {
				$equarent_weekend_days[] = $equarent_day;
			}
		}

		$equarent_pay_mode = isset( $_POST['payment_mode'] ) ? sanitize_key( wp_unslash( $_POST['payment_mode'] ) ) : 'full';
		// Payment is all-or-nothing: only 'full' or 'none' are valid; anything else falls back to full.
		if ( ! in_array( $equarent_pay_mode, array( 'none', 'full' ), true ) ) {
			$equarent_pay_mode = 'full';
		}
		// Server mirror of the greyed-out "Pay in full" mode: when Stripe is blocked, a forged or stale
		// POST cannot switch TO online full payment. A site already on 'full' keeps it (the admin never
		// greys the current mode); otherwise the attempt falls back to the stored mode.
		if ( 'full' === $equarent_pay_mode && EquaRent_Stripe::payments_blocked() ) {
			$equarent_prev      = EquaRent_Rates::settings_normalized();
			$equarent_prev_mode = isset( $equarent_prev['payment_mode'] ) ? (string) $equarent_prev['payment_mode'] : 'none';
			if ( 'full' !== $equarent_prev_mode ) {
				$equarent_pay_mode = $equarent_prev_mode;
			}
		}

		EquaRent_Rates::update_settings(
			array(
				'payment_mode'           => $equarent_pay_mode,
				'free_cancellation'      => ! empty( $_POST['free_cancellation'] ),
				'free_cancellation_days' => isset( $_POST['free_cancellation_days'] ) ? absint( $_POST['free_cancellation_days'] ) : 0,
				'currency'          => isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : 'EUR',
				'base_price'        => EquaRent_Pricing::cents_from_input( isset( $_POST['base_price'] ) ? sanitize_text_field( wp_unslash( $_POST['base_price'] ) ) : '' ),
				'weekend_price'     => EquaRent_Pricing::cents_from_input( isset( $_POST['weekend_price'] ) ? sanitize_text_field( wp_unslash( $_POST['weekend_price'] ) ) : '' ),
				'weekend_days'      => $equarent_weekend_days,
				'cleaning_fee'      => EquaRent_Pricing::cents_from_input( isset( $_POST['cleaning_fee'] ) ? sanitize_text_field( wp_unslash( $_POST['cleaning_fee'] ) ) : '' ),
				'min_nights'        => isset( $_POST['min_nights'] ) ? absint( $_POST['min_nights'] ) : 1,
				'max_nights'        => isset( $_POST['max_nights'] ) ? absint( $_POST['max_nights'] ) : 0,
				'included_guests'   => isset( $_POST['included_guests'] ) ? absint( $_POST['included_guests'] ) : 1,
				'extra_guest_fee'   => EquaRent_Pricing::cents_from_input( isset( $_POST['extra_guest_fee'] ) ? sanitize_text_field( wp_unslash( $_POST['extra_guest_fee'] ) ) : '' ),
				'tourist_tax_mode'  => $equarent_mode,
				'tourist_tax_value' => $equarent_tax_val,
				'los_weekly_pct'    => isset( $_POST['los_weekly_pct'] ) ? (int) $_POST['los_weekly_pct'] : 0,
				'los_monthly_pct'   => isset( $_POST['los_monthly_pct'] ) ? (int) $_POST['los_monthly_pct'] : 0,
			)
		);

		$this->redirect_rates( 'pricing' );
	}

	/** Add a seasonal rate rule. */
	public function add_season() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_add_season' );

		$equarent_start = isset( $_POST['date_start'] ) ? $this->sanitize_date( sanitize_text_field( wp_unslash( $_POST['date_start'] ) ) ) : '';
		$equarent_end   = isset( $_POST['date_end'] ) ? $this->sanitize_date( sanitize_text_field( wp_unslash( $_POST['date_end'] ) ) ) : '';
		if ( '' === $equarent_start || '' === $equarent_end || $equarent_end < $equarent_start ) {
			$this->redirect_rates( 'season_error' );
		}

		EquaRent_Rates::add_rule(
			array(
				'label'      => isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '',
				'date_start' => $equarent_start,
				'date_end'   => $equarent_end,
				'price'      => EquaRent_Pricing::cents_from_input( isset( $_POST['price'] ) ? sanitize_text_field( wp_unslash( $_POST['price'] ) ) : '' ),
				'min_nights' => isset( $_POST['min_nights'] ) ? absint( $_POST['min_nights'] ) : 0,
				'priority'   => isset( $_POST['priority'] ) ? absint( $_POST['priority'] ) : 0,
			)
		);

		$this->redirect_rates( 'season_added' );
	}

	/** Delete a seasonal rate rule. */
	public function delete_season() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_delete_season' );
		if ( isset( $_POST['rule_id'] ) ) {
			EquaRent_Rates::delete_rule( absint( $_POST['rule_id'] ) );
		}
		$this->redirect_rates( 'season_deleted' );
	}

	/** Redirect back to the pricing screen with a notice flag. */
	private function redirect_rates( $flag ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-pricing',
					'updated' => $flag,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/** Normalise a "Y-m-d" date; empty string when invalid or not a real calendar date. */
	private function sanitize_date( $value ) {
		$value = trim( (string) $value );
		$dt    = DateTime::createFromFormat( 'Y-m-d', $value );
		return ( $dt && $dt->format( 'Y-m-d' ) === $value ) ? $value : '';
	}

	/** Normalise an "HH:MM" time string; empty string when invalid. */
	private function sanitize_time( $value ) {
		$value = trim( (string) $value );
		return preg_match( '/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $value ) ? $value : '';
	}

	public function page_help() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		require EQUARENT_DIR . 'admin/views/help.php';
	}

	public function page_seo() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_seo = EquaRent_Seo::settings();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only saved flag.
		$equarent_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		require EQUARENT_DIR . 'admin/views/seo.php';
	}

	/** Save SEO + Google settings. */
	public function save_seo() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_seo' );
		EquaRent_Seo::update_settings(
			array(
				'meta_title'               => isset( $_POST['meta_title'] ) ? sanitize_text_field( wp_unslash( $_POST['meta_title'] ) ) : '',
				'meta_description'         => isset( $_POST['meta_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['meta_description'] ) ) : '',
				'og_image_id'              => isset( $_POST['og_image_id'] ) ? (int) $_POST['og_image_id'] : 0,
				'noindex'                  => isset( $_POST['noindex'] ),
				'google_site_verification' => isset( $_POST['google_site_verification'] ) ? sanitize_text_field( wp_unslash( $_POST['google_site_verification'] ) ) : '',
			)
		);
		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-seo', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/* -------------------------------------------------------- languages / texts */

	private function redirect_settings_tab( $tab, $extra = array() ) {
		$args = array_merge( array( 'page' => 'equarent-settings', 'tab' => $tab ), $extra );
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public function language_default() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_language_default' );
		$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		EquaRent_I18n::set_default( $code );
		$this->redirect_settings_tab( 'languages', array( 'updated' => '1' ) );
	}

	public function language_active() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_language_active' );
		$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		EquaRent_I18n::set_active( $code, ! empty( $_POST['active'] ) );
		$this->redirect_settings_tab( 'languages', array( 'updated' => '1' ) );
	}

	/** Save the UI-string overrides for one language. */
	public function texts_save() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_texts_save' );
		$code = isset( $_POST['language_code'] ) ? EquaRent_I18n::normalize_code( sanitize_text_field( wp_unslash( $_POST['language_code'] ) ) ) : '';
		if ( '' === $code || ! in_array( $code, EquaRent_I18n::active_codes(), true ) ) {
			$this->redirect_settings_tab( 'texts' );
		}
		$store = get_option( EquaRent_I18n::OPT_STRINGS, array() );
		$store = is_array( $store ) ? $store : array();
		$lang  = array();
		if ( isset( $_POST['t'] ) && is_array( $_POST['t'] ) ) {
			$dict = EquaRent_I18n::dict();
			// Fields are keyed by md5(source) to keep HTML names free of spaces/%/&.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitised in the loop.
			$raw = wp_unslash( $_POST['t'] );
			foreach ( $dict as $source => $unused ) {
				$k = md5( $source );
				if ( isset( $raw[ $k ] ) ) {
					$val = sanitize_textarea_field( $raw[ $k ] );
					if ( '' !== trim( $val ) ) {
						$lang[ $source ] = $val;
					}
				}
			}
		}
		$store[ $code ] = $lang;
		update_option( EquaRent_I18n::OPT_STRINGS, $store );
		$this->redirect_settings_tab( 'texts', array( 'language' => $code, 'updated' => '1' ) );
	}

	public function page_footer() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_footer = EquaRent_Footer::get();
		$equarent_legal_choices = EquaRent_Legal::choices();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only saved flag.
		$equarent_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		require EQUARENT_DIR . 'admin/views/footer.php';
	}

	/** Save the footer builder. */
	public function save_footer() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_footer' );
		// Values are sanitised field-by-field inside EquaRent_Footer::save().
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised downstream in EquaRent_Footer::save().
		$equarent_cols = isset( $_POST['fcol'] ) && is_array( $_POST['fcol'] ) ? wp_unslash( $_POST['fcol'] ) : array();
		EquaRent_Footer::save( $equarent_cols );
		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-footer', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function page_legal() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_legal_pages = EquaRent_Legal::all();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only saved flag.
		$equarent_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		require EQUARENT_DIR . 'admin/views/legal.php';
	}

	/** Save one legal page (title + HTML content). */
	public function save_legal() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_legal' );
		$equarent_id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		if ( '' !== $equarent_id ) {
			$equarent_title   = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
			// wp_kses_post applied in update_one(); raw post content needed to preserve markup before sanitising.
			$equarent_content = isset( $_POST['content'] ) ? wp_unslash( $_POST['content'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised via wp_kses_post in EquaRent_Legal::update_one().
			$equarent_i18n = array();
			if ( isset( $_POST['i18n'] ) && is_array( $_POST['i18n'] ) ) {
				// Sanitised per-field inside EquaRent_Legal::update_one (sanitize_text_field / wp_kses_post).
				$equarent_i18n = wp_unslash( $_POST['i18n'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised downstream.
			}
			EquaRent_Legal::update_one( $equarent_id, $equarent_title, $equarent_content, $equarent_i18n );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-legal', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Create a new legal page. */
	public function add_legal() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_add_legal' );
		$equarent_title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		// A title is required — no untitled pages (keeps the shortcode slug meaningful).
		if ( '' !== trim( $equarent_title ) ) {
			EquaRent_Legal::add( $equarent_title );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-legal' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Delete a legal page. */
	public function delete_legal() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_delete_legal' );
		$equarent_id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		if ( '' !== $equarent_id ) {
			EquaRent_Legal::delete( $equarent_id );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-legal', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function page_emails() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		$equarent_brevo        = EquaRent_Mailer::settings();
		$equarent_tpl_labels   = EquaRent_Email_Templates::labels();
		$equarent_placeholders = EquaRent_Email_Templates::placeholders();
		$equarent_langs        = EquaRent_I18n::active();
		$equarent_default_lang = EquaRent_I18n::default_code();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only language selector.
		$equarent_elang = isset( $_GET['elang'] ) ? EquaRent_I18n::normalize_code( sanitize_text_field( wp_unslash( $_GET['elang'] ) ) ) : '';
		if ( '' === $equarent_elang || ! in_array( $equarent_elang, EquaRent_I18n::active_codes(), true ) ) {
			$equarent_elang = $equarent_default_lang;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only saved flag.
		$equarent_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		require EQUARENT_DIR . 'admin/views/settings-emails.php';
	}

	/** Save the sender identity + email template overrides for one language. */
	public function save_emails() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_emails' );

		$sender = array(
			'sender_name'  => isset( $_POST['sender_name'] ) ? sanitize_text_field( wp_unslash( $_POST['sender_name'] ) ) : '',
			'sender_email' => isset( $_POST['sender_email'] ) ? sanitize_email( wp_unslash( $_POST['sender_email'] ) ) : '',
		);
		update_option( EquaRent_Mailer::OPTION, $sender );

		$equarent_lang = isset( $_POST['language_code'] ) ? EquaRent_I18n::normalize_code( sanitize_text_field( wp_unslash( $_POST['language_code'] ) ) ) : '';
		if ( '' === $equarent_lang ) {
			$equarent_lang = EquaRent_I18n::default_code();
		}
		$values = array();
		if ( isset( $_POST['tpl'] ) && is_array( $_POST['tpl'] ) ) {
			// Each value is sanitised inside save_language (sanitize_text_field / wp_kses_post).
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised downstream per field.
			$raw = wp_unslash( $_POST['tpl'] );
			foreach ( EquaRent_Email_Templates::keys() as $equarent_tk ) {
				if ( isset( $raw[ $equarent_tk ] ) && is_array( $raw[ $equarent_tk ] ) ) {
					$values[ $equarent_tk ] = array(
						'subject' => isset( $raw[ $equarent_tk ]['subject'] ) ? $raw[ $equarent_tk ]['subject'] : '',
						'body'    => isset( $raw[ $equarent_tk ]['body'] ) ? $raw[ $equarent_tk ]['body'] : '',
					);
				}
			}
		}
		EquaRent_Email_Templates::save_language( $equarent_lang, $values );

		wp_safe_redirect( add_query_arg( array( 'page' => 'equarent-settings', 'tab' => 'emails', 'elang' => $equarent_lang, 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** AJAX: rendered preview of one email template in one language (sample data). */
	public function preview_email() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_send_json_error( array( 'error' => 'forbidden' ), 403 );
		}
		check_ajax_referer( 'equarent_preview_email' );
		$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$lang = isset( $_POST['lang'] ) ? EquaRent_I18n::normalize_code( sanitize_text_field( wp_unslash( $_POST['lang'] ) ) ) : '';
		if ( ! in_array( $key, EquaRent_Email_Templates::keys(), true ) ) {
			wp_send_json_error( array( 'error' => 'bad_key' ), 400 );
		}
		$listing = EquaRent_Listing::get();
		$name    = '' !== trim( (string) $listing->name ) ? $listing->name : __( 'Your property', 'equarent' );
		$sample  = array(
			'property'    => esc_html( $name ),
			'guest_name'  => esc_html__( 'Alex Martin', 'equarent' ),
			'reference'   => 'EQ-PREVIEW',
			'checkin'     => esc_html( gmdate( 'Y-m-d', time() + 20 * DAY_IN_SECONDS ) ),
			'checkout'    => esc_html( gmdate( 'Y-m-d', time() + 27 * DAY_IN_SECONDS ) ),
			'guests'      => '2',
			'total'       => esc_html( '980.00 ' . EquaRent_Rates::settings_normalized()['currency'] ),
			'review_link' => esc_url( home_url( '/' ) ),
			'site_url'    => esc_url( home_url( '/' ) ),
		);
		$r    = EquaRent_Email_Templates::render( $key, $sample, $lang );
		$html = EquaRent_Mailer::wrap( $r['subject'], $r['body'] );
		wp_send_json_success( array( 'subject' => $r['subject'], 'html' => $html ) );
	}

	/** Tabbed Settings page (General · Encryption key · Payments · Emails), EquaSign-style. */
	public function page_settings() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		// The Encryption key and Payments tabs host forms only a full administrator can submit, so they are
		// shown only to users who hold the matching capability — a Rental manager never sees a dead tab.
		$equarent_tabs = array(
			'general'   => __( 'General', 'equarent' ),
			'languages' => __( 'Languages', 'equarent' ),
			'texts'     => __( 'Custom texts', 'equarent' ),
		);
		if ( self::can_manage_keys() ) {
			$equarent_tabs['security'] = __( 'Encryption key', 'equarent' );
		}
		if ( current_user_can( 'manage_options' ) ) {
			$equarent_tabs['payments'] = __( 'Payments', 'equarent' );
		}
		$equarent_tabs['emails']    = __( 'Emails', 'equarent' );
		$equarent_tabs['equasuite'] = __( 'EquaSuite', 'equarent' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab selector.
		$equarent_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( ! isset( $equarent_tabs[ $equarent_tab ] ) ) {
			$equarent_tab = 'general';
		}

		echo '<div class="wrap equarent-admin">';
		echo '<div class="equarent-admin__head"><img class="equarent-admin__logo" src="' . esc_url( EQUARENT_URL . 'assets/img/svg/equarent-logotype-h-dark.svg' ) . '" alt="EquaRent" width="233" height="56" /></div>';
		echo '<h1 class="equarent-settings-title">' . esc_html__( 'Settings', 'equarent' ) . '</h1>';
		echo '<nav class="equarent-settings-tabs">';
		foreach ( $equarent_tabs as $equarent_k => $equarent_label ) {
			printf(
				'<a class="equarent-settings-tab %s" href="%s">%s</a>',
				esc_attr( $equarent_k === $equarent_tab ? 'is-active' : '' ),
				esc_url( admin_url( 'admin.php?page=equarent-settings&tab=' . $equarent_k ) ),
				esc_html( $equarent_label )
			);
		}
		echo '</nav>';
		echo '<div class="equarent-settings-body">';

		if ( 'payments' === $equarent_tab ) {
			$this->page_payments();
		} elseif ( 'emails' === $equarent_tab ) {
			$this->page_emails();
		} elseif ( 'equasuite' === $equarent_tab ) {
			require EQUARENT_DIR . 'admin/views/settings-content.php';
		} elseif ( 'languages' === $equarent_tab ) {
			$equarent_registry = EquaRent_I18n::registry();
			require EQUARENT_DIR . 'admin/views/settings-languages.php';
		} elseif ( 'texts' === $equarent_tab ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only language selector.
			$equarent_tlang = isset( $_GET['language'] ) ? EquaRent_I18n::normalize_code( sanitize_text_field( wp_unslash( $_GET['language'] ) ) ) : '';
			if ( '' === $equarent_tlang || ! in_array( $equarent_tlang, EquaRent_I18n::active_codes(), true ) ) {
				$equarent_tlang = EquaRent_I18n::default_code();
			}
			require EQUARENT_DIR . 'admin/views/settings-texts.php';
		} elseif ( 'security' === $equarent_tab ) {
			$equarent_has_kek      = EquaRent_Kek::is_configured();
			$equarent_kek_writable = EquaRent_Kek::wpconfig_writable();
			$equarent_kek_backed   = (int) get_option( 'equarent_kek_backed_up', 0 );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only KEK result flag.
			$equarent_kek_flag = isset( $_GET['kek'] ) ? sanitize_key( wp_unslash( $_GET['kek'] ) ) : '';
			require EQUARENT_DIR . 'admin/views/settings-security.php';
		} else {
			$equarent_settings = EquaRent_Settings::get();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only saved flag.
			$equarent_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
			require EQUARENT_DIR . 'admin/views/settings-general.php';
		}

		echo '</div></div>';
	}

	public function save_settings() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'equarent' ) );
		}
		check_admin_referer( 'equarent_save_settings' );
		EquaRent_Settings::update(
			array(
				'keep_data_on_uninstall' => isset( $_POST['keep_data_on_uninstall'] ),
				'review_request_enabled' => isset( $_POST['review_request_enabled'] ),
				'review_request_delay'   => isset( $_POST['review_request_delay'] ) ? (int) $_POST['review_request_delay'] : 2,
			)
		);
		// Booking validation mode: 'manual' (owner validates each request in Reservations) or 'auto'
		// (a no-payment booking confirms itself; a booking awaiting online payment still waits for it).
		update_option( 'equarent_booking_validation', isset( $_POST['equarent_booking_validation_manual'] ) ? 'manual' : 'auto', false );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'equarent-settings',
					'tab'     => 'general',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function page_upgrade() {
		if ( ! current_user_can( EQUARENT_CAP ) ) {
			return;
		}
		require EQUARENT_DIR . 'admin/views/upgrade.php';
	}

	/** Monochrome house glyph for the WP admin menu (tinted by the admin). */
	private static function menu_icon_svg() {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 512 512" fill="none" stroke="#a7aaad" stroke-width="30" stroke-linecap="round" stroke-linejoin="round"><path d="M140 252 L256 150 L372 252"/><path d="M172 246 L172 366"/><path d="M340 246 L340 366"/><path d="M172 366 L340 366"/></svg>';
	}
}
