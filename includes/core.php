<?php
/**
 * Conversations: one thread per visitor (logged-in user or browser token) across every page,
 * with the page context (product / general) stamped on each message. Customer and admin AJAX,
 * a first-message email, and settings.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

final class PKSC {
	const TYPE = 'pksc_chat';
	const RATE_PREFIX = 'pksc_chat_rate_';

	static function boot() {
		add_action( 'init', function () {
			register_post_type( self::TYPE, array( 'label' => __( 'Chats', 'plugkind-site-chat' ), 'public' => false, 'show_ui' => false, 'supports' => array( 'title' ) ) );
		} );
		foreach ( array( 'pksc_c_nonce', 'pksc_c_load', 'pksc_c_send' ) as $a ) {
			add_action( 'wp_ajax_' . $a, array( __CLASS__, $a ) );
			add_action( 'wp_ajax_nopriv_' . $a, array( __CLASS__, $a ) );
		}
		foreach ( array( 'pksc_a_list', 'pksc_a_load', 'pksc_a_send', 'pksc_a_close', 'pksc_a_del' ) as $a ) add_action( 'wp_ajax_' . $a, array( __CLASS__, $a ) );
		add_action( 'pksc_cleanup_chat_rate', array( __CLASS__, 'cleanup_chat_rate' ) );
	}

	/* ================= settings ================= */
	static function defaults() {
		return array(
			'brand' => get_bloginfo( 'name' ), 'color' => '#c2410c', 'head' => '#1f3d3a',
			'hello' => __( 'Hi 👋 Ask about a product, a custom size or anything else — we answer right here.', 'plugkind-site-chat' ),
			'sound' => 1, 'autoopen' => 1, 'bubble' => 1, 'side' => 'right', 'bottom' => 18, 'drag' => 1, 'wa_menu' => 0, 'ask_contact' => 1,
			'mail_admin' => 1, 'mail_customer' => 1, 'gap' => 5, 'admin_to' => '',
			'replies' => '', 'ai_on' => 0, 'ai_key' => '', 'ai_model' => 'claude-haiku-5-5', 'ai_delay' => 3, 'ai_info' => '', 'tg_token' => '', 'tg_chat' => '', 'wh_url' => '',
		);
	}
	static function o( $k = null ) {
		static $c = null;
		if ( null === $c ) { $s = get_option( 'pksc_opts', array() ); $c = array_merge( self::defaults(), is_array( $s ) ? $s : array() ); }
		return null === $k ? $c : ( $c[ $k ] ?? null );
	}
	static function flush() { $GLOBALS['pksc_flush'] = 1; }

	/* ================= data ================= */
	static function msgs( $id ) { $m = get_post_meta( $id, '_pksc_msgs', true ); return is_array( $m ) ? $m : array(); }
	static function ctx_of( $id ) { $c = get_post_meta( $id, '_pksc_ctx', true ); return is_array( $c ) ? $c : array( 't' => 'g', 'r' => 0 ); }
	static function clean_ctx( $raw ) {
		$raw = sanitize_text_field( $raw );
		if ( preg_match( '/^p:(\d+)$/', $raw, $match ) ) {
			$id = (int) $match[1];
			if ( 'product' === get_post_type( $id ) && ! post_password_required( $id ) &&
				( 'publish' === get_post_status( $id ) || current_user_can( 'read_post', $id ) ) ) {
				return array( 't' => 'p', 'r' => $id );
			}
		}
		return (array) apply_filters( 'pksc_context', array( 't' => 'g', 'r' => 0 ), $raw );
	}
	static function vtoken() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The visitor identifier is required to create or validate its nonce.
		$v = isset( $_POST['v'] ) ? sanitize_key( wp_unslash( $_POST['v'] ) ) : '';
		return preg_match( '/^[a-f0-9]{32}$/', $v ) ? $v : '';
	}

	/** Issue a fresh nonce outside the page cache, scoped to this browser and login session. */
	static function pksc_c_nonce() {
		$v = self::vtoken();
		if ( ! is_user_logged_in() && '' === $v ) {
			wp_send_json_error( __( 'Your browser could not start the chat. Please reload the page.', 'plugkind-site-chat' ), 400 );
		}
		wp_send_json_success( wp_create_nonce( 'pksc_customer_' . $v ) );
	}

	private static function customer_check() {
		$v = self::vtoken();
		if ( ( ! is_user_logged_in() && '' === $v ) || false === check_ajax_referer( 'pksc_customer_' . $v, 'n', false ) ) {
			wp_send_json_error( array( 'code' => 'pksc_nonce' ), 403 );
		}
		return $v;
	}

	private static function rate_period() {
		return self::RATE_PREFIX . sprintf( '%08x', intdiv( time(), HOUR_IN_SECONDS ) ) . '_';
	}

	private static function reserve_new_chat() {
		global $wpdb;
		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$packed = filter_var( $address, FILTER_VALIDATE_IP ) ? inet_pton( $address ) : '';
		// IPv6 clients on the same /64 share the allowance. Store a site-specific hash instead of the address.
		$network = bin2hex( substr( $packed, 0, 8 ) );
		$key = self::rate_period() . wp_hash( $network, 'nonce' );
		if ( ! wp_next_scheduled( 'pksc_cleanup_chat_rate' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'pksc_cleanup_chat_rate' );
		}

		// The unique option name and conditional update enforce one shared counter even under concurrent requests.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic, non-autoloaded counter.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'no')", $key ) );
		if ( 0 !== $inserted ) {
			return 1 === $inserted;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Consume a slot only if one remains.
		return 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s AND option_value + 0 < %d", $key, 5 ) );
	}

	static function cleanup_chat_rate() {
		global $wpdb;
		$prefix = $wpdb->esc_like( self::RATE_PREFIX ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Purge only expired, non-autoloaded rate counters.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name < %s", $prefix, self::rate_period() ) );
	}

	/* the visitor's thread (several old threads are merged into the newest one) */
	static function find( $v ) {
		$uid = get_current_user_id(); $ids = array();
		if ( $uid ) $ids = array_merge( $ids, get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'private', 'numberposts' => 10, 'fields' => 'ids', 'meta_key' => '_pksc_uid', 'meta_value' => $uid ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $v ) {
			$browser_ids = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'private', 'numberposts' => 10, 'fields' => 'ids', 'meta_key' => '_pksc_vk', 'meta_value' => $v ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			foreach ( $browser_ids as $id ) {
				if ( self::owns( $id, $v ) ) {
					$ids[] = $id;
				}
			}
		}
		$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
		if ( ! $ids ) return 0;
		rsort( $ids ); $keep = $ids[0];
		if ( count( $ids ) > 1 ) {
			$all = self::msgs( $keep );
			foreach ( array_slice( $ids, 1 ) as $o ) { $all = array_merge( $all, self::msgs( $o ) ); wp_delete_post( $o, true ); }
			usort( $all, function ( $x, $y ) { return (int) $x['t'] - (int) $y['t']; } );
			update_post_meta( $keep, '_pksc_msgs', $all );
		}
		if ( $uid && ! get_post_meta( $keep, '_pksc_uid', true ) ) update_post_meta( $keep, '_pksc_uid', $uid );
		if ( $v && ! get_post_meta( $keep, '_pksc_vk', true ) ) update_post_meta( $keep, '_pksc_vk', $v );
		return $keep;
	}
	static function owns( $id, $v ) {
		$owner = (int) get_post_meta( $id, '_pksc_uid', true );
		$uid = get_current_user_id();
		return $owner ? $owner === $uid : ( $v && get_post_meta( $id, '_pksc_vk', true ) === $v );
	}
	static function ctx_label( $c ) {
		if ( 'p' === $c['t'] ) return sprintf( /* translators: %s: product name */ __( 'Product: %s', 'plugkind-site-chat' ), html_entity_decode( wp_strip_all_tags( get_the_title( $c['r'] ) ), ENT_QUOTES, 'UTF-8' ) );
		return (string) apply_filters( 'pksc_ctx_label', __( 'General question', 'plugkind-site-chat' ), $c );
	}
	static function ctx_card( $c ) {
		if ( 'p' === $c['t'] && function_exists( 'wc_get_product' ) && ( $p = wc_get_product( $c['r'] ) ) ) {
			$img = wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' );
			return array( 'title' => $p->get_name(), 'sub' => $p->get_sku() ? sprintf( /* translators: %s: SKU */ __( 'SKU: %s', 'plugkind-site-chat' ), $p->get_sku() ) : '', 'img' => $img ? $img : '', 'url' => get_permalink( $p->get_id() ), 'admin' => get_edit_post_link( $p->get_id(), 'raw' ) );
		}
		return apply_filters( 'pksc_ctx_card', null, $c );
	}
	static function list_out( $id, $me ) {
		$seen_other = (int) get_post_meta( $id, 'a' === $me ? '_pksc_seen_c' : '_pksc_seen_a', true );
		$out = array(); $prev = '';
		foreach ( self::msgs( $id ) as $i => $m ) {
			$k = (string) ( $m['k'] ?? '' );
			$out[] = array( 'i' => $i, 'mine' => $m['f'] === $me, 'x' => $m['x'], 'tm' => wp_date( 'd.m H:i', (int) $m['t'] ), 'read' => $seen_other >= (int) $m['t'], 'ai' => ! empty( $m['ai'] ), 'k' => ( $k && $k !== $prev ) ? $k : '' );
			if ( $k ) $prev = $k;
		}
		return $out;
	}
	static function unread( $id, $me ) {
		$seen = (int) get_post_meta( $id, '_pksc_seen_' . $me, true ); $n = 0;
		foreach ( self::msgs( $id ) as $m ) if ( $m['f'] !== $me && (int) $m['t'] > $seen ) $n++;
		return $n;
	}
	static function add( $id, $from, $x, $ctx = null, $ai = false ) {
		$m = self::msgs( $id );
		$row = array( 'f' => $from, 'x' => $x, 't' => time() );
		if ( $ai ) $row['ai'] = 1;
		if ( $ctx ) { $row['k'] = self::ctx_label( $ctx ); update_post_meta( $id, '_pksc_ctx', $ctx ); }
		$m[] = $row;
		update_post_meta( $id, '_pksc_msgs', $m );
		update_post_meta( $id, '_pksc_last', time() );
		update_post_meta( $id, '_pksc_seen_' . $from, time() );
		if ( 'c' === $from ) update_post_meta( $id, '_pksc_open', 1 );
		delete_transient( 'pksc_unread' );
		do_action( 'pksc_message_added', $id, $from, $x, $ai );
	}
	static function who( $id ) {
		$n = (string) get_post_meta( $id, '_pksc_name', true );
		$uid = (int) get_post_meta( $id, '_pksc_uid', true );
		if ( ! $n && $uid && ( $u = get_userdata( $uid ) ) ) $n = $u->display_name;
		return $n ? $n : sprintf( /* translators: %d: conversation number */ __( 'Visitor #%d', 'plugkind-site-chat' ), $id );
	}
	static function email_of( $id ) {
		$e = (string) get_post_meta( $id, '_pksc_email', true );
		$uid = (int) get_post_meta( $id, '_pksc_uid', true );
		if ( ! $e && $uid && ( $u = get_userdata( $uid ) ) ) $e = $u->user_email;
		return is_email( $e ) ? $e : '';
	}

	/* ================= customer ajax (public, owner = user or browser token) ================= */
	private static function requested_context() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Both callers verify the customer nonce first.
		$context = isset( $_POST['ctx'] ) ? sanitize_text_field( wp_unslash( $_POST['ctx'] ) ) : '';
		return self::clean_ctx( $context );
	}

	static function pksc_c_load() {
		$v = self::customer_check();
		$ctx = self::requested_context();
		$id = self::find( $v );
		if ( $id && self::owns( $id, $v ) ) do_action( 'pksc_customer_load', $id );
		$peek = ! empty( $_POST['peek'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by customer_check().
		$un = $id ? self::unread( $id, 'c' ) : 0;
		if ( $id && ! $peek ) update_post_meta( $id, '_pksc_seen_c', time() );
		wp_send_json_success( array( 'list' => $id ? self::list_out( $id, 'c' ) : array(), 'card' => self::ctx_card( $ctx ), 'label' => self::ctx_label( $ctx ), 'unread' => $un, 'named' => is_user_logged_in() || ( $id && get_post_meta( $id, '_pksc_email', true ) ) ) );
	}
	static function pksc_c_send() {
		$v = self::customer_check();
		$uid = get_current_user_id();
		$x = isset( $_POST['x'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['x'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by customer_check().
		if ( '' === $x ) wp_send_json_error( __( 'The message is empty.', 'plugkind-site-chat' ) );
		$x = mb_substr( $x, 0, 2000 );
		$ctx = self::requested_context();
		$id = self::find( $v );
		$is_new = ! $id;
		if ( ! $id ) {
			if ( ! self::reserve_new_chat() ) wp_send_json_error( __( 'Too many new chats. Please try again a little later.', 'plugkind-site-chat' ) );
			$id = wp_insert_post( array( 'post_type' => self::TYPE, 'post_status' => 'private', 'post_title' => self::ctx_label( $ctx ) ) );
			if ( ! $id || is_wp_error( $id ) ) wp_send_json_error( __( 'The chat could not be started.', 'plugkind-site-chat' ) );
			if ( $uid ) update_post_meta( $id, '_pksc_uid', $uid );
			if ( $v ) update_post_meta( $id, '_pksc_vk', $v );
		} elseif ( ! self::owns( $id, $v ) ) wp_send_json_error( __( 'Not allowed.', 'plugkind-site-chat' ) );
		$recent = array_filter( self::msgs( $id ), function ( $m ) { return 'c' === $m['f'] && $m['t'] > time() - HOUR_IN_SECONDS; } );
		if ( count( $recent ) >= 30 ) wp_send_json_error( __( 'Too many messages. Please try again a little later.', 'plugkind-site-chat' ) );
		$name = isset( $_POST['name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['name'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by customer_check().
		$email = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by customer_check().
		if ( $name ) update_post_meta( $id, '_pksc_name', mb_substr( $name, 0, 60 ) );
		if ( $email && is_email( $email ) ) update_post_meta( $id, '_pksc_email', $email );
		$page = isset( $_POST['page'] ) && is_string( $_POST['page'] ) ? esc_url_raw( wp_unslash( $_POST['page'] ), array( 'http', 'https' ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by customer_check().
		if ( $page ) update_post_meta( $id, '_pksc_page', $page );
		self::add( $id, 'c', $x, $ctx );
		do_action( 'pksc_customer_message', $id, $x );
		if ( $is_new ) self::notify_new_conversation( $id );
		wp_send_json_success( array(
			'list' => self::list_out( $id, 'c' ),
			'card' => self::ctx_card( $ctx ),
			'named' => $uid || (bool) get_post_meta( $id, '_pksc_email', true ),
		) );
	}

	/* ================= admin ajax ================= */
	static function a_check() { if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) wp_send_json_error( __( 'Not allowed.', 'plugkind-site-chat' ), 403 ); check_ajax_referer( 'pksc_admin', 'n' ); }
	static function a_id() { $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; if ( get_post_type( $id ) !== self::TYPE ) wp_send_json_error( __( 'Not found.', 'plugkind-site-chat' ) ); return $id; } // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in a_check()
	static function pksc_a_list() {
		self::a_check();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- a_check() above verifies the nonce and inbox capability.
		$f = isset( $_POST['f'] ) ? sanitize_key( wp_unslash( $_POST['f'] ) ) : 'open';
		$q = array( 'post_type' => self::TYPE, 'post_status' => 'private', 'numberposts' => 100, 'fields' => 'ids', 'meta_key' => '_pksc_last', 'orderby' => 'meta_value_num', 'order' => 'DESC' ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( 'open' === $f ) $q['meta_query'] = array( array( 'key' => '_pksc_open', 'value' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( 'closed' === $f ) $q['meta_query'] = array( array( 'key' => '_pksc_open', 'value' => 0 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$out = array();
		foreach ( get_posts( $q ) as $id ) {
			$m = self::msgs( $id ); $l = $m ? end( $m ) : null;
			$out[] = array( 'id' => $id, 'who' => self::who( $id ), 'ctx' => self::ctx_label( self::ctx_of( $id ) ), 'last' => $l ? $l['x'] : '', 'tm' => $l ? wp_date( 'd.m H:i', (int) $l['t'] ) : '', 'un' => self::unread( $id, 'a' ) );
		}
		wp_send_json_success( $out );
	}
	static function pksc_a_load() {
		self::a_check(); $id = self::a_id();
		update_post_meta( $id, '_pksc_seen_a', time() ); delete_transient( 'pksc_unread' );
		wp_send_json_success( array( 'who' => self::who( $id ), 'ctx' => self::ctx_label( self::ctx_of( $id ) ), 'email' => self::email_of( $id ), 'page' => esc_url_raw( (string) get_post_meta( $id, '_pksc_page', true ), array( 'http', 'https' ) ), 'open' => (int) get_post_meta( $id, '_pksc_open', true ), 'card' => self::ctx_card( self::ctx_of( $id ) ), 'list' => self::list_out( $id, 'a' ) ) );
	}
	static function pksc_a_send() {
		self::a_check(); $id = self::a_id();
		$x = isset( $_POST['x'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['x'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in a_check()
		if ( '' === $x ) wp_send_json_error( __( 'The message is empty.', 'plugkind-site-chat' ) );
		self::add( $id, 'a', mb_substr( $x, 0, 4000 ) );
		update_post_meta( $id, '_pksc_open', 0 );
		do_action( 'pksc_admin_message', $id, $x );
		wp_send_json_success( array( 'list' => self::list_out( $id, 'a' ) ) );
	}
	static function pksc_a_close() {
		self::a_check(); $id = self::a_id();
		update_post_meta( $id, '_pksc_open', empty( $_POST['open'] ) ? 0 : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in a_check()
		delete_transient( 'pksc_unread' );
		wp_send_json_success();
	}
	static function pksc_a_del() {
		self::a_check(); $id = self::a_id();
		$i = isset( $_POST['i'] ) ? absint( $_POST['i'] ) : -1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in a_check()
		$m = self::msgs( $id );
		if ( ! isset( $m[ $i ] ) || 'a' !== $m[ $i ]['f'] ) wp_send_json_error( __( 'Only your own messages can be deleted.', 'plugkind-site-chat' ) );
		array_splice( $m, $i, 1 ); update_post_meta( $id, '_pksc_msgs', $m );
		wp_send_json_success( array( 'list' => self::list_out( $id, 'a' ) ) );
	}
	static function unread_total() {
		$n = get_transient( 'pksc_unread' );
		if ( false !== $n ) return (int) $n;
		$n = 0;
		foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'private', 'numberposts' => 100, 'fields' => 'ids', 'meta_key' => '_pksc_open', 'meta_value' => 1 ) ) as $id ) if ( self::unread( $id, 'a' ) ) $n++; // phpcs:ignore WordPress.DB.SlowDBQuery
		set_transient( 'pksc_unread', $n, 60 );
		return $n;
	}

	/** Notify the store once when a visitor starts a new thread. */
	private static function notify_new_conversation( $id ) {
		if ( ! self::o( 'mail_admin' ) ) return;
		$to = self::o( 'admin_to' ) ?: get_option( 'admin_email' );
		if ( ! is_email( $to ) ) return;
		$subject = __( 'A visitor started a new site chat', 'plugkind-site-chat' );
		$body = __( 'Open this conversation in your WordPress inbox to read the message and reply.', 'plugkind-site-chat' ) . "\n\n" . self::admin_url_of( $id );
		try {
			wp_mail( $to, $subject, $body );
		} catch ( \Throwable $error ) {
			// Chat delivery remains available if the email transport is unavailable.
		}
	}
	static function admin_url_of( $id ) { return admin_url( 'admin.php?page=pksc-inbox&chat=' . (int) $id ); }
}
PKSC::boot();
