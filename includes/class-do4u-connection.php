<?php
/**
 * Connection of this site to a do4u.eu account: the site widget and its session tokens.
 *
 * @package Do4u_WordPress
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the site widget.
 *
 * The API key stays in WordPress and only ever travels from this server to do4u.eu. The browser gets a
 * session token that is short-lived and bound to one tool and one WordPress user. That is why the
 * session mode of do4u.eu fits wp-admin, which is the login area do4u.eu asks for.
 */
final class Do4u_Connection {

	const OPTION = 'do4u_wp_widget';

	const BUDGET_DAY   = 100;
	const BUDGET_MONTH = 1000;
	const SESSION_TTL  = 60;

	/** Last answers of GET /balance and GET /widgets/{id}; the uninstaller removes it by this name. */
	const CACHE = 'do4u_wp_balance';

	/** How long a stored answer is shown before do4u.eu is asked again. */
	const CACHE_TTL = 5 * MINUTE_IN_SECONDS;

	/**
	 * Origin of wp-admin. The iframe sits on the admin pages, so this is what the browser compares
	 * with frame-ancestors; the public address can differ.
	 *
	 * @return string Such as https://example.com or https://example.com:8443.
	 */
	public static function site_origin(): string {
		$parts = wp_parse_url( admin_url() );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
		if ( function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x00-\x7f]/', $host ) ) {
			$host = (string) idn_to_ascii( $host );
		}
		$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
		return strtolower( (string) ( $parts['scheme'] ?? '' ) ) . '://' . $host . $port;
	}

	/**
	 * Why this site cannot embed widgets. do4u.eu accepts https origins only; a development site may
	 * still try, do4u.eu itself then decides.
	 *
	 * @return string Message, empty if all is well.
	 */
	public static function origin_problem(): string {
		if ( str_starts_with( self::site_origin(), 'https://' ) || 'local' === wp_get_environment_type() ) {
			return '';
		}
		return sprintf(
			/* translators: %s: address of the site */
			__( 'This site runs at %s without https. do4u.eu only allows embedding on https addresses, so the tools cannot open here. Switch wp-admin to https and connect again.', 'do4u' ),
			self::site_origin()
		);
	}

	/** @return array Stored widget data, empty if not connected. */
	public static function widget(): array {
		$widget = get_option( self::OPTION, array() );
		return is_array( $widget ) ? $widget : array();
	}

	/** @return string Public id of the widget, empty if not connected. */
	public static function widget_id(): string {
		return (string) ( self::widget()['id'] ?? '' );
	}

	/** @return bool Key and widget are there. */
	public static function is_connected(): bool {
		return Do4u_Secret::has() && '' !== self::widget_id();
	}

	/** @return bool The site moved after connecting: the browser would refuse the iframe. */
	public static function origin_changed(): bool {
		return self::is_connected() && (string) ( self::widget()['origin'] ?? '' ) !== self::site_origin();
	}

	/**
	 * Connects: checks the key against the account, then creates or finds the site widget.
	 *
	 * @param string $key   New key; empty keeps the saved one.
	 * @param int    $day   Credits per day.
	 * @param int    $month Credits per month.
	 * @throws Do4u_Error When something fails. A new key is only saved after the account accepted it.
	 */
	public static function connect( string $key, int $day, int $month ): void {
		$problem = self::origin_problem();
		if ( '' !== $problem ) {
			if ( '' !== $key && Do4u_Shop::active() && Do4u_Secret::valid_form( $key ) ) {
				// The shop tools need no widget: keep the key once the account accepted it, and say what works.
				Do4u_Api::request( 'GET', 'balance', null, 15, $key );
				Do4u_Secret::set( $key );
				throw new Do4u_Error( esc_html( $problem . ' ' . __( 'The API key is saved: the shop tools under do4u.eu > Shop work without https.', 'do4u' ) ), 'origin' );
			}
			throw new Do4u_Error( esc_html( $problem ), 'origin' );
		}
		if ( '' !== $key ) {
			if ( ! Do4u_Secret::valid_form( $key ) ) {
				throw new Do4u_Error( esc_html__( 'This is not a valid API key. A do4u.eu API key starts with d4u_.', 'do4u' ), 'bad_key' );
			}
			Do4u_Api::request( 'GET', 'balance', null, 15, $key );
			Do4u_Secret::set( $key );
		} elseif ( ! Do4u_Secret::has() ) {
			throw new Do4u_Error( esc_html__( 'Please enter your API key.', 'do4u' ), 'no_key' );
		}
		if ( ! self::adopt_existing_widget() ) {
			self::store( self::create_widget( $day, $month ) );
		} elseif ( (int) self::widget()['budget_day'] !== $day || (int) self::widget()['budget_month'] !== $month ) {
			self::change_budget( $day, $month );
		}
		Do4u_Catalog::forget();
	}

	/**
	 * Reuses a widget this site created earlier, so that saving the key again neither piles up widgets
	 * nor uses up the widget limit of the account.
	 *
	 * @return bool Found one and stored it.
	 */
	private static function adopt_existing_widget(): bool {
		$list   = Do4u_Api::request( 'GET', 'widgets' );
		$origin = self::site_origin();
		foreach ( (array) ( $list['widgets'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) || ( $item['mode'] ?? '' ) !== 'session' || ( $item['tools'] ?? null ) !== array( '*' ) || false === ( $item['no_store'] ?? true ) ) {
				continue;
			}
			if ( ( $item['origins'] ?? null ) === array( $origin ) && self::valid_id( (string) ( $item['id'] ?? '' ) ) ) {
				self::store(
					array(
						'id'           => (string) $item['id'],
						'origin'       => $origin,
						'budget_day'   => (int) ( $item['budget_day'] ?? 0 ),
						'budget_month' => (int) ( $item['budget_month'] ?? 0 ),
					)
				);
				return true;
			}
		}
		return false;
	}

	/**
	 * Creates the widget. The token in the answer is not kept: with session mode and the API key it is not needed.
	 *
	 * @param int $day   Budget per day.
	 * @param int $month Budget per month.
	 * @return array Data for store().
	 * @throws Do4u_Error When do4u.eu refuses.
	 */
	private static function create_widget( int $day, int $month ): array {
		$origin = self::site_origin();
		try {
			$answer = Do4u_Api::request(
				'POST',
				'widgets',
				array(
					'name'               => mb_substr( 'WordPress: ' . (string) wp_parse_url( $origin, PHP_URL_HOST ), 0, 80 ),
					'tools'              => '*',
					'mode'               => 'session',
					'origins'            => array( $origin ),
					'confirm_login_area' => true,
					'budget_day'         => $day,
					'budget_month'       => $month,
					'no_store'           => true,
				)
			);
		} catch ( Do4u_Error $error ) {
			$friendly = self::friendly( $error );
			throw $friendly;
		}
		$id = (string) ( $answer['id'] ?? '' );
		if ( ! self::valid_id( $id ) ) {
			throw new Do4u_Error( esc_html__( 'do4u.eu sent an unexpected answer.', 'do4u' ), 'invalid_response' );
		}
		return array(
			'id'           => $id,
			'origin'       => $origin,
			'budget_day'   => (int) ( $answer['budget_day'] ?? $day ),
			'budget_month' => (int) ( $answer['budget_month'] ?? $month ),
		);
	}

	/**
	 * Replaces API messages the user can act on with a translated one.
	 *
	 * @param Do4u_Error $error Error.
	 * @return Do4u_Error
	 */
	private static function friendly( Do4u_Error $error ): Do4u_Error {
		if ( 'limit' === $error->api_code ) {
			return new Do4u_Error( esc_html__( 'Your do4u.eu plan allows no further widget. Remove one under Widgets in your do4u.eu account and connect again.', 'do4u' ), 'limit', $error->status );
		}
		if ( 'origin' === $error->api_code ) {
			return new Do4u_Error( esc_html__( 'do4u.eu did not accept the address of this site. It must be a public https address.', 'do4u' ), 'origin', $error->status );
		}
		return $error;
	}

	/**
	 * @param string $id Text.
	 * @return bool
	 */
	private static function valid_id( string $id ): bool {
		return (bool) preg_match( '/^w_[0-9a-f]{16}$/D', $id );
	}

	/**
	 * @param array $widget Widget data.
	 */
	private static function store( array $widget ): void {
		update_option( self::OPTION, $widget, false );
		self::forget_cache();
	}

	/**
	 * Changes the budget. The API cannot edit a widget, so a new one replaces the old one. It is created
	 * first, so that a refusal leaves the site connected; only if the plan limit is the reason, the old
	 * one has to go first.
	 *
	 * @param int $day   Credits per day.
	 * @param int $month Credits per month.
	 * @throws Do4u_Error When do4u.eu refuses.
	 */
	public static function change_budget( int $day, int $month ): void {
		$old = self::widget_id();
		try {
			$new = self::create_widget( $day, $month );
		} catch ( Do4u_Error $error ) {
			if ( 'limit' !== $error->api_code || '' === $old ) {
				throw $error;
			}
			Do4u_Api::request( 'DELETE', 'widgets/' . $old );
			delete_option( self::OPTION );
			$old = '';
			$new = self::create_widget( $day, $month );
		}
		self::store( $new );
		if ( '' !== $old ) {
			try {
				Do4u_Api::request( 'DELETE', 'widgets/' . $old );
			} catch ( Do4u_Error $error ) {
				unset( $error ); // A leftover widget has no token anywhere and can be removed in the account.
			}
		}
	}

	/**
	 * Revokes the widget and forgets key and widget.
	 *
	 * @return bool Whether do4u.eu confirmed the revocation (or nothing had to be revoked).
	 */
	public static function disconnect(): bool {
		$revoked = true;
		$id      = self::widget_id();
		if ( '' !== $id ) {
			try {
				Do4u_Api::request( 'DELETE', 'widgets/' . $id );
			} catch ( Do4u_Error $error ) {
				$revoked = 'not_found' === $error->api_code;
			}
		}
		delete_option( self::OPTION );
		Do4u_Secret::clear();
		Do4u_Catalog::forget();
		self::forget_cache();
		return $revoked;
	}

	/**
	 * Connects the site again after its address changed: a widget for the new address replaces the old one, with the
	 * same budget. The same requests as "Save key and connect again" plus the DELETE of the replaced widget.
	 *
	 * @throws Do4u_Error When the address is not usable or do4u.eu refuses.
	 */
	public static function reconnect(): void {
		$problem = self::origin_problem();
		if ( '' !== $problem ) {
			throw new Do4u_Error( esc_html( $problem ), 'origin' );
		}
		if ( ! Do4u_Secret::has() ) {
			throw new Do4u_Error( esc_html__( 'Please enter your API key.', 'do4u' ), 'no_key' );
		}
		$widget = self::widget();
		$old    = self::widget_id();
		$day    = (int) ( $widget['budget_day'] ?? self::BUDGET_DAY );
		$month  = (int) ( $widget['budget_month'] ?? self::BUDGET_MONTH );
		if ( self::adopt_existing_widget() ) {
			if ( '' !== $old && $old !== self::widget_id() ) {
				try {
					Do4u_Api::request( 'DELETE', 'widgets/' . $old );
				} catch ( Do4u_Error $error ) {
					unset( $error ); // A leftover widget has no token anywhere and can be removed in the account.
				}
			}
		} else {
			self::change_budget( max( 1, $day ), max( 1, $month ) );
		}
		Do4u_Catalog::forget();
	}

	/**
	 * Fetches a session token for one tool and one WordPress user.
	 *
	 * @param string $tool    Public tool name.
	 * @param int    $user_id WordPress user id; do4u.eu stores only a hash of it.
	 * @return array Keys token and expires_at.
	 * @throws Do4u_Error When there is no connection or do4u.eu refuses.
	 */
	public static function session( string $tool, int $user_id ): array {
		$id = self::widget_id();
		if ( '' === $id ) {
			throw new Do4u_Error( esc_html__( 'This site is not connected to do4u.eu yet. An administrator can connect it under do4u.eu > Settings.', 'do4u' ), 'not_connected' );
		}
		try {
			$answer = Do4u_Api::request(
				'POST',
				'widgets/session',
				array(
					'widget'      => $id,
					'tool'        => $tool,
					// A pseudonym per site and user, never the WordPress user id itself.
					'subject'     => 'wp_' . substr( hash_hmac( 'sha256', (string) $user_id, wp_salt( 'auth' ) ), 0, 32 ),
					'ttl_minutes' => self::SESSION_TTL,
				)
			);
		} catch ( Do4u_Error $error ) {
			if ( 'not_found' === $error->api_code ) {
				// Revoked in the account. Stale data would only produce the same error on every click.
				delete_option( self::OPTION );
				throw new Do4u_Error( esc_html__( 'The widget of this site no longer exists at do4u.eu. An administrator can connect the site again under do4u.eu > Settings.', 'do4u' ), 'not_connected', 404 );
			}
			if ( 'tool_not_allowed' === $error->api_code ) {
				throw new Do4u_Error( esc_html__( 'This tool is not available.', 'do4u' ), 'tool_not_allowed', 403 );
			}
			throw $error;
		}
		$token = (string) ( $answer['token'] ?? '' );
		if ( ! preg_match( '/^d4s_[A-Za-z0-9_.-]+$/D', $token ) ) {
			throw new Do4u_Error( esc_html__( 'do4u.eu sent an unexpected answer.', 'do4u' ), 'invalid_response' );
		}
		return array(
			'token'      => $token,
			'expires_at' => sanitize_text_field( (string) ( $answer['expires_at'] ?? '' ) ),
		);
	}

	/**
	 * Balance of the account: the stored answer if it is younger than five minutes, otherwise GET /balance.
	 *
	 * @param bool $fresh Ask do4u.eu even if a stored answer is young enough (button "Refresh").
	 * @return array Keys credits, free, paid, free_until, paid_valid_until.
	 * @throws Do4u_Error When nothing young enough is stored and do4u.eu cannot be asked.
	 */
	public static function balance( bool $fresh = false ): array {
		$cache = self::cache();
		if ( ! $fresh && is_array( $cache['balance'] ?? null ) && time() - (int) ( $cache['balance_at'] ?? 0 ) < self::CACHE_TTL ) {
			return $cache['balance'];
		}
		$answer = Do4u_Api::request( 'GET', 'balance', null, 8 );
		$clean  = array();
		foreach ( array( 'credits', 'free', 'paid' ) as $key ) {
			$clean[ $key ] = (int) ( $answer[ $key ] ?? 0 );
		}
		foreach ( array( 'free_until', 'paid_valid_until' ) as $key ) {
			if ( isset( $answer[ $key ] ) && is_string( $answer[ $key ] ) ) {
				$clean[ $key ] = sanitize_text_field( $answer[ $key ] );
			}
		}
		$cache               = self::cache();
		$cache['balance']    = $clean;
		$cache['balance_at'] = time();
		self::save_cache( $cache );
		return $clean;
	}

	/**
	 * Budget and use of the site widget: the stored answer if it is younger than five minutes, otherwise GET /widgets/{id}.
	 *
	 * @param bool $fresh Ask do4u.eu even if a stored answer is young enough.
	 * @return array Keys budget_day, budget_month and usage (tag, monat).
	 * @throws Do4u_Error When nothing young enough is stored and do4u.eu cannot be asked.
	 */
	public static function usage( bool $fresh = false ): array {
		$cache = self::cache();
		$id    = self::widget_id();
		if ( ! $fresh && is_array( $cache['usage'] ?? null ) && ( $cache['usage_widget'] ?? '' ) === $id && time() - (int) ( $cache['usage_at'] ?? 0 ) < self::CACHE_TTL ) {
			return $cache['usage'];
		}
		$answer = Do4u_Api::request( 'GET', 'widgets/' . $id, null, 8 );
		$clean  = array(
			'budget_day'   => (int) ( $answer['budget_day'] ?? 0 ),
			'budget_month' => (int) ( $answer['budget_month'] ?? 0 ),
			'usage'        => array(
				'tag'   => (int) ( $answer['usage']['tag'] ?? 0 ),
				'monat' => (int) ( $answer['usage']['monat'] ?? 0 ),
			),
		);
		$cache                 = self::cache();
		$cache['usage']        = $clean;
		$cache['usage_at']     = time();
		$cache['usage_widget'] = $id;
		self::save_cache( $cache );
		return $clean;
	}

	/**
	 * Time of the older of the two stored answers, for "as of" on the overview.
	 *
	 * @return int Unix time, 0 when nothing is stored.
	 */
	public static function cached_at(): int {
		$cache = self::cache();
		$times = array_filter( array( (int) ( $cache['balance_at'] ?? 0 ), (int) ( $cache['usage_at'] ?? 0 ) ) );
		return $times ? min( $times ) : 0;
	}

	/** Forgets the stored answers, for instance after a change of the widget or the button "Refresh". */
	public static function forget_cache(): void {
		delete_transient( self::CACHE );
	}

	/**
	 * @return array Stored answers.
	 */
	private static function cache(): array {
		$cache = get_transient( self::CACHE );
		return is_array( $cache ) ? $cache : array();
	}

	/**
	 * @param array $cache Stored answers.
	 */
	private static function save_cache( array $cache ): void {
		// Kept a little longer than CACHE_TTL, so that a warning before opening a tool can still use the last numbers.
		set_transient( self::CACHE, $cache, HOUR_IN_SECONDS );
	}

	/**
	 * Warning before a tool opens, only from the stored answers of the last hour: opening a tool asks do4u.eu nothing
	 * about the budget. Empty when nothing is stored or nothing is close to a limit.
	 *
	 * @param int|null $price Fixed price of the tool in credits, null if not known.
	 * @return string
	 */
	public static function budget_warning( ?int $price = null ): string {
		if ( 0 === $price ) {
			return ''; // A free tool needs neither credits nor budget.
		}
		$cache = self::cache();
		$usage = is_array( $cache['usage'] ?? null ) && ( $cache['usage_widget'] ?? '' ) === self::widget_id() && time() - (int) ( $cache['usage_at'] ?? 0 ) < HOUR_IN_SECONDS ? $cache['usage'] : null;
		$money = is_array( $cache['balance'] ?? null ) && time() - (int) ( $cache['balance_at'] ?? 0 ) < HOUR_IN_SECONDS ? $cache['balance'] : null;
		$need  = max( 1, (int) $price );
		if ( null !== $money && (int) ( $money['credits'] ?? 0 ) < $need ) {
			return sprintf(
				/* translators: %s: number of credits */
				__( 'At the last check your do4u.eu account had %s credits. A job may be refused.', 'do4u' ),
				number_format_i18n( (int) ( $money['credits'] ?? 0 ) )
			);
		}
		if ( null === $usage ) {
			return '';
		}
		foreach ( array(
			/* translators: 1: credits used, 2: budget */
			'tag'   => array( (int) $usage['budget_day'], __( 'At the last check %1$s of %2$s credits of today\'s budget of this site were used. do4u.eu stops new jobs when the budget is reached.', 'do4u' ) ),
			/* translators: 1: credits used, 2: budget */
			'monat' => array( (int) $usage['budget_month'], __( 'At the last check %1$s of %2$s credits of this month\'s budget of this site were used. do4u.eu stops new jobs when the budget is reached.', 'do4u' ) ),
		) as $key => [ $limit, $text ] ) {
			$used = (int) ( $usage['usage'][ $key ] ?? 0 );
			if ( $limit > 0 && ( $used + $need > $limit || $used >= 0.9 * $limit ) ) {
				return sprintf( $text, number_format_i18n( $used ), number_format_i18n( $limit ) );
			}
		}
		return '';
	}
}
