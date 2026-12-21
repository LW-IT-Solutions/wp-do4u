<?php
/**
 * Takes results of tools over into WordPress.
 *
 * @package Do4u_WordPress
 */

defined( 'ABSPATH' ) || exit;

/**
 * Results of a tool are untrusted: they come from an AI that read arbitrary text, and they reach this
 * server through the browser. So every takeover runs here, after a click, with a right check and a
 * cleanup, whatever the browser claims.
 *
 * Nothing is ever published. Most targets only return the cleaned value for a field that the user then
 * saves. Two targets write: a new post that is always a draft, and the alt text of an image, which never
 * replaces existing text without a second, explicit request.
 */
final class Do4u_Apply {

	/** Upper limit for a text result; do4u.eu results are far smaller. */
	const MAX_BYTES = 500000;

	/**
	 * Handles one takeover.
	 *
	 * @param array $input Keys target, object_id, value, format, store, overwrite, split_title.
	 * @return array Keys value and/or edit_link, or conflict and current.
	 * @throws Do4u_Denied When a right is missing.
	 * @throws Do4u_Error  When the value is unusable or the target is unknown.
	 */
	public static function run( array $input ): array {
		$target    = (string) ( $input['target'] ?? '' );
		$object_id = absint( $input['object_id'] ?? 0 );
		$value     = (string) ( $input['value'] ?? '' );
		if ( strlen( $value ) > self::MAX_BYTES ) {
			throw new Do4u_Error( esc_html__( 'The result is too long to take over.', 'do4u' ), 'too_long', 400 );
		}
		switch ( $target ) {
			case 'title':
			case 'excerpt':
				self::require_post( $object_id );
				return array( 'value' => self::not_empty( sanitize_text_field( $value ) ) );
			case 'content':
			case 'append':
			case 'product_content':
			case 'product_short':
				$post = self::require_post( $object_id );
				return array( 'value' => self::not_empty( self::html( $value, (string) ( $input['format'] ?? 'text' ), (string) $post->post_content ) ) );
			case 'draft':
				return self::draft( $object_id, $value, (string) ( $input['format'] ?? 'text' ), ! empty( $input['split_title'] ) );
			case 'new_draft':
				return self::new_draft( $value, (string) ( $input['format'] ?? 'text' ), ! empty( $input['split_title'] ) );
			case 'alt':
				return self::alt( $object_id, $value, ! empty( $input['store'] ), ! empty( $input['overwrite'] ) );
			case 'seo_title':
			case 'seo_description':
				return self::seo( $target, $object_id, $value, ! empty( $input['store'] ), ! empty( $input['overwrite'] ) );
			case 'comment_reply':
				self::require_comment( $object_id );
				return array( 'value' => self::not_empty( sanitize_textarea_field( $value ) ) );
		}
		throw new Do4u_Error( esc_html__( 'This result cannot be taken over here.', 'do4u' ), 'bad_target', 400 );
	}

	/**
	 * @param int $id Post id.
	 * @return WP_Post
	 * @throws Do4u_Denied When the user may not edit the post.
	 */
	private static function require_post( int $id ) {
		$post = get_post( $id );
		if ( ! $post || ! current_user_can( 'edit_post', $id ) ) {
			throw new Do4u_Denied( esc_html__( 'You cannot edit this item.', 'do4u' ), 'forbidden', 403 );
		}
		return $post;
	}

	/**
	 * @param int $id Comment id.
	 * @throws Do4u_Denied When the user may not moderate the comment.
	 */
	private static function require_comment( int $id ): void {
		if ( ! get_comment( $id ) || ! current_user_can( 'moderate_comments' ) || ! current_user_can( 'edit_comment', $id ) ) {
			throw new Do4u_Denied( esc_html__( 'You cannot moderate this comment.', 'do4u' ), 'forbidden', 403 );
		}
	}

	/**
	 * @param string $value Cleaned value.
	 * @return string
	 * @throws Do4u_Error When nothing is left after the cleanup.
	 */
	private static function not_empty( string $value ): string {
		if ( '' === trim( $value ) ) {
			throw new Do4u_Error( esc_html__( 'The result is empty.', 'do4u' ), 'empty', 400 );
		}
		return $value;
	}

