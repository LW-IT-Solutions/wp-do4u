<?php
/**
 * WP-CLI: `wp do4u batches` lists the batches of the shop tools.
 *
 * @package Do4u_WordPress
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads only the local data of this site; nothing is asked at do4u.eu and nothing is changed.
 */
final class Do4u_Shop_Cli {

	/**
	 * Lists the stored batches of the shop tools, newest first. Only local data; do4u.eu is not asked.
	 *
	 * ## OPTIONS
	 *
	 * [--status=<status>]
	 * : Only batches in this state.
	 * ---
	 * options:
	 *   - estimated
	 *   - starting
	 *   - running
	 *   - imported
	 *   - failed
	 *   - unknown
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 *   - count
	 *   - ids
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp do4u batches
	 *     wp do4u batches --status=running --format=json
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Named arguments.
	 */
	public function __invoke( $args, $assoc_args ) {
		unset( $args );
		$status = isset( $assoc_args['status'] ) ? sanitize_key( (string) $assoc_args['status'] ) : '';
		$format = isset( $assoc_args['format'] ) ? sanitize_key( (string) $assoc_args['format'] ) : 'table';
		$items  = array();
		foreach ( Do4u_Shop_Batches::ids() as $id ) {
			$b = Do4u_Shop_Batches::get( $id );
			if ( ! $b || ( '' !== $status && $status !== $b['status'] ) ) {
				continue;
			}
			$user    = get_userdata( (int) ( $b['user'] ?? 0 ) );
			$items[] = array(
				'id'      => $id,
				'created' => wp_date( 'Y-m-d H:i:s', (int) ( $b['created'] ?? 0 ) ),
				'tool'    => (string) ( $b['tool'] ?? '' ),
				'entries' => count( (array) ( $b['items'] ?? array() ) ),
				'status'  => (string) ( $b['status'] ?? '' ),
				'credits' => 'estimated' === ( $b['status'] ?? '' ) ? (int) ( $b['estimate']['credits'] ?? 0 ) : (int) ( $b['credits'] ?? 0 ),
				'user'    => $user ? $user->user_login : '',
				'remote'  => '' === (string) ( $b['remote'] ?? '' ) ? 'none' : ( empty( $b['remote_deleted'] ) ? 'stored' : 'deleted' ),
			);
		}
		if ( 'ids' === $format ) {
			WP_CLI::line( implode( ' ', wp_list_pluck( $items, 'id' ) ) );
			return;
		}
		WP_CLI\Utils\format_items( $format, $items, array( 'id', 'created', 'tool', 'entries', 'status', 'credits', 'user', 'remote' ) );
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'do4u batches', 'Do4u_Shop_Cli' );
}
