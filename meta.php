<?php
/**
 * Plugin Name: Meta Content
 * Plugin URI: https://mer.vin/meta/
 * Description: A meta box which helps us to add content or scripts to any part of the website for each individual post/page. Easy to implement with shortcode and easy integration with the theme.
 * Version: 1.1.1
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: Mervin Praison
 * Author URI: https://mer.vin/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: meta
 *
 * @package Meta Content
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'META_CONTENT_VERSION', '1.1.1' );

/**
 * Example for use outside the loop: <?php if ( function_exists( 'getmetacontent' ) ) { getmetacontent(); } ?>
 * <?php getmetacontent( $post->ID ); ?>
 *
 * @param int $id Post ID.
 */
if ( ! defined( 'MP_ME_BASENAME' ) ) {
	define( 'MP_ME_BASENAME', plugin_basename( __FILE__ ) );
}
if ( ! defined( 'MP_ME_BASEDIR' ) ) {
	define( 'MP_ME_BASEDIR', dirname( plugin_basename( __FILE__ ) ) );
}
if ( ! defined( 'MP_ME_CONTENT' ) ) {
	define( 'MP_ME_CONTENT', 'meta' );
}

if ( ! class_exists( 'MetaContentClass' ) ) {
	/**
	 * Main Meta Content plugin class.
	 */
	class MetaContentClass {
		/**
		 * Stored meta data payload during save.
		 *
		 * @var array
		 */
		public $data = array();

		/**
		 * Constructor.
		 */
		public function __construct() {
			if ( is_admin() ) {
				add_action( 'admin_init', array( $this, 'on_admin_init' ) );
				add_action( 'wp_insert_post', array( $this, 'on_wp_insert_post' ), 10, 2 );
				register_uninstall_hook( __FILE__, array( __CLASS__, 'uninstall' ) );
				add_action( 'admin_print_scripts-post.php', array( $this, 'enqueue_script' ) );
				add_action( 'admin_print_scripts-post-new.php', array( $this, 'enqueue_script' ) );
				add_action( 'admin_print_scripts-page.php', array( $this, 'enqueue_script' ) );
				add_action( 'admin_print_scripts-page-new.php', array( $this, 'enqueue_script' ) );
			}
		}

		/**
		 * Removes all stored post metadata on plugin uninstall.
		 */
		public static function uninstall() {
			delete_post_meta_by_key( '_meta-content-types' );
		}

		/**
		 * Enqueues optional admin script if present.
		 */
		public function enqueue_script() {
			if ( file_exists( plugin_dir_path( __FILE__ ) . 'js/script.js' ) ) {
				wp_enqueue_script(
					'tinymce4dt',
					plugins_url( 'js/script.js', __FILE__ ),
					array( 'jquery' ),
					META_CONTENT_VERSION,
					true
				);
			}
		}

		/**
		 * Registers meta boxes on post and page edit screens.
		 */
		public function on_admin_init() {
			if ( ! current_user_can( 'publish_posts' ) ) {
				return;
			}

			add_meta_box(
				'metacontent_types',
				__( 'Meta Data ( Either Text or Scripts )', 'meta' ),
				array( $this, 'meta_box' ),
				'post',
				'normal',
				'high'
			);
			add_meta_box(
				'metacontent_types',
				__( 'Meta Data ( Either Text or Scripts )', 'meta' ),
				array( $this, 'meta_box' ),
				'page',
				'normal',
				'high'
			);

			// Remove meta box for trackbacks.
			remove_meta_box( 'trackbacksdiv', 'post', 'normal' );
			// Remove meta box for custom fields.
			remove_meta_box( 'postcustom', 'post', 'normal' );
		}

		/**
		 * Checks whether the current request is a page preview.
		 *
		 * @return bool
		 */
		public function is_page_preview() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview detection.
			$id = isset( $_GET['preview_id'] ) ? absint( wp_unslash( $_GET['preview_id'] ) ) : 0;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview detection.
			if ( 0 === $id && isset( $_GET['post_id'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview detection.
				$id = absint( wp_unslash( $_GET['post_id'] ) );
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview detection.
			$preview = isset( $_GET['preview'] ) ? sanitize_text_field( wp_unslash( $_GET['preview'] ) ) : '';

			if ( $id > 0 && 'true' === $preview ) {
				if ( 'page' === get_post_type( $id ) && current_user_can( 'edit_page', $id ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Saves meta content data when a post or page is saved.
		 *
		 * @param int $id Post ID.
		 */
		public function on_wp_insert_post( $id ) {
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return;
			}

			if ( ! isset( $_POST['meta_content_nonce'] ) ) {
				return;
			}

			$nonce = sanitize_text_field( wp_unslash( $_POST['meta_content_nonce'] ) );
			if ( ! wp_verify_nonce( $nonce, 'meta_content_save' ) ) {
				return;
			}

			$post_id = absint( $id );
			if ( ! $post_id && isset( $_POST['post_ID'] ) ) {
				$post_id = absint( wp_unslash( $_POST['post_ID'] ) );
			}

			if ( ! $post_id || wp_is_post_revision( $post_id ) ) {
				return;
			}

			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}

			if ( isset( $_POST['dt-meta-content'] ) ) {
				$raw_content                = wp_unslash( $_POST['dt-meta-content'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized immediately below.
				$this->data['meta-content'] = wp_kses_post( $raw_content );
				update_post_meta( $post_id, '_meta-content-types', $this->data );
			}
		}

		/**
		 * Loads saved post meta for a given post ID.
		 *
		 * @param int $id Post ID.
		 * @return mixed
		 */
		public function load_post_meta( $id ) {
			return get_post_meta( $id, '_meta-content-types', true );
		}

		/**
		 * Renders the Meta Content meta box on post/page edit screens.
		 *
		 * @param WP_Post $data Current post object.
		 */
		public function meta_box( $data ) {
			$value   = $this->load_post_meta( $data->ID );
			$content = ( is_array( $value ) && isset( $value['meta-content'] ) ) ? $value['meta-content'] : '';
			wp_nonce_field( 'meta_content_save', 'meta_content_nonce' );
			?>
			<table id="dt-page-definition" width="100%" cellspacing="5px">
				<tr valign="top">
					<td><label for="dt-meta-content"><?php esc_html_e( 'Meta Content:', 'meta' ); ?></label></td>
					<td>
						<textarea cols="16" rows="5" id="dt-meta-content" name="dt-meta-content" class="meta-content form-input-tip code" autocomplete="off" style="width:90%"><?php echo esc_textarea( $content ); ?></textarea>
						<table id="post-status-info" cellspacing="0" style="line-height: 24px;">
							<tbody>
								<tr>
									<td> </td>
									<td> </td>
								</tr>
							</tbody>
						</table>
					</td>
				</tr>
			</table>
			<?php
		}

		/**
		 * Returns stored meta content markup for a given type.
		 *
		 * @param int    $id    Post ID.
		 * @param string $type  Content type key.
		 * @param mixed  $value Stored post meta array.
		 * @return string|false
		 */
		public function get_individualcontent( $id, $type, $value ) {
			if ( ! is_array( $value ) || '' === $type ) {
				return false;
			}

			if ( 'meta-content' === $type && isset( $value['meta-content'] ) && '' !== $value['meta-content'] ) {
				return $value['meta-content'];
			}

			return false;
		}

		/**
		 * Loads and returns stored meta content for a post.
		 *
		 * @param int    $id     Post ID.
		 * @param string $type   Content type key.
		 * @param string $string Unused legacy parameter.
		 * @return string|false|void
		 */
		public function individualcontent( $id, $type, $string = '' ) {
			if ( $id ) {
				$value = $this->load_post_meta( $id );
				return $this->get_individualcontent( $id, $type, $value );
			}
		}
	}

	// Instantiate class.
	$MetaContentClass = new MetaContentClass();

	/**
	 * Outputs meta content in theme templates.
	 *
	 * @param int|string $id     Optional post ID.
	 * @param string     $type   Legacy parameter.
	 * @param string     $string Legacy parameter.
	 */
	function meta_content_display( $id = '', $type = '', $string = '' ) {
		global $post, $MetaContentClass;

		if ( '' === $id ) {
			if ( ! $post || ! isset( $post->ID ) ) {
				return;
			}
			$id = (int) $post->ID;
		} else {
			$id = absint( $id );
		}

		$type   = 'meta-content';
		$output = $MetaContentClass->individualcontent( $id, $type, $string );
		if ( false !== $output && null !== $output ) {
			echo wp_kses_post( $output );
		}
	}

	if ( ! function_exists( 'getmetacontent' ) ) {
		/**
		 * Legacy backward-compatible template tag for meta_content_display().
		 *
		 * @param int|string $id     Optional post ID.
		 * @param string     $type   Legacy parameter.
		 * @param string     $string Legacy parameter.
		 */
		function getmetacontent( $id = '', $type = '', $string = '' ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Legacy public template tag preserved for backward compatibility.
			meta_content_display( $id, $type, $string );
		}
	}

	/**
	 * Shortcode callback for [metacontent].
	 *
	 * @param array|string $atts   Shortcode attributes.
	 * @param string       $type   Legacy parameter.
	 * @param string       $string Legacy parameter.
	 * @return string
	 */
	function mp_me_shortcode( $atts = array(), $type = '', $string = '' ) {
		global $post, $MetaContentClass;

		if ( ! $post || ! isset( $post->ID ) ) {
			return '';
		}

		$id   = (int) $post->ID;
		$type = 'meta-content';
		$res  = $MetaContentClass->individualcontent( $id, $type, $string );

		return ( false !== $res && null !== $res ) ? wp_kses_post( $res ) : '';
	}
	add_shortcode( 'metacontent', 'mp_me_shortcode' );
}