	/**
	 * Cleans a result for the post content. The format comes from the request, so it decides nothing about
	 * safety: wp_kses_post() runs in both cases.
	 *
	 * @param string $value  Result.
	 * @param string $format html or text.
	 * @param string $source Content the result was made from; its links stay allowed.
	 * @return string
	 */
	private static function html( string $value, string $format, string $source = '' ): string {
		if ( 'html' === $format ) {
			return self::links( wp_kses_post( $value ), $source );
		}
		// A plain text result must not run a shortcode once the post is published.
		return str_replace( '[', '&#91;', wp_kses_post( wpautop( esc_html( sanitize_textarea_field( $value ) ) ) ) );
	}

	/**
	 * Keeps a link or an embedded file only where it cannot have been planted: a link the source already had, a link
	 * on this site (own host, path starting with a single slash, anchor), an image from the source or from this site.
	 * Every other link loses its address (the text stays), every other image is replaced by its alt text, and other
	 * remote media lose their address. Page text read by a model could have asked for such a link or a tracking pixel.
	 *
	 * The HTML is read with WP_HTML_Tag_Processor, the way a browser reads it: data-href, unquoted values and
	 * unclosed tags do not hide an address from it.
	 *
	 * @param string $html   Result after wp_kses_post().
	 * @param string $source Content the result was made from.
	 * @return string
	 */
	private static function links( string $html, string $source ): string {
		$allowed = self::source_urls( $source );
		$hosts   = self::own_hosts();
		$html    = force_balance_tags( $html );
		$tags    = new WP_HTML_Tag_Processor( $html );
		$alts    = array();
		while ( $tags->next_tag() ) {
			if ( $tags->is_tag_closer() ) {
				continue;
			}
			$name = $tags->get_tag();
			if ( 'A' === $name || 'AREA' === $name ) {
				$href = $tags->get_attribute( 'href' );
				if ( is_string( $href ) && self::link_allowed( $href, $allowed, $hosts ) ) {
					continue;
				}
				// No address, no target: what is left is plain text.
				foreach ( (array) $tags->get_attribute_names_with_prefix( '' ) as $attribute ) {
					$tags->remove_attribute( $attribute );
				}
			} elseif ( 'IMG' === $name || 'SOURCE' === $name ) {
				if ( self::media_allowed( $tags, array( 'src', 'srcset' ), $allowed, $hosts ) ) {
					continue;
				}
				$alt = $tags->get_attribute( 'alt' );
				foreach ( (array) $tags->get_attribute_names_with_prefix( '' ) as $attribute ) {
					$tags->remove_attribute( $attribute );
				}
				// The tag itself is replaced below; the marker is the only attribute left on it.
				$alts[] = is_string( $alt ) ? $alt : '';
				$tags->set_attribute( 'data-do4u-drop', (string) ( count( $alts ) - 1 ) );
			} elseif ( in_array( $name, array( 'VIDEO', 'AUDIO', 'TRACK' ), true ) ) {
				foreach ( array( 'src', 'poster' ) as $attribute ) {
					if ( ! self::media_allowed( $tags, array( $attribute ), $allowed, $hosts ) ) {
						$tags->remove_attribute( $attribute );
					}
				}
			} elseif ( 'FORM' === $name ) {
				$action = $tags->get_attribute( 'action' );
				if ( is_string( $action ) && ! self::link_allowed( $action, $allowed, $hosts ) ) {
					$tags->remove_attribute( 'action' );
				}
			}
			$style = $tags->get_attribute( 'style' );
			if ( is_string( $style ) && preg_match_all( '#url\(\s*([\'"]?)(.*?)\1\s*\)#is', $style, $found ) ) {
				foreach ( $found[2] as $url ) {
					if ( ! self::file_allowed( (string) $url, $allowed, $hosts ) ) {
						$tags->remove_attribute( 'style' );
						break;
					}
				}
			}
		}
		$out = $tags->get_updated_html();
		if ( $alts ) {
			// The marked tags have no attribute but the marker, so no quoted value can hide a ">" here. A marker that
			// is not matched would still leave a tag without any address.
			$out = preg_replace_callback(
				'#<(?:img|source)\s+data-do4u-drop="(\d+)"[^>]*>#i',
				static fn( array $match ): string => esc_html( $alts[ (int) $match[1] ] ?? '' ),
				$out
			);
		}
		return is_string( $out ) ? $out : '';
	}

