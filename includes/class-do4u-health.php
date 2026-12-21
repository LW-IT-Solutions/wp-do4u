<?php
/**
 * Test for Tools > Site Health.
 *
 * @package Do4u_WordPress
 */

defined( 'ABSPATH' ) || exit;

/**
 * One direct test of the connection to do4u.eu. It only reads what WordPress has stored (https, API key, widget id,
 * the address the widget was created for); it never contacts do4u.eu, so opening Site Health sends nothing there.
 */
final class Do4u_Health {

	/** Registers the test. */
	public static function boot(): void {
		add_filter( 'site_status_tests', array( self::class, 'register' ) );
	}

	/**
	 * Adds the test, but only on a site where someone started to set the plugin up: an untouched installation
	 * gets no entry and no recommendation.
	 *
	 * @param array $tests Tests of Site Health.
	 * @return array
	 */
	public static function register( $tests ): array {
		$tests = (array) $tests;
		if ( Do4u_Secret::has() || '' !== Do4u_Connection::widget_id() ) {
			$tests['direct']['do4u_connection'] = array(
				'label' => __( 'do4u.eu connection', 'do4u' ),
				'test'  => array( self::class, 'test' ),
			);
		}
		return $tests;
	}

	/**
	 * Result of the test.
	 *
	 * @return array Site Health result.
	 */
	public static function test(): array {
		$problems = array();
		$status   = 'good';
		if ( ! Do4u_Secret::has() ) {
			$problems[] = __( 'No API key is saved. The tools cannot reach your do4u.eu account.', 'do4u' );
			$status     = 'critical';
		}
		if ( '' === Do4u_Connection::widget_id() ) {
			$problems[] = __( 'The site has no widget at do4u.eu, so the writing tools cannot open. The shop tools work with the API key alone.', 'do4u' );
			$status     = 'critical' === $status ? $status : 'recommended';
		}
		$origin = Do4u_Connection::origin_problem();
		if ( '' !== $origin ) {
			$problems[] = $origin;
			$status     = 'critical' === $status ? $status : 'recommended';
		}
		if ( Do4u_Connection::origin_changed() ) {
			$problems[] = __( 'The address of this site has changed since it was connected. The browser will refuse to show the tools until the site is connected again.', 'do4u' );
			$status     = 'critical';
		}

		$link = '<p><a href="' . esc_url( admin_url( 'admin.php?page=do4u-settings' ) ) . '">' . esc_html__( 'Open the do4u.eu settings', 'do4u' ) . '</a></p>';
		if ( ! $problems ) {
			return array(
				'label'       => __( 'The site is connected to do4u.eu', 'do4u' ),
				'status'      => 'good',
				'badge'       => self::badge(),
				'description' => '<p>' . esc_html__( 'An API key and the widget of this site are saved, and wp-admin runs on the address the widget was created for. This check reads only what WordPress has stored; it does not contact do4u.eu.', 'do4u' ) . '</p>',
				'actions'     => '',
				'test'        => 'do4u_connection',
			);
		}
		$list = '<ul>';
		foreach ( $problems as $problem ) {
			$list .= '<li>' . esc_html( $problem ) . '</li>';
		}
		$list .= '</ul>';
		return array(
			'label'       => __( 'The connection to do4u.eu needs attention', 'do4u' ),
			'status'      => $status,
			'badge'       => self::badge(),
			'description' => $list . '<p>' . esc_html__( 'This check reads only what WordPress has stored; it does not contact do4u.eu.', 'do4u' ) . '</p>',
			'actions'     => current_user_can( 'manage_options' ) ? $link : '',
			'test'        => 'do4u_connection',
		);
	}

	/**
	 * @return array Badge of the result.
	 */
	private static function badge(): array {
		return array(
			'label' => 'do4u.eu',
			'color' => 'blue',
		);
	}
}
