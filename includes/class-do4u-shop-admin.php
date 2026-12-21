<?php
/**
 * The admin page do4u.eu > Shop: create, batches, history, settings of the shop tools.
 *
 * @package Do4u_WordPress
 */

defined( 'ABSPATH' ) || exit;

/** Renders the admin page. All output is escaped where it is printed. */
final class Do4u_Shop_Admin {

	/** Products per page in the product choice. */
	const PER_PAGE = 50;

	/** Hook suffix of the page. @var string */
	public static $hook = '';

	/** Registers menu, assets and help. */
	public static function boot() {
		add_action( 'admin_menu', array( self::class, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/** Adds the page to the do4u.eu menu, before Settings. */
	public static function menu() {
		self::$hook = (string) add_submenu_page( 'do4u', __( 'Shop products', 'do4u' ), __( 'Shop', 'do4u' ), Do4u_Shop_Settings::capability(), Do4u_Shop::PAGE, array( self::class, 'render' ), 3 );
		add_action( 'load-' . self::$hook, array( self::class, 'help' ) );
	}

	/**
	 * Styles and script, only on the own page.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		$url = plugin_dir_url( DO4U_WP_FILE );
		wp_enqueue_style( 'do4u-shop-admin', $url . 'assets/css/do4u-shop-admin.css', array(), DO4U_WP_VERSION );
		wp_enqueue_script( 'do4u-shop-admin', $url . 'assets/js/do4u-shop-admin.js', array(), DO4U_WP_VERSION, true );
		wp_localize_script(
			'do4u-shop-admin',
			'do4uShopAdmin',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'do4u_shop_status' ),
				// Texts are translated here, so that the translation file of the plugin is enough (no JSON files).
				'i18n'  => array(
					/* translators: %d: number of selected products */
					'selected' => __( '%d selected.', 'do4u' ),
					'cancel'   => __( 'Cancel', 'do4u' ),
					'confirm'  => __( 'Continue', 'do4u' ),
					/* translators: 1: entries finished, 2: all entries */
					'progress' => __( '%1$d of %2$d entries finished.', 'do4u' ),
					/* translators: 1: ticked fields, 2: entries with ticked fields */
					'ticked'   => __( 'Ticked fields: %1$d · entries: %2$d', 'do4u' ),
					/* translators: %d: number of ticked fields */
					'ovTicked' => __( 'ticked: %d', 'do4u' ),
					'ovWarn'   => __( 'check warning', 'do4u' ),
					'ovDone'   => __( 'applied', 'do4u' ),
					'ovOff'    => __( 'discarded', 'do4u' ),
					'ovFail'   => __( 'no suggestion', 'do4u' ),
					'ovOpen'   => __( 'nothing ticked', 'do4u' ),
					/* translators: 1: number of words, 2: change against the current text, for example +12 */
					'words'    => __( 'Words: %1$d (%2$s)', 'do4u' ),
					/* translators: %d: number of failed attempts in a row */
					'pollFail' => __( 'The progress could not be checked (attempt %d). The page tries again in 30 seconds.', 'do4u' ),
					'pollStop' => __( 'The progress could not be checked several times. Check your connection and try again.', 'do4u' ),
					'expired'  => __( 'The security token of this page has expired. Reload the page to see the progress.', 'do4u' ),
					'retry'    => __( 'Try again', 'do4u' ),
					'noProd'   => __( 'Please select at least one product.', 'do4u' ),
					'noField'  => __( 'Please choose at least one field to fill.', 'do4u' ),
					/* translators: 1: number of selected products, 2: entries per batch */
					'tooMany'  => __( '%1$d products are selected, but a batch takes at most %2$d entries (see Settings). Please select fewer products.', 'do4u' ),
					'diffShow' => __( 'Show word changes', 'do4u' ),
					'added'    => __( 'added:', 'do4u' ),
					'removed'  => __( 'removed:', 'do4u' ),
					/* translators: 1: words added, 2: words removed */
					'diffSum'  => __( '%1$d words added, %2$d removed', 'do4u' ),
				),
			)
		);
	}

	/** Help tabs of the page. */
	public static function help() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$screen->add_help_tab(
			array(
				'id'      => 'do4u-shop-how',
				'title'   => __( 'How it works', 'do4u' ),
				'content' => '<p>' . esc_html__( '1. Choose what to create and select products. 2. Get a free estimate of the credits. 3. Start the batch. 4. When it is done, compare each suggestion with the current text and apply what you want. Nothing changes in your shop before you apply it, and every change can be undone under History.', 'do4u' ) . '</p>',
			)
		);
		$screen->add_help_tab(
			array(
				'id'      => 'do4u-shop-costs',
				'title'   => __( 'Costs', 'do4u' ),
				'content' => '<p>' . esc_html__( 'A batch uses credits of your do4u.eu account. The estimate is free. Entries that fail or are cancelled before they run cost nothing. Prices:', 'do4u' ) . ' <a href="' . esc_url( Do4u_Shop_Api::site_url( '/en/pricing' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'do4u.eu pricing', 'do4u' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'do4u' ) . '</span></a></p>',
			)
		);
		$screen->add_help_tab(
			array(
				'id'      => 'do4u-shop-privacy',
				'title'   => __( 'Privacy', 'do4u' ),
				'content' => '<p>' . esc_html__( 'Only when you ask for an estimate or start a batch, the facts of the selected products (name, categories, attributes, weight, dimensions, tags, existing texts, focus keyword) or the addresses, file names and titles of their images with the product name go to do4u.eu. No customer or order data is sent. Results are deleted at do4u.eu after import if the setting is on, otherwise after its storage period.', 'do4u' ) . '</p>',
			)
		);
	}

	/**
	 * Current tab.
	 *
	 * @return string
	 */
	private static function tab() {
		$tab = sanitize_key( self::arg( 'tab' ) );
		$tab = '' === $tab ? 'create' : $tab;
		return in_array( $tab, array( 'create', 'batches', 'batch', 'history', 'settings' ), true ) ? $tab : 'create';
	}

	/**
	 * A text query argument. Used for navigation and filters only; nothing is changed with it.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private static function arg( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation and filters only; nothing is changed.
		return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
	}

	/** The page. */
	public static function render() {
		if ( ! Do4u_Shop_Settings::can_use() ) {
			return;
		}
		$tab = self::tab();
		echo '<div class="wrap do4u-wrap do4u-shop">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Shop products', 'do4u' ) . '</h1>';
		echo '<hr class="wp-header-end">';
		$notice = Do4u_Shop_Actions::take_notice();
		if ( $notice ) {
			$type = in_array( $notice['type'], array( 'success', 'error', 'warning', 'info' ), true ) ? $notice['type'] : 'info';
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( (string) $notice['message'] ) . '</p></div>';
		}
		if ( ! Do4u_Secret::has() && 'settings' !== $tab ) {
			echo '<div class="notice notice-warning"><p>';
			if ( current_user_can( 'manage_options' ) ) {
				echo esc_html__( 'Connect your do4u.eu account first.', 'do4u' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=do4u-settings' ) ) . '">' . esc_html__( 'Go to do4u.eu > Settings', 'do4u' ) . '</a>';
			} else {
				echo esc_html__( 'An administrator has to connect a do4u.eu account first.', 'do4u' );
			}
			echo '</p></div>';
		}
		$tabs = array(
			'create'   => __( 'Create texts', 'do4u' ),
			'batches'  => __( 'Batches', 'do4u' ),
			'history'  => __( 'History', 'do4u' ),
			'settings' => __( 'Settings', 'do4u' ),
		);
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Sections', 'do4u' ) . '">';
		foreach ( $tabs as $k => $label ) {
			$active = $k === $tab || ( 'batch' === $tab && 'batches' === $k );
			echo '<a href="' . esc_url( Do4u_Shop_Actions::url( $k ) ) . '" class="nav-tab' . ( $active ? ' nav-tab-active' : '' ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		switch ( $tab ) {
			case 'batches':
				self::render_batches();
				break;
			case 'batch':
				self::render_batch();
				break;
			case 'history':
				self::render_history();
				break;
			case 'settings':
				self::render_settings();
				break;
			default:
				self::render_create();
		}
		echo '</div>';
	}

	/**
	 * Hidden fields of a form to admin-post.php.
	 *
	 * @param string $action Action without prefix.
	 * @param array  $fields More hidden fields.
	 * @param string $class  CSS class of the form.
	 */
	private static function form_start( $action, array $fields = array(), $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>';
		echo '<input type="hidden" name="action" value="' . esc_attr( 'do4u_shop_' . $action ) . '">';
		wp_nonce_field( 'do4u_shop_' . $action );
		foreach ( $fields as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
		}
	}

	// ------------------------------------------------------------------------------------------------------------------
	// Create
	// ------------------------------------------------------------------------------------------------------------------

	/** Tab "Create texts": tool, products, options. */
	private static function render_create() {
		$tools  = Do4u_Shop_Tools::all();
		$tool   = self::arg( 'tool' );
		$tool   = isset( $tools[ $tool ] ) ? $tool : '';
		$ids    = array_values( array_filter( array_map( 'absint', explode( ',', self::arg( 'selected' ) ) ) ) );
		$cat    = absint( self::arg( 'cat' ) );
		$status = self::arg( 'status' );
		$status = in_array( $status, array( 'publish', 'draft', 'pending', 'private' ), true ) ? $status : 'any';
		$empty  = self::arg( 'empty' );
		$empty  = in_array( $empty, array( 'description', 'short_description' ), true ) ? $empty : '';
		$search = self::arg( 's' );
		$paged  = max( 1, absint( self::arg( 'paged' ) ) );

		echo '<p class="do4u-shop-lead">' . esc_html__( 'Let do4u.eu write texts for many products at once. You get a free estimate first, start the batch yourself, and then decide for every product and field what is taken over. Nothing is published or changed before that.', 'do4u' ) . '</p>';

		// Step 1 and filters: a GET form, it changes nothing.
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="do4u-shop-step">';
		echo '<input type="hidden" name="page" value="do4u-shop"><input type="hidden" name="tab" value="create">';
		if ( $ids ) {
			echo '<input type="hidden" name="selected" value="' . esc_attr( implode( ',', $ids ) ) . '">';
		}
		echo '<h2><span class="do4u-shop-num" aria-hidden="true">1</span> ' . esc_html__( 'What should do4u.eu write?', 'do4u' ) . '</h2>';
		echo '<fieldset class="do4u-shop-tools"><legend class="screen-reader-text">' . esc_html__( 'Tool', 'do4u' ) . '</legend>';
		foreach ( $tools as $name => $def ) {
			echo '<label class="do4u-shop-tool' . ( $name === $tool ? ' is-selected' : '' ) . '"><input type="radio" name="tool" value="' . esc_attr( $name ) . '"' . checked( $name, $tool, false ) . '> <strong>' . esc_html( $def['label'] ) . '</strong><span>' . esc_html( $def['help'] ) . '</span></label>';
		}
		echo '</fieldset>';
		echo '<h2><span class="do4u-shop-num" aria-hidden="true">2</span> ' . esc_html__( 'Which products?', 'do4u' ) . '</h2>';
		if ( $ids ) {
			/* translators: %d: number of products */
			echo '<p>' . esc_html( sprintf( _n( 'Showing the %d product you selected in the product list.', 'Showing the %d products you selected in the product list.', count( $ids ), 'do4u' ), count( $ids ) ) ) . ' <a href="' . esc_url( Do4u_Shop_Actions::url( 'create', array( 'tool' => $tool ) ) ) . '">' . esc_html__( 'Show all products instead', 'do4u' ) . '</a></p>';
		} else {
			echo '<div class="do4u-shop-filters">';
			echo '<label>' . esc_html__( 'Category', 'do4u' ) . ' ';
			wp_dropdown_categories(
				array(
					'taxonomy'         => 'product_cat',
					'name'             => 'cat',
					'selected'         => $cat,
					'show_option_all'  => __( 'All categories', 'do4u' ),
					'hierarchical'     => true,
					'hide_empty'       => false,
					'value_field'      => 'term_id',
					'orderby'          => 'name',
				)
			);
			echo '</label> <label>' . esc_html__( 'Status', 'do4u' ) . ' <select name="status">';
			foreach ( array(
				'any'     => __( 'All', 'do4u' ),
				'publish' => __( 'Published', 'do4u' ),
				'draft'   => __( 'Draft', 'do4u' ),
				'pending' => __( 'Pending review', 'do4u' ),
				'private' => __( 'Private', 'do4u' ),
			) as $k => $label ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, $status, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></label> <label>' . esc_html__( 'Only products with', 'do4u' ) . ' <select name="empty">';
			foreach ( array(
				''                  => __( 'any texts', 'do4u' ),
				'description'       => __( 'an empty description', 'do4u' ),
				'short_description' => __( 'an empty short description', 'do4u' ),
			) as $k => $label ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, $empty, false ) . '>' . esc_html( $label ) . '</option>';
			}
			// A visible label like the other filters: a placeholder disappears while typing.
			echo '</select></label> <label>' . esc_html__( 'Search products', 'do4u' ) . ' <input type="search" name="s" value="' . esc_attr( $search ) . '"></label>';
			echo '</div>';
		}
		echo '<p><button type="submit" class="button">' . esc_html__( 'Show products', 'do4u' ) . '</button></p>';
		echo '</form>';

		if ( '' === $tool ) {
			echo '<p class="description">' . esc_html__( 'Choose what to write and click "Show products".', 'do4u' ) . '</p>';
			return;
		}

		$query = self::product_query( $ids, $cat, $status, $empty, $search, $paged );
		$def   = $tools[ $tool ];
		$max   = (int) Do4u_Shop_Settings::get( 'batch_size' );

		self::form_start( 'estimate', array( 'tool' => $tool ), 'do4u-shop-estimate' );
		if ( ! $query->posts ) {
			echo '</form><div class="do4u-empty"><span class="dashicons dashicons-search" aria-hidden="true"></span><h2>' . esc_html__( 'No products match these filters.', 'do4u' ) . '</h2>';
			echo '<p><a class="button" href="' . esc_url( Do4u_Shop_Actions::url( 'create', array( 'tool' => $tool ) ) ) . '">' . esc_html__( 'Reset the filters', 'do4u' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '">' . esc_html__( 'Add a product', 'do4u' ) . '</a></p></div>';
			return;
		}
		/* translators: 1: number of products found, 2: entries per batch */
		echo '<p>' . esc_html( sprintf( _n( '%1$d product found. Select up to %2$d entries per batch (see Settings).', '%1$d products found. Select up to %2$d entries per batch (see Settings).', (int) $query->found_posts, 'do4u' ), (int) $query->found_posts, $max ) ) . ' <span class="do4u-shop-count" data-max="' . esc_attr( (string) $max ) . '" aria-live="polite"></span></p>';
		self::render_coverage( $query->posts );
		echo '<div class="do4u-shop-table-wrap"><table class="widefat striped do4u-shop-products"><thead><tr>';
		echo '<td class="check-column"><input type="checkbox" class="do4u-shop-check-all" aria-label="' . esc_attr__( 'Select all products on this page', 'do4u' ) . '"></td>';
		echo '<th scope="col">' . esc_html__( 'Product', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Description', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Short description', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Image alt text', 'do4u' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $query->posts as $pid ) {
			$p = wc_get_product( $pid );
			if ( ! $p ) {
				continue;
			}
			$img     = (int) $p->get_image_id();
			$alt     = $img ? trim( (string) get_post_meta( $img, '_wp_attachment_image_alt', true ) ) : '';
			$checked = $ids && in_array( (int) $pid, $ids, true );
			$gaps    = array();
			if ( '' === trim( wp_strip_all_tags( (string) $p->get_description( 'edit' ) ) ) ) {
				$gaps[] = 'description';
			}
			if ( '' === trim( wp_strip_all_tags( (string) $p->get_short_description( 'edit' ) ) ) ) {
				$gaps[] = 'short_description';
			}
			if ( $img && '' === $alt ) {
				$gaps[] = 'image_alt';
			}
			/* translators: %s: product name */
			echo '<tr data-do4u-gaps="' . esc_attr( implode( ' ', $gaps ) ) . '"><th scope="row" class="check-column"><input type="checkbox" name="products[]" value="' . esc_attr( (string) $pid ) . '" id="do4u-shop-p-' . esc_attr( (string) $pid ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'do4u' ), $p->get_name() ) ) . '"' . checked( $checked, true, false ) . '></th>';
			echo '<td class="do4u-shop-product"><label for="do4u-shop-p-' . esc_attr( (string) $pid ) . '">' . ( $img ? wp_kses_post( wp_get_attachment_image( $img, array( 40, 40 ), false, array( 'alt' => '' ) ) ) : '<span class="do4u-shop-noimg" aria-hidden="true"></span>' ) . '<strong>' . esc_html( $p->get_name() ) . '</strong></label>';
			echo '<span class="do4u-shop-meta">' . esc_html( self::status_label( $p->get_status() ) ) . ( $p->get_sku() ? ' · ' . esc_html__( 'SKU', 'do4u' ) . ' ' . esc_html( $p->get_sku() ) : '' ) . ' · <a href="' . esc_url( (string) get_edit_post_link( $pid ) ) . '">' . esc_html__( 'Edit', 'do4u' ) . '</a></span></td>';
			echo '<td>' . esc_html( self::words( $p->get_description( 'edit' ) ) ) . '</td>';
			echo '<td>' . esc_html( self::words( $p->get_short_description( 'edit' ) ) ) . '</td>';
			echo '<td>' . ( $img ? ( '' === $alt ? '<span class="do4u-shop-missing">' . esc_html__( 'missing', 'do4u' ) . '</span>' : esc_html( wp_trim_words( $alt, 8 ) ) ) : esc_html__( 'no image', 'do4u' ) ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		self::pagination( $query, $paged );

		echo '<h2><span class="do4u-shop-num" aria-hidden="true">3</span> ' . esc_html__( 'Fields and options', 'do4u' ) . '</h2>';
		$labels = Do4u_Shop_Tools::field_labels();
		echo '<fieldset class="do4u-shop-fields"><legend>' . esc_html__( 'Fill these fields', 'do4u' ) . '</legend>';
		foreach ( $def['fields'] as $f ) {
			echo '<label><input type="checkbox" name="fields[]" value="' . esc_attr( $f ) . '"' . checked( in_array( $f, $def['default_fields'], true ), true, false ) . '> ' . esc_html( $labels[ $f ] ) . '</label>';
		}
		echo '</fieldset>';
		self::render_options( $tool );
		if ( $def['image'] && self::local_site() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This shop seems to run on a local or private address. do4u.eu loads images from their public address, so image tasks will fail here unless the images are reachable from the internet.', 'do4u' ) . '</p></div>';
		}
		echo '<p class="submit do4u-shop-estimate-submit"><button type="submit" class="button button-primary">' . esc_html__( 'Get free estimate', 'do4u' ) . '</button> <span class="description">' . esc_html__( 'Nothing is charged yet. For the estimate, the data of the selected products goes to do4u.eu. The next page lists it under "What is sent to do4u.eu", and the batch only starts there.', 'do4u' ) . '</span></p>';
		echo '</form>';
	}

	/**
	 * Bars with the share of empty texts among the products shown, and buttons that select those products.
	 *
	 * @param int[] $ids Product IDs of the page.
	 */
	private static function render_coverage( array $ids ) {
		$rows = array(
			'description'       => array( __( 'Description', 'do4u' ), 0, 0 ),
			'short_description' => array( __( 'Short description', 'do4u' ), 0, 0 ),
			'image_alt'         => array( __( 'Image alt text', 'do4u' ), 0, 0 ),
		);
		$all = 0;
		foreach ( $ids as $pid ) {
			$p = wc_get_product( $pid );
			if ( ! $p ) {
				continue;
			}
			++$all;
			$rows['description'][ '' === trim( wp_strip_all_tags( (string) $p->get_description( 'edit' ) ) ) ? 1 : 2 ]++;
			$rows['short_description'][ '' === trim( wp_strip_all_tags( (string) $p->get_short_description( 'edit' ) ) ) ? 1 : 2 ]++;
			$img = (int) $p->get_image_id();
			if ( $img ) {
				$rows['image_alt'][ '' === trim( (string) get_post_meta( $img, '_wp_attachment_image_alt', true ) ) ? 1 : 2 ]++;
			}
		}
		if ( ! $all ) {
			return;
		}
		echo '<div class="do4u-shop-cover"><h3>' . esc_html__( 'Texts of the products on this page', 'do4u' ) . '</h3><ul>';
		foreach ( $rows as $field => $r ) {
			$none = $all - $r[1] - $r[2];
			if ( 'image_alt' === $field ) {
				/* translators: 1: products without alt text, 2: products shown */
				$text = sprintf( __( '%1$d of %2$d missing', 'do4u' ), $r[1], $all );
			} else {
				/* translators: 1: products with an empty field, 2: products shown */
				$text = sprintf( __( '%1$d of %2$d empty', 'do4u' ), $r[1], $all );
			}
			echo '<li><span class="do4u-shop-cover-name">' . esc_html( $r[0] ) . '</span>';
			echo '<span class="do4u-shop-cover-bar" role="img" aria-label="' . esc_attr( $r[0] . ': ' . $text ) . '">';
			foreach ( array(
				'is-filled' => $r[2],
				'is-empty'  => $r[1],
				'is-none'   => $none,
			) as $cls => $n ) {
				if ( $n > 0 ) {
					echo '<span class="' . esc_attr( $cls ) . '" style="' . esc_attr( 'flex-grow:' . $n ) . '"></span>';
				}
			}
			echo '</span><span class="do4u-shop-cover-num">' . esc_html( $text ) . '</span>';
			if ( $r[1] > 0 ) {
				/* translators: %d: number of products */
				echo '<button type="button" class="button button-small do4u-shop-pick" data-do4u-pick="' . esc_attr( $field ) . '" hidden>' . esc_html( sprintf( _n( 'Select the %d product', 'Select the %d products', $r[1], 'do4u' ), $r[1] ) ) . '</button>';
			}
			echo '</li>';
		}
		echo '</ul><p class="do4u-shop-cover-legend"><span class="is-filled" aria-hidden="true"></span>' . esc_html__( 'has text', 'do4u' ) . ' <span class="is-empty" aria-hidden="true"></span>' . esc_html__( 'empty or missing', 'do4u' ) . ' <span class="is-none" aria-hidden="true"></span>' . esc_html__( 'no image', 'do4u' ) . '</p></div>';
	}

	/**
	 * Options of a tool.
	 *
	 * @param string $tool Tool.
	 */
	private static function render_options( $tool ) {
		$s     = Do4u_Shop_Settings::all();
		$names = Do4u_Shop_Settings::language_names();
		echo '<div class="do4u-shop-options">';
		if ( 'product_description' === $tool ) {
			self::select(
				'opt[tone]',
				__( 'Tone', 'do4u' ),
				array(
					'neutral'    => __( 'Neutral', 'do4u' ),
					'friendly'   => __( 'Friendly', 'do4u' ),
					'persuasive' => __( 'Persuasive', 'do4u' ),
					'formal'     => __( 'Formal', 'do4u' ),
				),
				$s['tone']
			);
			self::select(
				'opt[length]',
				__( 'Length', 'do4u' ),
				array(
					'short'  => __( 'Short', 'do4u' ),
					'medium' => __( 'Medium', 'do4u' ),
					'long'   => __( 'Long', 'do4u' ),
				),
				$s['length']
			);
			self::select(
				'opt[channel]',
				__( 'Written for', 'do4u' ),
				array(
					'shop'        => __( 'Own shop', 'do4u' ),
					'marketplace' => __( 'Marketplace listing (factual, no promotional claims)', 'do4u' ),
				),
				$s['channel']
			);
		}
		if ( 'alt_text' === $tool ) {
			echo '<label><input type="checkbox" name="opt[only_missing_alt]" value="1" checked> ' . esc_html__( 'Only images without alt text', 'do4u' ) . '</label> ';
			echo '<label><input type="checkbox" name="opt[gallery]" value="1"> ' . esc_html__( 'Include gallery images', 'do4u' ) . '</label>';
			/* translators: %s: language name */
			echo '<p class="description">' . esc_html( sprintf( __( 'Alt texts are written in %s. do4u.eu writes alt texts in a batch in English, German or Polish only.', 'do4u' ), $names[ Do4u_Shop_Settings::batch_language() ] ) ) . '</p>';
		} else {
			$auto    = 'seo_meta' !== $tool;
			$choices = $auto ? array( 'auto' => __( 'Same as the product data', 'do4u' ) ) : array();
			foreach ( Do4u_Shop_Settings::TARGETS as $code ) {
				$choices[ $code ] = $names[ $code ];
			}
			self::select( 'opt[target]', __( 'Language of the texts', 'do4u' ), $choices, Do4u_Shop_Settings::target( $auto ) );
		}
		echo '</div>';
	}

	/**
	 * A labelled select field.
	 *
	 * @param string $name     Name.
	 * @param string $label    Label.
	 * @param array  $choices  Value => label.
	 * @param string $selected Selected value.
	 */
	private static function select( $name, $label, array $choices, $selected ) {
		$id = 'do4u-shop-' . sanitize_html_class( str_replace( array( '[', ']' ), array( '-', '' ), $name ) );
		echo '<span class="do4u-shop-opt"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label> <select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $choices as $k => $v ) {
			echo '<option value="' . esc_attr( (string) $k ) . '"' . selected( (string) $k, (string) $selected, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select></span> ';
	}

	/**
	 * Query for the product choice.
	 *
	 * @param int[]  $ids    Fixed products from the bulk action.
	 * @param int    $cat    Category.
	 * @param string $status Status.
	 * @param string $empty  Only products with this field empty.
	 * @param string $search Search.
	 * @param int    $paged  Page.
	 * @return WP_Query
	 */
	private static function product_query( array $ids, $cat, $status, $empty, $search, $paged ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => ( 'any' === $status ) ? array( 'publish', 'draft', 'pending', 'private', 'future' ) : $status,
			'fields'         => 'ids',
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $paged,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( $ids ) {
			$args['post__in']       = $ids;
			$args['orderby']        = 'post__in';
			$args['posts_per_page'] = 200;
			$args['paged']          = 1;
			return new WP_Query( $args );
		}
		$term = $cat ? get_term( $cat, 'product_cat' ) : null;
		if ( $term instanceof WP_Term ) {
			$args['product_cat'] = $term->slug;
		}
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		if ( '' !== $empty ) {
			$args['do4u_shop_empty'] = $empty;
			add_filter( 'posts_where', array( self::class, 'where_empty' ), 10, 2 );
		}
		$q = new WP_Query( $args );
		remove_filter( 'posts_where', array( self::class, 'where_empty' ), 10 );
		return $q;
	}

	/**
	 * Limits the product choice to products with an empty description or short description.
	 *
	 * @param string   $where WHERE clause.
	 * @param WP_Query $query Query.
	 * @return string
	 */
	public static function where_empty( $where, $query ) {
		global $wpdb;
		$field = $query->get( 'do4u_shop_empty' );
		// Same idea of "empty" as the text overview: only spaces, line breaks or empty paragraphs count as empty too.
		if ( 'description' === $field ) {
			$where .= ' AND ' . self::blank_sql( "{$wpdb->posts}.post_content" );
		} elseif ( 'short_description' === $field ) {
			$where .= ' AND ' . self::blank_sql( "{$wpdb->posts}.post_excerpt" );
		}
		return $where;
	}

	/**
	 * SQL condition: a text column holds nothing but spaces, line breaks, tabs, non-breaking spaces or empty paragraphs.
	 * Works in MySQL, MariaDB and SQLite. The column name is fixed by the caller, never user input.
	 *
	 * @param string $column Column.
	 * @return string
	 */
	private static function blank_sql( $column ) {
		$sql = $column;
		foreach ( array( "\r", "\n", "\t", '&nbsp;', '<p></p>', '<br>', '<br />' ) as $piece ) {
			$sql = "REPLACE({$sql}, '{$piece}', '')";
		}
		return "TRIM({$sql}) = ''";
	}

	/**
	 * Pagination of the product choice.
	 *
	 * @param WP_Query $query Query.
	 * @param int      $paged Page.
	 */
	private static function pagination( $query, $paged ) {
		if ( $query->max_num_pages < 2 ) {
			return;
		}
		$links = paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => $paged,
				'total'   => (int) $query->max_num_pages,
				'type'    => 'array',
			)
		);
		echo '<nav class="do4u-shop-pages" aria-label="' . esc_attr__( 'Pages', 'do4u' ) . '">' . wp_kses_post( implode( ' ', (array) $links ) ) . '</nav>';
		echo '<p class="description">' . esc_html__( 'Selections are per page: create one batch per page, then continue with the next page.', 'do4u' ) . '</p>';
	}

	/**
	 * Short description of the length of a text.
	 *
	 * @param string $html Text.
	 * @return string
	 */
	private static function words( $html ) {
		// str_word_count() only knows ASCII letters: "Größe" or "żółty" would count as several words, or none.
		$text  = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$parts = preg_split( '/[\s\x{00A0}]+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
		$n     = is_array( $parts ) ? count( $parts ) : 0;
		if ( 0 === $n ) {
			return __( 'empty', 'do4u' );
		}
		/* translators: %d: number of words */
		return sprintf( _n( '%d word', '%d words', $n, 'do4u' ), $n );
	}

	/**
	 * Label of a post status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private static function status_label( $status ) {
		$o = get_post_status_object( $status );
		return $o ? (string) $o->label : $status;
	}

	/**
	 * Whether the shop runs on an address do4u.eu cannot reach.
	 *
	 * @return bool
	 */
	private static function local_site() {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		}
		// A name without a dot is only known inside a network; these endings are reserved for private use.
		if ( ! str_contains( $host, '.' ) || in_array( substr( (string) strrchr( $host, '.' ), 1 ), array( 'local', 'test', 'internal', 'lan', 'home', 'corp', 'example', 'invalid' ), true ) ) {
			return true;
		}
		return false;
	}

	// ------------------------------------------------------------------------------------------------------------------
	// Batches
	// ------------------------------------------------------------------------------------------------------------------

	/**
	 * Label of a batch state.
	 *
	 * @param array $b Batch.
	 * @return string
	 */
	private static function state_label( array $b ) {
		$labels = array(
			'estimated' => __( 'Estimated, not started', 'do4u' ),
			'starting'  => __( 'Starting', 'do4u' ),
			'running'   => __( 'Running', 'do4u' ),
			'imported'  => __( 'Ready for review', 'do4u' ),
			'failed'    => __( 'Failed', 'do4u' ),
			'unknown'   => __( 'Start not confirmed', 'do4u' ),
		);
		if ( 'imported' === $b['status'] ) {
			$open = 0;
			foreach ( $b['results'] as $r ) {
				if ( 'done' === $r['status'] && empty( $r['discarded'] ) && count( $r['applied'] ) < count( $r['proposals'] ) ) {
					++$open;
				}
			}
			/* translators: %d: number of products with suggestions not applied yet */
			return 0 === $open ? __( 'Reviewed', 'do4u' ) : sprintf( _n( 'Ready for review (%d open)', 'Ready for review (%d open)', $open, 'do4u' ), $open );
		}
		return $labels[ $b['status'] ] ?? $b['status'];
	}

	/**
	 * Date and time in the site format.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	private static function when( $time ) {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $time );
	}

	/** Tab "Batches". */
	private static function render_batches() {
		$ids = Do4u_Shop_Batches::ids();
		if ( ! $ids ) {
			echo '<div class="do4u-empty"><span class="dashicons dashicons-images-alt2" aria-hidden="true"></span><h2>' . esc_html__( 'No batches yet.', 'do4u' ) . '</h2>';
			echo '<p>' . esc_html__( 'A batch writes texts for many products at once. You get a free estimate before anything starts.', 'do4u' ) . '</p>';
			echo '<p><a class="button button-primary" href="' . esc_url( Do4u_Shop_Actions::url( 'create' ) ) . '">' . esc_html__( 'Create texts', 'do4u' ) . '</a></p></div>';
			return;
		}
		$tools   = Do4u_Shop_Tools::all();
		$me      = get_current_user_id();
		$mine    = 'mine' === self::arg( 'show' );
		$batches = array();
		$own     = 0;
		foreach ( $ids as $id ) {
			$b = Do4u_Shop_Batches::get( $id );
			if ( ! $b ) {
				continue;
			}
			$is_own = (int) ( $b['user'] ?? 0 ) === $me || (int) ( $b['started_by'] ?? 0 ) === $me;
			$own   += $is_own ? 1 : 0;
			if ( ! $mine || $is_own ) {
				$batches[ $id ] = $b;
			}
		}
		echo '<p class="description">' . esc_html__( 'Batches are shared by all shop managers of this site: everyone who may use the shop tools sees, applies and deletes them.', 'do4u' ) . '</p>';
		echo '<ul class="subsubsub do4u-shop-show">';
		echo '<li><a href="' . esc_url( Do4u_Shop_Actions::url( 'batches' ) ) . '"' . ( $mine ? '' : ' class="current" aria-current="page"' ) . '>' . esc_html__( 'All', 'do4u' ) . ' <span class="count">(' . esc_html( number_format_i18n( count( $ids ) ) ) . ')</span></a> |</li>';
		echo '<li><a href="' . esc_url( Do4u_Shop_Actions::url( 'batches', array( 'show' => 'mine' ) ) ) . '"' . ( $mine ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html__( 'My batches', 'do4u' ) . ' <span class="count">(' . esc_html( number_format_i18n( $own ) ) . ')</span></a></li>';
		echo '</ul><div class="clear"></div>';
		if ( ! $batches ) {
			echo '<div class="do4u-empty"><span class="dashicons dashicons-images-alt2" aria-hidden="true"></span><h2>' . esc_html__( 'You have not created or started a batch yet.', 'do4u' ) . '</h2>';
			echo '<p><a class="button button-primary" href="' . esc_url( Do4u_Shop_Actions::url( 'create' ) ) . '">' . esc_html__( 'Create texts', 'do4u' ) . '</a> <a class="button" href="' . esc_url( Do4u_Shop_Actions::url( 'batches' ) ) . '">' . esc_html__( 'Show all batches', 'do4u' ) . '</a></p></div>';
			return;
		}
		echo '<div class="do4u-shop-table-wrap"><table class="widefat striped do4u-shop-stack"><thead><tr><th scope="col">' . esc_html__( 'Created', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'What', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Entries', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Status', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Credits', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'By', 'do4u' ) . '</th></tr></thead><tbody>';
		foreach ( $batches as $id => $b ) {
			$user = get_userdata( (int) $b['user'] );
			echo '<tr><td data-colname="' . esc_attr__( 'Created', 'do4u' ) . '"><a href="' . esc_url( Do4u_Shop_Actions::url( 'batch', array( 'batch' => $id ) ) ) . '">' . esc_html( self::when( (int) $b['created'] ) ) . '</a></td>';
			echo '<td data-colname="' . esc_attr__( 'What', 'do4u' ) . '">' . esc_html( $tools[ $b['tool'] ]['label'] ?? $b['tool'] ) . '</td>';
			echo '<td data-colname="' . esc_attr__( 'Entries', 'do4u' ) . '">' . esc_html( number_format_i18n( count( $b['items'] ) ) );
			self::batch_bar( $b );
			echo '</td>';
			echo '<td data-colname="' . esc_attr__( 'Status', 'do4u' ) . '"><span class="do4u-shop-badge do4u-shop-badge-' . esc_attr( self::review_state( $b ) ) . '">' . esc_html( self::state_label( $b ) ) . '</span></td>';
			echo '<td data-colname="' . esc_attr__( 'Credits', 'do4u' ) . '">' . esc_html( 'estimated' === $b['status'] ? '≈ ' . number_format_i18n( (int) ( $b['estimate']['credits'] ?? 0 ) ) : number_format_i18n( (int) $b['credits'] ) ) . '</td>';
			echo '<td data-colname="' . esc_attr__( 'By', 'do4u' ) . '">' . esc_html( $user ? $user->display_name : '–' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		/* translators: %d: number of batches kept */
		echo '<p class="description">' . esc_html( sprintf( __( 'The newest %d batches are kept here; older ones are removed when a new batch is created, unless they are still running. Applied changes stay in the History even when a batch is deleted.', 'do4u' ), Do4u_Shop_Batches::KEEP ) ) . '</p>';
	}

	/**
	 * State for the colour of the badge: an imported batch is "open" while suggestions wait, else "reviewed".
	 *
	 * @param array $b Batch.
	 * @return string
	 */
	private static function review_state( array $b ) {
		if ( 'imported' !== $b['status'] ) {
			return (string) $b['status'];
		}
		foreach ( (array) $b['results'] as $r ) {
			if ( 'done' === ( $r['status'] ?? '' ) && empty( $r['discarded'] ) && count( (array) ( $r['applied'] ?? array() ) ) < count( (array) ( $r['proposals'] ?? array() ) ) ) {
				return 'open';
			}
		}
		return 'imported';
	}

	/**
	 * Small bar below the number of entries: finished entries of a running batch, reviewed entries of an imported one.
	 *
	 * @param array $b Batch.
	 */
	private static function batch_bar( array $b ) {
		$total = max( 1, count( (array) $b['items'] ) );
		if ( 'running' === $b['status'] || 'starting' === $b['status'] ) {
			$s    = $b['remote_status'] ?? array();
			$done = (int) ( $s['done'] ?? 0 ) + (int) ( $s['failed'] ?? 0 ) + (int) ( $s['skipped'] ?? 0 ) + (int) ( $s['cancelled'] ?? 0 );
			/* translators: 1: entries finished, 2: all entries */
			$text = sprintf( __( '%1$d of %2$d finished', 'do4u' ), $done, $total );
		} elseif ( 'imported' === $b['status'] ) {
			$done = 0;
			foreach ( (array) $b['results'] as $r ) {
				if ( 'done' !== ( $r['status'] ?? '' ) || ! empty( $r['discarded'] ) || count( (array) ( $r['applied'] ?? array() ) ) >= count( (array) ( $r['proposals'] ?? array() ) ) ) {
					++$done;
				}
			}
			/* translators: 1: entries reviewed, 2: all entries */
			$text = sprintf( __( '%1$d of %2$d reviewed', 'do4u' ), $done, $total );
		} else {
			return;
		}
		$share = min( 100, (int) round( 100 * $done / $total ) );
		printf(
			'<span class="do4u-shop-mini" role="img" aria-label="%1$s"><span style="%2$s"></span></span><span class="do4u-shop-meta">%3$s</span>',
			esc_attr( $text ),
			esc_attr( 'width:' . $share . '%' ),
			esc_html( $text )
		);
	}

	/** One batch: estimate, progress or review. */
	private static function render_batch() {
		$b = Do4u_Shop_Batches::get( self::arg( 'batch' ) );
		if ( ! $b ) {
			echo '<div class="do4u-empty"><span class="dashicons dashicons-images-alt2" aria-hidden="true"></span><h2>' . esc_html__( 'This batch does not exist (any more).', 'do4u' ) . '</h2>';
			echo '<p><a class="button button-primary" href="' . esc_url( Do4u_Shop_Actions::url( 'batches' ) ) . '">' . esc_html__( 'Show all batches', 'do4u' ) . '</a></p></div>';
			return;
		}
		$tools  = Do4u_Shop_Tools::all();
		$labels = Do4u_Shop_Tools::field_labels();
		$user   = get_userdata( (int) $b['user'] );
		echo '<h2>' . esc_html( $tools[ $b['tool'] ]['label'] ?? $b['tool'] ) . ' <span class="do4u-shop-badge do4u-shop-badge-' . esc_attr( $b['status'] ) . '">' . esc_html( self::state_label( $b ) ) . '</span></h2>';
		/* translators: 1: date, 2: user name, 3: list of fields */
		echo '<p class="do4u-shop-meta">' . esc_html( sprintf( __( 'Created %1$s by %2$s · Fields: %3$s', 'do4u' ), self::when( (int) $b['created'] ), $user ? $user->display_name : '–', implode( ', ', array_intersect_key( $labels, array_flip( $b['fields'] ) ) ) ) ) . '</p>';
		if ( '' !== (string) $b['message'] ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( (string) $b['message'] ) . '</p></div>';
		}
		switch ( $b['status'] ) {
			case 'estimated':
				self::render_estimate( $b );
				break;
			case 'running':
			case 'starting':
				self::render_progress( $b );
				break;
			case 'imported':
				self::render_review( $b );
				break;
			case 'unknown':
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The connection broke while the batch was being started, so it is not known whether do4u.eu started it. Look at your batches in your do4u.eu account before you start the same products again.', 'do4u' ) . ' <a href="' . esc_url( Do4u_Shop_Api::site_url( '/batch' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open do4u.eu batches', 'do4u' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'do4u' ) . '</span></a></p></div>';
				break;
		}
		echo '<div class="do4u-shop-batch-actions">';
		if ( 'imported' === $b['status'] ) {
			self::form_start( 'export_batch', array( 'batch' => $b['id'] ) );
			echo '<button type="submit" class="button"><span class="dashicons dashicons-download" aria-hidden="true"></span> ' . esc_html__( 'Download suggestions (CSV)', 'do4u' ) . '</button></form> ';
		}
		if ( 'running' !== $b['status'] && 'starting' !== $b['status'] ) {
			self::form_start( 'delete', array( 'batch' => $b['id'] ) );
			echo '<button type="submit" class="button button-link-delete" data-do4u-shop-confirm="' . esc_attr__( 'Delete this batch here and its results at do4u.eu? Changes you applied stay.', 'do4u' ) . '">' . esc_html__( 'Delete batch', 'do4u' ) . '</button></form>';
		}
		echo '</div>';
	}

	/**
	 * Estimate and start.
	 *
	 * @param array $b Batch.
	 */
	private static function render_estimate( array $b ) {
		$e       = $b['estimate'];
		$balance = self::balance();
		echo '<div class="do4u-shop-card do4u-shop-estimate-box">';
		echo '<p class="do4u-shop-big">' . esc_html(
			sprintf(
				/* translators: 1: estimated credits, 2: number of entries */
				_n( 'About %1$s credits for %2$d entry', 'About %1$s credits for %2$d entries', (int) $e['valid'], 'do4u' ),
				number_format_i18n( (int) $e['credits'] ),
				(int) $e['valid']
			)
		) . '</p>';
		if ( null !== $balance ) {
			/* translators: %s: number of credits */
			echo '<p>' . esc_html( sprintf( __( 'Your balance: %s credits.', 'do4u' ), number_format_i18n( (int) $balance ) ) ) . '</p>';
			if ( (int) $balance < (int) $e['credits'] ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your balance is lower than the estimate. do4u.eu reserves the estimate when the batch starts and would refuse it.', 'do4u' ) . ' <a href="' . esc_url( Do4u_Shop_Api::site_url( '/credits' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Buy credits', 'do4u' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'do4u' ) . '</span></a></p></div>';
			}
		}
		echo '<p class="description">' . esc_html__( 'The estimate is reserved when the batch starts; you pay what the results really use, entries that fail cost nothing. Batches run with low priority at do4u.eu, at busy times this can take a while.', 'do4u' ) . '</p>';
		if ( (int) $e['skipped'] > 0 || $b['skipped'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Some products are left out:', 'do4u' ) . '</p><ul class="ul-disc">';
			foreach ( $b['skipped'] as $s ) {
				echo '<li>' . esc_html( $s[0] . ': ' . $s[1] ) . '</li>';
			}
			foreach ( $e['reasons'] as $r ) {
				$label = $b['items'][ max( 0, (int) $r['row'] - 1 ) ]['label'] ?? '';
				echo '<li>' . esc_html( $label . ': ' . $r['message'] ) . '</li>';
			}
			echo '</ul></div>';
		}
		self::form_start( 'start', array( 'batch' => $b['id'] ) );
		echo '<p><button type="submit" class="button button-primary button-hero" data-do4u-shop-confirm="' . esc_attr__( 'Start the batch now? This uses credits of your do4u.eu account.', 'do4u' ) . '">' . esc_html(
			/* translators: %s: estimated credits */
			sprintf( __( 'Start batch (about %s credits)', 'do4u' ), number_format_i18n( (int) $e['credits'] ) )
		) . '</button></p></form>';
		echo '</div>';
		echo '<h3>' . esc_html__( 'What is sent to do4u.eu', 'do4u' ) . '</h3>';
		echo '<ul class="do4u-shop-sent">';
		foreach ( $b['items'] as $item ) {
			echo '<li><details><summary>' . esc_html( $item['label'] ) . ( 'image' === $item['kind'] ? ' · ' . esc_html__( 'image', 'do4u' ) . ' #' . esc_html( (string) $item['id'] ) : '' ) . '</summary><pre>';
			foreach ( $item['row'] as $k => $v ) {
				echo esc_html( $k . ': ' . $v ) . "\n";
			}
			echo '</pre></details></li>';
		}
		echo '</ul>';
	}

	/**
	 * Balance of the account, cached for five minutes.
	 *
	 * @return int|null
	 */
	private static function balance() {
		$b = get_transient( 'do4u_shop_balance' );
		if ( ! is_array( $b ) ) {
			try {
				$b = Do4u_Shop_Api::request( 'GET', 'balance', null, 10 );
				set_transient( 'do4u_shop_balance', $b, 5 * MINUTE_IN_SECONDS );
			} catch ( Do4u_Error $e ) {
				return null;
			}
		}
		return isset( $b['credits'] ) ? (int) $b['credits'] : null;
	}

	/**
	 * Progress of a running batch.
	 *
	 * @param array $b Batch.
	 */
	private static function render_progress( array $b ) {
		$s     = $b['remote_status'] ?? array();
		$total = max( 1, (int) ( $s['total'] ?? count( $b['items'] ) ) );
		$done  = (int) ( $s['done'] ?? 0 ) + (int) ( $s['failed'] ?? 0 ) + (int) ( $s['skipped'] ?? 0 ) + (int) ( $s['cancelled'] ?? 0 );
		echo '<div class="do4u-shop-card" data-do4u-shop-poll="' . esc_attr( $b['id'] ) . '">';
		echo '<progress class="do4u-shop-progress" max="' . esc_attr( (string) $total ) . '" value="' . esc_attr( (string) $done ) . '" aria-label="' . esc_attr__( 'Progress of the batch', 'do4u' ) . '" aria-describedby="do4u-shop-progress-text"></progress>';
		/* translators: 1: entries finished, 2: all entries */
		echo '<p class="do4u-shop-progress-text" id="do4u-shop-progress-text" role="status" aria-live="polite">' . esc_html( sprintf( __( '%1$d of %2$d entries finished.', 'do4u' ), $done, $total ) ) . '</p>';
		echo '<p class="do4u-shop-poll-error" role="alert" hidden><span class="do4u-shop-poll-error-text"></span> <button type="button" class="button button-small" data-do4u-shop-retry>' . esc_html__( 'Try again', 'do4u' ) . '</button></p>';
		echo '<p class="description">' . esc_html__( 'This page checks the progress every 15 seconds while it is open in the foreground, and shows the suggestions as soon as the batch is done. You can also leave it and come back later.', 'do4u' ) . '</p>';
		echo '<div class="do4u-shop-inline-forms">';
		self::form_start( 'refresh', array( 'batch' => $b['id'] ) );
		echo '<button type="submit" class="button">' . esc_html__( 'Check now', 'do4u' ) . '</button></form>';
		if ( 'running' === $b['status'] ) {
			self::form_start( 'cancel', array( 'batch' => $b['id'] ) );
			echo '<button type="submit" class="button" data-do4u-shop-confirm="' . esc_attr__( 'Cancel the batch? Entries that are done already stay available; the rest costs nothing.', 'do4u' ) . '">' . esc_html__( 'Cancel batch', 'do4u' ) . '</button></form>';
		}
		echo '</div></div>';
	}

	/**
	 * Review of the suggestions.
	 *
	 * @param array $b Batch.
	 */
	private static function render_review( array $b ) {
		$labels    = Do4u_Shop_Tools::field_labels();
		$flagtext  = Do4u_Shop_Tools::flag_labels();
		$conflicts = '' === self::arg( 'conflict' ) ? array() : array_map( 'absint', explode( ',', self::arg( 'conflict' ) ) );
		$counts    = array(
			'done'   => 0,
			'failed' => 0,
		);
		foreach ( $b['results'] as $r ) {
			++$counts[ 'done' === $r['status'] ? 'done' : 'failed' ];
		}
		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: entries with suggestions, 2: entries without, 3: credits used */
				__( '%1$d entries with suggestions, %2$d without. Credits used: %3$s.', 'do4u' ),
				$counts['done'],
				$counts['failed'],
				number_format_i18n( (int) $b['credits'] )
			)
		) . '</p>';
		echo '<p class="description">' . esc_html__( 'Compare and tick what you want to take over. Fields with a warning are not ticked. Suggestions are AI-generated: check facts before you publish.', 'do4u' ) . '</p>';
		self::form_start( 'apply', array( 'batch' => $b['id'] ), 'do4u-shop-review' );
		echo '<p class="do4u-shop-toolbar"><button type="submit" class="button button-primary">' . esc_html__( 'Apply ticked suggestions', 'do4u' ) . '</button> <button type="button" class="button do4u-shop-tick" data-do4u-shop-tick="none">' . esc_html__( 'Untick all', 'do4u' ) . '</button> <button type="button" class="button do4u-shop-tick" data-do4u-shop-tick="safe">' . esc_html__( 'Tick all without warnings', 'do4u' ) . '</button> <span class="do4u-shop-ticked" data-do4u-shop-ticked aria-live="polite"></span></p>';
		echo '<nav class="do4u-shop-overview" data-do4u-shop-overview hidden aria-label="' . esc_attr__( 'Entries of this batch', 'do4u' ) . '"><ol></ol></nav>';
		foreach ( $b['items'] as $i => $item ) {
			$r = $b['results'][ $i ] ?? array(
				'status' => 'failed',
				'error'  => '',
			);
			echo '<section class="do4u-shop-item' . ( ! empty( $r['discarded'] ) ? ' is-discarded' : '' ) . '" id="do4u-shop-item-' . esc_attr( (string) $i ) . '" aria-labelledby="do4u-shop-item-h-' . esc_attr( (string) $i ) . '">';
			echo '<header>' . ( $item['image'] ? wp_kses_post( wp_get_attachment_image( (int) $item['image'], array( 48, 48 ), false, array( 'alt' => '' ) ) ) : '' );
			echo '<h3 id="do4u-shop-item-h-' . esc_attr( (string) $i ) . '">' . esc_html( $item['label'] ) . ( 'image' === $item['kind'] ? ' <span class="do4u-shop-meta">' . esc_html__( 'image', 'do4u' ) . ' #' . esc_html( (string) $item['id'] ) . '</span>' : '' ) . '</h3>';
			echo '<a href="' . esc_url( (string) get_edit_post_link( (int) $item['product'] ) ) . '">' . esc_html__( 'Edit product', 'do4u' ) . '</a>';
			echo '</header>';
			if ( 'done' !== $r['status'] ) {
				echo '<p class="do4u-shop-error">' . esc_html( '' !== (string) $r['error'] ? (string) $r['error'] : __( 'No suggestion for this entry. It costs nothing.', 'do4u' ) ) . '</p></section>';
				continue;
			}
			foreach ( (array) $r['notes'] as $note ) {
				echo '<p class="do4u-shop-note">' . esc_html( (string) $note ) . '</p>';
			}
			if ( ! empty( $r['discarded'] ) ) {
				echo '<p>' . esc_html__( 'Discarded.', 'do4u' ) . ' <button type="submit" class="button-link" name="discard" value="' . esc_attr( (string) $i ) . '">' . esc_html__( 'Show again', 'do4u' ) . '</button></p></section>';
				continue;
			}
			if ( count( $r['variants'] ) > 1 ) {
				echo '<fieldset class="do4u-shop-variants"><legend>' . esc_html__( 'Variant', 'do4u' ) . '</legend>';
				foreach ( $r['variants'] as $n => $v ) {
					echo '<label><input type="radio" name="variant[' . esc_attr( (string) $i ) . ']" value="' . esc_attr( (string) $n ) . '"' . checked( 0, $n, false ) . '> <strong>' . esc_html( $v['seo_title'] ) . '</strong><br>' . esc_html( $v['meta_description'] ) . ( $v['too_long'] ? ' <em>(' . esc_html( $flagtext['too_long'] ) . ')</em>' : '' ) . '</label>';
				}
				echo '</fieldset>';
			}
			echo '<div class="do4u-shop-fields-table">';
			$conflict_here = false;
			$open_here     = false;
			foreach ( $r['proposals'] as $f => $value ) {
				$applied = isset( $r['applied'][ $f ] );
				$now     = Do4u_Shop_Tools::current( $item, $f );
				$changed = ! $applied && array_key_exists( $f, $item['before'] ) && $now !== (string) $item['before'][ $f ];
				$flags   = $r['flags'][ $f ] ?? array();
				$same    = ! $applied && Do4u_Shop_Apply::clean( $f, (string) $value ) === $now;
				$tick    = ! $applied && ! $flags && ! $changed && ! $same;
				$conflict_here = $conflict_here || $changed;
				$open_here     = $open_here || ( ! $applied && ! $same );
				echo '<div class="do4u-shop-field' . ( $applied ? ' is-applied' : '' ) . '">';
				echo '<div class="do4u-shop-field-head">';
				if ( $applied ) {
					echo '<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <strong>' . esc_html( $labels[ $f ] ) . '</strong> <span class="do4u-shop-meta">' . esc_html__( 'applied', 'do4u' ) . ' · <a href="' . esc_url( Do4u_Shop_Actions::url( 'history', array( 'product' => (int) $item['product'] ) ) ) . '">' . esc_html__( 'undo in History', 'do4u' ) . '</a></span>';
				} elseif ( $same ) {
					echo '<span class="dashicons dashicons-minus" aria-hidden="true"></span> <strong>' . esc_html( $labels[ $f ] ) . '</strong> <span class="do4u-shop-meta">' . esc_html__( 'the suggestion is the same as the current value', 'do4u' ) . '</span>';
				} else {
					echo '<label><input type="checkbox" name="apply[' . esc_attr( (string) $i ) . '][' . esc_attr( $f ) . ']" value="1" data-do4u-shop-safe="' . ( $flags || $changed ? '0' : '1' ) . '"' . checked( $tick, true, false ) . '> <strong>' . esc_html( $labels[ $f ] ) . '</strong></label>';
				}
				echo '</div>';
				foreach ( $flags as $flag ) {
					echo '<p class="do4u-shop-flag"><span class="dashicons dashicons-warning" aria-hidden="true"></span> ' . esc_html( $flagtext[ $flag ] ?? $flag ) . '</p>';
				}
				if ( $changed ) {
					echo '<p class="do4u-shop-flag"><span class="dashicons dashicons-warning" aria-hidden="true"></span> ' . esc_html__( 'This field was changed in the shop after the batch was prepared. Tick it and use "Overwrite anyway" to replace it regardless.', 'do4u' ) . '</p>';
				}
				echo '<div class="do4u-shop-compare"><div><span class="do4u-shop-col">' . esc_html__( 'Current', 'do4u' ) . '</span>' . wp_kses_post( self::show( $f, $now ) ) . '</div>';
				echo '<div><span class="do4u-shop-col">' . esc_html__( 'Suggestion', 'do4u' ) . '</span>' . wp_kses_post( self::show( $f, (string) $value ) ) . '</div></div>';
				echo '</div>';
			}
			echo '</div>';
			if ( ! $open_here ) {
				echo '</section>';
				continue;
			}
			echo '<p class="do4u-shop-item-actions">';
			echo '<button type="submit" class="button" name="only" value="' . esc_attr( (string) ( $i + 1 ) ) . '">' . esc_html__( 'Apply ticked fields of this entry', 'do4u' ) . '</button> ';
			if ( $conflict_here || in_array( $i, $conflicts, true ) ) {
				echo '<button type="submit" class="button" name="force" value="' . esc_attr( (string) ( $i + 1 ) ) . '" data-do4u-shop-confirm="' . esc_attr__( 'Overwrite the ticked fields of this entry, although they were changed in the shop?', 'do4u' ) . '">' . esc_html__( 'Overwrite anyway', 'do4u' ) . '</button> ';
			}
			echo '<button type="submit" class="button-link" name="discard" value="' . esc_attr( (string) $i ) . '">' . esc_html__( 'Discard', 'do4u' ) . '</button></p>';
			echo '</section>';
		}
		echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html__( 'Apply ticked suggestions', 'do4u' ) . '</button></p>';
		echo '</form>';
	}

	/**
	 * A field value for the comparison, escaped.
	 *
	 * @param string $field Field.
	 * @param string $value Value.
	 * @return string HTML.
	 */
	private static function show( $field, $value ) {
		if ( '' === trim( wp_strip_all_tags( $value ) ) ) {
			return '<div class="do4u-shop-value is-empty">' . esc_html__( '(empty)', 'do4u' ) . '</div>';
		}
		if ( in_array( $field, array( 'description', 'short_description' ), true ) ) {
			return '<div class="do4u-shop-value do4u-shop-html">' . wp_kses_post( $value ) . '</div>';
		}
		/* translators: %d: number of characters */
		$len = sprintf( _n( '%d character', '%d characters', mb_strlen( $value ), 'do4u' ), mb_strlen( $value ) );
		return '<div class="do4u-shop-value">' . esc_html( $value ) . ' <span class="do4u-shop-meta">(' . esc_html( $len ) . ')</span></div>';
	}

	// ------------------------------------------------------------------------------------------------------------------
	// History
	// ------------------------------------------------------------------------------------------------------------------

	/** Tab "History". */
	private static function render_history() {
		$only   = absint( self::arg( 'product' ) );
		$labels = Do4u_Shop_Tools::field_labels();
		$open   = self::arg( 'undo_conflict' );
		if ( $only ) {
			$entries = array();
			foreach ( Do4u_Shop_Apply::history( $only ) as $h ) {
				$entries[] = array(
					'key'     => $h['key'],
					'time'    => $h['time'],
					'user'    => $h['user'],
					'product' => $only,
					'fields'  => array_keys( $h['changes'] ),
					'undone'  => $h['undone'],
				);
			}
			/* translators: %s: product name */
			echo '<p>' . esc_html( sprintf( __( 'Changes of "%s".', 'do4u' ), get_the_title( $only ) ) ) . ' <a href="' . esc_url( Do4u_Shop_Actions::url( 'history' ) ) . '">' . esc_html__( 'Show all products', 'do4u' ) . '</a></p>';
		} else {
			$entries = get_option( Do4u_Shop_Apply::LOG, array() );
			$entries = is_array( $entries ) ? $entries : array();
		}
		if ( ! $entries ) {
			echo '<div class="do4u-empty"><span class="dashicons dashicons-backup" aria-hidden="true"></span><h2>' . esc_html__( 'Nothing was applied yet.', 'do4u' ) . '</h2><p>' . esc_html__( 'Every text you take over from a batch appears here and can be undone.', 'do4u' ) . '</p>';
			echo '<p><a class="button button-primary" href="' . esc_url( Do4u_Shop_Actions::url( 'create', $only ? array( 'selected' => (string) $only ) : array() ) ) . '">' . esc_html__( 'Create texts', 'do4u' ) . '</a>';
			if ( Do4u_Shop_Batches::ids() ) {
				echo ' <a class="button" href="' . esc_url( Do4u_Shop_Actions::url( 'batches' ) ) . '">' . esc_html__( 'Review your batches', 'do4u' ) . '</a>';
			}
			echo '</p></div>';
			return;
		}
		echo '<div class="do4u-shop-history-head"><p class="description">' . esc_html__( 'Undo restores the values from before the change. You see the old values before anything is restored; if a field was changed again since, you are asked first.', 'do4u' ) . '</p>';
		self::form_start( 'export_history', $only ? array( 'product' => $only ) : array() );
		echo '<button type="submit" class="button"><span class="dashicons dashicons-download" aria-hidden="true"></span> ' . esc_html__( 'Download history (CSV)', 'do4u' ) . '</button></form></div>';
		$histories = array();
		echo '<div class="do4u-shop-table-wrap"><table class="widefat striped do4u-shop-stack"><thead><tr><th scope="col">' . esc_html__( 'When', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Product', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Fields', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'By', 'do4u' ) . '</th><th scope="col">' . esc_html__( 'Undo', 'do4u' ) . '</th></tr></thead><tbody>';
		foreach ( $entries as $e ) {
			$pid  = (int) ( $e['product'] ?? 0 );
			$user = get_userdata( (int) ( $e['user'] ?? 0 ) );
			echo '<tr><td data-colname="' . esc_attr__( 'When', 'do4u' ) . '">' . esc_html( self::when( (int) $e['time'] ) ) . '</td>';
			echo '<td data-colname="' . esc_attr__( 'Product', 'do4u' ) . '"><a href="' . esc_url( Do4u_Shop_Actions::url( 'history', array( 'product' => $pid ) ) ) . '">' . esc_html( get_the_title( $pid ) ) . '</a></td>';
			echo '<td data-colname="' . esc_attr__( 'Fields', 'do4u' ) . '"><span class="do4u-shop-chips">';
			foreach ( array_intersect_key( $labels, array_flip( (array) $e['fields'] ) ) as $label ) {
				echo '<span class="do4u-shop-chip">' . esc_html( $label ) . '</span>';
			}
			echo '</span></td>';
			echo '<td data-colname="' . esc_attr__( 'By', 'do4u' ) . '">' . esc_html( $user ? $user->display_name : '–' ) . '</td><td data-colname="' . esc_attr__( 'Undo', 'do4u' ) . '">';
			if ( ! empty( $e['undone'] ) ) {
				/* translators: %s: date */
				echo '<span class="do4u-shop-badge">' . esc_html( sprintf( __( 'undone %s', 'do4u' ), self::when( (int) $e['undone'] ) ) ) . '</span>';
			} elseif ( current_user_can( 'edit_post', $pid ) ) {
				if ( ! isset( $histories[ $pid ] ) ) {
					$histories[ $pid ] = Do4u_Shop_Apply::history( $pid );
				}
				$preview = 'do4u-shop-undo-' . sanitize_key( (string) $e['key'] );
				self::form_start(
					'undo',
					array(
						'product' => $pid,
						'key'     => $e['key'],
					),
					'do4u-shop-undo'
				);
				self::undo_preview( $preview, $histories[ $pid ], (string) $e['key'], $labels );
				echo '<button type="submit" class="button button-small" data-do4u-shop-confirm="' . esc_attr__( 'Undo this change? These values are restored:', 'do4u' ) . '" data-do4u-shop-preview="' . esc_attr( $preview ) . '" data-do4u-shop-ok="' . esc_attr__( 'Undo', 'do4u' ) . '">' . esc_html__( 'Undo', 'do4u' ) . '</button>';
				if ( $open === $e['key'] ) {
					echo ' <button type="submit" class="button button-small" name="force" value="1" data-do4u-shop-confirm="' . esc_attr__( 'Restore the old values, although the fields were changed again since?', 'do4u' ) . '" data-do4u-shop-preview="' . esc_attr( $preview ) . '" data-do4u-shop-ok="' . esc_attr__( 'Undo anyway', 'do4u' ) . '">' . esc_html__( 'Undo anyway', 'do4u' ) . '</button>';
				}
				echo '</form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Hidden list of the values an undo restores, shown by the script in the confirmation dialog.
	 *
	 * @param string $id      Element id.
	 * @param array  $history History of the product.
	 * @param string $key     Entry of the history.
	 * @param array  $labels  Field labels.
	 */
	private static function undo_preview( $id, array $history, $key, array $labels ) {
		$changes = null;
		foreach ( $history as $h ) {
			if ( ( $h['key'] ?? '' ) === $key ) {
				$changes = (array) ( $h['changes'] ?? array() );
				break;
			}
		}
		echo '<div class="do4u-shop-undo-preview" id="' . esc_attr( $id ) . '" hidden>';
		if ( null === $changes ) {
			echo '<p>' . esc_html__( 'The old values are no longer in the history of this product.', 'do4u' ) . '</p></div>';
			return;
		}
		echo '<dl>';
		foreach ( $changes as $f => $c ) {
			$before = trim( wp_strip_all_tags( (string) ( $c['before'] ?? '' ) ) );
			$after  = trim( wp_strip_all_tags( (string) ( $c['after'] ?? '' ) ) );
			echo '<dt>' . esc_html( $labels[ $f ] ?? $f ) . '</dt>';
			echo '<dd><span class="do4u-shop-col">' . esc_html__( 'Restored value', 'do4u' ) . '</span>' . ( '' === $before ? '<em>' . esc_html__( '(empty)', 'do4u' ) . '</em>' : esc_html( wp_html_excerpt( $before, 300, '…' ) ) ) . '</dd>';
			echo '<dd class="do4u-shop-undo-now"><span class="do4u-shop-col">' . esc_html__( 'Value written by do4u.eu', 'do4u' ) . '</span>' . ( '' === $after ? '<em>' . esc_html__( '(empty)', 'do4u' ) . '</em>' : esc_html( wp_html_excerpt( $after, 300, '…' ) ) ) . '</dd>';
		}
		echo '</dl></div>';
	}

	// ------------------------------------------------------------------------------------------------------------------
	// Settings
	// ------------------------------------------------------------------------------------------------------------------

	/** Tab "Settings". */
	private static function render_settings() {
		$admin = current_user_can( 'manage_options' );
		echo '<h2>' . esc_html__( 'Connection', 'do4u' ) . '</h2>';
		if ( Do4u_Secret::has() ) {
			$balance = self::balance();
			echo '<p class="do4u-statusline"><span class="do4u-pill is-ok"><span class="do4u-dot" aria-hidden="true"></span>' . esc_html__( 'Connected', 'do4u' ) . '</span> <span>';
			if ( null === $balance ) {
				echo esc_html__( 'do4u.eu does not answer at the moment, or the key is no longer valid.', 'do4u' );
			} else {
				/* translators: %s: number of credits */
				echo esc_html( sprintf( __( 'Balance: %s credits.', 'do4u' ), number_format_i18n( (int) $balance ) ) );
			}
			echo ' <a href="' . esc_url( Do4u_Shop_Api::site_url( '/credits' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Credits and account at do4u.eu', 'do4u' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'do4u' ) . '</span></a></span></p>';
			if ( '' !== Do4u_Connection::origin_problem() ) {
				echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Without https only the shop tools work here. The writing tools cannot open in wp-admin; see do4u.eu > Settings.', 'do4u' ) . '</p></div>';
			}
		} else {
			echo '<p>' . esc_html__( 'The shop tools use the connection of do4u.eu. No API key is saved yet.', 'do4u' ) . '</p>';
		}
		if ( ! $admin ) {
			echo '<p>' . esc_html__( 'Only administrators can change the connection and the settings.', 'do4u' ) . '</p>';
			return;
		}
		echo '<p>' . esc_html__( 'The API key is saved and changed in one place for all do4u.eu tools.', 'do4u' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=do4u-settings' ) ) . '">' . esc_html__( 'Connection under do4u.eu > Settings', 'do4u' ) . '</a></p>';

		$s     = Do4u_Shop_Settings::all();
		$names = Do4u_Shop_Settings::language_names();
		$seo   = Do4u_Shop_Seo::target();
		self::form_start( 'save_settings' );
		echo '<h2>' . esc_html__( 'Defaults', 'do4u' ) . '</h2><table class="form-table" role="presentation">';
		$rows = array(
			'tone'    => array(
				__( 'Tone', 'do4u' ),
				array(
					'neutral'    => __( 'Neutral', 'do4u' ),
					'friendly'   => __( 'Friendly', 'do4u' ),
					'persuasive' => __( 'Persuasive', 'do4u' ),
					'formal'     => __( 'Formal', 'do4u' ),
				),
			),
			'length'  => array(
				__( 'Length', 'do4u' ),
				array(
					'short'  => __( 'Short', 'do4u' ),
					'medium' => __( 'Medium', 'do4u' ),
					'long'   => __( 'Long', 'do4u' ),
				),
			),
			'channel' => array(
				__( 'Written for', 'do4u' ),
				array(
					'shop'        => __( 'Own shop', 'do4u' ),
					'marketplace' => __( 'Marketplace listing', 'do4u' ),
				),
			),
			'target'  => array(
				__( 'Language of the texts', 'do4u' ),
				array(
					/* translators: %s: language code of the site */
					'site' => sprintf( __( 'Language of the shop (%s)', 'do4u' ), Do4u_Shop_Settings::site_language() ),
					'auto' => __( 'Same as the product data', 'do4u' ),
				) + array_intersect_key( $names, array_flip( Do4u_Shop_Settings::TARGETS ) ),
			),
		);
		foreach ( $rows as $k => $row ) {
			echo '<tr><th scope="row"><label for="do4u-shop-s-' . esc_attr( $k ) . '">' . esc_html( $row[0] ) . '</label></th><td><select id="do4u-shop-s-' . esc_attr( $k ) . '" name="do4u_shop[' . esc_attr( $k ) . ']">';
			foreach ( $row[1] as $v => $label ) {
				echo '<option value="' . esc_attr( (string) $v ) . '"' . selected( (string) $v, (string) $s[ $k ], false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></td></tr>';
		}
		echo '<tr><th scope="row">' . esc_html__( 'Bullet points', 'do4u' ) . '</th><td><label class="do4u-shop-check"><input type="checkbox" name="do4u_shop[bullets]" value="1"' . checked( (int) $s['bullets'], 1, false ) . '> ' . esc_html__( 'Add the bullet points of do4u.eu as a list below the description', 'do4u' ) . '</label></td></tr>';
		echo '<tr><th scope="row"><label for="do4u-shop-s-size">' . esc_html__( 'Entries per batch', 'do4u' ) . '</label></th><td><input type="number" id="do4u-shop-s-size" name="do4u_shop[batch_size]" min="1" max="200" step="1" inputmode="numeric" value="' . esc_attr( (string) $s['batch_size'] ) . '" class="small-text" aria-describedby="do4u-shop-s-size-note"><p class="description" id="do4u-shop-s-size-note">' . esc_html__( 'Your do4u.eu package sets the upper limit (Free: 20).', 'do4u' ) . '</p></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Results at do4u.eu', 'do4u' ) . '</th><td><label class="do4u-shop-check"><input type="checkbox" name="do4u_shop[delete_remote]" value="1"' . checked( (int) $s['delete_remote'], 1, false ) . '> ' . esc_html__( 'Delete a batch at do4u.eu as soon as its results are imported here', 'do4u' ) . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'SEO fields', 'do4u' ) . '</th><td>';
		if ( Do4u_Shop_Seo::has_plugin() ) {
			/* translators: %s: name of the SEO plugin */
			echo '<p>' . esc_html( sprintf( __( 'SEO title and meta description are saved in %s.', 'do4u' ), $seo['name'] ) ) . '</p><input type="hidden" name="do4u_shop[output_meta]" value="' . esc_attr( (string) $s['output_meta'] ) . '">';
		} else {
			echo '<p>' . esc_html__( 'No supported SEO plugin is active (Yoast SEO, Rank Math, SEOPress, The SEO Framework). SEO title and meta description are saved in own fields of the product.', 'do4u' ) . '</p>';
			echo '<label class="do4u-shop-check"><input type="checkbox" name="do4u_shop[output_meta]" value="1"' . checked( (int) $s['output_meta'], 1, false ) . '> ' . esc_html__( 'Use these fields on product pages (document title and meta description tag)', 'do4u' ) . '</label>';
		}
		echo '</td></tr></table>';
		submit_button( __( 'Save settings', 'do4u' ) );
		echo '</form>';
	}
}