	/**
	 * Addresses that the source contains: in href, src, srcset, poster, action and as plain text.
	 *
	 * @param string $source Content the result was made from.
	 * @return array Normalized address => true.
	 */
	private static function source_urls( string $source ): array {
		$allowed = array();
		if ( '' === trim( $source ) ) {
			return $allowed;
		}
		$tags = new WP_HTML_Tag_Processor( $source );
		while ( $tags->next_tag() ) {
			foreach ( array( 'href', 'src', 'poster', 'action' ) as $attribute ) {
				$value = $tags->get_attribute( $attribute );
				if ( is_string( $value ) && '' !== trim( $value ) ) {
					$allowed[ self::normalize( $value ) ] = true;
				}
			}
			$set = $tags->get_attribute( 'srcset' );
			if ( is_string( $set ) ) {
				foreach ( self::srcset_urls( $set ) as $url ) {
					$allowed[ self::normalize( $url ) ] = true;
				}
			}
		}
		// An address written as text in the source may become a link.
		if ( preg_match_all( '#\bhttps?://[^\s<>"\']+#i', html_entity_decode( wp_strip_all_tags( $source ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $found ) ) {
			foreach ( $found[0] as $url ) {
				$allowed[ self::normalize( rtrim( $url, '.,;:!?)' ) ) ] = true;
				$allowed[ self::normalize( $url ) ]                     = true;
			}
		}
		return $allowed;
	}

	/**
	 * Hosts of this site: home, WordPress and media addresses.
	 *
	 * @return array Lower-case host names.
	 */
	private static function own_hosts(): array {
		$hosts = array();
		foreach ( array( home_url(), site_url(), (string) ( wp_get_upload_dir()['baseurl'] ?? '' ) ) as $url ) {
			$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			if ( '' !== $host ) {
				$hosts[ $host ] = true;
			}
		}
		return $hosts;
	}

	/**
	 * Form for comparing addresses: browsers ignore tabs and line breaks inside an address and spaces around it,
	 * scheme and host are not case-sensitive.
	 *
	 * @param string $url Address as read from an attribute (entities already decoded).
	 * @return string
	 */
	private static function normalize( string $url ): string {
		$url = trim( (string) preg_replace( '/[\t\n\r]+/', '', $url ), " \x00..\x1F" );
		if ( preg_match( '#^([a-z][a-z0-9+.-]*:)?//([^/?\#]*)(.*)$#is', $url, $part ) ) {
			return strtolower( $part[1] ) . '//' . strtolower( $part[2] ) . ( '' === $part[3] ? '/' : $part[3] );
		}
		return $url;
	}

	/**
	 * Whether a link may stay.
	 *
	 * @param string $url     Value of href.
	 * @param array  $allowed Addresses of the source.
	 * @param array  $hosts   Own hosts.
	 * @return bool
	 */
	private static function link_allowed( string $url, array $allowed, array $hosts ): bool {
		$clean = self::normalize( $url );
		if ( '' === $clean ) {
			return false;
		}
		return '#' === $clean[0] || self::file_allowed( $url, $allowed, $hosts );
	}

	/**
	 * Whether an address of a link or an embedded file points to the source or to this site. A relative path only
	 * counts with one leading slash: "//host" and "/\host" lead to another host in a browser.
	 *
	 * @param string $url     Address.
	 * @param array  $allowed Addresses of the source.
	 * @param array  $hosts   Own hosts.
	 * @return bool
	 */
	private static function file_allowed( string $url, array $allowed, array $hosts ): bool {
		$clean = self::normalize( $url );
		if ( '' === $clean ) {
			return false;
		}
		if ( isset( $allowed[ $clean ] ) ) {
			return true;
		}
		if ( preg_match( '#^/(?![/\\\\])#', $clean ) ) {
			return true;
		}
		if ( str_contains( $clean, '\\' ) ) {
			return false;
		}
		$scheme = strtolower( (string) wp_parse_url( $clean, PHP_URL_SCHEME ) );
		$host   = strtolower( (string) wp_parse_url( $clean, PHP_URL_HOST ) );
		return '' !== $host && isset( $hosts[ $host ] ) && in_array( $scheme, array( 'http', 'https', '' ), true );
	}

	/**
	 * Whether all addresses of a media tag may stay.
	 *
	 * @param WP_HTML_Tag_Processor $tags       Processor on the tag.
	 * @param array                 $attributes Attribute names: src, srcset, poster.
	 * @param array                 $allowed    Addresses of the source.
	 * @param array                 $hosts      Own hosts.
	 * @return bool
	 */
	private static function media_allowed( WP_HTML_Tag_Processor $tags, array $attributes, array $allowed, array $hosts ): bool {
		foreach ( $attributes as $attribute ) {
			$value = $tags->get_attribute( $attribute );
			if ( ! is_string( $value ) ) {
				continue;
			}
			$urls = 'srcset' === $attribute ? self::srcset_urls( $value ) : array( $value );
			foreach ( $urls as $url ) {
				if ( ! self::file_allowed( $url, $allowed, $hosts ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Addresses in a srcset value ("a.jpg 1x, b.jpg 2x").
	 *
	 * @param string $set Value.
	 * @return array
	 */
	private static function srcset_urls( string $set ): array {
		$urls = array();
		foreach ( explode( ',', $set ) as $candidate ) {
			$url = strtok( trim( $candidate ), " \t\n\r\f" );
			if ( false !== $url && '' !== $url ) {
				$urls[] = $url;
			}
		}
		// An address that itself contained a comma would be split here; a missing part only makes the check stricter.
		return $urls ? $urls : array( $set );
	}

	/**
	 * Saves a result as a new draft of the same type. The original stays as it is.
	 *
	 * @param int    $source_id   Post the result belongs to.
	 * @param string $value       Result.
	 * @param string $format      html or text.
	 * @param bool   $split_title Take the title from a leading <h1> of the result.
	 * @return array Keys edit_link and draft_id.
	 * @throws Do4u_Denied When a right is missing.
	 * @throws Do4u_Error  When the draft cannot be saved.
	 */
	private static function draft( int $source_id, string $value, string $format, bool $split_title ): array {
		$source = self::require_post( $source_id );
		$type   = get_post_type_object( $source->post_type );
		if ( ! $type || ! current_user_can( $type->cap->create_posts ) ) {
			throw new Do4u_Denied( esc_html__( 'You cannot create this kind of item.', 'do4u' ), 'forbidden', 403 );
		}
		$title = (string) $source->post_title;
		if ( $split_title && 'html' === $format && preg_match( '#^\s*<h1\b[^>]*>(.*?)</h1>#is', $value, $match ) ) {
			$found = sanitize_text_field( $match[1] );
			if ( '' !== $found ) {
				$title = $found;
				$value = (string) substr( $value, strlen( $match[0] ) );
			}
		}
		$content = self::not_empty( self::html( $value, $format, (string) $source->post_content ) );
		$draft   = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $source->post_type,
					'post_status'  => 'draft',
					'post_author'  => get_current_user_id(),
					'post_title'   => $title,
					'post_content' => $content,
					'meta_input'   => array( '_do4u_wp_source' => $source_id ),
				)
			),
			true
		);
		if ( is_wp_error( $draft ) ) {
			throw new Do4u_Error( esc_html__( 'The draft could not be saved.', 'do4u' ), 'draft_failed', 500 );
		}
		return array(
			'draft_id'  => (int) $draft,
			'edit_link' => (string) get_edit_post_link( (int) $draft, 'raw' ),
		);
	}

	/**
	 * Saves a result as a new draft post without a source post. Nothing is published.
	 *
	 * @param string $value       Result.
	 * @param string $format      html or text.
	 * @param bool   $split_title Take the title from a leading <h1> of the result.
	 * @return array Keys edit_link and draft_id.
	 * @throws Do4u_Denied When a right is missing.
	 * @throws Do4u_Error  When the draft cannot be saved.
	 */
	private static function new_draft( string $value, string $format, bool $split_title ): array {
		if ( ! current_user_can( 'edit_posts' ) ) {
			throw new Do4u_Denied( esc_html__( 'You cannot create this kind of item.', 'do4u' ), 'forbidden', 403 );
		}
		$title = '';
		if ( $split_title && 'html' === $format && preg_match( '#^\s*<h1\b[^>]*>(.*?)</h1>#is', $value, $match ) ) {
			$title = sanitize_text_field( $match[1] );
			if ( '' !== $title ) {
				$value = (string) substr( $value, strlen( $match[0] ) );
			}
		}
		$content = self::not_empty( self::html( $value, $format ) );
		$draft   = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'post',
					'post_status'  => 'draft',
					'post_author'  => get_current_user_id(),
					'post_title'   => $title,
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $draft ) ) {
			throw new Do4u_Error( esc_html__( 'The draft could not be saved.', 'do4u' ), 'draft_failed', 500 );
		}
		return array(
			'draft_id'  => (int) $draft,
			'edit_link' => (string) get_edit_post_link( (int) $draft, 'raw' ),
		);
	}

	/**
	 * SEO title or meta description for Yoast SEO or Rank Math. In the editor the value goes into their own
	 * field and is saved with the post. It is only stored here when no such field is on the screen, and
	 * existing text is only replaced when the request says so.
	 *
	 * @param string $target    seo_title or seo_description.
	 * @param int    $id        Post id.
	 * @param string $value     Result.
	 * @param bool   $store     Store now instead of returning for a field.
	 * @param bool   $overwrite The user confirmed replacing existing text.
	 * @return array
	 * @throws Do4u_Denied When a right is missing.
	 * @throws Do4u_Error  When the value is unusable or no SEO plugin is active.
	 */
	private static function seo( string $target, int $id, string $value, bool $store, bool $overwrite ): array {
		self::require_post( $id );
		$clean = self::not_empty( sanitize_text_field( $value ) );
		if ( mb_strlen( $clean ) > 1000 ) {
			throw new Do4u_Error( esc_html__( 'The result is too long to take over.', 'do4u' ), 'too_long', 400 );
		}
		if ( ! $store ) {
			return array( 'value' => $clean );
		}
		$keys = Do4u_Places::seo_meta_keys( $target );
		if ( ! $keys ) {
			throw new Do4u_Error( esc_html__( 'This result cannot be taken over here.', 'do4u' ), 'bad_target', 400 );
		}
		foreach ( $keys as $key ) {
			$current = (string) get_post_meta( $id, $key, true );
			if ( '' !== trim( $current ) && $current !== $clean && ! $overwrite ) {
				return array(
					'conflict' => true,
					'current'  => $current,
				);
			}
		}
		foreach ( $keys as $key ) {
			update_post_meta( $id, $key, wp_slash( $clean ) );
		}
		return array(
			'value'  => $clean,
			'stored' => true,
		);
	}

	/**
	 * Alt text of an image: returns the cleaned value for a field, or stores it when no field is on the
	 * screen. Existing text is only replaced when the request says so.
	 *
	 * @param int    $id        Attachment id.
	 * @param string $value     Result.
	 * @param bool   $store     Store now instead of returning for a field.
	 * @param bool   $overwrite The user confirmed replacing existing text.
	 * @return array
	 * @throws Do4u_Denied When a right is missing.
	 * @throws Do4u_Error  When the item is no image or the value is unusable.
	 */
	private static function alt( int $id, string $value, bool $store, bool $overwrite ): array {
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type || ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_post', $id ) ) {
			throw new Do4u_Denied( esc_html__( 'You cannot edit this item.', 'do4u' ), 'forbidden', 403 );
		}
		if ( ! wp_attachment_is_image( $id ) ) {
			throw new Do4u_Error( esc_html__( 'This tool does not fit this item.', 'do4u' ), 'bad_item', 400 );
		}
		$clean = self::not_empty( sanitize_text_field( $value ) );
		if ( mb_strlen( $clean ) > 2000 ) {
			throw new Do4u_Error( esc_html__( 'The result is too long to take over.', 'do4u' ), 'too_long', 400 );
		}
		if ( ! $store ) {
			return array( 'value' => $clean );
		}
		$current = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		if ( '' !== trim( $current ) && $current !== $clean && ! $overwrite ) {
			return array(
				'conflict' => true,
				'current'  => $current,
			);
		}
		update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $clean ) );
		return array(
			'value'  => $clean,
			'stored' => true,
		);
	}
}
