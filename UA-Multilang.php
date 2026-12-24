<?php
/**
 * Plugin Name: UA Multilang
 * Description: Двомовний сайт українською та англійською без дублювання записів.
 * Version: 1.3.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: UAServer
 * Author URI: https://uaserver.pp.ua/
 * Update URI: https://github.com/portallcomua/UA-multilang
 * Text Domain: ua-multilang
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'UA_MULTILANG_EDITION' ) ) { define( 'UA_MULTILANG_EDITION', 'pro' ); }
define( 'UA_MULTILANG_VERSION', '1.3.0' );
define( 'UA_MULTILANG_FILE', __FILE__ );
define( 'UA_MULTILANG_DIR', plugin_dir_path( __FILE__ ) );
define( 'UA_MULTILANG_URL', plugin_dir_url( __FILE__ ) );

final class UA_Multilang {
	const META_KEY = '_ua_multilang_translations';
	const OPT_KEY  = 'ua_multilang_settings';

	private static $instance = null;
	private $request_language = 'uk';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'capture_cookie_language' ), 0 );
		add_action( 'init', array( $this, 'register_rewrite' ) );
		add_action( 'template_redirect', array( $this, 'render_language_sitemap' ) );
		add_filter( 'robots_txt', array( $this, 'add_sitemap_to_robots' ), 10, 2 );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_filter( 'request', array( $this, 'resolve_language_request' ) );
		add_action( 'pre_get_posts', array( $this, 'capture_language' ), 1 );
		add_filter( 'the_title', array( $this, 'filter_title' ), 20, 2 );
		add_filter( 'the_content', array( $this, 'filter_content' ), 8 );
		add_filter( 'get_the_excerpt', array( $this, 'filter_excerpt' ), 20, 2 );

		add_filter( 'get_the_archive_title', array( $this, 'filter_archive_title' ), 20 );
		add_filter( 'get_the_archive_description', array( $this, 'filter_archive_description' ), 20 );
		add_filter( 'widget_title', array( $this, 'filter_system_text' ), 20 );
		add_filter( 'date_i18n', array( $this, 'filter_date_i18n' ), 20, 4 );
		add_filter( 'nav_menu_item_title', array( $this, 'filter_system_text' ), 20 );
		add_filter( 'nav_menu_link_attributes', array( $this, 'translate_menu_link' ), 20, 4 );
		add_filter( 'post_link', array( $this, 'filter_post_permalink' ), 20, 3 );
		add_filter( 'page_link', array( $this, 'filter_post_permalink' ), 20, 2 );
		add_filter( 'post_type_link', array( $this, 'filter_post_permalink' ), 20, 4 );
		add_filter( 'term_link', array( $this, 'filter_term_permalink' ), 20, 3 );
		add_filter( 'gettext_with_context', array( $this, 'translate_gettext_with_context' ), 20, 4 );
		add_filter( 'ngettext', array( $this, 'translate_ngettext' ), 20, 5 );
		add_filter( 'render_block', array( $this, 'filter_rendered_block_text' ), 20, 2 );
		add_filter( 'login_url', array( $this, 'filter_login_url' ), 20, 3 );
		add_filter( 'option_blogname', array( $this, 'filter_site_name' ), 20 );
		add_filter( 'option_blogdescription', array( $this, 'filter_site_description' ), 20 );
		add_filter( 'get_custom_logo', array( $this, 'filter_custom_logo' ), 20 );
		add_filter( 'get_comment_text', array( $this, 'filter_comment_text' ), 20, 3 );
		add_action( 'category_add_form_fields', array( $this, 'category_add_fields' ) );
		add_action( 'category_edit_form_fields', array( $this, 'category_edit_fields' ) );
		add_action( 'created_category', array( $this, 'save_category_translation' ) );
		add_action( 'edited_category', array( $this, 'save_category_translation' ) );
		add_action( 'comment_post', array( $this, 'schedule_comment_translation' ), 20, 3 );
		add_action( 'ua_multilang_translate_comment', array( $this, 'run_comment_translation' ), 10, 1 );
		add_action( 'ua_multilang_translate_category', array( $this, 'run_category_translation' ), 10, 1 );
		add_action( 'wp_ajax_ua_multilang_category_bulk_start', array( $this, 'ajax_category_bulk_start' ) );
		add_action( 'wp_ajax_ua_multilang_category_bulk_status', array( $this, 'ajax_category_bulk_status' ) );
		add_action( 'ua_multilang_category_bulk_worker', array( $this, 'run_category_bulk_worker' ) );

		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_filter( 'manage_posts_columns', array( $this, 'add_translation_status_column' ) );
		add_filter( 'manage_pages_columns', array( $this, 'add_translation_status_column' ) );
		add_action( 'manage_posts_custom_column', array( $this, 'render_translation_status_column' ), 10, 2 );
		add_action( 'manage_pages_custom_column', array( $this, 'render_translation_status_column' ), 10, 2 );

		add_action( 'save_post', array( $this, 'save_translation' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'render_free_limit_notice' ) );
		add_action( 'save_post', array( $this, 'schedule_auto_translation' ), 20, 3 );
		add_action( 'ua_multilang_auto_translate', array( $this, 'run_auto_translation' ), 10, 1 );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'gettext', array( $this, 'translate_admin_strings' ), 20, 3 );
		add_action( 'wp_head', array( $this, 'print_hreflang' ), 2 );
		add_filter( 'wpseo_canonical', array( $this, 'filter_seo_canonical' ) );
		add_filter( 'get_canonical_url', array( $this, 'filter_seo_canonical' ) );
		add_filter( 'wpseo_title', array( $this, 'filter_seo_title' ) );
		add_filter( 'wpseo_metadesc', array( $this, 'filter_seo_description' ) );
		add_filter( 'rank_math/frontend/title', array( $this, 'filter_seo_title' ) );
		add_filter( 'rank_math/frontend/description', array( $this, 'filter_seo_description' ) );
		add_filter( 'rank_math/frontend/canonical', array( $this, 'filter_seo_canonical' ) );
		add_filter( 'redirect_canonical', array( $this, 'disable_english_redirect' ), 10, 2 );
		add_action( 'wp_body_open', array( $this, 'auto_switcher_header' ) );
		add_action( 'wp_footer', array( $this, 'auto_switcher_theme_fallback' ), 20 );
		add_filter( 'wp_nav_menu_items', array( $this, 'auto_switcher_menu' ), 10, 2 );
		add_action( 'dynamic_sidebar_after', array( $this, 'auto_switcher_widget' ), 10, 2 );
		add_action( 'wp_head', array( $this, 'print_custom_css' ), 99 );
		add_action( 'wp_footer', array( $this, 'auto_detect_language_script' ), 99 );
		add_shortcode( 'ua_multilang_switcher', array( $this, 'switcher_shortcode' ) );
		add_action( 'wp_ajax_ua_multilang_generate', array( $this, 'ajax_generate_translation' ) );
		add_action( 'wp_ajax_ua_multilang_bulk_start', array( $this, 'ajax_bulk_start' ) );
		add_action( 'wp_ajax_ua_multilang_bulk_status', array( $this, 'ajax_bulk_status' ) );
		add_action( 'ua_multilang_bulk_worker', array( $this, 'run_bulk_worker' ) );
		add_action( 'admin_footer', array( $this, 'admin_footer_ad' ), 99 );
		add_filter( 'ua_multilang_is_pro', array( $this, 'is_pro' ), 10, 1 );
		add_filter( 'plugin_action_links_' . plugin_basename( UA_MULTILANG_FILE ), array( $this, 'plugin_action_links' ) );
	}

	public static function activate() {
		$self = self::instance();
		$self->register_rewrite();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public function register_rewrite() {
		add_rewrite_rule( '^ua-multilang-sitemap\.xml
	}

	public function capture_cookie_language() {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) { return; }
		if ( ! empty( $_COOKIE['ua_multilang_lang'] ) ) {
			$choice = sanitize_key( wp_unslash( $_COOKIE['ua_multilang_lang'] ) );
			if ( in_array( $choice, array( 'uk', 'en' ), true ) ) { $this->request_language = $choice; }
		}
	}

	public function query_vars( $vars ) {
		$vars[] = 'ua_multilang_lang';
		$vars[] = 'ua_multilang_sitemap';
		$vars[] = 'ua_multilang_path';
		return $vars;
	}

	public function resolve_language_request( $vars ) {
		if ( empty( $vars['ua_multilang_lang'] ) || 'en' !== $vars['ua_multilang_lang'] || empty( $vars['ua_multilang_path'] ) ) {
			return $vars;
		}

		$path = trim( sanitize_text_field( wp_unslash( $vars['ua_multilang_path'] ) ), '/' );
		if ( '__front__' === $path ) {
			$this->request_language = 'en';
			unset( $vars['ua_multilang_path'] );
			$front_id = absint( get_option( 'page_on_front' ) );
			if ( $front_id ) { $vars['page_id'] = $front_id; }
			$vars['ua_multilang_lang'] = 'en';
			return $vars;
		}
		$source_url = home_url( '/' . trailingslashit( $path ) );
		$post_id = url_to_postid( $source_url );
		$post = $post_id ? get_post( $post_id ) : get_page_by_path( $path, OBJECT, array( 'page', 'post' ) );

		// Resolve translated category archives before returning a 404.
		if ( ! $post ) {
			$segments = explode( '/', trim( $path, '/' ) );
			$slug = sanitize_title( end( $segments ) );
			$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
			if ( $term && ! is_wp_error( $term ) ) {
				$term_url = get_term_link( $term );
				$term_path = ! is_wp_error( $term_url ) ? trim( (string) wp_parse_url( $term_url, PHP_URL_PATH ), '/' ) : '';
				$requested_path = trim( (string) wp_parse_url( home_url( '/' . $path . '/' ), PHP_URL_PATH ), '/' );
				$term_data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( $term_path === $requested_path ) {
					$this->request_language = 'en';
					unset( $vars['ua_multilang_path'] );
					$vars['cat'] = (int) $term->term_id;
					$vars['ua_multilang_lang'] = 'en';
					return $vars;
				}
			}
			return array( 'error' => '404' );
		}

		if ( 'publish' !== $post->post_status ) {
			return $vars;
		}

		// Keep the English route valid even before a translation exists. The rendering
		// filters use the source text as a safe fallback instead of producing a 404.
		$this->request_language = 'en';
		unset( $vars['ua_multilang_path'] );
		if ( 'page' === $post->post_type ) {
			$vars['page_id'] = (int) $post->ID;
		} else {
			$vars['p'] = (int) $post->ID;
		}
		$vars['ua_multilang_lang'] = 'en';
		return $vars;
	}

	public function capture_language( $query ) {
		if ( ! is_admin() && $query->is_main_query() && 'en' === get_query_var( 'ua_multilang_lang' ) ) {
			$this->request_language = 'en';
		}
	}

	private function translation_for( $post_id ) {
		$data = get_post_meta( $post_id, self::META_KEY, true );
		return ( is_array( $data ) && isset( $data['en'] ) && is_array( $data['en'] ) ) ? $data['en'] : array();
	}

	public function filter_title( $title, $post_id = 0 ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post_id ) {
			return $title;
		}
		$data = $this->translation_for( $post_id );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_content( $content ) {
		if ( 'en' !== $this->request_language || is_admin() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		$data = $this->translation_for( $post_id );
		return isset( $data['content'] ) && '' !== $data['content'] ? wp_kses_post( $data['content'] ) : $content;
	}

	public function filter_excerpt( $excerpt, $post ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post instanceof WP_Post ) {
			return $excerpt;
		}
		$data = $this->translation_for( $post->ID );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $excerpt;
	}


	/**
	 * Category translations and a small site-wide manual dictionary.
	 */
	public function filter_archive_title( $title ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $title; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
	}

	public function filter_archive_description( $description ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $description; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['description'] ) ? wp_kses_post( $data['description'] ) : $description;
	}

	public function category_add_fields() {
		?>
		<div class="form-field"><label for="ua_multilang_term_en_name">English category name</label><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value=""><p class="description">An English archive is enabled when this field is filled.</p></div>
		<div class="form-field"><label for="ua_multilang_term_en_description">English category description</label><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"></textarea></div>
		<?php
	}

	public function category_edit_fields( $term ) {
		$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
		$data = is_array( $data ) ? $data : array();
		?>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_name">English category name</label></th><td><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value="<?php echo esc_attr( $data['name'] ?? '' ); ?>"></td></tr>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_description">English category description</label></th><td><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"><?php echo esc_textarea( $data['description'] ?? '' ); ?></textarea></td></tr>
		<?php
	}

	public function save_category_translation( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['ua_multilang_term_en_name'] ) ) { return; }
		$name = sanitize_text_field( wp_unslash( $_POST['ua_multilang_term_en_name'] ) );
		$description = isset( $_POST['ua_multilang_term_en_description'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_term_en_description'] ) ) : '';
		update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $name, 'description' => $description, 'status' => 'manual', 'updated' => current_time( 'mysql' ) ) );
		if ( '' === $name && $this->is_pro() ) { wp_schedule_single_event( time() + 5, 'ua_multilang_translate_category', array( (int) $term_id ) ); }
	}

	private function system_translation_map() {
		$settings = get_option( self::OPT_KEY, array() );
		$raw = (string) ( $settings['system_dictionary'] ?? '' );
		$map = array();
		foreach ( preg_split( '/\\r\\n|\\r|\\n/', $raw ) as $line ) {
			$parts = explode( '|', $line, 2 );
			if ( 2 === count( $parts ) && '' !== trim( $parts[0] ) && '' !== trim( $parts[1] ) ) {
				$map[ trim( wp_strip_all_tags( $parts[0] ) ) ] = trim( wp_strip_all_tags( $parts[1] ) );
			}
		}
		return $map;
	}

	public function filter_date_i18n( $date, $format, $timestamp, $gmt ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $date; }
		$months = array(
			'Січня' => 'January', 'Січень' => 'January', 'Лютого' => 'February', 'Лютий' => 'February',
			'Березня' => 'March', 'Березень' => 'March', 'Квітня' => 'April', 'Квітень' => 'April',
			'Травня' => 'May', 'Травень' => 'May', 'Червня' => 'June', 'Червень' => 'June',
			'Липня' => 'July', 'Липень' => 'July', 'Серпня' => 'August', 'Серпень' => 'August',
			'Вересня' => 'September', 'Вересень' => 'September', 'Жовтня' => 'October', 'Жовтень' => 'October',
			'Листопада' => 'November', 'Листопад' => 'November', 'Грудня' => 'December', 'Грудень' => 'December',
		);
		return str_replace( array_keys( $months ), array_values( $months ), $date );
	}

	public function filter_system_text( $text ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $text; }
		$key = trim( wp_strip_all_tags( (string) $text ) );
		$map = $this->system_translation_map();
		return isset( $map[ $key ] ) ? str_replace( $key, $map[ $key ], $text ) : $text;
	}

	public function filter_site_name( $name ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $name; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : $name;
	}

	public function filter_custom_logo( $html ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $html; }
		$settings = get_option( self::OPT_KEY, array() );
		$logo = ! empty( $settings['site_logo_en'] ) ? esc_url( $settings['site_logo_en'] ) : '';
		if ( ! $logo ) { return $html; }
		$alt = ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : get_bloginfo( 'name' );
		return '<a href="' . esc_url( home_url( '/' ) ) . '" class="custom-logo-link" rel="home"><img src="' . $logo . '" class="custom-logo" alt="' . esc_attr( $alt ) . '" decoding="async" /></a>';
	}

	public function filter_site_description( $description ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $description; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_description_en'] ) ? $settings['site_description_en'] : $description;
	}

	public function filter_login_url( $login_url, $redirect, $force_reauth ) {
		if ( 'en' !== $this->request_language || empty( $redirect ) ) { return $login_url; }
		$redirect = esc_url_raw( $redirect );
		$post_id = url_to_postid( $redirect );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) {
				$redirect = trailingslashit( get_permalink( $post_id ) ) . 'en/';
			}
		} else {
			$path = trim( (string) wp_parse_url( $redirect, PHP_URL_PATH ), '/' );
			$parts = explode( '/', $path );
			$term = get_term_by( 'slug', sanitize_title( end( $parts ) ), 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				$term_url = get_term_link( $term );
				if ( is_array( $data ) && ! empty( $data['name'] ) && ! is_wp_error( $term_url ) ) {
					$redirect = trailingslashit( $term_url ) . 'en/';
				}
			}
		}
		return add_query_arg( 'redirect_to', $redirect, remove_query_arg( 'redirect_to', $login_url ) );
	}

	public function translate_menu_link( $atts, $item, $args, $depth ) {
		if ( 'en' !== $this->request_language || empty( $atts['href'] ) ) { return $atts; }
		$url = $atts['href'];
		$query = array();
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		foreach ( array( 'redirect', 'redirect_to' ) as $redirect_key ) {
			if ( empty( $query[ $redirect_key ] ) ) { continue; }
			$redirect_url = esc_url_raw( $query[ $redirect_key ] );
			$source_redirect = preg_replace( '~/en/?$~', '/', $redirect_url );
			$redirect_post_id = url_to_postid( $source_redirect );
			if ( $redirect_post_id ) {
				$redirect_translation = $this->translation_for( $redirect_post_id );
				if ( ! empty( $redirect_translation['title'] ) || ! empty( $redirect_translation['content'] ) ) {
					$query[ $redirect_key ] = trailingslashit( get_permalink( $redirect_post_id ) ) . 'en/';
					$url = add_query_arg( $query, remove_query_arg( array( 'redirect', 'redirect_to' ), $url ) );
					$atts['href'] = $url;
				}
			}
		}
		$slug_path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( '' === $slug_path || preg_match( '~(^|/)en/?$~', $slug_path ) ) { return $atts; }
		$segments = explode( '/', $slug_path );
		$slug = sanitize_title( end( $segments ) );
		$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
		if ( $term && ! is_wp_error( $term ) ) {
			$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
			return $atts;
		}
		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
		}
		return $atts;
	}

	public function schedule_comment_translation( $comment_id, $comment_approved, $commentdata ) {
		if ( $this->is_pro() && 1 === (int) $comment_approved ) {
			wp_schedule_single_event( time() + 10, 'ua_multilang_translate_comment', array( (int) $comment_id ) );
		}
	}

	public function run_comment_translation( $comment_id ) {
		if ( ! $this->is_pro() ) { return; }
		$comment = get_comment( $comment_id );
		if ( ! $comment || '' === trim( (string) $comment->comment_content ) || get_comment_meta( $comment_id, '_ua_multilang_comment_en', true ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => 'Website comment', 'post_excerpt' => '', 'post_content' => $comment->comment_content, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['content'] ) ) { update_comment_meta( $comment_id, '_ua_multilang_comment_en', wp_kses_post( $result['content'] ) ); }
	}

	public function filter_comment_text( $text, $comment = null, $args = array() ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $comment instanceof WP_Comment ) { return $text; }
		$translated = get_comment_meta( $comment->comment_ID, '_ua_multilang_comment_en', true );
		return $translated ? $translated : $text;
	}

	public function run_category_translation( $term_id ) {
		if ( ! $this->is_pro() ) { return; }
		$term = get_term( $term_id, 'category' );
		if ( ! $term || is_wp_error( $term ) ) { return; }
		$existing = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $existing ) && ! empty( $existing['name'] ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => $term->name, 'post_excerpt' => $term->description, 'post_content' => $term->description ? $term->description : $term->name, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['title'] ) ) {
			update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $result['title'], 'description' => $result['content'], 'status' => 'auto', 'updated' => current_time( 'mysql' ) ) );
		}
	}

	public function ajax_category_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад категорій доступний у PRO.' ), 403 ); }
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) ) { wp_send_json_error( array( 'message' => $terms->get_error_message() ), 500 ); }
		$queue = array();
		foreach ( $terms as $term_id ) {
			$data = get_term_meta( $term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { continue; }
			$queue[] = (int) $term_id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => array() );
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_category_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу перекладу категорій запущено.' : 'Усі категорії вже мають англійські назви.', 'total' => count( $queue ) ) );
	}

	public function ajax_category_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Переклад категорій виконується у фоні.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Переклад категорій завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_category_bulk_worker() {
		if ( get_transient( 'ua_multilang_category_bulk_lock' ) ) { return; }
		set_transient( 'ua_multilang_category_bulk_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_category_bulk_lock' );
			return;
		}
		$term_id = (int) array_shift( $state['ids'] );
		$before = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		$this->run_category_translation( $term_id );
		$after = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $after ) && ! empty( $after['name'] ) && ( ! is_array( $before ) || empty( $before['name'] ) ) ) {
			$state['processed']++;
		} else {
			$state['failed']++;
			$state['errors'][] = 'Категорія #' . $term_id . ': переклад не створено або сервіс повернув порожню відповідь.';
		}
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_category_bulk_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_category_bulk_worker' ); }
	}

	public function add_translation_status_column( $columns ) {
		$columns['ua_multilang_translation'] = 'EN';
		return $columns;
	}

	public function render_translation_status_column( $column, $post_id ) {
		if ( 'ua_multilang_translation' !== $column ) { return; }
		$post = get_post( $post_id );
		if ( ! $post ) { echo '—'; return; }
		$data = $this->translation_for( $post_id );
		if ( empty( $data['title'] ) && empty( $data['content'] ) ) {
			echo '<span style="color:#b32d2e" title="English translation missing">✕</span>';
			return;
		}
		$hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		if ( 'needs_review' === ( $data['status'] ?? '' ) || ( ! empty( $data['source_hash'] ) && $data['source_hash'] !== $hash ) ) {
			echo '<span style="color:#996800" title="Translation needs review">!</span>';
			return;
		}
		echo '<span style="color:#16803c" title="English translation available">✓</span>';
	}

	public function add_meta_box() {
		foreach ( array( 'post', 'page' ) as $type ) {
			add_meta_box( 'ua-multilang-box', __( 'UA Multilang — English version', 'ua-multilang' ), array( $this, 'render_meta_box' ), $type, 'normal', 'high' );
		}
	}

	public function render_meta_box( $post ) {
		$data = $this->translation_for( $post->ID );
		wp_nonce_field( 'ua_multilang_save_' . $post->ID, 'ua_multilang_nonce' );
		?>
		<div class="ua-multilang-editor">
			<p><?php esc_html_e( 'The English version is stored with this post. No duplicate WordPress page or post is created.', 'ua-multilang' ); ?></p>
			<p><label for="ua_multilang_title"><strong><?php esc_html_e( 'English title', 'ua-multilang' ); ?></strong></label></p>
			<input class="widefat" id="ua_multilang_title" name="ua_multilang_title" type="text" value="<?php echo esc_attr( isset( $data['title'] ) ? $data['title'] : '' ); ?>">
			<p><label for="ua_multilang_excerpt"><strong><?php esc_html_e( 'English excerpt', 'ua-multilang' ); ?></strong></label></p>
			<textarea class="widefat" rows="3" id="ua_multilang_excerpt" name="ua_multilang_excerpt"><?php echo esc_textarea( isset( $data['excerpt'] ) ? $data['excerpt'] : '' ); ?></textarea>
			<p><strong><?php esc_html_e( 'English content', 'ua-multilang' ); ?></strong></p>
			<?php
			wp_editor(
				isset( $data['content'] ) ? $data['content'] : '',
				'ua_multilang_content',
				array( 'textarea_name' => 'ua_multilang_content', 'textarea_rows' => 12, 'media_buttons' => false )
			);
			?>
			<p class="description">
				<?php
				if ( ! empty( $data['updated'] ) ) {
					printf( esc_html__( 'Translation saved: %s', 'ua-multilang' ), esc_html( $data['updated'] ) );
				} else {
					esc_html_e( 'No English translation saved yet.', 'ua-multilang' );
				}
				?>
			</p>
			<p><button type="button" class="button" id="ua-multilang-generate" data-post="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Generate with AI (PRO)', 'ua-multilang' ); ?></button> <span id="ua-multilang-generate-status" aria-live="polite"></span></p>
		</div>
		<script>
		(function(){
			var button=document.getElementById('ua-multilang-generate');
			if(!button || button.dataset.bound){return;} button.dataset.bound='1';
			button.addEventListener('click',function(){
				var status=document.getElementById('ua-multilang-generate-status');
				button.disabled=true; status.textContent=<?php echo wp_json_encode( __( 'Generating…', 'ua-multilang' ) ); ?>;
				var body=new URLSearchParams({action:'ua_multilang_generate',post_id:button.dataset.post,nonce:<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_generate' ) ); ?>});
				fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()})
					.then(function(r){return r.json();}).then(function(r){
						if(!r.success){throw new Error(r.data && r.data.message ? r.data.message : 'Generation failed');}
						document.getElementById('ua_multilang_title').value=r.data.title||'';
						document.getElementById('ua_multilang_excerpt').value=r.data.excerpt||'';
						if(window.tinymce && tinymce.get('ua_multilang_content')){tinymce.get('ua_multilang_content').setContent(r.data.content||'');}
						else{document.getElementById('ua_multilang_content').value=r.data.content||'';}
						status.textContent=<?php echo wp_json_encode( __( 'Generated. Update the post to save the translation.', 'ua-multilang' ) ); ?>;
					}).catch(function(e){status.textContent=e.message;}).finally(function(){button.disabled=false;});
			});
		})();
		</script>
		<?php
	}

	public function save_translation( $post_id, $post ) {
		if ( ! isset( $_POST['ua_multilang_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ua_multilang_nonce'] ) ), 'ua_multilang_save_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		$old = $this->translation_for( $post_id );
		$title = isset( $_POST['ua_multilang_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ua_multilang_title'] ) ) : '';
		$excerpt = isset( $_POST['ua_multilang_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ua_multilang_excerpt'] ) ) : '';
		$content = isset( $_POST['ua_multilang_content'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_content'] ) ) : '';
		$has_new_translation = ( '' !== $title || '' !== $content );
		$had_translation = ( ! empty( $old['title'] ) || ! empty( $old['content'] ) );
		if ( $has_new_translation && ! $had_translation && ! $this->is_pro() ) {
			$project = $this->central_project_data();
			$limit = $this->free_translation_limit( $project );
			$used = $this->free_translation_count();
			if ( $limit > 0 && $used >= $limit ) {
				set_transient( 'ua_multilang_free_limit_notice_' . get_current_user_id(), 1, 2 * MINUTE_IN_SECONDS );
				return;
			}
		}
		$current_source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$same_translation = isset( $old['title'], $old['excerpt'], $old['content'] )
			&& $old['title'] === $title && $old['excerpt'] === $excerpt && $old['content'] === $content;
		$was_auto = ! empty( $old['status'] ) && 'auto' === $old['status'] && $same_translation;
		$data = array(
			'title' => $title,
			'excerpt' => $excerpt,
			'content' => $content,
			'status' => $was_auto ? 'auto' : ( ( $title || $content ) ? 'manual' : 'empty' ),
			'source_hash' => $was_auto && ! empty( $old['source_hash'] ) ? $old['source_hash'] : $current_source_hash,
			'updated' => $was_auto && ! empty( $old['updated'] ) ? $old['updated'] : current_time( 'mysql' ),
		);
		if ( ! $was_auto && ! empty( $old['source_hash'] ) && $old['source_hash'] !== $current_source_hash && ! empty( $old['content'] ) ) {
			$data['status'] = 'needs_review';
		}
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $data, 'schema' => 1 ) );
	}

	public function admin_menu() {
		add_options_page( 'UA Multilang', 'UA Multilang', 'manage_options', 'ua-multilang', array( $this, 'settings_page' ) );
	}

	public function register_settings() {
		register_setting( 'ua_multilang_settings_group', self::OPT_KEY, array( $this, 'sanitize_settings' ) );
	}

	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'switcher_style' => isset( $input['switcher_style'] ) && in_array( $input['switcher_style'], array( 'flags', 'dropdown', 'codes', 'flag_label' ), true ) ? $input['switcher_style'] : 'flag_label',
			'switcher_position' => isset( $input['switcher_position'] ) && in_array( $input['switcher_position'], array( 'shortcode', 'menu', 'header', 'widget' ), true ) ? $input['switcher_position'] : 'shortcode',
			'language_mode' => isset( $input['language_mode'] ) && in_array( $input['language_mode'], array( 'off', 'browser', 'browser_region', 'uk', 'en' ), true ) ? $input['language_mode'] : 'browser',
			'auto_detect' => ( ! isset( $input['language_mode'] ) || 'off' !== $input['language_mode'] ) ? 1 : 0,
			'auto_translate' => isset( $input['auto_translate'] ) ? 1 : 0,
			'custom_css' => isset( $input['custom_css'] ) ? sanitize_textarea_field( $input['custom_css'] ) : '',
			'site_name_en' => isset( $input['site_name_en'] ) ? sanitize_text_field( $input['site_name_en'] ) : '',
			'site_description_en' => isset( $input['site_description_en'] ) ? sanitize_text_field( $input['site_description_en'] ) : '',
			'site_logo_en' => isset( $input['site_logo_en'] ) ? esc_url_raw( $input['site_logo_en'] ) : '',
			'system_dictionary' => isset( $input['system_dictionary'] ) ? sanitize_textarea_field( $input['system_dictionary'] ) : '',
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$t = static function( $ua, $en ) use ( $uk ) { return $uk ? $ua : $en; };
		$project = $this->central_project_data();
		$service = $this->central_service_data();
		$license = $this->license_status( true );
		?>
		<div class="wrap">
			<h1>UA Multilang</h1>
			<?php if ( $project ) : ?>
				<section class="ua-multilang-plan" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px;margin:16px 0">
					<h2><?php echo esc_html( $project['name'] ?? 'UA Multilang' ); ?></h2>
					<?php
					$description = trim( strip_shortcodes( (string) ( $project['product_description'] ?? '' ) ) );
					if ( '' === $description ) { $description = (string) ( $project['promo_short'] ?? '' ); }
					if ( '' === trim( $description ) ) { $description = (string) ( $project['description'] ?? '' ); }
					if ( '' !== trim( $description ) ) {
						echo '<div class="ua-multilang-product-description">' . wp_kses_post( wpautop( strip_shortcodes( $description ) ) ) . '</div>';
					}
					$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
					if ( $plans ) {
						echo '<div class="ua-multilang-plans" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px">';
						foreach ( $plans as $plan ) {
							$type = sanitize_key( $plan['type'] ?? '' );
							if ( ! in_array( $type, array( 'free', 'pro' ), true ) ) { continue; }
							echo '<div class="ua-multilang-plan ua-multilang-plan--' . esc_attr( $type ) . '" style="border:1px solid #dcdcde;border-radius:6px;padding:14px">';
							echo '<h3>' . esc_html( strtoupper( $type ) ) . '</h3>';
							if ( ! empty( $plan['name'] ) ) { echo '<strong>' . esc_html( $plan['name'] ) . '</strong>'; }
							if ( ! empty( $plan['description'] ) ) { echo wpautop( esc_html( $plan['description'] ) ); }
							$features = $this->render_central_plan_items( $plan['features'] ?? array() );
						$limits = $this->render_central_plan_items( $plan['limits'] ?? array() );
							if ( $features ) { echo '<h4>' . esc_html( $t( 'Можливості', 'Features' ) ) . '</h4><ul>' . $features . '</ul>'; }
							if ( $limits ) { echo '<h4>' . esc_html( $t( 'Обмеження', 'Limitations' ) ) . '</h4><ul>' . $limits . '</ul>'; }
							echo '</div>';
						}
						echo '</div>';
					} else {
						foreach ( array( 'free_benefits' => 'FREE', 'pro_benefits' => 'PRO' ) as $key => $label ) {
							if ( ! empty( $project[ $key ] ) ) { echo '<h3>' . esc_html( $label ) . '</h3>' . wpautop( esc_html( $project[ $key ] ) ); }
						}
					}
					$usage = $this->free_usage_summary( $project );
					if ( $usage && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-free-usage"><strong>' . esc_html( $t( 'Використання FREE:', 'FREE usage:' ) ) . '</strong> ' . esc_html( $usage ) . '</p>'; }
					$price = ! empty( $service['price'] ) ? (string) $service['price'] : '';
					if ( '' === $price ) {
						foreach ( $plans as $plan ) {
							if ( 'pro' === sanitize_key( $plan['type'] ?? '' ) && ! empty( $plan['price'] ) ) {
								$price = number_format_i18n( (float) $plan['price'], 2 ) . ' ' . sanitize_text_field( $plan['currency'] ?? 'UAH' );
								break;
							}
						}
					}
					if ( $price && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-pro-price"><strong>' . esc_html( $t( 'Ціна PRO:', 'PRO price:' ) ) . '</strong> ' . esc_html( $price ) . '</p>'; }
					// Use Freemius checkout first; product page is only a fallback.
					$target = ! empty( $service['checkout_url'] ) ? $service['checkout_url'] : ( ! empty( $service['url'] ) ? $service['url'] : ( $project['product_page_url'] ?? '' ) );
					if ( ! empty( $license['valid'] ) ) {
						$status_label = 'whitelist' === ( $license['environment'] ?? '' )
							? $t( 'PRO активовано через білий список PayBox', 'PRO activated by PayBox whitelist' )
							: $t( 'PRO активовано', 'PRO activated' );
						echo '<p class="ua-multilang-license-status" style="color:#16803c;font-weight:600;">' . esc_html( $status_label ) . '</p>';
					} elseif ( ! empty( $service['enabled'] ) && $target && wp_http_validate_url( $target ) ) {
						echo '<p><a class="button button-primary" href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $t( 'Перейти до PRO', 'Go to PRO' ) ) . '</a></p>';
					} else {
						echo '<p class="ua-multilang-license-status">' . esc_html( $t( 'Статус: FREE. Перевірка оплати тимчасово недоступна.', 'Status: FREE. Payment verification is temporarily unavailable.' ) ) . '</p>';
					}
					?>
				</section>
			<?php else : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $t( 'Не вдалося отримати дані UA Multilang із центрального UA Project Manager. Перевірте доступність проєкту ua-multilang на uaserver.pp.ua.', 'Could not load UA Multilang data from the central UA Project Manager. Check that the ua-multilang project is available on uaserver.pp.ua.' ) ); ?></p></div>
			<?php endif; ?>

			<h2><?php echo esc_html( $t( 'Налаштування перемикача мов', 'Language switcher settings' ) ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'ua_multilang_settings_group' ); ?>
				<table class="form-table">
					<tr><th scope="row"><label for="uaal-style"><?php echo esc_html( $t( 'Вигляд перемикача', 'Switcher appearance' ) ); ?></label></th><td>
						<select id="uaal-style" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_style]">
							<option value="flags" <?php selected( $settings['switcher_style'] ?? '', 'flags' ); ?>>🇺🇦 🇬🇧</option>
							<option value="dropdown" <?php selected( $settings['switcher_style'] ?? '', 'dropdown' ); ?>><?php echo esc_html( $t( 'Випадаючий список', 'Dropdown' ) ); ?></option>
							<option value="codes" <?php selected( $settings['switcher_style'] ?? '', 'codes' ); ?>>UK | EN</option>
							<option value="flag_label" <?php selected( $settings['switcher_style'] ?? 'flag_label', 'flag_label' ); ?>>🇺🇦 Українська | 🇬🇧 English</option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-position"><?php echo esc_html( $t( 'Розташування перемикача', 'Switcher position' ) ); ?></label></th><td>
						<select id="uaal-position" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_position]">
							<option value="shortcode" <?php selected( $settings['switcher_position'] ?? 'shortcode', 'shortcode' ); ?>><?php echo esc_html( $t( 'Лише шорткод', 'Shortcode only' ) ); ?></option>
							<option value="menu" <?php selected( $settings['switcher_position'] ?? '', 'menu' ); ?>><?php echo esc_html( $t( 'Меню навігації', 'Navigation menu' ) ); ?></option>
							<option value="header" <?php selected( $settings['switcher_position'] ?? '', 'header' ); ?>><?php echo esc_html( $t( 'Область шапки', 'Header area' ) ); ?></option>
							<option value="widget" <?php selected( $settings['switcher_position'] ?? '', 'widget' ); ?>><?php echo esc_html( $t( 'Область віджетів', 'Widget area' ) ); ?></option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-language-mode"><?php echo esc_html( $t( 'Автоматичний вибір мови', 'Automatic language selection' ) ); ?></label></th><td><select id="uaal-language-mode" name="<?php echo esc_attr( self::OPT_KEY ); ?>[language_mode]"><option value="browser" <?php selected( $settings['language_mode'] ?? 'browser', 'browser' ); ?>><?php echo esc_html( $t( 'За мовою браузера / пристрою', 'Browser / device language' ) ); ?></option><option value="browser_region" <?php selected( $settings['language_mode'] ?? '', 'browser_region' ); ?>><?php echo esc_html( $t( 'Мова браузера + регіональний часовий пояс', 'Browser language + regional time zone' ) ); ?></option><option value="uk" <?php selected( $settings['language_mode'] ?? '', 'uk' ); ?>><?php echo esc_html( $t( 'Завжди українська (якщо є переклад)', 'Always Ukrainian (when translation exists)' ) ); ?></option><option value="en" <?php selected( $settings['language_mode'] ?? '', 'en' ); ?>><?php echo esc_html( $t( 'Завжди англійська (якщо є переклад)', 'Always English (when translation exists)' ) ); ?></option><option value="off" <?php selected( $settings['language_mode'] ?? '', 'off' ); ?>><?php echo esc_html( $t( 'Вимкнено', 'Disabled' ) ); ?></option></select><p class="description"><?php echo esc_html( $t( 'Ручний вибір у перемикачі має пріоритет і зберігається 30 днів. Регіон визначається приблизно за часовим поясом, без запиту GPS-доступу.', 'A manual switcher choice takes priority and is remembered for 30 days. Region is estimated from the time zone; no GPS permission is requested.' ) ); ?></p></td></tr>
					<tr><th scope="row"><?php echo esc_html( $t( 'Автоматичний переклад', 'Automatic translation' ) ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT_KEY ); ?>[auto_translate]" value="1" <?php checked( ! empty( $settings['auto_translate'] ) ); ?>> <?php echo esc_html( $t( 'Автоматично створювати або оновлювати англійську версію після збереження запису (PRO).', 'Automatically create or refresh the English version after saving a post (PRO).' ) ); ?></label></td></tr>
					<tr><th scope="row"><label for="uaal-css"><?php echo esc_html( $t( 'Власний CSS', 'Custom CSS' ) ); ?></label></th><td><textarea id="uaal-css" class="large-text code" rows="5" name="<?php echo esc_attr( self::OPT_KEY ); ?>[custom_css]"><?php echo esc_textarea( $settings['custom_css'] ?? '' ); ?></textarea></td></tr>
					<tr><th scope="row"><label for="uaal-site-name-en"><?php echo esc_html( $t( 'Назва сайту англійською', 'English site name' ) ); ?></label></th><td><input class="regular-text" id="uaal-site-name-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_name_en]" value="<?php echo esc_attr( $settings['site_name_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-desc-en"><?php echo esc_html( $t( 'Опис сайту англійською', 'English site tagline' ) ); ?></label></th><td><input class="large-text" id="uaal-site-desc-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_description_en]" value="<?php echo esc_attr( $settings['site_description_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-logo-en"><?php echo esc_html( $t( 'URL логотипа англійської версії', 'English logo URL' ) ); ?></label></th><td><input class="large-text" type="url" id="uaal-site-logo-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_logo_en]" value="<?php echo esc_attr( $settings['site_logo_en'] ?? '' ); ?>"><p class="description"><?php echo esc_html( $t( 'Необов’язково. Вставте URL окремого логотипа для англійської версії.', 'Optional. Enter the URL of a separate logo for the English version.' ) ); ?></p></td></tr>
					<tr><th scope="row"><label for="uaal-dictionary"><?php echo esc_html( $t( 'Системні переклади, меню та віджети', 'System, menu and widget translations' ) ); ?></label></th><td><textarea class="large-text code" rows="8" id="uaal-dictionary" name="<?php echo esc_attr( self::OPT_KEY ); ?>[system_dictionary]"><?php echo esc_textarea( $settings['system_dictionary'] ?? '' ); ?></textarea><p class="description"><?php echo esc_html( $t( 'Один рядок: Український текст | English text. Наприклад: Останні новини | Latest news. Застосовується до назв меню та заголовків віджетів.', 'One line per mapping: Ukrainian text | English text. Example: Останні новини | Latest news. Applies to menu labels and widget titles.' ) ); ?></p></td></tr>
				</table>
				<?php submit_button( $t( 'Зберегти налаштування', 'Save settings' ) ); ?>
			</form>
			<hr>
			<h2><?php echo esc_html( $t( 'Масовий переклад', 'Bulk translation' ) ); ?></h2>
			<p><?php echo esc_html( $t( 'Запустіть переклад усіх опублікованих матеріалів відповідного типу. Уже готові актуальні та вручну відредаговані переклади не перезаписуються.', 'Translate all published content of the selected type. Current translations and manually edited translations are never overwritten.' ) ); ?></p>
			<p><button type="button" class="button button-primary ua-multilang-bulk-start" data-type="post"><?php echo esc_html( $t( 'Перекласти всі записи', 'Translate all posts' ) ); ?></button> <button type="button" class="button button-primary ua-multilang-bulk-start" data-type="page"><?php echo esc_html( $t( 'Перекласти всі сторінки', 'Translate all pages' ) ); ?></button></p>
			<p><button type="button" class="button button-secondary" id="ua-multilang-category-bulk"><?php echo esc_html( $t( 'Перекласти всі категорії (PRO)', 'Translate all categories (PRO)' ) ); ?></button> <span id="ua-multilang-category-status" aria-live="polite"></span></p>
			<script>(function(){var b=document.getElementById('ua-multilang-category-bulk'),s=document.getElementById('ua-multilang-category-status');if(!b||b.dataset.bound){return;}b.dataset.bound='1';var nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action){var p=new URLSearchParams({action:action,nonce:nonce});return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_category_bulk_status').then(function(d){s.textContent=d.message+' '+d.processed+'/'+d.total+'; errors: '+d.failed;if(d.status==='running'){window.setTimeout(poll,3000);}else{b.disabled=false;}}).catch(function(e){s.textContent=e.message;b.disabled=false;});}b.addEventListener('click',function(){if(!window.confirm('Запустити фоновий переклад усіх категорій без наявного англійського перекладу?')){return;}b.disabled=true;s.textContent='Запуск черги…';call('ua_multilang_category_bulk_start').then(function(d){s.textContent=d.message;poll();}).catch(function(e){s.textContent=e.message;b.disabled=false;});});})();</script>
			<div id="ua-multilang-bulk-status" class="notice notice-info inline" style="display:none;padding:10px 14px;max-width:760px"><p class="ua-multilang-bulk-message"></p><div style="height:10px;background:#dcdcde;border-radius:8px;overflow:hidden"><div class="ua-multilang-bulk-bar" style="height:10px;width:0;background:#2271b1"></div></div><p class="ua-multilang-bulk-details"></p><ul class="ua-multilang-bulk-errors"></ul></div>
			<script>(function(){var box=document.getElementById('ua-multilang-bulk-status');if(!box||box.dataset.bound){return;}box.dataset.bound='1';var msg=box.querySelector('.ua-multilang-bulk-message'),details=box.querySelector('.ua-multilang-bulk-details'),bar=box.querySelector('.ua-multilang-bulk-bar'),errors=box.querySelector('.ua-multilang-bulk-errors'),nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action,data){var p=new URLSearchParams(Object.assign({action:action,nonce:nonce},data||{}));return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_bulk_status').then(function(d){box.style.display='block';msg.textContent=d.message;var pct=d.total?Math.round((d.processed/d.total)*100):100;bar.style.width=pct+'%';details.textContent=d.processed+' / '+d.total+' · '+<?php echo wp_json_encode( $t( 'пропущено', 'skipped' ) ); ?>+': '+d.skipped+' · '+<?php echo wp_json_encode( $t( 'помилок', 'errors' ) ); ?>+': '+d.failed;errors.innerHTML='';(d.errors||[]).slice(-5).forEach(function(e){var li=document.createElement('li');li.textContent=e;errors.appendChild(li);});if(d.status==='running'){window.setTimeout(poll,3000);}else{document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});}}).catch(function(e){msg.textContent=e.message;});}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(btn){btn.addEventListener('click',function(){var type=btn.dataset.type,label=type==='post'?<?php echo wp_json_encode( $t( 'усі опубліковані записи', 'all published posts' ) ); ?>:<?php echo wp_json_encode( $t( 'усі опубліковані сторінки', 'all published pages' ) ); ?>;if(!window.confirm(<?php echo wp_json_encode( $t( 'Запустити фоновий переклад: ', 'Start background translation for ' ) ); ?>+label+'?')){return;}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=true;});box.style.display='block';msg.textContent=<?php echo wp_json_encode( $t( 'Запускаємо чергу…', 'Starting queue…' ) ); ?>;call('ua_multilang_bulk_start',{type:type}).then(function(d){msg.textContent=d.message;poll();}).catch(function(e){msg.textContent=e.message;document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});});});});poll();})();</script>
			<hr><p><strong><?php echo esc_html( $t( 'Шорткод перемикача:', 'Switcher shortcode:' ) ); ?></strong> <code>[ua_multilang_switcher]</code></p>
		</div>
		<?php
	}

	private function central_project_data( $refresh = false ) {
		$cached = get_transient( 'ua_multilang_central_project' );
		$snapshot = get_option( 'ua_multilang_central_project_snapshot', array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang';
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$project = isset( $data['project'] ) && is_array( $data['project'] ) ? $data['project'] : array();
		if ( empty( $project['slug'] ) || 'ua-multilang' !== sanitize_title( $project['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( 'ua_multilang_central_project', $project, 10 * MINUTE_IN_SECONDS );
		update_option( 'ua_multilang_central_project_snapshot', $project, false );
		return $project;
	}

	private function central_service_data( $refresh = false ) {
		$locale = determine_locale();
		$cache_key = 'ua_multilang_central_service_' . md5( $locale );
		$snapshot_key = 'ua_multilang_central_service_snapshot_' . md5( $locale );
		$cached = get_transient( $cache_key );
		$snapshot = get_option( $snapshot_key, array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'locale' => $locale ), 'https://uaserver.pp.ua/wp-json/upb/v1/service' );
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['slug'] ) || 'ua-multilang' !== sanitize_title( $data['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( $cache_key, $data, 10 * MINUTE_IN_SECONDS );
		update_option( $snapshot_key, $data, false );
		return $data;
	}

	private function render_central_plan_items( $data ) {
		if ( is_string( $data ) ) {
			$decoded = json_decode( $data, true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
			else { return '' !== trim( $data ) ? '<li>' . esc_html( $data ) . '</li>' : ''; }
		}
		if ( ! is_array( $data ) || ! $data ) { return ''; }
		$html = '';
		foreach ( $data as $key => $value ) {
			$label = is_string( $key ) && ! is_numeric( $key ) ? sanitize_text_field( $key ) : '';
			if ( is_array( $value ) ) {
				$nested = $this->render_central_plan_items( $value );
				if ( $nested ) { $html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . '</strong>' : '' ) . '<ul>' . $nested . '</ul></li>'; }
			} elseif ( is_bool( $value ) ) {
				if ( $value ) { $html .= '<li>' . esc_html( $label ?: 'Так' ) . '</li>'; }
			} elseif ( null !== $value && '' !== (string) $value ) {
				$html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . ':</strong> ' : '' ) . esc_html( (string) $value ) . '</li>';
			}
		}
		return $html;
	}

	private function free_translation_limit( $project ) {
		$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
		foreach ( $plans as $plan ) {
			if ( 'free' === sanitize_key( $plan['type'] ?? '' ) ) {
				return $this->find_free_translation_limit( $plan['limits'] ?? array() );
			}
		}
		return 0;
	}

	private function free_translation_count( $exclude_post_id = 0 ) {
		$posts = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => array( 'publish', 'draft', 'private', 'pending' ),
			'numberposts' => -1,
			'fields' => 'ids',
			'meta_key' => self::META_KEY,
			'suppress_filters' => true,
		) );
		$used = 0;
		foreach ( (array) $posts as $post_id ) {
			if ( absint( $exclude_post_id ) === absint( $post_id ) ) { continue; }
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['content'] ) || ! empty( $data['title'] ) ) { $used++; }
		}
		return $used;
	}

	private function free_usage_summary( $project ) {
		$limit = $this->free_translation_limit( $project );
		$used = $this->free_translation_count();
		if ( $limit > 0 ) {
			return sprintf(
				'%1$d / %2$d · %3$s %4$d',
				$used,
				$limit,
				0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'залишилося:' : 'remaining:',
				max( 0, $limit - $used )
			);
		}
		return sprintf(
			0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'Створено перекладів: %d' : 'Translations created: %d',
			$used
		);
	}

	public function render_free_limit_notice() {
		$key = 'ua_multilang_free_limit_notice_' . get_current_user_id();
		if ( ! get_transient( $key ) ) { return; }
		delete_transient( $key );
		$project = $this->central_project_data();
		$target = ! empty( $project['product_page_url'] ) ? $project['product_page_url'] : '';
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$message = $uk
			? 'Безкоштовний ліміт перекладів вичерпано. Наявні переклади збережені; для додавання нових перейдіть на PRO.'
			: 'The Free translation limit has been reached. Existing translations are preserved; upgrade to PRO to add more.';
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message );
		if ( $target && wp_http_validate_url( $target ) ) {
			echo ' <a href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $uk ? 'Перейти до PRO' : 'Go to PRO' ) . '</a>';
		}
		echo '</p></div>';
	}


	private function find_free_translation_limit( $data ) {
		if ( is_string( $data ) ) { $decoded = json_decode( $data, true ); if ( is_array( $decoded ) ) { $data = $decoded; } }
		foreach ( (array) $data as $key => $value ) {
			$key_text = strtolower( (string) $key );
			if ( is_array( $value ) ) { $nested = $this->find_free_translation_limit( $value ); if ( $nested > 0 ) { return $nested; } continue; }
			if ( preg_match( '/translation|переклад|перекладів|translated|сторін|pages|posts|запис/i', $key_text ) ) {
				$number = is_numeric( $value ) ? (int) $value : ( preg_match( '/\\d+/', (string) $value, $m ) ? (int) $m[0] : 0 );
				if ( $number > 0 ) { return $number; }
			}
		}
		return 0;
	}

	public function filter_post_permalink( $url, $post ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post instanceof WP_Post || 'publish' !== $post->post_status ) { return $url; }
		if ( preg_match( '~/(?:en)/?$~', (string) $url ) ) { return $url; }
		return trailingslashit( $url ) . 'en/';
	}

	public function filter_term_permalink( $url, $term, $taxonomy ) {
		if ( 'en' !== $this->request_language || is_admin() || 'category' !== $taxonomy || ! $term instanceof WP_Term ) { return $url; }
		if ( preg_match( '~/(?:en)/?$~', (string) $url ) ) { return $url; }
		return trailingslashit( $url ) . 'en/';
	}

	public function translate_gettext_with_context( $translated, $text, $context, $domain ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $translated; }
		$map = $this->system_translation_map();
		if ( isset( $map[ $text ] ) ) { return $map[ $text ]; }
		if ( isset( $map[ $translated ] ) ) { return $map[ $translated ]; }
		return $translated;
	}

	public function translate_ngettext( $translation, $single, $plural, $number, $domain ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $translation; }
		$map = $this->system_translation_map();
		$key = 1 === (int) $number ? $single : $plural;
		if ( isset( $map[ $key ] ) ) { return $map[ $key ]; }
		if ( isset( $map[ $translation ] ) ) { return $map[ $translation ]; }
		return $translation;
	}

	public function filter_rendered_block_text( $content, $block ) {
		if ( 'en' !== $this->request_language || is_admin() || ! is_array( $block ) ) { return $content; }
		$map = $this->system_translation_map();
		if ( ! $map ) { return $content; }
		$block_name = isset( $block['blockName'] ) ? $block['blockName'] : '';
		if ( in_array( $block_name, array( 'core/heading', 'core/paragraph', 'core/button', 'core/quote', 'core/pullquote', 'core/list' ), true ) ) {
			foreach ( $map as $source => $target ) { $content = str_replace( $source, $target, $content ); }
		}
		return $content;
	}

	public function switcher_shortcode() {
		$uk_url = home_url( '/' );
		$en_url = '';
		if ( is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term && 'category' === $term->taxonomy ) {
				$uk_url = get_term_link( $term );
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_wp_error( $uk_url ) ) { $en_url = trailingslashit( $uk_url ) . 'en/'; }
			}
		} else {
			$post_id = get_queried_object_id();
			if ( ! $post_id && is_front_page() ) { $post_id = absint( get_option( 'page_on_front' ) ); }
			$post = $post_id ? get_post( $post_id ) : null;
			$data = $post_id ? $this->translation_for( $post_id ) : array();
			$uk_url = $post ? get_permalink( $post_id ) : home_url( '/' );
			if ( $post && in_array( $post->post_status, array( 'publish', 'private' ), true ) ) {
				$en_url = is_front_page() ? home_url( '/en/' ) : trailingslashit( $uk_url ) . 'en/';
			}
		}
		$settings = get_option( self::OPT_KEY, array() );
		$style = $settings['switcher_style'] ?? 'flag_label';
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		$uk_label = 'flags' === $style ? '🇺🇦' : ( 'codes' === $style ? 'UK' : '🇺🇦 Українська' );
		$en_label = 'flags' === $style ? '🇬🇧' : ( 'codes' === $style ? 'EN' : '🇬🇧 English' );
		if ( 'dropdown' === $style ) {
			$html = '<label class="ua-multilang-switcher-label"><span class="screen-reader-text">Language</span><select class="ua-multilang-switcher" onchange="if(this.value){window.location.href=this.value}">';
			$html .= '<option value="' . esc_url( $uk_url ) . '"' . selected( $current, 'uk', false ) . '>' . esc_html( $uk_label ) . '</option>';
			$html .= $en_url ? '<option value="' . esc_url( $en_url ) . '"' . selected( $current, 'en', false ) . '>' . esc_html( $en_label ) . '</option>' : '<option value="" disabled>🇬🇧 English — translation unavailable</option>';
			return $html . '</select></label>';
		}
		$html = '<nav class="ua-multilang-switcher" aria-label="Language">';
		$html .= '<a href="' . esc_url( $uk_url ) . '" hreflang="uk"' . ( 'uk' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $uk_label ) . '</a> ';
		$html .= $en_url ? '<a href="' . esc_url( $en_url ) . '" hreflang="en"' . ( 'en' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $en_label ) . '</a>' : '<span class="ua-multilang-language-unavailable" aria-disabled="true">' . esc_html( $en_label ) . '</span>';
		return $html . '</nav>';
	}

	public function render_language_sitemap() {
		if ( ! get_query_var( 'ua_multilang_sitemap' ) ) { return; }
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		$ids = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => 1000,
			'orderby' => 'ID',
			'order' => 'ASC',
			'fields' => 'ids',
			'no_found_rows' => true,
			'suppress_filters' => true,
		) );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( $ids as $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( empty( $data['content'] ) && empty( $data['title'] ) ) { continue; }
			$uk = get_permalink( $post_id );
			$en = trailingslashit( $uk ) . 'en/';
			$modified = get_post_field( 'post_modified_gmt', $post_id );
			echo "<url><loc>" . esc_xml( $en ) . "</loc>";
			if ( $modified && '0000-00-00 00:00:00' !== $modified ) {
				echo '<lastmod>' . esc_xml( gmdate( 'c', strtotime( $modified . ' GMT' ) ) ) . '</lastmod>';
			}
			echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
			echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
			echo "</url>\n";
		}
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$translation = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_array( $translation ) || empty( $translation['name'] ) ) { continue; }
				$uk = get_term_link( $term );
				if ( is_wp_error( $uk ) ) { continue; }
				$en = trailingslashit( $uk ) . 'en/';
				echo "<url><loc>" . esc_xml( $en ) . "</loc>";
				echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
				echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
				echo "</url>\n";
			}
		}
		echo "</urlset>";
		exit;
	}

	public function print_hreflang() {
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			if ( ! is_array( $data ) || empty( $data['name'] ) ) { return; }
			$uk = get_term_link( $term );
			if ( is_wp_error( $uk ) ) { return; }
			$en = trailingslashit( $uk ) . 'en/';
			echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
			return;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return; }
		$post_id = get_queried_object_id();
		$data = $this->translation_for( $post_id );
		if ( empty( $data['content'] ) && empty( $data['title'] ) ) { return; }
		$uk = get_permalink( $post_id );
		$en = trailingslashit( $uk ) . 'en/';
		echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
	}

	public function filter_seo_canonical( $canonical ) {
		if ( 'en' === $this->request_language && is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$url = get_term_link( $term );
				if ( ! is_wp_error( $url ) ) { return trailingslashit( $url ) . 'en/'; }
			}
		}
		if ( 'en' === $this->request_language && is_singular( array( 'post', 'page' ) ) ) {
			return trailingslashit( get_permalink( get_queried_object_id() ) ) . 'en/';
		}
		return $canonical;
	}


	public function filter_seo_title( $title ) {
		if ( 'en' !== $this->request_language ) { return $title; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $title; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_seo_description( $description ) {
		if ( 'en' !== $this->request_language ) { return $description; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['description'] ) ? wp_strip_all_tags( $data['description'] ) : $description;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $description; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $description;
	}

	public function disable_english_redirect( $redirect, $requested ) {
		return 'en' === $this->request_language ? false : $redirect;
	}


	public function auto_switcher_header() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'header' === $settings['switcher_position'] ) {
			echo '<div class="ua-multilang-auto ua-multilang-header">' . $this->switcher_shortcode() . '</div>';
		}
	}

	/**
	 * Move or inject the switcher for themes that omit WordPress header/menu hooks.
	 * The existing server-rendered switcher is reused where possible to avoid duplicates.
	 */
	public function auto_switcher_theme_fallback() {
		$settings = get_option( self::OPT_KEY, array() );
		$position = isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : 'shortcode';
		if ( ! in_array( $position, array( 'header', 'menu' ), true ) ) { return; }
		?>
		<div class="ua-multilang-auto ua-multilang-theme-fallback-source" style="display:none" aria-hidden="true"><?php echo $this->switcher_shortcode(); ?></div>
		<script id="ua-multilang-theme-fallback">
		(function(){
			function placeSwitcher(){
				var position=<?php echo wp_json_encode( $position ); ?>;
				var existing=document.querySelector('.ua-multilang-auto .ua-multilang-switcher, .ua-multilang-auto .ua-multilang-switcher-label, .ua-multilang-menu-item .ua-multilang-switcher, .ua-multilang-menu-item .ua-multilang-switcher-label');
				if(!existing){return;}
				if(position==='header'){
					var header=document.querySelector('.elementor-location-header, #masthead, .site-header, header[role="banner"], header');
					if(!header){return;}
					var target=header.querySelector('.header-inner, .site-header-inner, .container, .inside-header, .elementor-container')||header;
					var wrapper=existing.closest('.ua-multilang-auto')||existing.closest('.ua-multilang-menu-item');
					if(wrapper && wrapper.parentNode!==target){target.appendChild(wrapper); wrapper.style.display=''; wrapper.removeAttribute('aria-hidden');}
					return;
				}
				if(position==='menu' && !document.querySelector('.ua-multilang-menu-item')){
					var nav=document.querySelector('.elementor-location-header nav, #masthead nav, .site-header nav, header nav, nav');
					if(!nav){return;}
					var list=nav.querySelector('ul');
					if(list){
						var item=document.createElement('li'); item.className='menu-item ua-multilang-menu-item';
						item.appendChild(existing.cloneNode(true)); list.appendChild(item);
					}else{
						var fallback=document.createElement('div'); fallback.className='ua-multilang-auto ua-multilang-menu-fallback';
						fallback.appendChild(existing.cloneNode(true)); nav.appendChild(fallback);
					}
				}
			}
			if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',placeSwitcher);}else{placeSwitcher();}
		})();
		</script>
		<?php
	}

	public function auto_switcher_menu( $items, $args ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'menu' === $settings['switcher_position'] ) {
			$items .= '<li class="menu-item ua-multilang-menu-item">' . $this->switcher_shortcode() . '</li>';
		}
		return $items;
	}

	public function auto_switcher_widget( $index, $has_widgets ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'widget' === $settings['switcher_position'] ) {
			echo '<div class="widget ua-multilang-auto ua-multilang-widget">' . $this->switcher_shortcode() . '</div>';
		}
	}


	public function auto_detect_language_script() {
		if ( is_admin() ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$mode = isset( $settings['language_mode'] ) ? $settings['language_mode'] : ( ( ! isset( $settings['auto_detect'] ) || ! empty( $settings['auto_detect'] ) ) ? 'browser' : 'off' );
		if ( 'off' === $mode ) { return; }
		$post_id = get_queried_object_id();
		if ( is_front_page() ) {
			$uk_url = home_url( '/' ); $en_url = home_url( '/en/' );
		} elseif ( is_category() ) {
			$term_url = get_term_link( get_queried_object() );
			$uk_url = ! is_wp_error( $term_url ) ? $term_url : home_url( '/' );
			$en_url = trailingslashit( $uk_url ) . 'en/';
		} elseif ( is_singular() && $post_id ) {
			$uk_url = get_permalink( $post_id ); $en_url = trailingslashit( $uk_url ) . 'en/';
		} else {
			$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
			$uk_url = home_url( $uri ); $en_url = $uk_url;
		}
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		?>
		<script id="ua-multilang-language-detection">
		(function(){
			var cookieName='ua_multilang_lang';
			function readCookie(){var m=document.cookie.match(new RegExp('(?:^|; )'+cookieName+'=([^;]*)'));return m?decodeURIComponent(m[1]):'';}
			function saveChoice(lang){document.cookie=cookieName+'='+encodeURIComponent(lang)+'; path=/; max-age=2592000; SameSite=Lax';}
			document.addEventListener('click',function(event){var link=event.target.closest?event.target.closest('.ua-multilang-switcher a[hreflang]'):null;if(link){saveChoice(link.getAttribute('hreflang'));}});
			var select=document.querySelector('.ua-multilang-switcher-label select');if(select){select.addEventListener('change',function(){saveChoice(this.value.indexOf('/en/')!==-1?'en':'uk');},true);}
			var saved=readCookie();if(saved==='uk'||saved==='en'){return;}
			if(/bot|crawler|spider|slurp|googlebot|bingbot/i.test(navigator.userAgent)){return;}
			var mode=<?php echo wp_json_encode( $mode ); ?>;
			var browser=(navigator.languages&&navigator.languages.length?navigator.languages[0]:navigator.language||'uk').toLowerCase();
			var preferred=mode==='uk'?'uk':(mode==='en'?'en':(browser.indexOf('en')===0?'en':(browser.indexOf('uk')===0?'uk':'uk')));
			if(mode==='browser_region'&&browser.indexOf('en')!==0&&browser.indexOf('uk')!==0){var zone='';try{zone=Intl.DateTimeFormat().resolvedOptions().timeZone||'';}catch(e){}preferred=zone==='Europe/Kyiv'?'uk':'en';}
			var current=<?php echo wp_json_encode( $current ); ?>;
			var target=preferred==='en'?<?php echo wp_json_encode( $en_url ); ?>:<?php echo wp_json_encode( $uk_url ); ?>;
			saveChoice(preferred);if(preferred!==current){window.location.replace(target);}
		})();
		</script>
		<script id="ua-multilang-persistent-choice">
		(function(){
			function saveChoice(lang){document.cookie='ua_multilang_lang='+encodeURIComponent(lang)+'; path=/; max-age=2592000; SameSite=Lax';}
			document.addEventListener('click',function(event){var link=event.target.closest?event.target.closest('.ua-multilang-switcher a[hreflang]'):null;if(link){saveChoice(link.getAttribute('hreflang'));}});
			var select=document.querySelector('.ua-multilang-switcher-label select');if(select){select.addEventListener('change',function(){saveChoice(this.value.indexOf('/en/')!==-1?'en':'uk');},true);}
		})();
		</script>
		<?php
	}
	public function print_custom_css() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! empty( $settings['custom_css'] ) ) {
			echo "<style id=\"ua-multilang-custom-css\">" . wp_strip_all_tags( $settings['custom_css'] ) . "</style>\n";
		}
	}

	private function current_domain() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = strtolower( preg_replace( '/^www\\./i', '', $host ) );
		return sanitize_text_field( $host );
	}

	private function is_local_site() {
		$host = $this->current_domain();
		return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true )
			|| '.local' === substr( $host, -6 )
			|| '.test' === substr( $host, -5 )
			|| '.localhost' === substr( $host, -10 );
	}

	public function license_status( $force = false ) {
		// PayBox whitelist grants PRO to both FREE and PRO archives.
		// Do not cache: whitelist changes must be reflected on the next request.
		if ( $this->is_local_site() ) { return array( 'valid' => true, 'status' => 'localhost', 'environment' => 'local' ); }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'domain' => $this->current_domain() ), 'https://uaserver.pp.ua/wp-json/upb/v1/status' );
		$response = wp_remote_get( $url, array( 'timeout' => 15, 'redirection' => 3, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		$result = array( 'valid' => false, 'status' => 'unavailable', 'environment' => '' );
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) ) {
				$result = array(
					'valid' => ! empty( $data['premium'] ) || ! empty( $data['valid'] ),
					'status' => sanitize_key( $data['state'] ?? $data['status'] ?? 'unknown' ),
					'environment' => sanitize_key( $data['environment'] ?? '' ),
					'expires' => absint( $data['expires'] ?? 0 ),
					'days_left' => absint( $data['days_left'] ?? 0 ),
				);
			}
		}
		return $result;
	}

	public function is_pro( $default = false ) {
		$license = $this->license_status( true );
		return ! empty( $license['valid'] );
	}


	public function schedule_auto_translation( $post_id, $post, $update ) {
		if ( ! is_object( $post ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) || 'publish' !== $post->post_status ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		if ( empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		if ( ! wp_next_scheduled( 'ua_multilang_auto_translate', array( (int) $post_id ) ) ) {
			wp_schedule_single_event( time() + 20, 'ua_multilang_auto_translate', array( (int) $post_id ) );
		}
	}

	public function run_auto_translation( $post_id ) {
		$post = get_post( absint( $post_id ) );
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		$source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$existing = $this->translation_for( $post->ID );
		if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) { return; }
		if ( ! empty( $existing['source_hash'] ) && hash_equals( $existing['source_hash'], $source_hash ) && ! empty( $existing['content'] ) ) { return; }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			update_post_meta( $post->ID, '_ua_multilang_auto_error', sanitize_text_field( $translated->get_error_message() ) );
			return;
		}
		$translated['status'] = 'auto';
		$translated['source_hash'] = $source_hash;
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post->ID, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		delete_post_meta( $post->ID, '_ua_multilang_auto_error' );
	}

	public function ajax_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад доступний у PRO. Перевірте активацію домену через PayBox.' ), 403 ); }
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		if ( ! in_array( $type, array( 'post', 'page' ), true ) ) { wp_send_json_error( array( 'message' => 'Невідомий тип матеріалів.' ), 400 ); }
		$active = get_option( 'ua_multilang_bulk_queue', array() );
		if ( is_array( $active ) && isset( $active['status'] ) && 'running' === $active['status'] ) { wp_send_json_error( array( 'message' => 'Інша черга перекладу вже виконується.' ), 409 ); }
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true, 'suppress_filters' => true ) );
		$queue = array(); $skipped = 0;
		foreach ( $posts as $id ) {
			$translation = $this->translation_for( $id );
			$source = get_post( $id );
			if ( ! $source ) { $skipped++; continue; }
			$hash = hash( 'sha256', $source->post_title . "\n" . $source->post_excerpt . "\n" . $source->post_content );
			if ( ! empty( $translation['status'] ) && in_array( $translation['status'], array( 'manual', 'needs_review' ), true ) ) { $skipped++; continue; }
			if ( ! empty( $translation['content'] ) && ! empty( $translation['source_hash'] ) && hash_equals( $translation['source_hash'], $hash ) ) { $skipped++; continue; }
			$queue[] = (int) $id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'type' => $type, 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'failed' => 0, 'skipped' => $skipped, 'current' => 0, 'errors' => array(), 'started' => current_time( 'mysql' ) );
		update_option( 'ua_multilang_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу створено. До перекладу: ' . count( $queue ) . '. Сторінка може бути закрита — черга зберігається на сайті.' : 'Усі матеріали вже перекладені або мають ручний переклад.', 'total' => count( $queue ) ) );
	}

	public function ajax_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Масовий переклад виконується у фоновому режимі.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Масовий переклад завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_bulk_worker() {
		if ( get_transient( 'ua_multilang_bulk_worker_lock' ) ) { return; }
		set_transient( 'ua_multilang_bulk_worker_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_bulk_worker_lock' );
			return;
		}
		$id = (int) array_shift( $state['ids'] );
		$state['current'] = $id;
		update_option( 'ua_multilang_bulk_queue', $state, false );
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			$state['failed']++;
			$state['errors'][] = 'Матеріал #' . $id . ': не знайдено або він більше не опублікований.';
		} else {
			$existing = $this->translation_for( $id );
			if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) {
				$state['skipped']++;
			} else {
				$translated = $this->request_translation( $post );
				if ( is_wp_error( $translated ) ) {
					$state['failed']++;
					$state['errors'][] = '#' . $id . ' ' . wp_strip_all_tags( $translated->get_error_message() );
				} else {
					$translated['status'] = 'auto';
					$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
					$translated['updated'] = current_time( 'mysql' );
					update_post_meta( $id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
					delete_post_meta( $id, '_ua_multilang_auto_error' );
				}
			}
		}
		$state['processed']++;
		$state['current'] = 0;
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_bulk_worker_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_bulk_worker' ); }
	}

	private function request_translation( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'ua_multilang_invalid_post', 'Запис не знайдено.' );
		}
		$endpoint = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang/translate';
		$response = wp_safe_remote_post( $endpoint, array(
			'timeout' => 120,
			'redirection' => 0,
			'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ),
			'body' => array(
				'domain' => $this->current_domain(),
				'title' => $post->post_title,
				'excerpt' => $post->post_excerpt,
				'content' => $post->post_content,
			),
		) );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'ua_multilang_ai_connection', 'Не вдалося з’єднатися з центральним AI-сервісом UA Project Manager: ' . $response->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$translated = isset( $data['translation'] ) && is_array( $data['translation'] ) ? $data['translation'] : array();
		if ( $code < 200 || $code >= 300 || empty( $translated['title'] ) || empty( $translated['content'] ) ) {
			$message = ! empty( $data['message'] ) ? sanitize_text_field( $data['message'] ) : 'Центральний AI-сервіс не повернув коректний переклад.';
			return new WP_Error( 'ua_multilang_ai_invalid', $message );
		}
		return array(
			'title' => sanitize_text_field( $translated['title'] ),
			'excerpt' => isset( $translated['excerpt'] ) ? sanitize_textarea_field( $translated['excerpt'] ) : '',
			'content' => wp_kses_post( $translated['content'] ),
		);
	}


	public function ajax_generate_translation() {
		check_ajax_referer( 'ua_multilang_generate', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this content.', 'ua-multilang' ) ), 403 );
		}
		if ( ! $this->is_pro() ) {
			wp_send_json_error( array( 'message' => 'Функція доступна лише у PRO. Перевірте доступ у UA Project Manager.' ), 403 );
		}
		$post = get_post( $post_id );
		if ( ! $post ) { wp_send_json_error( array( 'message' => __( 'Content not found.', 'ua-multilang' ) ), 404 ); }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			wp_send_json_error( array( 'message' => $translated->get_error_message() ), 502 );
		}
		$translated['status'] = 'manual';
		$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		wp_send_json_success( $translated );
	}




	public function translate_admin_strings( $translated, $original, $domain ) {
		if ( ! is_admin() && 'en' === $this->request_language ) {
			$map = $this->system_translation_map();
			if ( isset( $map[ $original ] ) ) { return $map[ $original ]; }
			if ( isset( $map[ $translated ] ) ) { return $map[ $translated ]; }
			return $translated;
		}
		if ( ! is_admin() || 'ua-multilang' !== $domain || 0 !== strpos( strtolower( (string) get_locale() ), 'uk' ) ) { return $translated; }
		$map = array(
			'UA Multilang — English version' => 'UA Multilang — англійська версія',
			'The English version is stored with this post. No duplicate WordPress page or post is created.' => 'Англійська версія зберігається разом із цим записом. Дублікат сторінки або запису WordPress не створюється.',
			'English title' => 'Заголовок англійською',
			'English excerpt' => 'Короткий опис англійською',
			'English content' => 'Вміст англійською',
			'Translation saved: %s' => 'Переклад збережено: %s',
			'No English translation saved yet.' => 'Англійський переклад ще не збережено.',
			'Generate with AI (PRO)' => 'Створити переклад за допомогою AI (PRO)',
			'Generating…' => 'Створення перекладу…',
			'Generated. Update the post to save the translation.' => 'Переклад створено. Оновіть запис, щоб зберегти його.',
			'You are not allowed to edit this content.' => 'Недостатньо прав для редагування цього вмісту.',
			'Content not found.' => 'Вміст не знайдено.',
			'Language' => 'Мова',
			'Settings' => 'Налаштування',
			'WordPress tools, plugins and hosting solutions.' => 'Інструменти WordPress, плагіни та хостинг.',
		);
		return isset( $map[ $original ] ) ? $map[ $original ] : $translated;
	}

	public function admin_footer_ad() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! function_exists( 'get_current_screen' ) ) { return; }
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, 'ua-multilang' ) ) { return; }

		$headers = array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang-Admin-Promo/' . UA_MULTILANG_VERSION );
		$config_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/project-config/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$config = array();
		if ( ! is_wp_error( $config_response ) && 200 === (int) wp_remote_retrieve_response_code( $config_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $config_response ), true );
			if ( is_array( $decoded ) ) { $config = $decoded; }
		}

		$ad_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/ad/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$ad = array();
		if ( ! is_wp_error( $ad_response ) && 200 === (int) wp_remote_retrieve_response_code( $ad_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $ad_response ), true );
			if ( is_array( $decoded ) ) { $ad = $decoded; }
		}

		$ad_html = ! empty( $ad['active'] ) && ! empty( $ad['html'] ) ? wp_kses_post( (string) $ad['html'] ) : '';
		$banner_html = ! empty( $config['project_banner_html'] ) ? wp_kses_post( (string) $config['project_banner_html'] ) : '';
		$projects_url = ! empty( $config['all_projects_url'] ) ? esc_url( $config['all_projects_url'] ) : 'https://uaserver.pp.ua/projects/';
		echo '<div class="ua-multilang-admin-promo" style="box-sizing:border-box;margin:18px 20px 24px 0;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:8px;text-align:center;">';
		if ( '' !== trim( $ad_html ) ) { echo '<div class="ua-multilang-admin-ad">' . $ad_html . '</div>'; }
		if ( '' !== trim( $banner_html ) ) { echo '<div class="ua-multilang-admin-banner" style="margin-top:10px;">' . $banner_html . '</div>'; }
		if ( $projects_url ) { echo '<p style="margin:10px 0 0;"><a href="' . esc_url( $projects_url ) . '" target="_blank" rel="noopener noreferrer">Усі наші проєкти →</a></p>'; }
		echo '</div>';
	}

	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=ua-multilang' ) ) . '">' . esc_html__( 'Settings', 'ua-multilang' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}


}

register_activation_hook( __FILE__, array( 'UA_Multilang', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'UA_Multilang', 'deactivate' ) );
UA_Multilang::instance();

/**
 * GitHub Releases updater. Uses the UAServer plugin-update flow.
 */
final class UA_Multilang_GitHub_Updater {
	const REPO = 'portallcomua/UA-multilang';
	const CACHE = 'ua_multilang_latest_release';
	const PLUGIN = 'UA-Multilang/UA-Multilang.php';
	private static $cache = null;

	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'native_update' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'inject_update' ) );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'inject_update' ), 20 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_action( 'load-plugins.php', array( __CLASS__, 'refresh_plugins_screen' ), 1 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_package_directory' ), 10, 4 );
	}

	private static function release() {
		if ( is_array( self::$cache ) ) { return self::$cache; }
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && ! empty( $cached['tag_name'] ) ) {
			self::$cache = $cached;
			return $cached;
		}
		$url = 'https://api.github.com/repos/' . self::REPO . '/releases/latest';
		$args = array(
			'timeout' => 20,
			'redirection' => 3,
			'headers' => array(
				'Accept' => 'application/vnd.github+json',
				'User-Agent' => 'UA-Multilang-WordPress-Updater',
				'X-GitHub-Api-Version' => '2022-11-28',
			),
		);
		$response = wp_remote_get( $url, $args );
		$data = array();
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
		}
		// Fallback: GitHub's public release page may still work when API rate limits are reached.
		if ( empty( $data['tag_name'] ) ) {
			$page = wp_remote_get( 'https://github.com/' . self::REPO . '/releases/latest', array(
				'timeout' => 20,
				'redirection' => 5,
				'headers' => array( 'Accept' => 'text/html', 'User-Agent' => 'UA-Multilang-WordPress-Updater' ),
			) );
			if ( ! is_wp_error( $page ) && 200 === (int) wp_remote_retrieve_response_code( $page ) ) {
				$html = (string) wp_remote_retrieve_body( $page );
				$repo_q = preg_quote( self::REPO, '~' );
				if ( preg_match( '~/' . $repo_q . '/releases/tag/([^"?#/<>]+)~i', $html, $match ) ) {
					$tag = rawurldecode( html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' ) );
					$version = ltrim( $tag, 'vV' );
					if ( preg_match( '/^\d+(?:\.\d+){1,3}(?:[-+][a-zA-Z0-9.-]+)?$/', $version ) ) {
						$encoded_tag = rawurlencode( $tag );
						$data = array(
							'tag_name' => $tag,
							'html_url' => 'https://github.com/' . self::REPO . '/releases/tag/' . $encoded_tag,
							'zipball_url' => 'https://github.com/' . self::REPO . '/archive/refs/tags/' . $encoded_tag . '.zip',
							'assets' => array(
								array(
									'name' => 'ua-multilang-free.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-free.zip',
								),
								array(
									'name' => 'ua-multilang-pro.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-pro.zip',
								),
							),
						);
					}
				}
			}
		}
		if ( empty( $data['tag_name'] ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return array();
		}
		self::$cache = $data;
		set_transient( self::CACHE, $data, 15 * MINUTE_IN_SECONDS );
		return $data;
	}
	private static function version( $release ) {
		return isset( $release['tag_name'] ) ? ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' ) : '';
	}

	private static function package( $release ) {
		$asset_name = ( defined( 'UA_MULTILANG_EDITION' ) && 'free' === UA_MULTILANG_EDITION )
			? 'ua-multilang-free.zip'
			: 'ua-multilang-pro.zip';
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( ! empty( $asset['name'] ) && $asset_name === strtolower( $asset['name'] ) && ! empty( $asset['browser_download_url'] ) ) {
					return esc_url_raw( $asset['browser_download_url'] );
				}
			}
		}
		return '';
	}

	private static function update_object( $plugin, $release ) {
		$version = self::version( $release );
		$package = self::package( $release );
		if ( ! $version || ! $package ) { return false; }
		return (object) array(
			'id' => 'https://github.com/' . self::REPO,
			'slug' => 'ua-multilang',
			'plugin' => $plugin,
			'new_version' => $version,
			'url' => ! empty( $release['html_url'] ) ? esc_url_raw( $release['html_url'] ) : 'https://github.com/' . self::REPO . '/releases/latest',
			'package' => $package,
			'tested' => get_bloginfo( 'version' ),
		);
	}

	public static function native_update( $update, $plugin_data, $plugin_file, $locales = array() ) {
		$uri = isset( $plugin_data['UpdateURI'] ) ? $plugin_data['UpdateURI'] : ( isset( $plugin_data['Update URI'] ) ? $plugin_data['Update URI'] : '' );
		if ( ! $uri || false === strpos( $uri, 'github.com/' . self::REPO ) ) { return $update; }
		$release = self::release();
		$remote = self::version( $release );
		$local = isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : UA_MULTILANG_VERSION;
		if ( ! $remote || ! version_compare( $remote, $local, '>' ) ) { return $update; }
		return self::update_object( $plugin_file, $release ) ?: $update;
	}

	public static function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) { return $transient; }
		$release = self::release();
		$remote = self::version( $release );
		if ( ! $remote || ! version_compare( $remote, UA_MULTILANG_VERSION, '>' ) ) { return $transient; }
		$update = self::update_object( self::PLUGIN, $release );
		if ( $update ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) { $transient->response = array(); }
			$transient->response[ self::PLUGIN ] = $update;
		}
		return $transient;
	}

	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ua-multilang' !== $args->slug ) { return $result; }
		$release = self::release();
		if ( ! $release ) { return $result; }
		return (object) array(
			'name' => 'UA Multilang',
			'slug' => 'ua-multilang',
			'version' => self::version( $release ),
			'author' => '<a href="https://uaserver.pp.ua/">UAServer</a>',
			'homepage' => 'https://github.com/' . self::REPO,
			'download_link' => self::package( $release ),
			'sections' => array( 'description' => 'Two language versions for WordPress without duplicate posts.', 'changelog' => isset( $release['body'] ) ? wp_kses_post( $release['body'] ) : '' ),
		);
	}

	public static function refresh_plugins_screen() {
		if ( ! current_user_can( 'update_plugins' ) ) { return; }
		delete_transient( self::CACHE );
		if ( function_exists( 'wp_update_plugins' ) ) { wp_update_plugins(); }
	}

	public static function fix_package_directory( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( empty( $hook_extra['plugin'] ) || self::PLUGIN !== $hook_extra['plugin'] ) { return $source; }
		$expected = trailingslashit( $remote_source ) . 'UA-Multilang/';
		if ( is_dir( $expected ) ) { return $expected; }
		return $source;
	}
}
add_action( 'plugins_loaded', array( 'UA_Multilang_GitHub_Updater', 'init' ), 30 );
, 'index.php?ua_multilang_sitemap=1', 'top' );
		add_rewrite_rule( '^en/?
	}

	public function query_vars( $vars ) {
		$vars[] = 'ua_multilang_lang';
		$vars[] = 'ua_multilang_sitemap';
		$vars[] = 'ua_multilang_path';
		return $vars;
	}

	public function resolve_language_request( $vars ) {
		if ( empty( $vars['ua_multilang_lang'] ) || 'en' !== $vars['ua_multilang_lang'] || empty( $vars['ua_multilang_path'] ) ) {
			return $vars;
		}

		$path = trim( sanitize_text_field( wp_unslash( $vars['ua_multilang_path'] ) ), '/' );
		$source_url = home_url( '/' . trailingslashit( $path ) );
		$post_id = url_to_postid( $source_url );
		$post = $post_id ? get_post( $post_id ) : get_page_by_path( $path, OBJECT, array( 'page', 'post' ) );

		// Resolve translated category archives before returning a 404.
		if ( ! $post ) {
			$segments = explode( '/', trim( $path, '/' ) );
			$slug = sanitize_title( end( $segments ) );
			$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
			if ( $term && ! is_wp_error( $term ) ) {
				$term_url = get_term_link( $term );
				$term_path = ! is_wp_error( $term_url ) ? trim( (string) wp_parse_url( $term_url, PHP_URL_PATH ), '/' ) : '';
				$requested_path = trim( (string) wp_parse_url( home_url( '/' . $path . '/' ), PHP_URL_PATH ), '/' );
				$term_data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( $term_path === $requested_path && is_array( $term_data ) && ! empty( $term_data['name'] ) ) {
					$this->request_language = 'en';
					unset( $vars['ua_multilang_path'] );
					$vars['cat'] = (int) $term->term_id;
					$vars['ua_multilang_lang'] = 'en';
					return $vars;
				}
			}
			return array( 'error' => '404' );
		}

		if ( 'publish' !== $post->post_status ) {
			return $vars;
		}

		$translations = get_post_meta( $post->ID, self::META_KEY, true );
		if ( ! is_array( $translations ) || empty( $translations['en']['content'] ) ) {
			// Never serve the Ukrainian source as English or create duplicate-language pages.
			return array( 'error' => '404' );
		}

		$this->request_language = 'en';
		unset( $vars['ua_multilang_path'] );
		if ( 'page' === $post->post_type ) {
			$vars['page_id'] = (int) $post->ID;
		} else {
			$vars['p'] = (int) $post->ID;
		}
		$vars['ua_multilang_lang'] = 'en';
		return $vars;
	}

	public function capture_language( $query ) {
		if ( ! is_admin() && $query->is_main_query() && 'en' === get_query_var( 'ua_multilang_lang' ) ) {
			$this->request_language = 'en';
		}
	}

	private function translation_for( $post_id ) {
		$data = get_post_meta( $post_id, self::META_KEY, true );
		return ( is_array( $data ) && isset( $data['en'] ) && is_array( $data['en'] ) ) ? $data['en'] : array();
	}

	public function filter_title( $title, $post_id = 0 ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post_id ) {
			return $title;
		}
		$data = $this->translation_for( $post_id );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_content( $content ) {
		if ( 'en' !== $this->request_language || is_admin() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		$data = $this->translation_for( $post_id );
		return isset( $data['content'] ) && '' !== $data['content'] ? wp_kses_post( $data['content'] ) : $content;
	}

	public function filter_excerpt( $excerpt, $post ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post instanceof WP_Post ) {
			return $excerpt;
		}
		$data = $this->translation_for( $post->ID );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $excerpt;
	}


	/**
	 * Category translations and a small site-wide manual dictionary.
	 */
	public function filter_archive_title( $title ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $title; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
	}

	public function filter_archive_description( $description ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $description; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['description'] ) ? wp_kses_post( $data['description'] ) : $description;
	}

	public function category_add_fields() {
		?>
		<div class="form-field"><label for="ua_multilang_term_en_name">English category name</label><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value=""><p class="description">An English archive is enabled when this field is filled.</p></div>
		<div class="form-field"><label for="ua_multilang_term_en_description">English category description</label><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"></textarea></div>
		<?php
	}

	public function category_edit_fields( $term ) {
		$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
		$data = is_array( $data ) ? $data : array();
		?>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_name">English category name</label></th><td><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value="<?php echo esc_attr( $data['name'] ?? '' ); ?>"></td></tr>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_description">English category description</label></th><td><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"><?php echo esc_textarea( $data['description'] ?? '' ); ?></textarea></td></tr>
		<?php
	}

	public function save_category_translation( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['ua_multilang_term_en_name'] ) ) { return; }
		$name = sanitize_text_field( wp_unslash( $_POST['ua_multilang_term_en_name'] ) );
		$description = isset( $_POST['ua_multilang_term_en_description'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_term_en_description'] ) ) : '';
		update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $name, 'description' => $description, 'status' => 'manual', 'updated' => current_time( 'mysql' ) ) );
		if ( '' === $name && $this->is_pro() ) { wp_schedule_single_event( time() + 5, 'ua_multilang_translate_category', array( (int) $term_id ) ); }
	}

	private function system_translation_map() {
		$settings = get_option( self::OPT_KEY, array() );
		$raw = (string) ( $settings['system_dictionary'] ?? '' );
		$map = array();
		foreach ( preg_split( '/\\r\\n|\\r|\\n/', $raw ) as $line ) {
			$parts = explode( '|', $line, 2 );
			if ( 2 === count( $parts ) && '' !== trim( $parts[0] ) && '' !== trim( $parts[1] ) ) {
				$map[ trim( wp_strip_all_tags( $parts[0] ) ) ] = trim( wp_strip_all_tags( $parts[1] ) );
			}
		}
		return $map;
	}

	public function filter_date_i18n( $date, $format, $timestamp, $gmt ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $date; }
		$months = array(
			'Січня' => 'January', 'Січень' => 'January', 'Лютого' => 'February', 'Лютий' => 'February',
			'Березня' => 'March', 'Березень' => 'March', 'Квітня' => 'April', 'Квітень' => 'April',
			'Травня' => 'May', 'Травень' => 'May', 'Червня' => 'June', 'Червень' => 'June',
			'Липня' => 'July', 'Липень' => 'July', 'Серпня' => 'August', 'Серпень' => 'August',
			'Вересня' => 'September', 'Вересень' => 'September', 'Жовтня' => 'October', 'Жовтень' => 'October',
			'Листопада' => 'November', 'Листопад' => 'November', 'Грудня' => 'December', 'Грудень' => 'December',
		);
		return str_replace( array_keys( $months ), array_values( $months ), $date );
	}

	public function filter_system_text( $text ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $text; }
		$key = trim( wp_strip_all_tags( (string) $text ) );
		$map = $this->system_translation_map();
		return isset( $map[ $key ] ) ? str_replace( $key, $map[ $key ], $text ) : $text;
	}

	public function filter_site_name( $name ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $name; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : $name;
	}

	public function filter_custom_logo( $html ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $html; }
		$settings = get_option( self::OPT_KEY, array() );
		$logo = ! empty( $settings['site_logo_en'] ) ? esc_url( $settings['site_logo_en'] ) : '';
		if ( ! $logo ) { return $html; }
		$alt = ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : get_bloginfo( 'name' );
		return '<a href="' . esc_url( home_url( '/' ) ) . '" class="custom-logo-link" rel="home"><img src="' . $logo . '" class="custom-logo" alt="' . esc_attr( $alt ) . '" decoding="async" /></a>';
	}

	public function filter_site_description( $description ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $description; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_description_en'] ) ? $settings['site_description_en'] : $description;
	}

	public function filter_login_url( $login_url, $redirect, $force_reauth ) {
		if ( 'en' !== $this->request_language || empty( $redirect ) ) { return $login_url; }
		$redirect = esc_url_raw( $redirect );
		$post_id = url_to_postid( $redirect );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) {
				$redirect = trailingslashit( get_permalink( $post_id ) ) . 'en/';
			}
		} else {
			$path = trim( (string) wp_parse_url( $redirect, PHP_URL_PATH ), '/' );
			$parts = explode( '/', $path );
			$term = get_term_by( 'slug', sanitize_title( end( $parts ) ), 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				$term_url = get_term_link( $term );
				if ( is_array( $data ) && ! empty( $data['name'] ) && ! is_wp_error( $term_url ) ) {
					$redirect = trailingslashit( $term_url ) . 'en/';
				}
			}
		}
		return add_query_arg( 'redirect_to', $redirect, remove_query_arg( 'redirect_to', $login_url ) );
	}

	public function translate_menu_link( $atts, $item, $args, $depth ) {
		if ( 'en' !== $this->request_language || empty( $atts['href'] ) ) { return $atts; }
		$url = $atts['href'];
		$query = array();
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		foreach ( array( 'redirect', 'redirect_to' ) as $redirect_key ) {
			if ( empty( $query[ $redirect_key ] ) ) { continue; }
			$redirect_url = esc_url_raw( $query[ $redirect_key ] );
			$source_redirect = preg_replace( '~/en/?$~', '/', $redirect_url );
			$redirect_post_id = url_to_postid( $source_redirect );
			if ( $redirect_post_id ) {
				$redirect_translation = $this->translation_for( $redirect_post_id );
				if ( ! empty( $redirect_translation['title'] ) || ! empty( $redirect_translation['content'] ) ) {
					$query[ $redirect_key ] = trailingslashit( get_permalink( $redirect_post_id ) ) . 'en/';
					$url = add_query_arg( $query, remove_query_arg( array( 'redirect', 'redirect_to' ), $url ) );
					$atts['href'] = $url;
				}
			}
		}
		$slug_path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( '' === $slug_path || preg_match( '~(^|/)en/?$~', $slug_path ) ) { return $atts; }
		$segments = explode( '/', $slug_path );
		$slug = sanitize_title( end( $segments ) );
		$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
		if ( $term && ! is_wp_error( $term ) ) {
			$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
			return $atts;
		}
		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
		}
		return $atts;
	}

	public function schedule_comment_translation( $comment_id, $comment_approved, $commentdata ) {
		if ( $this->is_pro() && 1 === (int) $comment_approved ) {
			wp_schedule_single_event( time() + 10, 'ua_multilang_translate_comment', array( (int) $comment_id ) );
		}
	}

	public function run_comment_translation( $comment_id ) {
		if ( ! $this->is_pro() ) { return; }
		$comment = get_comment( $comment_id );
		if ( ! $comment || '' === trim( (string) $comment->comment_content ) || get_comment_meta( $comment_id, '_ua_multilang_comment_en', true ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => 'Website comment', 'post_excerpt' => '', 'post_content' => $comment->comment_content, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['content'] ) ) { update_comment_meta( $comment_id, '_ua_multilang_comment_en', wp_kses_post( $result['content'] ) ); }
	}

	public function filter_comment_text( $text, $comment = null, $args = array() ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $comment instanceof WP_Comment ) { return $text; }
		$translated = get_comment_meta( $comment->comment_ID, '_ua_multilang_comment_en', true );
		return $translated ? $translated : $text;
	}

	public function run_category_translation( $term_id ) {
		if ( ! $this->is_pro() ) { return; }
		$term = get_term( $term_id, 'category' );
		if ( ! $term || is_wp_error( $term ) ) { return; }
		$existing = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $existing ) && ! empty( $existing['name'] ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => $term->name, 'post_excerpt' => $term->description, 'post_content' => $term->description ? $term->description : $term->name, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['title'] ) ) {
			update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $result['title'], 'description' => $result['content'], 'status' => 'auto', 'updated' => current_time( 'mysql' ) ) );
		}
	}

	public function ajax_category_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад категорій доступний у PRO.' ), 403 ); }
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) ) { wp_send_json_error( array( 'message' => $terms->get_error_message() ), 500 ); }
		$queue = array();
		foreach ( $terms as $term_id ) {
			$data = get_term_meta( $term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { continue; }
			$queue[] = (int) $term_id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => array() );
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_category_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу перекладу категорій запущено.' : 'Усі категорії вже мають англійські назви.', 'total' => count( $queue ) ) );
	}

	public function ajax_category_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Переклад категорій виконується у фоні.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Переклад категорій завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_category_bulk_worker() {
		if ( get_transient( 'ua_multilang_category_bulk_lock' ) ) { return; }
		set_transient( 'ua_multilang_category_bulk_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_category_bulk_lock' );
			return;
		}
		$term_id = (int) array_shift( $state['ids'] );
		$before = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		$this->run_category_translation( $term_id );
		$after = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $after ) && ! empty( $after['name'] ) && ( ! is_array( $before ) || empty( $before['name'] ) ) ) {
			$state['processed']++;
		} else {
			$state['failed']++;
			$state['errors'][] = 'Категорія #' . $term_id . ': переклад не створено або сервіс повернув порожню відповідь.';
		}
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_category_bulk_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_category_bulk_worker' ); }
	}

	public function add_translation_status_column( $columns ) {
		$columns['ua_multilang_translation'] = 'EN';
		return $columns;
	}

	public function render_translation_status_column( $column, $post_id ) {
		if ( 'ua_multilang_translation' !== $column ) { return; }
		$post = get_post( $post_id );
		if ( ! $post ) { echo '—'; return; }
		$data = $this->translation_for( $post_id );
		if ( empty( $data['title'] ) && empty( $data['content'] ) ) {
			echo '<span style="color:#b32d2e" title="English translation missing">✕</span>';
			return;
		}
		$hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		if ( 'needs_review' === ( $data['status'] ?? '' ) || ( ! empty( $data['source_hash'] ) && $data['source_hash'] !== $hash ) ) {
			echo '<span style="color:#996800" title="Translation needs review">!</span>';
			return;
		}
		echo '<span style="color:#16803c" title="English translation available">✓</span>';
	}

	public function add_meta_box() {
		foreach ( array( 'post', 'page' ) as $type ) {
			add_meta_box( 'ua-multilang-box', __( 'UA Multilang — English version', 'ua-multilang' ), array( $this, 'render_meta_box' ), $type, 'normal', 'high' );
		}
	}

	public function render_meta_box( $post ) {
		$data = $this->translation_for( $post->ID );
		wp_nonce_field( 'ua_multilang_save_' . $post->ID, 'ua_multilang_nonce' );
		?>
		<div class="ua-multilang-editor">
			<p><?php esc_html_e( 'The English version is stored with this post. No duplicate WordPress page or post is created.', 'ua-multilang' ); ?></p>
			<p><label for="ua_multilang_title"><strong><?php esc_html_e( 'English title', 'ua-multilang' ); ?></strong></label></p>
			<input class="widefat" id="ua_multilang_title" name="ua_multilang_title" type="text" value="<?php echo esc_attr( isset( $data['title'] ) ? $data['title'] : '' ); ?>">
			<p><label for="ua_multilang_excerpt"><strong><?php esc_html_e( 'English excerpt', 'ua-multilang' ); ?></strong></label></p>
			<textarea class="widefat" rows="3" id="ua_multilang_excerpt" name="ua_multilang_excerpt"><?php echo esc_textarea( isset( $data['excerpt'] ) ? $data['excerpt'] : '' ); ?></textarea>
			<p><strong><?php esc_html_e( 'English content', 'ua-multilang' ); ?></strong></p>
			<?php
			wp_editor(
				isset( $data['content'] ) ? $data['content'] : '',
				'ua_multilang_content',
				array( 'textarea_name' => 'ua_multilang_content', 'textarea_rows' => 12, 'media_buttons' => false )
			);
			?>
			<p class="description">
				<?php
				if ( ! empty( $data['updated'] ) ) {
					printf( esc_html__( 'Translation saved: %s', 'ua-multilang' ), esc_html( $data['updated'] ) );
				} else {
					esc_html_e( 'No English translation saved yet.', 'ua-multilang' );
				}
				?>
			</p>
			<p><button type="button" class="button" id="ua-multilang-generate" data-post="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Generate with AI (PRO)', 'ua-multilang' ); ?></button> <span id="ua-multilang-generate-status" aria-live="polite"></span></p>
		</div>
		<script>
		(function(){
			var button=document.getElementById('ua-multilang-generate');
			if(!button || button.dataset.bound){return;} button.dataset.bound='1';
			button.addEventListener('click',function(){
				var status=document.getElementById('ua-multilang-generate-status');
				button.disabled=true; status.textContent=<?php echo wp_json_encode( __( 'Generating…', 'ua-multilang' ) ); ?>;
				var body=new URLSearchParams({action:'ua_multilang_generate',post_id:button.dataset.post,nonce:<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_generate' ) ); ?>});
				fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()})
					.then(function(r){return r.json();}).then(function(r){
						if(!r.success){throw new Error(r.data && r.data.message ? r.data.message : 'Generation failed');}
						document.getElementById('ua_multilang_title').value=r.data.title||'';
						document.getElementById('ua_multilang_excerpt').value=r.data.excerpt||'';
						if(window.tinymce && tinymce.get('ua_multilang_content')){tinymce.get('ua_multilang_content').setContent(r.data.content||'');}
						else{document.getElementById('ua_multilang_content').value=r.data.content||'';}
						status.textContent=<?php echo wp_json_encode( __( 'Generated. Update the post to save the translation.', 'ua-multilang' ) ); ?>;
					}).catch(function(e){status.textContent=e.message;}).finally(function(){button.disabled=false;});
			});
		})();
		</script>
		<?php
	}

	public function save_translation( $post_id, $post ) {
		if ( ! isset( $_POST['ua_multilang_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ua_multilang_nonce'] ) ), 'ua_multilang_save_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		$old = $this->translation_for( $post_id );
		$title = isset( $_POST['ua_multilang_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ua_multilang_title'] ) ) : '';
		$excerpt = isset( $_POST['ua_multilang_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ua_multilang_excerpt'] ) ) : '';
		$content = isset( $_POST['ua_multilang_content'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_content'] ) ) : '';
		$has_new_translation = ( '' !== $title || '' !== $content );
		$had_translation = ( ! empty( $old['title'] ) || ! empty( $old['content'] ) );
		if ( $has_new_translation && ! $had_translation && ! $this->is_pro() ) {
			$project = $this->central_project_data();
			$limit = $this->free_translation_limit( $project );
			$used = $this->free_translation_count();
			if ( $limit > 0 && $used >= $limit ) {
				set_transient( 'ua_multilang_free_limit_notice_' . get_current_user_id(), 1, 2 * MINUTE_IN_SECONDS );
				return;
			}
		}
		$current_source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$same_translation = isset( $old['title'], $old['excerpt'], $old['content'] )
			&& $old['title'] === $title && $old['excerpt'] === $excerpt && $old['content'] === $content;
		$was_auto = ! empty( $old['status'] ) && 'auto' === $old['status'] && $same_translation;
		$data = array(
			'title' => $title,
			'excerpt' => $excerpt,
			'content' => $content,
			'status' => $was_auto ? 'auto' : ( ( $title || $content ) ? 'manual' : 'empty' ),
			'source_hash' => $was_auto && ! empty( $old['source_hash'] ) ? $old['source_hash'] : $current_source_hash,
			'updated' => $was_auto && ! empty( $old['updated'] ) ? $old['updated'] : current_time( 'mysql' ),
		);
		if ( ! $was_auto && ! empty( $old['source_hash'] ) && $old['source_hash'] !== $current_source_hash && ! empty( $old['content'] ) ) {
			$data['status'] = 'needs_review';
		}
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $data, 'schema' => 1 ) );
	}

	public function admin_menu() {
		add_options_page( 'UA Multilang', 'UA Multilang', 'manage_options', 'ua-multilang', array( $this, 'settings_page' ) );
	}

	public function register_settings() {
		register_setting( 'ua_multilang_settings_group', self::OPT_KEY, array( $this, 'sanitize_settings' ) );
	}

	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'switcher_style' => isset( $input['switcher_style'] ) && in_array( $input['switcher_style'], array( 'flags', 'dropdown', 'codes', 'flag_label' ), true ) ? $input['switcher_style'] : 'flag_label',
			'switcher_position' => isset( $input['switcher_position'] ) && in_array( $input['switcher_position'], array( 'shortcode', 'menu', 'header', 'widget' ), true ) ? $input['switcher_position'] : 'shortcode',
			'language_mode' => isset( $input['language_mode'] ) && in_array( $input['language_mode'], array( 'off', 'browser', 'browser_region', 'uk', 'en' ), true ) ? $input['language_mode'] : 'browser',
			'auto_detect' => ( ! isset( $input['language_mode'] ) || 'off' !== $input['language_mode'] ) ? 1 : 0,
			'auto_translate' => isset( $input['auto_translate'] ) ? 1 : 0,
			'custom_css' => isset( $input['custom_css'] ) ? sanitize_textarea_field( $input['custom_css'] ) : '',
			'site_name_en' => isset( $input['site_name_en'] ) ? sanitize_text_field( $input['site_name_en'] ) : '',
			'site_description_en' => isset( $input['site_description_en'] ) ? sanitize_text_field( $input['site_description_en'] ) : '',
			'site_logo_en' => isset( $input['site_logo_en'] ) ? esc_url_raw( $input['site_logo_en'] ) : '',
			'system_dictionary' => isset( $input['system_dictionary'] ) ? sanitize_textarea_field( $input['system_dictionary'] ) : '',
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$t = static function( $ua, $en ) use ( $uk ) { return $uk ? $ua : $en; };
		$project = $this->central_project_data();
		$service = $this->central_service_data();
		$license = $this->license_status( true );
		?>
		<div class="wrap">
			<h1>UA Multilang</h1>
			<?php if ( $project ) : ?>
				<section class="ua-multilang-plan" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px;margin:16px 0">
					<h2><?php echo esc_html( $project['name'] ?? 'UA Multilang' ); ?></h2>
					<?php
					$description = trim( strip_shortcodes( (string) ( $project['product_description'] ?? '' ) ) );
					if ( '' === $description ) { $description = (string) ( $project['promo_short'] ?? '' ); }
					if ( '' === trim( $description ) ) { $description = (string) ( $project['description'] ?? '' ); }
					if ( '' !== trim( $description ) ) {
						echo '<div class="ua-multilang-product-description">' . wp_kses_post( wpautop( strip_shortcodes( $description ) ) ) . '</div>';
					}
					$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
					if ( $plans ) {
						echo '<div class="ua-multilang-plans" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px">';
						foreach ( $plans as $plan ) {
							$type = sanitize_key( $plan['type'] ?? '' );
							if ( ! in_array( $type, array( 'free', 'pro' ), true ) ) { continue; }
							echo '<div class="ua-multilang-plan ua-multilang-plan--' . esc_attr( $type ) . '" style="border:1px solid #dcdcde;border-radius:6px;padding:14px">';
							echo '<h3>' . esc_html( strtoupper( $type ) ) . '</h3>';
							if ( ! empty( $plan['name'] ) ) { echo '<strong>' . esc_html( $plan['name'] ) . '</strong>'; }
							if ( ! empty( $plan['description'] ) ) { echo wpautop( esc_html( $plan['description'] ) ); }
							$features = $this->render_central_plan_items( $plan['features'] ?? array() );
						$limits = $this->render_central_plan_items( $plan['limits'] ?? array() );
							if ( $features ) { echo '<h4>' . esc_html( $t( 'Можливості', 'Features' ) ) . '</h4><ul>' . $features . '</ul>'; }
							if ( $limits ) { echo '<h4>' . esc_html( $t( 'Обмеження', 'Limitations' ) ) . '</h4><ul>' . $limits . '</ul>'; }
							echo '</div>';
						}
						echo '</div>';
					} else {
						foreach ( array( 'free_benefits' => 'FREE', 'pro_benefits' => 'PRO' ) as $key => $label ) {
							if ( ! empty( $project[ $key ] ) ) { echo '<h3>' . esc_html( $label ) . '</h3>' . wpautop( esc_html( $project[ $key ] ) ); }
						}
					}
					$usage = $this->free_usage_summary( $project );
					if ( $usage && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-free-usage"><strong>' . esc_html( $t( 'Використання FREE:', 'FREE usage:' ) ) . '</strong> ' . esc_html( $usage ) . '</p>'; }
					$price = ! empty( $service['price'] ) ? (string) $service['price'] : '';
					if ( '' === $price ) {
						foreach ( $plans as $plan ) {
							if ( 'pro' === sanitize_key( $plan['type'] ?? '' ) && ! empty( $plan['price'] ) ) {
								$price = number_format_i18n( (float) $plan['price'], 2 ) . ' ' . sanitize_text_field( $plan['currency'] ?? 'UAH' );
								break;
							}
						}
					}
					if ( $price && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-pro-price"><strong>' . esc_html( $t( 'Ціна PRO:', 'PRO price:' ) ) . '</strong> ' . esc_html( $price ) . '</p>'; }
					// Use Freemius checkout first; product page is only a fallback.
					$target = ! empty( $service['checkout_url'] ) ? $service['checkout_url'] : ( ! empty( $service['url'] ) ? $service['url'] : ( $project['product_page_url'] ?? '' ) );
					if ( ! empty( $license['valid'] ) ) {
						$status_label = 'whitelist' === ( $license['environment'] ?? '' )
							? $t( 'PRO активовано через білий список PayBox', 'PRO activated by PayBox whitelist' )
							: $t( 'PRO активовано', 'PRO activated' );
						echo '<p class="ua-multilang-license-status" style="color:#16803c;font-weight:600;">' . esc_html( $status_label ) . '</p>';
					} elseif ( ! empty( $service['enabled'] ) && $target && wp_http_validate_url( $target ) ) {
						echo '<p><a class="button button-primary" href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $t( 'Перейти до PRO', 'Go to PRO' ) ) . '</a></p>';
					} else {
						echo '<p class="ua-multilang-license-status">' . esc_html( $t( 'Статус: FREE. Перевірка оплати тимчасово недоступна.', 'Status: FREE. Payment verification is temporarily unavailable.' ) ) . '</p>';
					}
					?>
				</section>
			<?php else : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $t( 'Не вдалося отримати дані UA Multilang із центрального UA Project Manager. Перевірте доступність проєкту ua-multilang на uaserver.pp.ua.', 'Could not load UA Multilang data from the central UA Project Manager. Check that the ua-multilang project is available on uaserver.pp.ua.' ) ); ?></p></div>
			<?php endif; ?>

			<h2><?php echo esc_html( $t( 'Налаштування перемикача мов', 'Language switcher settings' ) ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'ua_multilang_settings_group' ); ?>
				<table class="form-table">
					<tr><th scope="row"><label for="uaal-style"><?php echo esc_html( $t( 'Вигляд перемикача', 'Switcher appearance' ) ); ?></label></th><td>
						<select id="uaal-style" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_style]">
							<option value="flags" <?php selected( $settings['switcher_style'] ?? '', 'flags' ); ?>>🇺🇦 🇬🇧</option>
							<option value="dropdown" <?php selected( $settings['switcher_style'] ?? '', 'dropdown' ); ?>><?php echo esc_html( $t( 'Випадаючий список', 'Dropdown' ) ); ?></option>
							<option value="codes" <?php selected( $settings['switcher_style'] ?? '', 'codes' ); ?>>UK | EN</option>
							<option value="flag_label" <?php selected( $settings['switcher_style'] ?? 'flag_label', 'flag_label' ); ?>>🇺🇦 Українська | 🇬🇧 English</option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-position"><?php echo esc_html( $t( 'Розташування перемикача', 'Switcher position' ) ); ?></label></th><td>
						<select id="uaal-position" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_position]">
							<option value="shortcode" <?php selected( $settings['switcher_position'] ?? 'shortcode', 'shortcode' ); ?>><?php echo esc_html( $t( 'Лише шорткод', 'Shortcode only' ) ); ?></option>
							<option value="menu" <?php selected( $settings['switcher_position'] ?? '', 'menu' ); ?>><?php echo esc_html( $t( 'Меню навігації', 'Navigation menu' ) ); ?></option>
							<option value="header" <?php selected( $settings['switcher_position'] ?? '', 'header' ); ?>><?php echo esc_html( $t( 'Область шапки', 'Header area' ) ); ?></option>
							<option value="widget" <?php selected( $settings['switcher_position'] ?? '', 'widget' ); ?>><?php echo esc_html( $t( 'Область віджетів', 'Widget area' ) ); ?></option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-language-mode"><?php echo esc_html( $t( 'Автоматичний вибір мови', 'Automatic language selection' ) ); ?></label></th><td><select id="uaal-language-mode" name="<?php echo esc_attr( self::OPT_KEY ); ?>[language_mode]"><option value="browser" <?php selected( $settings['language_mode'] ?? 'browser', 'browser' ); ?>><?php echo esc_html( $t( 'За мовою браузера / пристрою', 'Browser / device language' ) ); ?></option><option value="browser_region" <?php selected( $settings['language_mode'] ?? '', 'browser_region' ); ?>><?php echo esc_html( $t( 'Мова браузера + регіональний часовий пояс', 'Browser language + regional time zone' ) ); ?></option><option value="uk" <?php selected( $settings['language_mode'] ?? '', 'uk' ); ?>><?php echo esc_html( $t( 'Завжди українська (якщо є переклад)', 'Always Ukrainian (when translation exists)' ) ); ?></option><option value="en" <?php selected( $settings['language_mode'] ?? '', 'en' ); ?>><?php echo esc_html( $t( 'Завжди англійська (якщо є переклад)', 'Always English (when translation exists)' ) ); ?></option><option value="off" <?php selected( $settings['language_mode'] ?? '', 'off' ); ?>><?php echo esc_html( $t( 'Вимкнено', 'Disabled' ) ); ?></option></select><p class="description"><?php echo esc_html( $t( 'Ручний вибір у перемикачі має пріоритет і зберігається 30 днів. Регіон визначається приблизно за часовим поясом, без запиту GPS-доступу.', 'A manual switcher choice takes priority and is remembered for 30 days. Region is estimated from the time zone; no GPS permission is requested.' ) ); ?></p></td></tr>
					<tr><th scope="row"><?php echo esc_html( $t( 'Автоматичний переклад', 'Automatic translation' ) ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT_KEY ); ?>[auto_translate]" value="1" <?php checked( ! empty( $settings['auto_translate'] ) ); ?>> <?php echo esc_html( $t( 'Автоматично створювати або оновлювати англійську версію після збереження запису (PRO).', 'Automatically create or refresh the English version after saving a post (PRO).' ) ); ?></label></td></tr>
					<tr><th scope="row"><label for="uaal-css"><?php echo esc_html( $t( 'Власний CSS', 'Custom CSS' ) ); ?></label></th><td><textarea id="uaal-css" class="large-text code" rows="5" name="<?php echo esc_attr( self::OPT_KEY ); ?>[custom_css]"><?php echo esc_textarea( $settings['custom_css'] ?? '' ); ?></textarea></td></tr>
					<tr><th scope="row"><label for="uaal-site-name-en"><?php echo esc_html( $t( 'Назва сайту англійською', 'English site name' ) ); ?></label></th><td><input class="regular-text" id="uaal-site-name-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_name_en]" value="<?php echo esc_attr( $settings['site_name_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-desc-en"><?php echo esc_html( $t( 'Опис сайту англійською', 'English site tagline' ) ); ?></label></th><td><input class="large-text" id="uaal-site-desc-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_description_en]" value="<?php echo esc_attr( $settings['site_description_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-logo-en"><?php echo esc_html( $t( 'URL логотипа англійської версії', 'English logo URL' ) ); ?></label></th><td><input class="large-text" type="url" id="uaal-site-logo-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_logo_en]" value="<?php echo esc_attr( $settings['site_logo_en'] ?? '' ); ?>"><p class="description"><?php echo esc_html( $t( 'Необов’язково. Вставте URL окремого логотипа для англійської версії.', 'Optional. Enter the URL of a separate logo for the English version.' ) ); ?></p></td></tr>
					<tr><th scope="row"><label for="uaal-dictionary"><?php echo esc_html( $t( 'Системні переклади, меню та віджети', 'System, menu and widget translations' ) ); ?></label></th><td><textarea class="large-text code" rows="8" id="uaal-dictionary" name="<?php echo esc_attr( self::OPT_KEY ); ?>[system_dictionary]"><?php echo esc_textarea( $settings['system_dictionary'] ?? '' ); ?></textarea><p class="description"><?php echo esc_html( $t( 'Один рядок: Український текст | English text. Наприклад: Останні новини | Latest news. Застосовується до назв меню та заголовків віджетів.', 'One line per mapping: Ukrainian text | English text. Example: Останні новини | Latest news. Applies to menu labels and widget titles.' ) ); ?></p></td></tr>
				</table>
				<?php submit_button( $t( 'Зберегти налаштування', 'Save settings' ) ); ?>
			</form>
			<hr>
			<h2><?php echo esc_html( $t( 'Масовий переклад', 'Bulk translation' ) ); ?></h2>
			<p><?php echo esc_html( $t( 'Запустіть переклад усіх опублікованих матеріалів відповідного типу. Уже готові актуальні та вручну відредаговані переклади не перезаписуються.', 'Translate all published content of the selected type. Current translations and manually edited translations are never overwritten.' ) ); ?></p>
			<p><button type="button" class="button button-primary ua-multilang-bulk-start" data-type="post"><?php echo esc_html( $t( 'Перекласти всі записи', 'Translate all posts' ) ); ?></button> <button type="button" class="button button-primary ua-multilang-bulk-start" data-type="page"><?php echo esc_html( $t( 'Перекласти всі сторінки', 'Translate all pages' ) ); ?></button></p>
			<p><button type="button" class="button button-secondary" id="ua-multilang-category-bulk"><?php echo esc_html( $t( 'Перекласти всі категорії (PRO)', 'Translate all categories (PRO)' ) ); ?></button> <span id="ua-multilang-category-status" aria-live="polite"></span></p>
			<script>(function(){var b=document.getElementById('ua-multilang-category-bulk'),s=document.getElementById('ua-multilang-category-status');if(!b||b.dataset.bound){return;}b.dataset.bound='1';var nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action){var p=new URLSearchParams({action:action,nonce:nonce});return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_category_bulk_status').then(function(d){s.textContent=d.message+' '+d.processed+'/'+d.total+'; errors: '+d.failed;if(d.status==='running'){window.setTimeout(poll,3000);}else{b.disabled=false;}}).catch(function(e){s.textContent=e.message;b.disabled=false;});}b.addEventListener('click',function(){if(!window.confirm('Запустити фоновий переклад усіх категорій без наявного англійського перекладу?')){return;}b.disabled=true;s.textContent='Запуск черги…';call('ua_multilang_category_bulk_start').then(function(d){s.textContent=d.message;poll();}).catch(function(e){s.textContent=e.message;b.disabled=false;});});})();</script>
			<div id="ua-multilang-bulk-status" class="notice notice-info inline" style="display:none;padding:10px 14px;max-width:760px"><p class="ua-multilang-bulk-message"></p><div style="height:10px;background:#dcdcde;border-radius:8px;overflow:hidden"><div class="ua-multilang-bulk-bar" style="height:10px;width:0;background:#2271b1"></div></div><p class="ua-multilang-bulk-details"></p><ul class="ua-multilang-bulk-errors"></ul></div>
			<script>(function(){var box=document.getElementById('ua-multilang-bulk-status');if(!box||box.dataset.bound){return;}box.dataset.bound='1';var msg=box.querySelector('.ua-multilang-bulk-message'),details=box.querySelector('.ua-multilang-bulk-details'),bar=box.querySelector('.ua-multilang-bulk-bar'),errors=box.querySelector('.ua-multilang-bulk-errors'),nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action,data){var p=new URLSearchParams(Object.assign({action:action,nonce:nonce},data||{}));return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_bulk_status').then(function(d){box.style.display='block';msg.textContent=d.message;var pct=d.total?Math.round((d.processed/d.total)*100):100;bar.style.width=pct+'%';details.textContent=d.processed+' / '+d.total+' · '+<?php echo wp_json_encode( $t( 'пропущено', 'skipped' ) ); ?>+': '+d.skipped+' · '+<?php echo wp_json_encode( $t( 'помилок', 'errors' ) ); ?>+': '+d.failed;errors.innerHTML='';(d.errors||[]).slice(-5).forEach(function(e){var li=document.createElement('li');li.textContent=e;errors.appendChild(li);});if(d.status==='running'){window.setTimeout(poll,3000);}else{document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});}}).catch(function(e){msg.textContent=e.message;});}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(btn){btn.addEventListener('click',function(){var type=btn.dataset.type,label=type==='post'?<?php echo wp_json_encode( $t( 'усі опубліковані записи', 'all published posts' ) ); ?>:<?php echo wp_json_encode( $t( 'усі опубліковані сторінки', 'all published pages' ) ); ?>;if(!window.confirm(<?php echo wp_json_encode( $t( 'Запустити фоновий переклад: ', 'Start background translation for ' ) ); ?>+label+'?')){return;}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=true;});box.style.display='block';msg.textContent=<?php echo wp_json_encode( $t( 'Запускаємо чергу…', 'Starting queue…' ) ); ?>;call('ua_multilang_bulk_start',{type:type}).then(function(d){msg.textContent=d.message;poll();}).catch(function(e){msg.textContent=e.message;document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});});});});poll();})();</script>
			<hr><p><strong><?php echo esc_html( $t( 'Шорткод перемикача:', 'Switcher shortcode:' ) ); ?></strong> <code>[ua_multilang_switcher]</code></p>
		</div>
		<?php
	}

	private function central_project_data( $refresh = false ) {
		$cached = get_transient( 'ua_multilang_central_project' );
		$snapshot = get_option( 'ua_multilang_central_project_snapshot', array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang';
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$project = isset( $data['project'] ) && is_array( $data['project'] ) ? $data['project'] : array();
		if ( empty( $project['slug'] ) || 'ua-multilang' !== sanitize_title( $project['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( 'ua_multilang_central_project', $project, 10 * MINUTE_IN_SECONDS );
		update_option( 'ua_multilang_central_project_snapshot', $project, false );
		return $project;
	}

	private function central_service_data( $refresh = false ) {
		$locale = determine_locale();
		$cache_key = 'ua_multilang_central_service_' . md5( $locale );
		$snapshot_key = 'ua_multilang_central_service_snapshot_' . md5( $locale );
		$cached = get_transient( $cache_key );
		$snapshot = get_option( $snapshot_key, array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'locale' => $locale ), 'https://uaserver.pp.ua/wp-json/upb/v1/service' );
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['slug'] ) || 'ua-multilang' !== sanitize_title( $data['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( $cache_key, $data, 10 * MINUTE_IN_SECONDS );
		update_option( $snapshot_key, $data, false );
		return $data;
	}

	private function render_central_plan_items( $data ) {
		if ( is_string( $data ) ) {
			$decoded = json_decode( $data, true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
			else { return '' !== trim( $data ) ? '<li>' . esc_html( $data ) . '</li>' : ''; }
		}
		if ( ! is_array( $data ) || ! $data ) { return ''; }
		$html = '';
		foreach ( $data as $key => $value ) {
			$label = is_string( $key ) && ! is_numeric( $key ) ? sanitize_text_field( $key ) : '';
			if ( is_array( $value ) ) {
				$nested = $this->render_central_plan_items( $value );
				if ( $nested ) { $html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . '</strong>' : '' ) . '<ul>' . $nested . '</ul></li>'; }
			} elseif ( is_bool( $value ) ) {
				if ( $value ) { $html .= '<li>' . esc_html( $label ?: 'Так' ) . '</li>'; }
			} elseif ( null !== $value && '' !== (string) $value ) {
				$html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . ':</strong> ' : '' ) . esc_html( (string) $value ) . '</li>';
			}
		}
		return $html;
	}

	private function free_translation_limit( $project ) {
		$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
		foreach ( $plans as $plan ) {
			if ( 'free' === sanitize_key( $plan['type'] ?? '' ) ) {
				return $this->find_free_translation_limit( $plan['limits'] ?? array() );
			}
		}
		return 0;
	}

	private function free_translation_count( $exclude_post_id = 0 ) {
		$posts = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => array( 'publish', 'draft', 'private', 'pending' ),
			'numberposts' => -1,
			'fields' => 'ids',
			'meta_key' => self::META_KEY,
			'suppress_filters' => true,
		) );
		$used = 0;
		foreach ( (array) $posts as $post_id ) {
			if ( absint( $exclude_post_id ) === absint( $post_id ) ) { continue; }
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['content'] ) || ! empty( $data['title'] ) ) { $used++; }
		}
		return $used;
	}

	private function free_usage_summary( $project ) {
		$limit = $this->free_translation_limit( $project );
		$used = $this->free_translation_count();
		if ( $limit > 0 ) {
			return sprintf(
				'%1$d / %2$d · %3$s %4$d',
				$used,
				$limit,
				0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'залишилося:' : 'remaining:',
				max( 0, $limit - $used )
			);
		}
		return sprintf(
			0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'Створено перекладів: %d' : 'Translations created: %d',
			$used
		);
	}

	public function render_free_limit_notice() {
		$key = 'ua_multilang_free_limit_notice_' . get_current_user_id();
		if ( ! get_transient( $key ) ) { return; }
		delete_transient( $key );
		$project = $this->central_project_data();
		$target = ! empty( $project['product_page_url'] ) ? $project['product_page_url'] : '';
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$message = $uk
			? 'Безкоштовний ліміт перекладів вичерпано. Наявні переклади збережені; для додавання нових перейдіть на PRO.'
			: 'The Free translation limit has been reached. Existing translations are preserved; upgrade to PRO to add more.';
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message );
		if ( $target && wp_http_validate_url( $target ) ) {
			echo ' <a href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $uk ? 'Перейти до PRO' : 'Go to PRO' ) . '</a>';
		}
		echo '</p></div>';
	}


	private function find_free_translation_limit( $data ) {
		if ( is_string( $data ) ) { $decoded = json_decode( $data, true ); if ( is_array( $decoded ) ) { $data = $decoded; } }
		foreach ( (array) $data as $key => $value ) {
			$key_text = strtolower( (string) $key );
			if ( is_array( $value ) ) { $nested = $this->find_free_translation_limit( $value ); if ( $nested > 0 ) { return $nested; } continue; }
			if ( preg_match( '/translation|переклад|перекладів|translated|сторін|pages|posts|запис/i', $key_text ) ) {
				$number = is_numeric( $value ) ? (int) $value : ( preg_match( '/\\d+/', (string) $value, $m ) ? (int) $m[0] : 0 );
				if ( $number > 0 ) { return $number; }
			}
		}
		return 0;
	}

	public function switcher_shortcode() {
		$uk_url = home_url( '/' );
		$en_url = '';
		if ( is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term && 'category' === $term->taxonomy ) {
				$uk_url = get_term_link( $term );
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_wp_error( $uk_url ) && is_array( $data ) && ! empty( $data['name'] ) ) {
					$en_url = trailingslashit( $uk_url ) . 'en/';
				}
			}
		} else {
			$post_id = get_queried_object_id();
			if ( ! $post_id && is_front_page() ) { $post_id = absint( get_option( 'page_on_front' ) ); }
			$post = $post_id ? get_post( $post_id ) : null;
			$data = $post_id ? $this->translation_for( $post_id ) : array();
			$uk_url = $post ? get_permalink( $post_id ) : home_url( '/' );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) { $en_url = trailingslashit( $uk_url ) . 'en/'; }
		}
		$settings = get_option( self::OPT_KEY, array() );
		$style = $settings['switcher_style'] ?? 'flag_label';
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		$uk_label = 'flags' === $style ? '🇺🇦' : ( 'codes' === $style ? 'UK' : '🇺🇦 Українська' );
		$en_label = 'flags' === $style ? '🇬🇧' : ( 'codes' === $style ? 'EN' : '🇬🇧 English' );
		if ( 'dropdown' === $style ) {
			$html = '<label class="ua-multilang-switcher-label"><span class="screen-reader-text">Language</span><select class="ua-multilang-switcher" onchange="if(this.value){window.location.href=this.value}">';
			$html .= '<option value="' . esc_url( $uk_url ) . '"' . selected( $current, 'uk', false ) . '>' . esc_html( $uk_label ) . '</option>';
			$html .= $en_url ? '<option value="' . esc_url( $en_url ) . '"' . selected( $current, 'en', false ) . '>' . esc_html( $en_label ) . '</option>' : '<option value="" disabled>🇬🇧 English — translation unavailable</option>';
			return $html . '</select></label>';
		}
		$html = '<nav class="ua-multilang-switcher" aria-label="Language">';
		$html .= '<a href="' . esc_url( $uk_url ) . '" hreflang="uk"' . ( 'uk' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $uk_label ) . '</a> ';
		$html .= $en_url ? '<a href="' . esc_url( $en_url ) . '" hreflang="en"' . ( 'en' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $en_label ) . '</a>' : '<span class="ua-multilang-language-unavailable" aria-disabled="true">' . esc_html( $en_label ) . '</span>';
		return $html . '</nav>';
	}

	public function render_language_sitemap() {
		if ( ! get_query_var( 'ua_multilang_sitemap' ) ) { return; }
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		$ids = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => 1000,
			'orderby' => 'ID',
			'order' => 'ASC',
			'fields' => 'ids',
			'no_found_rows' => true,
			'suppress_filters' => true,
		) );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( $ids as $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( empty( $data['content'] ) && empty( $data['title'] ) ) { continue; }
			$uk = get_permalink( $post_id );
			$en = trailingslashit( $uk ) . 'en/';
			$modified = get_post_field( 'post_modified_gmt', $post_id );
			echo "<url><loc>" . esc_xml( $en ) . "</loc>";
			if ( $modified && '0000-00-00 00:00:00' !== $modified ) {
				echo '<lastmod>' . esc_xml( gmdate( 'c', strtotime( $modified . ' GMT' ) ) ) . '</lastmod>';
			}
			echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
			echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
			echo "</url>\n";
		}
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$translation = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_array( $translation ) || empty( $translation['name'] ) ) { continue; }
				$uk = get_term_link( $term );
				if ( is_wp_error( $uk ) ) { continue; }
				$en = trailingslashit( $uk ) . 'en/';
				echo "<url><loc>" . esc_xml( $en ) . "</loc>";
				echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
				echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
				echo "</url>\n";
			}
		}
		echo "</urlset>";
		exit;
	}

	public function print_hreflang() {
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			if ( ! is_array( $data ) || empty( $data['name'] ) ) { return; }
			$uk = get_term_link( $term );
			if ( is_wp_error( $uk ) ) { return; }
			$en = trailingslashit( $uk ) . 'en/';
			echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
			return;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return; }
		$post_id = get_queried_object_id();
		$data = $this->translation_for( $post_id );
		if ( empty( $data['content'] ) && empty( $data['title'] ) ) { return; }
		$uk = get_permalink( $post_id );
		$en = trailingslashit( $uk ) . 'en/';
		echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
	}

	public function filter_seo_canonical( $canonical ) {
		if ( 'en' === $this->request_language && is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$url = get_term_link( $term );
				if ( ! is_wp_error( $url ) ) { return trailingslashit( $url ) . 'en/'; }
			}
		}
		if ( 'en' === $this->request_language && is_singular( array( 'post', 'page' ) ) ) {
			return trailingslashit( get_permalink( get_queried_object_id() ) ) . 'en/';
		}
		return $canonical;
	}


	public function filter_seo_title( $title ) {
		if ( 'en' !== $this->request_language ) { return $title; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $title; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_seo_description( $description ) {
		if ( 'en' !== $this->request_language ) { return $description; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['description'] ) ? wp_strip_all_tags( $data['description'] ) : $description;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $description; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $description;
	}

	public function disable_english_redirect( $redirect, $requested ) {
		return 'en' === $this->request_language ? false : $redirect;
	}


	public function auto_switcher_header() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'header' === $settings['switcher_position'] ) {
			echo '<div class="ua-multilang-auto ua-multilang-header">' . $this->switcher_shortcode() . '</div>';
		}
	}

	/**
	 * Move or inject the switcher for themes that omit WordPress header/menu hooks.
	 * The existing server-rendered switcher is reused where possible to avoid duplicates.
	 */
	public function auto_switcher_theme_fallback() {
		$settings = get_option( self::OPT_KEY, array() );
		$position = isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : 'shortcode';
		if ( ! in_array( $position, array( 'header', 'menu' ), true ) ) { return; }
		?>
		<div class="ua-multilang-auto ua-multilang-theme-fallback-source" style="display:none" aria-hidden="true"><?php echo $this->switcher_shortcode(); ?></div>
		<script id="ua-multilang-theme-fallback">
		(function(){
			function placeSwitcher(){
				var position=<?php echo wp_json_encode( $position ); ?>;
				var existing=document.querySelector('.ua-multilang-auto .ua-multilang-switcher, .ua-multilang-auto .ua-multilang-switcher-label, .ua-multilang-menu-item .ua-multilang-switcher, .ua-multilang-menu-item .ua-multilang-switcher-label');
				if(!existing){return;}
				if(position==='header'){
					var header=document.querySelector('.elementor-location-header, #masthead, .site-header, header[role="banner"], header');
					if(!header){return;}
					var target=header.querySelector('.header-inner, .site-header-inner, .container, .inside-header, .elementor-container')||header;
					var wrapper=existing.closest('.ua-multilang-auto')||existing.closest('.ua-multilang-menu-item');
					if(wrapper && wrapper.parentNode!==target){target.appendChild(wrapper); wrapper.style.display=''; wrapper.removeAttribute('aria-hidden');}
					return;
				}
				if(position==='menu' && !document.querySelector('.ua-multilang-menu-item')){
					var nav=document.querySelector('.elementor-location-header nav, #masthead nav, .site-header nav, header nav, nav');
					if(!nav){return;}
					var list=nav.querySelector('ul');
					if(list){
						var item=document.createElement('li'); item.className='menu-item ua-multilang-menu-item';
						item.appendChild(existing.cloneNode(true)); list.appendChild(item);
					}else{
						var fallback=document.createElement('div'); fallback.className='ua-multilang-auto ua-multilang-menu-fallback';
						fallback.appendChild(existing.cloneNode(true)); nav.appendChild(fallback);
					}
				}
			}
			if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',placeSwitcher);}else{placeSwitcher();}
		})();
		</script>
		<?php
	}

	public function auto_switcher_menu( $items, $args ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'menu' === $settings['switcher_position'] ) {
			$items .= '<li class="menu-item ua-multilang-menu-item">' . $this->switcher_shortcode() . '</li>';
		}
		return $items;
	}

	public function auto_switcher_widget( $index, $has_widgets ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'widget' === $settings['switcher_position'] ) {
			echo '<div class="widget ua-multilang-auto ua-multilang-widget">' . $this->switcher_shortcode() . '</div>';
		}
	}


	public function auto_detect_language_script() {
		if ( is_admin() || ! is_singular( array( 'post', 'page' ) ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$mode = isset( $settings['language_mode'] ) ? $settings['language_mode'] : ( ( ! isset( $settings['auto_detect'] ) || ! empty( $settings['auto_detect'] ) ) ? 'browser' : 'off' );
		if ( 'off' === $mode ) { return; }
		$post_id = get_queried_object_id();
		$data = $this->translation_for( $post_id );
		if ( empty( $data['content'] ) && empty( $data['title'] ) ) { return; }
		$uk_url = get_permalink( $post_id );
		$en_url = trailingslashit( $uk_url ) . 'en/';
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		?>
		<script id="ua-multilang-language-detection">
		(function(){
			var cookieName='ua_multilang_lang';
			function readCookie(){var m=document.cookie.match(new RegExp('(?:^|; )'+cookieName+'=([^;]*)'));return m?decodeURIComponent(m[1]):'';}
			function saveChoice(lang){document.cookie=cookieName+'='+encodeURIComponent(lang)+'; path=/; max-age=2592000; SameSite=Lax';}
			document.addEventListener('click',function(event){var link=event.target.closest?event.target.closest('.ua-multilang-switcher a[hreflang]'):null;if(link){saveChoice(link.getAttribute('hreflang'));}});
			var select=document.querySelector('.ua-multilang-switcher-label select');if(select){select.addEventListener('change',function(){saveChoice(this.value.indexOf('/en/')!==-1?'en':'uk');},true);}
			var saved=readCookie();if(saved==='uk'||saved==='en'){return;}
			if(/bot|crawler|spider|slurp|googlebot|bingbot/i.test(navigator.userAgent)){return;}
			var mode=<?php echo wp_json_encode( $mode ); ?>;
			var browser=(navigator.languages&&navigator.languages.length?navigator.languages[0]:navigator.language||'uk').toLowerCase();
			var preferred=mode==='uk'?'uk':(mode==='en'?'en':(browser.indexOf('en')===0?'en':(browser.indexOf('uk')===0?'uk':'uk')));
			if(mode==='browser_region'&&browser.indexOf('en')!==0&&browser.indexOf('uk')!==0){var zone='';try{zone=Intl.DateTimeFormat().resolvedOptions().timeZone||'';}catch(e){}preferred=zone==='Europe/Kyiv'?'uk':'en';}
			var current=<?php echo wp_json_encode( $current ); ?>;
			var target=preferred==='en'?<?php echo wp_json_encode( $en_url ); ?>:<?php echo wp_json_encode( $uk_url ); ?>;
			saveChoice(preferred);if(preferred!==current){window.location.replace(target);}
		})();
		</script>
		<?php
	}
	public function print_custom_css() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! empty( $settings['custom_css'] ) ) {
			echo "<style id=\"ua-multilang-custom-css\">" . wp_strip_all_tags( $settings['custom_css'] ) . "</style>\n";
		}
	}

	private function current_domain() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = strtolower( preg_replace( '/^www\\./i', '', $host ) );
		return sanitize_text_field( $host );
	}

	private function is_local_site() {
		$host = $this->current_domain();
		return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true )
			|| '.local' === substr( $host, -6 )
			|| '.test' === substr( $host, -5 )
			|| '.localhost' === substr( $host, -10 );
	}

	public function license_status( $force = false ) {
		// PayBox whitelist grants PRO to both FREE and PRO archives.
		// Do not cache: whitelist changes must be reflected on the next request.
		if ( $this->is_local_site() ) { return array( 'valid' => true, 'status' => 'localhost', 'environment' => 'local' ); }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'domain' => $this->current_domain() ), 'https://uaserver.pp.ua/wp-json/upb/v1/status' );
		$response = wp_remote_get( $url, array( 'timeout' => 15, 'redirection' => 3, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		$result = array( 'valid' => false, 'status' => 'unavailable', 'environment' => '' );
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) ) {
				$result = array(
					'valid' => ! empty( $data['premium'] ) || ! empty( $data['valid'] ),
					'status' => sanitize_key( $data['state'] ?? $data['status'] ?? 'unknown' ),
					'environment' => sanitize_key( $data['environment'] ?? '' ),
					'expires' => absint( $data['expires'] ?? 0 ),
					'days_left' => absint( $data['days_left'] ?? 0 ),
				);
			}
		}
		return $result;
	}

	public function is_pro( $default = false ) {
		$license = $this->license_status( true );
		return ! empty( $license['valid'] );
	}


	public function schedule_auto_translation( $post_id, $post, $update ) {
		if ( ! is_object( $post ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) || 'publish' !== $post->post_status ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		if ( empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		if ( ! wp_next_scheduled( 'ua_multilang_auto_translate', array( (int) $post_id ) ) ) {
			wp_schedule_single_event( time() + 20, 'ua_multilang_auto_translate', array( (int) $post_id ) );
		}
	}

	public function run_auto_translation( $post_id ) {
		$post = get_post( absint( $post_id ) );
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		$source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$existing = $this->translation_for( $post->ID );
		if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) { return; }
		if ( ! empty( $existing['source_hash'] ) && hash_equals( $existing['source_hash'], $source_hash ) && ! empty( $existing['content'] ) ) { return; }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			update_post_meta( $post->ID, '_ua_multilang_auto_error', sanitize_text_field( $translated->get_error_message() ) );
			return;
		}
		$translated['status'] = 'auto';
		$translated['source_hash'] = $source_hash;
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post->ID, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		delete_post_meta( $post->ID, '_ua_multilang_auto_error' );
	}

	public function ajax_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад доступний у PRO. Перевірте активацію домену через PayBox.' ), 403 ); }
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		if ( ! in_array( $type, array( 'post', 'page' ), true ) ) { wp_send_json_error( array( 'message' => 'Невідомий тип матеріалів.' ), 400 ); }
		$active = get_option( 'ua_multilang_bulk_queue', array() );
		if ( is_array( $active ) && isset( $active['status'] ) && 'running' === $active['status'] ) { wp_send_json_error( array( 'message' => 'Інша черга перекладу вже виконується.' ), 409 ); }
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true, 'suppress_filters' => true ) );
		$queue = array(); $skipped = 0;
		foreach ( $posts as $id ) {
			$translation = $this->translation_for( $id );
			$source = get_post( $id );
			if ( ! $source ) { $skipped++; continue; }
			$hash = hash( 'sha256', $source->post_title . "\n" . $source->post_excerpt . "\n" . $source->post_content );
			if ( ! empty( $translation['status'] ) && in_array( $translation['status'], array( 'manual', 'needs_review' ), true ) ) { $skipped++; continue; }
			if ( ! empty( $translation['content'] ) && ! empty( $translation['source_hash'] ) && hash_equals( $translation['source_hash'], $hash ) ) { $skipped++; continue; }
			$queue[] = (int) $id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'type' => $type, 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'failed' => 0, 'skipped' => $skipped, 'current' => 0, 'errors' => array(), 'started' => current_time( 'mysql' ) );
		update_option( 'ua_multilang_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу створено. До перекладу: ' . count( $queue ) . '. Сторінка може бути закрита — черга зберігається на сайті.' : 'Усі матеріали вже перекладені або мають ручний переклад.', 'total' => count( $queue ) ) );
	}

	public function ajax_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Масовий переклад виконується у фоновому режимі.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Масовий переклад завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_bulk_worker() {
		if ( get_transient( 'ua_multilang_bulk_worker_lock' ) ) { return; }
		set_transient( 'ua_multilang_bulk_worker_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_bulk_worker_lock' );
			return;
		}
		$id = (int) array_shift( $state['ids'] );
		$state['current'] = $id;
		update_option( 'ua_multilang_bulk_queue', $state, false );
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			$state['failed']++;
			$state['errors'][] = 'Матеріал #' . $id . ': не знайдено або він більше не опублікований.';
		} else {
			$existing = $this->translation_for( $id );
			if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) {
				$state['skipped']++;
			} else {
				$translated = $this->request_translation( $post );
				if ( is_wp_error( $translated ) ) {
					$state['failed']++;
					$state['errors'][] = '#' . $id . ' ' . wp_strip_all_tags( $translated->get_error_message() );
				} else {
					$translated['status'] = 'auto';
					$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
					$translated['updated'] = current_time( 'mysql' );
					update_post_meta( $id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
					delete_post_meta( $id, '_ua_multilang_auto_error' );
				}
			}
		}
		$state['processed']++;
		$state['current'] = 0;
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_bulk_worker_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_bulk_worker' ); }
	}

	private function request_translation( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'ua_multilang_invalid_post', 'Запис не знайдено.' );
		}
		$endpoint = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang/translate';
		$response = wp_safe_remote_post( $endpoint, array(
			'timeout' => 120,
			'redirection' => 0,
			'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ),
			'body' => array(
				'domain' => $this->current_domain(),
				'title' => $post->post_title,
				'excerpt' => $post->post_excerpt,
				'content' => $post->post_content,
			),
		) );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'ua_multilang_ai_connection', 'Не вдалося з’єднатися з центральним AI-сервісом UA Project Manager: ' . $response->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$translated = isset( $data['translation'] ) && is_array( $data['translation'] ) ? $data['translation'] : array();
		if ( $code < 200 || $code >= 300 || empty( $translated['title'] ) || empty( $translated['content'] ) ) {
			$message = ! empty( $data['message'] ) ? sanitize_text_field( $data['message'] ) : 'Центральний AI-сервіс не повернув коректний переклад.';
			return new WP_Error( 'ua_multilang_ai_invalid', $message );
		}
		return array(
			'title' => sanitize_text_field( $translated['title'] ),
			'excerpt' => isset( $translated['excerpt'] ) ? sanitize_textarea_field( $translated['excerpt'] ) : '',
			'content' => wp_kses_post( $translated['content'] ),
		);
	}


	public function ajax_generate_translation() {
		check_ajax_referer( 'ua_multilang_generate', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this content.', 'ua-multilang' ) ), 403 );
		}
		if ( ! $this->is_pro() ) {
			wp_send_json_error( array( 'message' => 'Функція доступна лише у PRO. Перевірте доступ у UA Project Manager.' ), 403 );
		}
		$post = get_post( $post_id );
		if ( ! $post ) { wp_send_json_error( array( 'message' => __( 'Content not found.', 'ua-multilang' ) ), 404 ); }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			wp_send_json_error( array( 'message' => $translated->get_error_message() ), 502 );
		}
		$translated['status'] = 'manual';
		$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		wp_send_json_success( $translated );
	}




	public function translate_admin_strings( $translated, $original, $domain ) {
		if ( ! is_admin() && 'en' === $this->request_language ) {
			$map = $this->system_translation_map();
			if ( isset( $map[ $original ] ) ) { return $map[ $original ]; }
			if ( isset( $map[ $translated ] ) ) { return $map[ $translated ]; }
			return $translated;
		}
		if ( ! is_admin() || 'ua-multilang' !== $domain || 0 !== strpos( strtolower( (string) get_locale() ), 'uk' ) ) { return $translated; }
		$map = array(
			'UA Multilang — English version' => 'UA Multilang — англійська версія',
			'The English version is stored with this post. No duplicate WordPress page or post is created.' => 'Англійська версія зберігається разом із цим записом. Дублікат сторінки або запису WordPress не створюється.',
			'English title' => 'Заголовок англійською',
			'English excerpt' => 'Короткий опис англійською',
			'English content' => 'Вміст англійською',
			'Translation saved: %s' => 'Переклад збережено: %s',
			'No English translation saved yet.' => 'Англійський переклад ще не збережено.',
			'Generate with AI (PRO)' => 'Створити переклад за допомогою AI (PRO)',
			'Generating…' => 'Створення перекладу…',
			'Generated. Update the post to save the translation.' => 'Переклад створено. Оновіть запис, щоб зберегти його.',
			'You are not allowed to edit this content.' => 'Недостатньо прав для редагування цього вмісту.',
			'Content not found.' => 'Вміст не знайдено.',
			'Language' => 'Мова',
			'Settings' => 'Налаштування',
			'WordPress tools, plugins and hosting solutions.' => 'Інструменти WordPress, плагіни та хостинг.',
		);
		return isset( $map[ $original ] ) ? $map[ $original ] : $translated;
	}

	public function admin_footer_ad() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! function_exists( 'get_current_screen' ) ) { return; }
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, 'ua-multilang' ) ) { return; }

		$headers = array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang-Admin-Promo/' . UA_MULTILANG_VERSION );
		$config_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/project-config/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$config = array();
		if ( ! is_wp_error( $config_response ) && 200 === (int) wp_remote_retrieve_response_code( $config_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $config_response ), true );
			if ( is_array( $decoded ) ) { $config = $decoded; }
		}

		$ad_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/ad/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$ad = array();
		if ( ! is_wp_error( $ad_response ) && 200 === (int) wp_remote_retrieve_response_code( $ad_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $ad_response ), true );
			if ( is_array( $decoded ) ) { $ad = $decoded; }
		}

		$ad_html = ! empty( $ad['active'] ) && ! empty( $ad['html'] ) ? wp_kses_post( (string) $ad['html'] ) : '';
		$banner_html = ! empty( $config['project_banner_html'] ) ? wp_kses_post( (string) $config['project_banner_html'] ) : '';
		$projects_url = ! empty( $config['all_projects_url'] ) ? esc_url( $config['all_projects_url'] ) : 'https://uaserver.pp.ua/projects/';
		echo '<div class="ua-multilang-admin-promo" style="box-sizing:border-box;margin:18px 20px 24px 0;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:8px;text-align:center;">';
		if ( '' !== trim( $ad_html ) ) { echo '<div class="ua-multilang-admin-ad">' . $ad_html . '</div>'; }
		if ( '' !== trim( $banner_html ) ) { echo '<div class="ua-multilang-admin-banner" style="margin-top:10px;">' . $banner_html . '</div>'; }
		if ( $projects_url ) { echo '<p style="margin:10px 0 0;"><a href="' . esc_url( $projects_url ) . '" target="_blank" rel="noopener noreferrer">Усі наші проєкти →</a></p>'; }
		echo '</div>';
	}

	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=ua-multilang' ) ) . '">' . esc_html__( 'Settings', 'ua-multilang' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}


}

register_activation_hook( __FILE__, array( 'UA_Multilang', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'UA_Multilang', 'deactivate' ) );
UA_Multilang::instance();

/**
 * GitHub Releases updater. Uses the UAServer plugin-update flow.
 */
final class UA_Multilang_GitHub_Updater {
	const REPO = 'portallcomua/UA-multilang';
	const CACHE = 'ua_multilang_latest_release';
	const PLUGIN = 'UA-Multilang/UA-Multilang.php';
	private static $cache = null;

	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'native_update' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'inject_update' ) );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'inject_update' ), 20 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_action( 'load-plugins.php', array( __CLASS__, 'refresh_plugins_screen' ), 1 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_package_directory' ), 10, 4 );
	}

	private static function release() {
		if ( is_array( self::$cache ) ) { return self::$cache; }
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && ! empty( $cached['tag_name'] ) ) {
			self::$cache = $cached;
			return $cached;
		}
		$url = 'https://api.github.com/repos/' . self::REPO . '/releases/latest';
		$args = array(
			'timeout' => 20,
			'redirection' => 3,
			'headers' => array(
				'Accept' => 'application/vnd.github+json',
				'User-Agent' => 'UA-Multilang-WordPress-Updater',
				'X-GitHub-Api-Version' => '2022-11-28',
			),
		);
		$response = wp_remote_get( $url, $args );
		$data = array();
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
		}
		// Fallback: GitHub's public release page may still work when API rate limits are reached.
		if ( empty( $data['tag_name'] ) ) {
			$page = wp_remote_get( 'https://github.com/' . self::REPO . '/releases/latest', array(
				'timeout' => 20,
				'redirection' => 5,
				'headers' => array( 'Accept' => 'text/html', 'User-Agent' => 'UA-Multilang-WordPress-Updater' ),
			) );
			if ( ! is_wp_error( $page ) && 200 === (int) wp_remote_retrieve_response_code( $page ) ) {
				$html = (string) wp_remote_retrieve_body( $page );
				$repo_q = preg_quote( self::REPO, '~' );
				if ( preg_match( '~/' . $repo_q . '/releases/tag/([^"?#/<>]+)~i', $html, $match ) ) {
					$tag = rawurldecode( html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' ) );
					$version = ltrim( $tag, 'vV' );
					if ( preg_match( '/^\d+(?:\.\d+){1,3}(?:[-+][a-zA-Z0-9.-]+)?$/', $version ) ) {
						$encoded_tag = rawurlencode( $tag );
						$data = array(
							'tag_name' => $tag,
							'html_url' => 'https://github.com/' . self::REPO . '/releases/tag/' . $encoded_tag,
							'zipball_url' => 'https://github.com/' . self::REPO . '/archive/refs/tags/' . $encoded_tag . '.zip',
							'assets' => array(
								array(
									'name' => 'ua-multilang-free.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-free.zip',
								),
								array(
									'name' => 'ua-multilang-pro.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-pro.zip',
								),
							),
						);
					}
				}
			}
		}
		if ( empty( $data['tag_name'] ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return array();
		}
		self::$cache = $data;
		set_transient( self::CACHE, $data, 15 * MINUTE_IN_SECONDS );
		return $data;
	}
	private static function version( $release ) {
		return isset( $release['tag_name'] ) ? ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' ) : '';
	}

	private static function package( $release ) {
		$asset_name = ( defined( 'UA_MULTILANG_EDITION' ) && 'free' === UA_MULTILANG_EDITION )
			? 'ua-multilang-free.zip'
			: 'ua-multilang-pro.zip';
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( ! empty( $asset['name'] ) && $asset_name === strtolower( $asset['name'] ) && ! empty( $asset['browser_download_url'] ) ) {
					return esc_url_raw( $asset['browser_download_url'] );
				}
			}
		}
		return '';
	}

	private static function update_object( $plugin, $release ) {
		$version = self::version( $release );
		$package = self::package( $release );
		if ( ! $version || ! $package ) { return false; }
		return (object) array(
			'id' => 'https://github.com/' . self::REPO,
			'slug' => 'ua-multilang',
			'plugin' => $plugin,
			'new_version' => $version,
			'url' => ! empty( $release['html_url'] ) ? esc_url_raw( $release['html_url'] ) : 'https://github.com/' . self::REPO . '/releases/latest',
			'package' => $package,
			'tested' => get_bloginfo( 'version' ),
		);
	}

	public static function native_update( $update, $plugin_data, $plugin_file, $locales = array() ) {
		$uri = isset( $plugin_data['UpdateURI'] ) ? $plugin_data['UpdateURI'] : ( isset( $plugin_data['Update URI'] ) ? $plugin_data['Update URI'] : '' );
		if ( ! $uri || false === strpos( $uri, 'github.com/' . self::REPO ) ) { return $update; }
		$release = self::release();
		$remote = self::version( $release );
		$local = isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : UA_MULTILANG_VERSION;
		if ( ! $remote || ! version_compare( $remote, $local, '>' ) ) { return $update; }
		return self::update_object( $plugin_file, $release ) ?: $update;
	}

	public static function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) { return $transient; }
		$release = self::release();
		$remote = self::version( $release );
		if ( ! $remote || ! version_compare( $remote, UA_MULTILANG_VERSION, '>' ) ) { return $transient; }
		$update = self::update_object( self::PLUGIN, $release );
		if ( $update ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) { $transient->response = array(); }
			$transient->response[ self::PLUGIN ] = $update;
		}
		return $transient;
	}

	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ua-multilang' !== $args->slug ) { return $result; }
		$release = self::release();
		if ( ! $release ) { return $result; }
		return (object) array(
			'name' => 'UA Multilang',
			'slug' => 'ua-multilang',
			'version' => self::version( $release ),
			'author' => '<a href="https://uaserver.pp.ua/">UAServer</a>',
			'homepage' => 'https://github.com/' . self::REPO,
			'download_link' => self::package( $release ),
			'sections' => array( 'description' => 'Two language versions for WordPress without duplicate posts.', 'changelog' => isset( $release['body'] ) ? wp_kses_post( $release['body'] ) : '' ),
		);
	}

	public static function refresh_plugins_screen() {
		if ( ! current_user_can( 'update_plugins' ) ) { return; }
		delete_transient( self::CACHE );
		if ( function_exists( 'wp_update_plugins' ) ) { wp_update_plugins(); }
	}

	public static function fix_package_directory( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( empty( $hook_extra['plugin'] ) || self::PLUGIN !== $hook_extra['plugin'] ) { return $source; }
		$expected = trailingslashit( $remote_source ) . 'UA-Multilang/';
		if ( is_dir( $expected ) ) { return $expected; }
		return $source;
	}
}
add_action( 'plugins_loaded', array( 'UA_Multilang_GitHub_Updater', 'init' ), 30 );
, 'index.php?ua_multilang_lang=en&ua_multilang_path=__front__', 'top' );
		add_rewrite_rule( '^(.+?)/en/?
	}

	public function query_vars( $vars ) {
		$vars[] = 'ua_multilang_lang';
		$vars[] = 'ua_multilang_sitemap';
		$vars[] = 'ua_multilang_path';
		return $vars;
	}

	public function resolve_language_request( $vars ) {
		if ( empty( $vars['ua_multilang_lang'] ) || 'en' !== $vars['ua_multilang_lang'] || empty( $vars['ua_multilang_path'] ) ) {
			return $vars;
		}

		$path = trim( sanitize_text_field( wp_unslash( $vars['ua_multilang_path'] ) ), '/' );
		$source_url = home_url( '/' . trailingslashit( $path ) );
		$post_id = url_to_postid( $source_url );
		$post = $post_id ? get_post( $post_id ) : get_page_by_path( $path, OBJECT, array( 'page', 'post' ) );

		// Resolve translated category archives before returning a 404.
		if ( ! $post ) {
			$segments = explode( '/', trim( $path, '/' ) );
			$slug = sanitize_title( end( $segments ) );
			$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
			if ( $term && ! is_wp_error( $term ) ) {
				$term_url = get_term_link( $term );
				$term_path = ! is_wp_error( $term_url ) ? trim( (string) wp_parse_url( $term_url, PHP_URL_PATH ), '/' ) : '';
				$requested_path = trim( (string) wp_parse_url( home_url( '/' . $path . '/' ), PHP_URL_PATH ), '/' );
				$term_data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( $term_path === $requested_path && is_array( $term_data ) && ! empty( $term_data['name'] ) ) {
					$this->request_language = 'en';
					unset( $vars['ua_multilang_path'] );
					$vars['cat'] = (int) $term->term_id;
					$vars['ua_multilang_lang'] = 'en';
					return $vars;
				}
			}
			return array( 'error' => '404' );
		}

		if ( 'publish' !== $post->post_status ) {
			return $vars;
		}

		$translations = get_post_meta( $post->ID, self::META_KEY, true );
		if ( ! is_array( $translations ) || empty( $translations['en']['content'] ) ) {
			// Never serve the Ukrainian source as English or create duplicate-language pages.
			return array( 'error' => '404' );
		}

		$this->request_language = 'en';
		unset( $vars['ua_multilang_path'] );
		if ( 'page' === $post->post_type ) {
			$vars['page_id'] = (int) $post->ID;
		} else {
			$vars['p'] = (int) $post->ID;
		}
		$vars['ua_multilang_lang'] = 'en';
		return $vars;
	}

	public function capture_language( $query ) {
		if ( ! is_admin() && $query->is_main_query() && 'en' === get_query_var( 'ua_multilang_lang' ) ) {
			$this->request_language = 'en';
		}
	}

	private function translation_for( $post_id ) {
		$data = get_post_meta( $post_id, self::META_KEY, true );
		return ( is_array( $data ) && isset( $data['en'] ) && is_array( $data['en'] ) ) ? $data['en'] : array();
	}

	public function filter_title( $title, $post_id = 0 ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post_id ) {
			return $title;
		}
		$data = $this->translation_for( $post_id );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_content( $content ) {
		if ( 'en' !== $this->request_language || is_admin() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		$data = $this->translation_for( $post_id );
		return isset( $data['content'] ) && '' !== $data['content'] ? wp_kses_post( $data['content'] ) : $content;
	}

	public function filter_excerpt( $excerpt, $post ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post instanceof WP_Post ) {
			return $excerpt;
		}
		$data = $this->translation_for( $post->ID );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $excerpt;
	}


	/**
	 * Category translations and a small site-wide manual dictionary.
	 */
	public function filter_archive_title( $title ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $title; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
	}

	public function filter_archive_description( $description ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $description; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['description'] ) ? wp_kses_post( $data['description'] ) : $description;
	}

	public function category_add_fields() {
		?>
		<div class="form-field"><label for="ua_multilang_term_en_name">English category name</label><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value=""><p class="description">An English archive is enabled when this field is filled.</p></div>
		<div class="form-field"><label for="ua_multilang_term_en_description">English category description</label><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"></textarea></div>
		<?php
	}

	public function category_edit_fields( $term ) {
		$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
		$data = is_array( $data ) ? $data : array();
		?>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_name">English category name</label></th><td><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value="<?php echo esc_attr( $data['name'] ?? '' ); ?>"></td></tr>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_description">English category description</label></th><td><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"><?php echo esc_textarea( $data['description'] ?? '' ); ?></textarea></td></tr>
		<?php
	}

	public function save_category_translation( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['ua_multilang_term_en_name'] ) ) { return; }
		$name = sanitize_text_field( wp_unslash( $_POST['ua_multilang_term_en_name'] ) );
		$description = isset( $_POST['ua_multilang_term_en_description'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_term_en_description'] ) ) : '';
		update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $name, 'description' => $description, 'status' => 'manual', 'updated' => current_time( 'mysql' ) ) );
		if ( '' === $name && $this->is_pro() ) { wp_schedule_single_event( time() + 5, 'ua_multilang_translate_category', array( (int) $term_id ) ); }
	}

	private function system_translation_map() {
		$settings = get_option( self::OPT_KEY, array() );
		$raw = (string) ( $settings['system_dictionary'] ?? '' );
		$map = array();
		foreach ( preg_split( '/\\r\\n|\\r|\\n/', $raw ) as $line ) {
			$parts = explode( '|', $line, 2 );
			if ( 2 === count( $parts ) && '' !== trim( $parts[0] ) && '' !== trim( $parts[1] ) ) {
				$map[ trim( wp_strip_all_tags( $parts[0] ) ) ] = trim( wp_strip_all_tags( $parts[1] ) );
			}
		}
		return $map;
	}

	public function filter_date_i18n( $date, $format, $timestamp, $gmt ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $date; }
		$months = array(
			'Січня' => 'January', 'Січень' => 'January', 'Лютого' => 'February', 'Лютий' => 'February',
			'Березня' => 'March', 'Березень' => 'March', 'Квітня' => 'April', 'Квітень' => 'April',
			'Травня' => 'May', 'Травень' => 'May', 'Червня' => 'June', 'Червень' => 'June',
			'Липня' => 'July', 'Липень' => 'July', 'Серпня' => 'August', 'Серпень' => 'August',
			'Вересня' => 'September', 'Вересень' => 'September', 'Жовтня' => 'October', 'Жовтень' => 'October',
			'Листопада' => 'November', 'Листопад' => 'November', 'Грудня' => 'December', 'Грудень' => 'December',
		);
		return str_replace( array_keys( $months ), array_values( $months ), $date );
	}

	public function filter_system_text( $text ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $text; }
		$key = trim( wp_strip_all_tags( (string) $text ) );
		$map = $this->system_translation_map();
		return isset( $map[ $key ] ) ? str_replace( $key, $map[ $key ], $text ) : $text;
	}

	public function filter_site_name( $name ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $name; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : $name;
	}

	public function filter_custom_logo( $html ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $html; }
		$settings = get_option( self::OPT_KEY, array() );
		$logo = ! empty( $settings['site_logo_en'] ) ? esc_url( $settings['site_logo_en'] ) : '';
		if ( ! $logo ) { return $html; }
		$alt = ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : get_bloginfo( 'name' );
		return '<a href="' . esc_url( home_url( '/' ) ) . '" class="custom-logo-link" rel="home"><img src="' . $logo . '" class="custom-logo" alt="' . esc_attr( $alt ) . '" decoding="async" /></a>';
	}

	public function filter_site_description( $description ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $description; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_description_en'] ) ? $settings['site_description_en'] : $description;
	}

	public function filter_login_url( $login_url, $redirect, $force_reauth ) {
		if ( 'en' !== $this->request_language || empty( $redirect ) ) { return $login_url; }
		$redirect = esc_url_raw( $redirect );
		$post_id = url_to_postid( $redirect );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) {
				$redirect = trailingslashit( get_permalink( $post_id ) ) . 'en/';
			}
		} else {
			$path = trim( (string) wp_parse_url( $redirect, PHP_URL_PATH ), '/' );
			$parts = explode( '/', $path );
			$term = get_term_by( 'slug', sanitize_title( end( $parts ) ), 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				$term_url = get_term_link( $term );
				if ( is_array( $data ) && ! empty( $data['name'] ) && ! is_wp_error( $term_url ) ) {
					$redirect = trailingslashit( $term_url ) . 'en/';
				}
			}
		}
		return add_query_arg( 'redirect_to', $redirect, remove_query_arg( 'redirect_to', $login_url ) );
	}

	public function translate_menu_link( $atts, $item, $args, $depth ) {
		if ( 'en' !== $this->request_language || empty( $atts['href'] ) ) { return $atts; }
		$url = $atts['href'];
		$query = array();
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		foreach ( array( 'redirect', 'redirect_to' ) as $redirect_key ) {
			if ( empty( $query[ $redirect_key ] ) ) { continue; }
			$redirect_url = esc_url_raw( $query[ $redirect_key ] );
			$source_redirect = preg_replace( '~/en/?$~', '/', $redirect_url );
			$redirect_post_id = url_to_postid( $source_redirect );
			if ( $redirect_post_id ) {
				$redirect_translation = $this->translation_for( $redirect_post_id );
				if ( ! empty( $redirect_translation['title'] ) || ! empty( $redirect_translation['content'] ) ) {
					$query[ $redirect_key ] = trailingslashit( get_permalink( $redirect_post_id ) ) . 'en/';
					$url = add_query_arg( $query, remove_query_arg( array( 'redirect', 'redirect_to' ), $url ) );
					$atts['href'] = $url;
				}
			}
		}
		$slug_path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( '' === $slug_path || preg_match( '~(^|/)en/?$~', $slug_path ) ) { return $atts; }
		$segments = explode( '/', $slug_path );
		$slug = sanitize_title( end( $segments ) );
		$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
		if ( $term && ! is_wp_error( $term ) ) {
			$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
			return $atts;
		}
		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
		}
		return $atts;
	}

	public function schedule_comment_translation( $comment_id, $comment_approved, $commentdata ) {
		if ( $this->is_pro() && 1 === (int) $comment_approved ) {
			wp_schedule_single_event( time() + 10, 'ua_multilang_translate_comment', array( (int) $comment_id ) );
		}
	}

	public function run_comment_translation( $comment_id ) {
		if ( ! $this->is_pro() ) { return; }
		$comment = get_comment( $comment_id );
		if ( ! $comment || '' === trim( (string) $comment->comment_content ) || get_comment_meta( $comment_id, '_ua_multilang_comment_en', true ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => 'Website comment', 'post_excerpt' => '', 'post_content' => $comment->comment_content, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['content'] ) ) { update_comment_meta( $comment_id, '_ua_multilang_comment_en', wp_kses_post( $result['content'] ) ); }
	}

	public function filter_comment_text( $text, $comment = null, $args = array() ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $comment instanceof WP_Comment ) { return $text; }
		$translated = get_comment_meta( $comment->comment_ID, '_ua_multilang_comment_en', true );
		return $translated ? $translated : $text;
	}

	public function run_category_translation( $term_id ) {
		if ( ! $this->is_pro() ) { return; }
		$term = get_term( $term_id, 'category' );
		if ( ! $term || is_wp_error( $term ) ) { return; }
		$existing = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $existing ) && ! empty( $existing['name'] ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => $term->name, 'post_excerpt' => $term->description, 'post_content' => $term->description ? $term->description : $term->name, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['title'] ) ) {
			update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $result['title'], 'description' => $result['content'], 'status' => 'auto', 'updated' => current_time( 'mysql' ) ) );
		}
	}

	public function ajax_category_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад категорій доступний у PRO.' ), 403 ); }
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) ) { wp_send_json_error( array( 'message' => $terms->get_error_message() ), 500 ); }
		$queue = array();
		foreach ( $terms as $term_id ) {
			$data = get_term_meta( $term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { continue; }
			$queue[] = (int) $term_id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => array() );
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_category_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу перекладу категорій запущено.' : 'Усі категорії вже мають англійські назви.', 'total' => count( $queue ) ) );
	}

	public function ajax_category_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Переклад категорій виконується у фоні.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Переклад категорій завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_category_bulk_worker() {
		if ( get_transient( 'ua_multilang_category_bulk_lock' ) ) { return; }
		set_transient( 'ua_multilang_category_bulk_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_category_bulk_lock' );
			return;
		}
		$term_id = (int) array_shift( $state['ids'] );
		$before = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		$this->run_category_translation( $term_id );
		$after = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $after ) && ! empty( $after['name'] ) && ( ! is_array( $before ) || empty( $before['name'] ) ) ) {
			$state['processed']++;
		} else {
			$state['failed']++;
			$state['errors'][] = 'Категорія #' . $term_id . ': переклад не створено або сервіс повернув порожню відповідь.';
		}
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_category_bulk_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_category_bulk_worker' ); }
	}

	public function add_translation_status_column( $columns ) {
		$columns['ua_multilang_translation'] = 'EN';
		return $columns;
	}

	public function render_translation_status_column( $column, $post_id ) {
		if ( 'ua_multilang_translation' !== $column ) { return; }
		$post = get_post( $post_id );
		if ( ! $post ) { echo '—'; return; }
		$data = $this->translation_for( $post_id );
		if ( empty( $data['title'] ) && empty( $data['content'] ) ) {
			echo '<span style="color:#b32d2e" title="English translation missing">✕</span>';
			return;
		}
		$hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		if ( 'needs_review' === ( $data['status'] ?? '' ) || ( ! empty( $data['source_hash'] ) && $data['source_hash'] !== $hash ) ) {
			echo '<span style="color:#996800" title="Translation needs review">!</span>';
			return;
		}
		echo '<span style="color:#16803c" title="English translation available">✓</span>';
	}

	public function add_meta_box() {
		foreach ( array( 'post', 'page' ) as $type ) {
			add_meta_box( 'ua-multilang-box', __( 'UA Multilang — English version', 'ua-multilang' ), array( $this, 'render_meta_box' ), $type, 'normal', 'high' );
		}
	}

	public function render_meta_box( $post ) {
		$data = $this->translation_for( $post->ID );
		wp_nonce_field( 'ua_multilang_save_' . $post->ID, 'ua_multilang_nonce' );
		?>
		<div class="ua-multilang-editor">
			<p><?php esc_html_e( 'The English version is stored with this post. No duplicate WordPress page or post is created.', 'ua-multilang' ); ?></p>
			<p><label for="ua_multilang_title"><strong><?php esc_html_e( 'English title', 'ua-multilang' ); ?></strong></label></p>
			<input class="widefat" id="ua_multilang_title" name="ua_multilang_title" type="text" value="<?php echo esc_attr( isset( $data['title'] ) ? $data['title'] : '' ); ?>">
			<p><label for="ua_multilang_excerpt"><strong><?php esc_html_e( 'English excerpt', 'ua-multilang' ); ?></strong></label></p>
			<textarea class="widefat" rows="3" id="ua_multilang_excerpt" name="ua_multilang_excerpt"><?php echo esc_textarea( isset( $data['excerpt'] ) ? $data['excerpt'] : '' ); ?></textarea>
			<p><strong><?php esc_html_e( 'English content', 'ua-multilang' ); ?></strong></p>
			<?php
			wp_editor(
				isset( $data['content'] ) ? $data['content'] : '',
				'ua_multilang_content',
				array( 'textarea_name' => 'ua_multilang_content', 'textarea_rows' => 12, 'media_buttons' => false )
			);
			?>
			<p class="description">
				<?php
				if ( ! empty( $data['updated'] ) ) {
					printf( esc_html__( 'Translation saved: %s', 'ua-multilang' ), esc_html( $data['updated'] ) );
				} else {
					esc_html_e( 'No English translation saved yet.', 'ua-multilang' );
				}
				?>
			</p>
			<p><button type="button" class="button" id="ua-multilang-generate" data-post="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Generate with AI (PRO)', 'ua-multilang' ); ?></button> <span id="ua-multilang-generate-status" aria-live="polite"></span></p>
		</div>
		<script>
		(function(){
			var button=document.getElementById('ua-multilang-generate');
			if(!button || button.dataset.bound){return;} button.dataset.bound='1';
			button.addEventListener('click',function(){
				var status=document.getElementById('ua-multilang-generate-status');
				button.disabled=true; status.textContent=<?php echo wp_json_encode( __( 'Generating…', 'ua-multilang' ) ); ?>;
				var body=new URLSearchParams({action:'ua_multilang_generate',post_id:button.dataset.post,nonce:<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_generate' ) ); ?>});
				fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()})
					.then(function(r){return r.json();}).then(function(r){
						if(!r.success){throw new Error(r.data && r.data.message ? r.data.message : 'Generation failed');}
						document.getElementById('ua_multilang_title').value=r.data.title||'';
						document.getElementById('ua_multilang_excerpt').value=r.data.excerpt||'';
						if(window.tinymce && tinymce.get('ua_multilang_content')){tinymce.get('ua_multilang_content').setContent(r.data.content||'');}
						else{document.getElementById('ua_multilang_content').value=r.data.content||'';}
						status.textContent=<?php echo wp_json_encode( __( 'Generated. Update the post to save the translation.', 'ua-multilang' ) ); ?>;
					}).catch(function(e){status.textContent=e.message;}).finally(function(){button.disabled=false;});
			});
		})();
		</script>
		<?php
	}

	public function save_translation( $post_id, $post ) {
		if ( ! isset( $_POST['ua_multilang_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ua_multilang_nonce'] ) ), 'ua_multilang_save_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		$old = $this->translation_for( $post_id );
		$title = isset( $_POST['ua_multilang_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ua_multilang_title'] ) ) : '';
		$excerpt = isset( $_POST['ua_multilang_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ua_multilang_excerpt'] ) ) : '';
		$content = isset( $_POST['ua_multilang_content'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_content'] ) ) : '';
		$has_new_translation = ( '' !== $title || '' !== $content );
		$had_translation = ( ! empty( $old['title'] ) || ! empty( $old['content'] ) );
		if ( $has_new_translation && ! $had_translation && ! $this->is_pro() ) {
			$project = $this->central_project_data();
			$limit = $this->free_translation_limit( $project );
			$used = $this->free_translation_count();
			if ( $limit > 0 && $used >= $limit ) {
				set_transient( 'ua_multilang_free_limit_notice_' . get_current_user_id(), 1, 2 * MINUTE_IN_SECONDS );
				return;
			}
		}
		$current_source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$same_translation = isset( $old['title'], $old['excerpt'], $old['content'] )
			&& $old['title'] === $title && $old['excerpt'] === $excerpt && $old['content'] === $content;
		$was_auto = ! empty( $old['status'] ) && 'auto' === $old['status'] && $same_translation;
		$data = array(
			'title' => $title,
			'excerpt' => $excerpt,
			'content' => $content,
			'status' => $was_auto ? 'auto' : ( ( $title || $content ) ? 'manual' : 'empty' ),
			'source_hash' => $was_auto && ! empty( $old['source_hash'] ) ? $old['source_hash'] : $current_source_hash,
			'updated' => $was_auto && ! empty( $old['updated'] ) ? $old['updated'] : current_time( 'mysql' ),
		);
		if ( ! $was_auto && ! empty( $old['source_hash'] ) && $old['source_hash'] !== $current_source_hash && ! empty( $old['content'] ) ) {
			$data['status'] = 'needs_review';
		}
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $data, 'schema' => 1 ) );
	}

	public function admin_menu() {
		add_options_page( 'UA Multilang', 'UA Multilang', 'manage_options', 'ua-multilang', array( $this, 'settings_page' ) );
	}

	public function register_settings() {
		register_setting( 'ua_multilang_settings_group', self::OPT_KEY, array( $this, 'sanitize_settings' ) );
	}

	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'switcher_style' => isset( $input['switcher_style'] ) && in_array( $input['switcher_style'], array( 'flags', 'dropdown', 'codes', 'flag_label' ), true ) ? $input['switcher_style'] : 'flag_label',
			'switcher_position' => isset( $input['switcher_position'] ) && in_array( $input['switcher_position'], array( 'shortcode', 'menu', 'header', 'widget' ), true ) ? $input['switcher_position'] : 'shortcode',
			'language_mode' => isset( $input['language_mode'] ) && in_array( $input['language_mode'], array( 'off', 'browser', 'browser_region', 'uk', 'en' ), true ) ? $input['language_mode'] : 'browser',
			'auto_detect' => ( ! isset( $input['language_mode'] ) || 'off' !== $input['language_mode'] ) ? 1 : 0,
			'auto_translate' => isset( $input['auto_translate'] ) ? 1 : 0,
			'custom_css' => isset( $input['custom_css'] ) ? sanitize_textarea_field( $input['custom_css'] ) : '',
			'site_name_en' => isset( $input['site_name_en'] ) ? sanitize_text_field( $input['site_name_en'] ) : '',
			'site_description_en' => isset( $input['site_description_en'] ) ? sanitize_text_field( $input['site_description_en'] ) : '',
			'site_logo_en' => isset( $input['site_logo_en'] ) ? esc_url_raw( $input['site_logo_en'] ) : '',
			'system_dictionary' => isset( $input['system_dictionary'] ) ? sanitize_textarea_field( $input['system_dictionary'] ) : '',
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$t = static function( $ua, $en ) use ( $uk ) { return $uk ? $ua : $en; };
		$project = $this->central_project_data();
		$service = $this->central_service_data();
		$license = $this->license_status( true );
		?>
		<div class="wrap">
			<h1>UA Multilang</h1>
			<?php if ( $project ) : ?>
				<section class="ua-multilang-plan" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px;margin:16px 0">
					<h2><?php echo esc_html( $project['name'] ?? 'UA Multilang' ); ?></h2>
					<?php
					$description = trim( strip_shortcodes( (string) ( $project['product_description'] ?? '' ) ) );
					if ( '' === $description ) { $description = (string) ( $project['promo_short'] ?? '' ); }
					if ( '' === trim( $description ) ) { $description = (string) ( $project['description'] ?? '' ); }
					if ( '' !== trim( $description ) ) {
						echo '<div class="ua-multilang-product-description">' . wp_kses_post( wpautop( strip_shortcodes( $description ) ) ) . '</div>';
					}
					$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
					if ( $plans ) {
						echo '<div class="ua-multilang-plans" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px">';
						foreach ( $plans as $plan ) {
							$type = sanitize_key( $plan['type'] ?? '' );
							if ( ! in_array( $type, array( 'free', 'pro' ), true ) ) { continue; }
							echo '<div class="ua-multilang-plan ua-multilang-plan--' . esc_attr( $type ) . '" style="border:1px solid #dcdcde;border-radius:6px;padding:14px">';
							echo '<h3>' . esc_html( strtoupper( $type ) ) . '</h3>';
							if ( ! empty( $plan['name'] ) ) { echo '<strong>' . esc_html( $plan['name'] ) . '</strong>'; }
							if ( ! empty( $plan['description'] ) ) { echo wpautop( esc_html( $plan['description'] ) ); }
							$features = $this->render_central_plan_items( $plan['features'] ?? array() );
						$limits = $this->render_central_plan_items( $plan['limits'] ?? array() );
							if ( $features ) { echo '<h4>' . esc_html( $t( 'Можливості', 'Features' ) ) . '</h4><ul>' . $features . '</ul>'; }
							if ( $limits ) { echo '<h4>' . esc_html( $t( 'Обмеження', 'Limitations' ) ) . '</h4><ul>' . $limits . '</ul>'; }
							echo '</div>';
						}
						echo '</div>';
					} else {
						foreach ( array( 'free_benefits' => 'FREE', 'pro_benefits' => 'PRO' ) as $key => $label ) {
							if ( ! empty( $project[ $key ] ) ) { echo '<h3>' . esc_html( $label ) . '</h3>' . wpautop( esc_html( $project[ $key ] ) ); }
						}
					}
					$usage = $this->free_usage_summary( $project );
					if ( $usage && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-free-usage"><strong>' . esc_html( $t( 'Використання FREE:', 'FREE usage:' ) ) . '</strong> ' . esc_html( $usage ) . '</p>'; }
					$price = ! empty( $service['price'] ) ? (string) $service['price'] : '';
					if ( '' === $price ) {
						foreach ( $plans as $plan ) {
							if ( 'pro' === sanitize_key( $plan['type'] ?? '' ) && ! empty( $plan['price'] ) ) {
								$price = number_format_i18n( (float) $plan['price'], 2 ) . ' ' . sanitize_text_field( $plan['currency'] ?? 'UAH' );
								break;
							}
						}
					}
					if ( $price && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-pro-price"><strong>' . esc_html( $t( 'Ціна PRO:', 'PRO price:' ) ) . '</strong> ' . esc_html( $price ) . '</p>'; }
					// Use Freemius checkout first; product page is only a fallback.
					$target = ! empty( $service['checkout_url'] ) ? $service['checkout_url'] : ( ! empty( $service['url'] ) ? $service['url'] : ( $project['product_page_url'] ?? '' ) );
					if ( ! empty( $license['valid'] ) ) {
						$status_label = 'whitelist' === ( $license['environment'] ?? '' )
							? $t( 'PRO активовано через білий список PayBox', 'PRO activated by PayBox whitelist' )
							: $t( 'PRO активовано', 'PRO activated' );
						echo '<p class="ua-multilang-license-status" style="color:#16803c;font-weight:600;">' . esc_html( $status_label ) . '</p>';
					} elseif ( ! empty( $service['enabled'] ) && $target && wp_http_validate_url( $target ) ) {
						echo '<p><a class="button button-primary" href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $t( 'Перейти до PRO', 'Go to PRO' ) ) . '</a></p>';
					} else {
						echo '<p class="ua-multilang-license-status">' . esc_html( $t( 'Статус: FREE. Перевірка оплати тимчасово недоступна.', 'Status: FREE. Payment verification is temporarily unavailable.' ) ) . '</p>';
					}
					?>
				</section>
			<?php else : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $t( 'Не вдалося отримати дані UA Multilang із центрального UA Project Manager. Перевірте доступність проєкту ua-multilang на uaserver.pp.ua.', 'Could not load UA Multilang data from the central UA Project Manager. Check that the ua-multilang project is available on uaserver.pp.ua.' ) ); ?></p></div>
			<?php endif; ?>

			<h2><?php echo esc_html( $t( 'Налаштування перемикача мов', 'Language switcher settings' ) ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'ua_multilang_settings_group' ); ?>
				<table class="form-table">
					<tr><th scope="row"><label for="uaal-style"><?php echo esc_html( $t( 'Вигляд перемикача', 'Switcher appearance' ) ); ?></label></th><td>
						<select id="uaal-style" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_style]">
							<option value="flags" <?php selected( $settings['switcher_style'] ?? '', 'flags' ); ?>>🇺🇦 🇬🇧</option>
							<option value="dropdown" <?php selected( $settings['switcher_style'] ?? '', 'dropdown' ); ?>><?php echo esc_html( $t( 'Випадаючий список', 'Dropdown' ) ); ?></option>
							<option value="codes" <?php selected( $settings['switcher_style'] ?? '', 'codes' ); ?>>UK | EN</option>
							<option value="flag_label" <?php selected( $settings['switcher_style'] ?? 'flag_label', 'flag_label' ); ?>>🇺🇦 Українська | 🇬🇧 English</option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-position"><?php echo esc_html( $t( 'Розташування перемикача', 'Switcher position' ) ); ?></label></th><td>
						<select id="uaal-position" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_position]">
							<option value="shortcode" <?php selected( $settings['switcher_position'] ?? 'shortcode', 'shortcode' ); ?>><?php echo esc_html( $t( 'Лише шорткод', 'Shortcode only' ) ); ?></option>
							<option value="menu" <?php selected( $settings['switcher_position'] ?? '', 'menu' ); ?>><?php echo esc_html( $t( 'Меню навігації', 'Navigation menu' ) ); ?></option>
							<option value="header" <?php selected( $settings['switcher_position'] ?? '', 'header' ); ?>><?php echo esc_html( $t( 'Область шапки', 'Header area' ) ); ?></option>
							<option value="widget" <?php selected( $settings['switcher_position'] ?? '', 'widget' ); ?>><?php echo esc_html( $t( 'Область віджетів', 'Widget area' ) ); ?></option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-language-mode"><?php echo esc_html( $t( 'Автоматичний вибір мови', 'Automatic language selection' ) ); ?></label></th><td><select id="uaal-language-mode" name="<?php echo esc_attr( self::OPT_KEY ); ?>[language_mode]"><option value="browser" <?php selected( $settings['language_mode'] ?? 'browser', 'browser' ); ?>><?php echo esc_html( $t( 'За мовою браузера / пристрою', 'Browser / device language' ) ); ?></option><option value="browser_region" <?php selected( $settings['language_mode'] ?? '', 'browser_region' ); ?>><?php echo esc_html( $t( 'Мова браузера + регіональний часовий пояс', 'Browser language + regional time zone' ) ); ?></option><option value="uk" <?php selected( $settings['language_mode'] ?? '', 'uk' ); ?>><?php echo esc_html( $t( 'Завжди українська (якщо є переклад)', 'Always Ukrainian (when translation exists)' ) ); ?></option><option value="en" <?php selected( $settings['language_mode'] ?? '', 'en' ); ?>><?php echo esc_html( $t( 'Завжди англійська (якщо є переклад)', 'Always English (when translation exists)' ) ); ?></option><option value="off" <?php selected( $settings['language_mode'] ?? '', 'off' ); ?>><?php echo esc_html( $t( 'Вимкнено', 'Disabled' ) ); ?></option></select><p class="description"><?php echo esc_html( $t( 'Ручний вибір у перемикачі має пріоритет і зберігається 30 днів. Регіон визначається приблизно за часовим поясом, без запиту GPS-доступу.', 'A manual switcher choice takes priority and is remembered for 30 days. Region is estimated from the time zone; no GPS permission is requested.' ) ); ?></p></td></tr>
					<tr><th scope="row"><?php echo esc_html( $t( 'Автоматичний переклад', 'Automatic translation' ) ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT_KEY ); ?>[auto_translate]" value="1" <?php checked( ! empty( $settings['auto_translate'] ) ); ?>> <?php echo esc_html( $t( 'Автоматично створювати або оновлювати англійську версію після збереження запису (PRO).', 'Automatically create or refresh the English version after saving a post (PRO).' ) ); ?></label></td></tr>
					<tr><th scope="row"><label for="uaal-css"><?php echo esc_html( $t( 'Власний CSS', 'Custom CSS' ) ); ?></label></th><td><textarea id="uaal-css" class="large-text code" rows="5" name="<?php echo esc_attr( self::OPT_KEY ); ?>[custom_css]"><?php echo esc_textarea( $settings['custom_css'] ?? '' ); ?></textarea></td></tr>
					<tr><th scope="row"><label for="uaal-site-name-en"><?php echo esc_html( $t( 'Назва сайту англійською', 'English site name' ) ); ?></label></th><td><input class="regular-text" id="uaal-site-name-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_name_en]" value="<?php echo esc_attr( $settings['site_name_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-desc-en"><?php echo esc_html( $t( 'Опис сайту англійською', 'English site tagline' ) ); ?></label></th><td><input class="large-text" id="uaal-site-desc-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_description_en]" value="<?php echo esc_attr( $settings['site_description_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-logo-en"><?php echo esc_html( $t( 'URL логотипа англійської версії', 'English logo URL' ) ); ?></label></th><td><input class="large-text" type="url" id="uaal-site-logo-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_logo_en]" value="<?php echo esc_attr( $settings['site_logo_en'] ?? '' ); ?>"><p class="description"><?php echo esc_html( $t( 'Необов’язково. Вставте URL окремого логотипа для англійської версії.', 'Optional. Enter the URL of a separate logo for the English version.' ) ); ?></p></td></tr>
					<tr><th scope="row"><label for="uaal-dictionary"><?php echo esc_html( $t( 'Системні переклади, меню та віджети', 'System, menu and widget translations' ) ); ?></label></th><td><textarea class="large-text code" rows="8" id="uaal-dictionary" name="<?php echo esc_attr( self::OPT_KEY ); ?>[system_dictionary]"><?php echo esc_textarea( $settings['system_dictionary'] ?? '' ); ?></textarea><p class="description"><?php echo esc_html( $t( 'Один рядок: Український текст | English text. Наприклад: Останні новини | Latest news. Застосовується до назв меню та заголовків віджетів.', 'One line per mapping: Ukrainian text | English text. Example: Останні новини | Latest news. Applies to menu labels and widget titles.' ) ); ?></p></td></tr>
				</table>
				<?php submit_button( $t( 'Зберегти налаштування', 'Save settings' ) ); ?>
			</form>
			<hr>
			<h2><?php echo esc_html( $t( 'Масовий переклад', 'Bulk translation' ) ); ?></h2>
			<p><?php echo esc_html( $t( 'Запустіть переклад усіх опублікованих матеріалів відповідного типу. Уже готові актуальні та вручну відредаговані переклади не перезаписуються.', 'Translate all published content of the selected type. Current translations and manually edited translations are never overwritten.' ) ); ?></p>
			<p><button type="button" class="button button-primary ua-multilang-bulk-start" data-type="post"><?php echo esc_html( $t( 'Перекласти всі записи', 'Translate all posts' ) ); ?></button> <button type="button" class="button button-primary ua-multilang-bulk-start" data-type="page"><?php echo esc_html( $t( 'Перекласти всі сторінки', 'Translate all pages' ) ); ?></button></p>
			<p><button type="button" class="button button-secondary" id="ua-multilang-category-bulk"><?php echo esc_html( $t( 'Перекласти всі категорії (PRO)', 'Translate all categories (PRO)' ) ); ?></button> <span id="ua-multilang-category-status" aria-live="polite"></span></p>
			<script>(function(){var b=document.getElementById('ua-multilang-category-bulk'),s=document.getElementById('ua-multilang-category-status');if(!b||b.dataset.bound){return;}b.dataset.bound='1';var nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action){var p=new URLSearchParams({action:action,nonce:nonce});return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_category_bulk_status').then(function(d){s.textContent=d.message+' '+d.processed+'/'+d.total+'; errors: '+d.failed;if(d.status==='running'){window.setTimeout(poll,3000);}else{b.disabled=false;}}).catch(function(e){s.textContent=e.message;b.disabled=false;});}b.addEventListener('click',function(){if(!window.confirm('Запустити фоновий переклад усіх категорій без наявного англійського перекладу?')){return;}b.disabled=true;s.textContent='Запуск черги…';call('ua_multilang_category_bulk_start').then(function(d){s.textContent=d.message;poll();}).catch(function(e){s.textContent=e.message;b.disabled=false;});});})();</script>
			<div id="ua-multilang-bulk-status" class="notice notice-info inline" style="display:none;padding:10px 14px;max-width:760px"><p class="ua-multilang-bulk-message"></p><div style="height:10px;background:#dcdcde;border-radius:8px;overflow:hidden"><div class="ua-multilang-bulk-bar" style="height:10px;width:0;background:#2271b1"></div></div><p class="ua-multilang-bulk-details"></p><ul class="ua-multilang-bulk-errors"></ul></div>
			<script>(function(){var box=document.getElementById('ua-multilang-bulk-status');if(!box||box.dataset.bound){return;}box.dataset.bound='1';var msg=box.querySelector('.ua-multilang-bulk-message'),details=box.querySelector('.ua-multilang-bulk-details'),bar=box.querySelector('.ua-multilang-bulk-bar'),errors=box.querySelector('.ua-multilang-bulk-errors'),nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action,data){var p=new URLSearchParams(Object.assign({action:action,nonce:nonce},data||{}));return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_bulk_status').then(function(d){box.style.display='block';msg.textContent=d.message;var pct=d.total?Math.round((d.processed/d.total)*100):100;bar.style.width=pct+'%';details.textContent=d.processed+' / '+d.total+' · '+<?php echo wp_json_encode( $t( 'пропущено', 'skipped' ) ); ?>+': '+d.skipped+' · '+<?php echo wp_json_encode( $t( 'помилок', 'errors' ) ); ?>+': '+d.failed;errors.innerHTML='';(d.errors||[]).slice(-5).forEach(function(e){var li=document.createElement('li');li.textContent=e;errors.appendChild(li);});if(d.status==='running'){window.setTimeout(poll,3000);}else{document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});}}).catch(function(e){msg.textContent=e.message;});}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(btn){btn.addEventListener('click',function(){var type=btn.dataset.type,label=type==='post'?<?php echo wp_json_encode( $t( 'усі опубліковані записи', 'all published posts' ) ); ?>:<?php echo wp_json_encode( $t( 'усі опубліковані сторінки', 'all published pages' ) ); ?>;if(!window.confirm(<?php echo wp_json_encode( $t( 'Запустити фоновий переклад: ', 'Start background translation for ' ) ); ?>+label+'?')){return;}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=true;});box.style.display='block';msg.textContent=<?php echo wp_json_encode( $t( 'Запускаємо чергу…', 'Starting queue…' ) ); ?>;call('ua_multilang_bulk_start',{type:type}).then(function(d){msg.textContent=d.message;poll();}).catch(function(e){msg.textContent=e.message;document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});});});});poll();})();</script>
			<hr><p><strong><?php echo esc_html( $t( 'Шорткод перемикача:', 'Switcher shortcode:' ) ); ?></strong> <code>[ua_multilang_switcher]</code></p>
		</div>
		<?php
	}

	private function central_project_data( $refresh = false ) {
		$cached = get_transient( 'ua_multilang_central_project' );
		$snapshot = get_option( 'ua_multilang_central_project_snapshot', array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang';
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$project = isset( $data['project'] ) && is_array( $data['project'] ) ? $data['project'] : array();
		if ( empty( $project['slug'] ) || 'ua-multilang' !== sanitize_title( $project['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( 'ua_multilang_central_project', $project, 10 * MINUTE_IN_SECONDS );
		update_option( 'ua_multilang_central_project_snapshot', $project, false );
		return $project;
	}

	private function central_service_data( $refresh = false ) {
		$locale = determine_locale();
		$cache_key = 'ua_multilang_central_service_' . md5( $locale );
		$snapshot_key = 'ua_multilang_central_service_snapshot_' . md5( $locale );
		$cached = get_transient( $cache_key );
		$snapshot = get_option( $snapshot_key, array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'locale' => $locale ), 'https://uaserver.pp.ua/wp-json/upb/v1/service' );
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['slug'] ) || 'ua-multilang' !== sanitize_title( $data['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( $cache_key, $data, 10 * MINUTE_IN_SECONDS );
		update_option( $snapshot_key, $data, false );
		return $data;
	}

	private function render_central_plan_items( $data ) {
		if ( is_string( $data ) ) {
			$decoded = json_decode( $data, true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
			else { return '' !== trim( $data ) ? '<li>' . esc_html( $data ) . '</li>' : ''; }
		}
		if ( ! is_array( $data ) || ! $data ) { return ''; }
		$html = '';
		foreach ( $data as $key => $value ) {
			$label = is_string( $key ) && ! is_numeric( $key ) ? sanitize_text_field( $key ) : '';
			if ( is_array( $value ) ) {
				$nested = $this->render_central_plan_items( $value );
				if ( $nested ) { $html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . '</strong>' : '' ) . '<ul>' . $nested . '</ul></li>'; }
			} elseif ( is_bool( $value ) ) {
				if ( $value ) { $html .= '<li>' . esc_html( $label ?: 'Так' ) . '</li>'; }
			} elseif ( null !== $value && '' !== (string) $value ) {
				$html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . ':</strong> ' : '' ) . esc_html( (string) $value ) . '</li>';
			}
		}
		return $html;
	}

	private function free_translation_limit( $project ) {
		$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
		foreach ( $plans as $plan ) {
			if ( 'free' === sanitize_key( $plan['type'] ?? '' ) ) {
				return $this->find_free_translation_limit( $plan['limits'] ?? array() );
			}
		}
		return 0;
	}

	private function free_translation_count( $exclude_post_id = 0 ) {
		$posts = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => array( 'publish', 'draft', 'private', 'pending' ),
			'numberposts' => -1,
			'fields' => 'ids',
			'meta_key' => self::META_KEY,
			'suppress_filters' => true,
		) );
		$used = 0;
		foreach ( (array) $posts as $post_id ) {
			if ( absint( $exclude_post_id ) === absint( $post_id ) ) { continue; }
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['content'] ) || ! empty( $data['title'] ) ) { $used++; }
		}
		return $used;
	}

	private function free_usage_summary( $project ) {
		$limit = $this->free_translation_limit( $project );
		$used = $this->free_translation_count();
		if ( $limit > 0 ) {
			return sprintf(
				'%1$d / %2$d · %3$s %4$d',
				$used,
				$limit,
				0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'залишилося:' : 'remaining:',
				max( 0, $limit - $used )
			);
		}
		return sprintf(
			0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'Створено перекладів: %d' : 'Translations created: %d',
			$used
		);
	}

	public function render_free_limit_notice() {
		$key = 'ua_multilang_free_limit_notice_' . get_current_user_id();
		if ( ! get_transient( $key ) ) { return; }
		delete_transient( $key );
		$project = $this->central_project_data();
		$target = ! empty( $project['product_page_url'] ) ? $project['product_page_url'] : '';
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$message = $uk
			? 'Безкоштовний ліміт перекладів вичерпано. Наявні переклади збережені; для додавання нових перейдіть на PRO.'
			: 'The Free translation limit has been reached. Existing translations are preserved; upgrade to PRO to add more.';
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message );
		if ( $target && wp_http_validate_url( $target ) ) {
			echo ' <a href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $uk ? 'Перейти до PRO' : 'Go to PRO' ) . '</a>';
		}
		echo '</p></div>';
	}


	private function find_free_translation_limit( $data ) {
		if ( is_string( $data ) ) { $decoded = json_decode( $data, true ); if ( is_array( $decoded ) ) { $data = $decoded; } }
		foreach ( (array) $data as $key => $value ) {
			$key_text = strtolower( (string) $key );
			if ( is_array( $value ) ) { $nested = $this->find_free_translation_limit( $value ); if ( $nested > 0 ) { return $nested; } continue; }
			if ( preg_match( '/translation|переклад|перекладів|translated|сторін|pages|posts|запис/i', $key_text ) ) {
				$number = is_numeric( $value ) ? (int) $value : ( preg_match( '/\\d+/', (string) $value, $m ) ? (int) $m[0] : 0 );
				if ( $number > 0 ) { return $number; }
			}
		}
		return 0;
	}

	public function switcher_shortcode() {
		$uk_url = home_url( '/' );
		$en_url = '';
		if ( is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term && 'category' === $term->taxonomy ) {
				$uk_url = get_term_link( $term );
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_wp_error( $uk_url ) && is_array( $data ) && ! empty( $data['name'] ) ) {
					$en_url = trailingslashit( $uk_url ) . 'en/';
				}
			}
		} else {
			$post_id = get_queried_object_id();
			if ( ! $post_id && is_front_page() ) { $post_id = absint( get_option( 'page_on_front' ) ); }
			$post = $post_id ? get_post( $post_id ) : null;
			$data = $post_id ? $this->translation_for( $post_id ) : array();
			$uk_url = $post ? get_permalink( $post_id ) : home_url( '/' );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) { $en_url = trailingslashit( $uk_url ) . 'en/'; }
		}
		$settings = get_option( self::OPT_KEY, array() );
		$style = $settings['switcher_style'] ?? 'flag_label';
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		$uk_label = 'flags' === $style ? '🇺🇦' : ( 'codes' === $style ? 'UK' : '🇺🇦 Українська' );
		$en_label = 'flags' === $style ? '🇬🇧' : ( 'codes' === $style ? 'EN' : '🇬🇧 English' );
		if ( 'dropdown' === $style ) {
			$html = '<label class="ua-multilang-switcher-label"><span class="screen-reader-text">Language</span><select class="ua-multilang-switcher" onchange="if(this.value){window.location.href=this.value}">';
			$html .= '<option value="' . esc_url( $uk_url ) . '"' . selected( $current, 'uk', false ) . '>' . esc_html( $uk_label ) . '</option>';
			$html .= $en_url ? '<option value="' . esc_url( $en_url ) . '"' . selected( $current, 'en', false ) . '>' . esc_html( $en_label ) . '</option>' : '<option value="" disabled>🇬🇧 English — translation unavailable</option>';
			return $html . '</select></label>';
		}
		$html = '<nav class="ua-multilang-switcher" aria-label="Language">';
		$html .= '<a href="' . esc_url( $uk_url ) . '" hreflang="uk"' . ( 'uk' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $uk_label ) . '</a> ';
		$html .= $en_url ? '<a href="' . esc_url( $en_url ) . '" hreflang="en"' . ( 'en' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $en_label ) . '</a>' : '<span class="ua-multilang-language-unavailable" aria-disabled="true">' . esc_html( $en_label ) . '</span>';
		return $html . '</nav>';
	}

	public function render_language_sitemap() {
		if ( ! get_query_var( 'ua_multilang_sitemap' ) ) { return; }
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		$ids = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => 1000,
			'orderby' => 'ID',
			'order' => 'ASC',
			'fields' => 'ids',
			'no_found_rows' => true,
			'suppress_filters' => true,
		) );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( $ids as $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( empty( $data['content'] ) && empty( $data['title'] ) ) { continue; }
			$uk = get_permalink( $post_id );
			$en = trailingslashit( $uk ) . 'en/';
			$modified = get_post_field( 'post_modified_gmt', $post_id );
			echo "<url><loc>" . esc_xml( $en ) . "</loc>";
			if ( $modified && '0000-00-00 00:00:00' !== $modified ) {
				echo '<lastmod>' . esc_xml( gmdate( 'c', strtotime( $modified . ' GMT' ) ) ) . '</lastmod>';
			}
			echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
			echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
			echo "</url>\n";
		}
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$translation = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_array( $translation ) || empty( $translation['name'] ) ) { continue; }
				$uk = get_term_link( $term );
				if ( is_wp_error( $uk ) ) { continue; }
				$en = trailingslashit( $uk ) . 'en/';
				echo "<url><loc>" . esc_xml( $en ) . "</loc>";
				echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
				echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
				echo "</url>\n";
			}
		}
		echo "</urlset>";
		exit;
	}

	public function print_hreflang() {
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			if ( ! is_array( $data ) || empty( $data['name'] ) ) { return; }
			$uk = get_term_link( $term );
			if ( is_wp_error( $uk ) ) { return; }
			$en = trailingslashit( $uk ) . 'en/';
			echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
			return;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return; }
		$post_id = get_queried_object_id();
		$data = $this->translation_for( $post_id );
		if ( empty( $data['content'] ) && empty( $data['title'] ) ) { return; }
		$uk = get_permalink( $post_id );
		$en = trailingslashit( $uk ) . 'en/';
		echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
	}

	public function filter_seo_canonical( $canonical ) {
		if ( 'en' === $this->request_language && is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$url = get_term_link( $term );
				if ( ! is_wp_error( $url ) ) { return trailingslashit( $url ) . 'en/'; }
			}
		}
		if ( 'en' === $this->request_language && is_singular( array( 'post', 'page' ) ) ) {
			return trailingslashit( get_permalink( get_queried_object_id() ) ) . 'en/';
		}
		return $canonical;
	}


	public function filter_seo_title( $title ) {
		if ( 'en' !== $this->request_language ) { return $title; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $title; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_seo_description( $description ) {
		if ( 'en' !== $this->request_language ) { return $description; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['description'] ) ? wp_strip_all_tags( $data['description'] ) : $description;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $description; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $description;
	}

	public function disable_english_redirect( $redirect, $requested ) {
		return 'en' === $this->request_language ? false : $redirect;
	}


	public function auto_switcher_header() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'header' === $settings['switcher_position'] ) {
			echo '<div class="ua-multilang-auto ua-multilang-header">' . $this->switcher_shortcode() . '</div>';
		}
	}

	/**
	 * Move or inject the switcher for themes that omit WordPress header/menu hooks.
	 * The existing server-rendered switcher is reused where possible to avoid duplicates.
	 */
	public function auto_switcher_theme_fallback() {
		$settings = get_option( self::OPT_KEY, array() );
		$position = isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : 'shortcode';
		if ( ! in_array( $position, array( 'header', 'menu' ), true ) ) { return; }
		?>
		<div class="ua-multilang-auto ua-multilang-theme-fallback-source" style="display:none" aria-hidden="true"><?php echo $this->switcher_shortcode(); ?></div>
		<script id="ua-multilang-theme-fallback">
		(function(){
			function placeSwitcher(){
				var position=<?php echo wp_json_encode( $position ); ?>;
				var existing=document.querySelector('.ua-multilang-auto .ua-multilang-switcher, .ua-multilang-auto .ua-multilang-switcher-label, .ua-multilang-menu-item .ua-multilang-switcher, .ua-multilang-menu-item .ua-multilang-switcher-label');
				if(!existing){return;}
				if(position==='header'){
					var header=document.querySelector('.elementor-location-header, #masthead, .site-header, header[role="banner"], header');
					if(!header){return;}
					var target=header.querySelector('.header-inner, .site-header-inner, .container, .inside-header, .elementor-container')||header;
					var wrapper=existing.closest('.ua-multilang-auto')||existing.closest('.ua-multilang-menu-item');
					if(wrapper && wrapper.parentNode!==target){target.appendChild(wrapper); wrapper.style.display=''; wrapper.removeAttribute('aria-hidden');}
					return;
				}
				if(position==='menu' && !document.querySelector('.ua-multilang-menu-item')){
					var nav=document.querySelector('.elementor-location-header nav, #masthead nav, .site-header nav, header nav, nav');
					if(!nav){return;}
					var list=nav.querySelector('ul');
					if(list){
						var item=document.createElement('li'); item.className='menu-item ua-multilang-menu-item';
						item.appendChild(existing.cloneNode(true)); list.appendChild(item);
					}else{
						var fallback=document.createElement('div'); fallback.className='ua-multilang-auto ua-multilang-menu-fallback';
						fallback.appendChild(existing.cloneNode(true)); nav.appendChild(fallback);
					}
				}
			}
			if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',placeSwitcher);}else{placeSwitcher();}
		})();
		</script>
		<?php
	}

	public function auto_switcher_menu( $items, $args ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'menu' === $settings['switcher_position'] ) {
			$items .= '<li class="menu-item ua-multilang-menu-item">' . $this->switcher_shortcode() . '</li>';
		}
		return $items;
	}

	public function auto_switcher_widget( $index, $has_widgets ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'widget' === $settings['switcher_position'] ) {
			echo '<div class="widget ua-multilang-auto ua-multilang-widget">' . $this->switcher_shortcode() . '</div>';
		}
	}


	public function auto_detect_language_script() {
		if ( is_admin() || ! is_singular( array( 'post', 'page' ) ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$mode = isset( $settings['language_mode'] ) ? $settings['language_mode'] : ( ( ! isset( $settings['auto_detect'] ) || ! empty( $settings['auto_detect'] ) ) ? 'browser' : 'off' );
		if ( 'off' === $mode ) { return; }
		$post_id = get_queried_object_id();
		$data = $this->translation_for( $post_id );
		if ( empty( $data['content'] ) && empty( $data['title'] ) ) { return; }
		$uk_url = get_permalink( $post_id );
		$en_url = trailingslashit( $uk_url ) . 'en/';
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		?>
		<script id="ua-multilang-language-detection">
		(function(){
			var cookieName='ua_multilang_lang';
			function readCookie(){var m=document.cookie.match(new RegExp('(?:^|; )'+cookieName+'=([^;]*)'));return m?decodeURIComponent(m[1]):'';}
			function saveChoice(lang){document.cookie=cookieName+'='+encodeURIComponent(lang)+'; path=/; max-age=2592000; SameSite=Lax';}
			document.addEventListener('click',function(event){var link=event.target.closest?event.target.closest('.ua-multilang-switcher a[hreflang]'):null;if(link){saveChoice(link.getAttribute('hreflang'));}});
			var select=document.querySelector('.ua-multilang-switcher-label select');if(select){select.addEventListener('change',function(){saveChoice(this.value.indexOf('/en/')!==-1?'en':'uk');},true);}
			var saved=readCookie();if(saved==='uk'||saved==='en'){return;}
			if(/bot|crawler|spider|slurp|googlebot|bingbot/i.test(navigator.userAgent)){return;}
			var mode=<?php echo wp_json_encode( $mode ); ?>;
			var browser=(navigator.languages&&navigator.languages.length?navigator.languages[0]:navigator.language||'uk').toLowerCase();
			var preferred=mode==='uk'?'uk':(mode==='en'?'en':(browser.indexOf('en')===0?'en':(browser.indexOf('uk')===0?'uk':'uk')));
			if(mode==='browser_region'&&browser.indexOf('en')!==0&&browser.indexOf('uk')!==0){var zone='';try{zone=Intl.DateTimeFormat().resolvedOptions().timeZone||'';}catch(e){}preferred=zone==='Europe/Kyiv'?'uk':'en';}
			var current=<?php echo wp_json_encode( $current ); ?>;
			var target=preferred==='en'?<?php echo wp_json_encode( $en_url ); ?>:<?php echo wp_json_encode( $uk_url ); ?>;
			saveChoice(preferred);if(preferred!==current){window.location.replace(target);}
		})();
		</script>
		<?php
	}
	public function print_custom_css() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! empty( $settings['custom_css'] ) ) {
			echo "<style id=\"ua-multilang-custom-css\">" . wp_strip_all_tags( $settings['custom_css'] ) . "</style>\n";
		}
	}

	private function current_domain() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = strtolower( preg_replace( '/^www\\./i', '', $host ) );
		return sanitize_text_field( $host );
	}

	private function is_local_site() {
		$host = $this->current_domain();
		return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true )
			|| '.local' === substr( $host, -6 )
			|| '.test' === substr( $host, -5 )
			|| '.localhost' === substr( $host, -10 );
	}

	public function license_status( $force = false ) {
		// PayBox whitelist grants PRO to both FREE and PRO archives.
		// Do not cache: whitelist changes must be reflected on the next request.
		if ( $this->is_local_site() ) { return array( 'valid' => true, 'status' => 'localhost', 'environment' => 'local' ); }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'domain' => $this->current_domain() ), 'https://uaserver.pp.ua/wp-json/upb/v1/status' );
		$response = wp_remote_get( $url, array( 'timeout' => 15, 'redirection' => 3, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		$result = array( 'valid' => false, 'status' => 'unavailable', 'environment' => '' );
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) ) {
				$result = array(
					'valid' => ! empty( $data['premium'] ) || ! empty( $data['valid'] ),
					'status' => sanitize_key( $data['state'] ?? $data['status'] ?? 'unknown' ),
					'environment' => sanitize_key( $data['environment'] ?? '' ),
					'expires' => absint( $data['expires'] ?? 0 ),
					'days_left' => absint( $data['days_left'] ?? 0 ),
				);
			}
		}
		return $result;
	}

	public function is_pro( $default = false ) {
		$license = $this->license_status( true );
		return ! empty( $license['valid'] );
	}


	public function schedule_auto_translation( $post_id, $post, $update ) {
		if ( ! is_object( $post ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) || 'publish' !== $post->post_status ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		if ( empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		if ( ! wp_next_scheduled( 'ua_multilang_auto_translate', array( (int) $post_id ) ) ) {
			wp_schedule_single_event( time() + 20, 'ua_multilang_auto_translate', array( (int) $post_id ) );
		}
	}

	public function run_auto_translation( $post_id ) {
		$post = get_post( absint( $post_id ) );
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		$source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$existing = $this->translation_for( $post->ID );
		if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) { return; }
		if ( ! empty( $existing['source_hash'] ) && hash_equals( $existing['source_hash'], $source_hash ) && ! empty( $existing['content'] ) ) { return; }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			update_post_meta( $post->ID, '_ua_multilang_auto_error', sanitize_text_field( $translated->get_error_message() ) );
			return;
		}
		$translated['status'] = 'auto';
		$translated['source_hash'] = $source_hash;
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post->ID, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		delete_post_meta( $post->ID, '_ua_multilang_auto_error' );
	}

	public function ajax_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад доступний у PRO. Перевірте активацію домену через PayBox.' ), 403 ); }
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		if ( ! in_array( $type, array( 'post', 'page' ), true ) ) { wp_send_json_error( array( 'message' => 'Невідомий тип матеріалів.' ), 400 ); }
		$active = get_option( 'ua_multilang_bulk_queue', array() );
		if ( is_array( $active ) && isset( $active['status'] ) && 'running' === $active['status'] ) { wp_send_json_error( array( 'message' => 'Інша черга перекладу вже виконується.' ), 409 ); }
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true, 'suppress_filters' => true ) );
		$queue = array(); $skipped = 0;
		foreach ( $posts as $id ) {
			$translation = $this->translation_for( $id );
			$source = get_post( $id );
			if ( ! $source ) { $skipped++; continue; }
			$hash = hash( 'sha256', $source->post_title . "\n" . $source->post_excerpt . "\n" . $source->post_content );
			if ( ! empty( $translation['status'] ) && in_array( $translation['status'], array( 'manual', 'needs_review' ), true ) ) { $skipped++; continue; }
			if ( ! empty( $translation['content'] ) && ! empty( $translation['source_hash'] ) && hash_equals( $translation['source_hash'], $hash ) ) { $skipped++; continue; }
			$queue[] = (int) $id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'type' => $type, 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'failed' => 0, 'skipped' => $skipped, 'current' => 0, 'errors' => array(), 'started' => current_time( 'mysql' ) );
		update_option( 'ua_multilang_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу створено. До перекладу: ' . count( $queue ) . '. Сторінка може бути закрита — черга зберігається на сайті.' : 'Усі матеріали вже перекладені або мають ручний переклад.', 'total' => count( $queue ) ) );
	}

	public function ajax_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Масовий переклад виконується у фоновому режимі.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Масовий переклад завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_bulk_worker() {
		if ( get_transient( 'ua_multilang_bulk_worker_lock' ) ) { return; }
		set_transient( 'ua_multilang_bulk_worker_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_bulk_worker_lock' );
			return;
		}
		$id = (int) array_shift( $state['ids'] );
		$state['current'] = $id;
		update_option( 'ua_multilang_bulk_queue', $state, false );
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			$state['failed']++;
			$state['errors'][] = 'Матеріал #' . $id . ': не знайдено або він більше не опублікований.';
		} else {
			$existing = $this->translation_for( $id );
			if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) {
				$state['skipped']++;
			} else {
				$translated = $this->request_translation( $post );
				if ( is_wp_error( $translated ) ) {
					$state['failed']++;
					$state['errors'][] = '#' . $id . ' ' . wp_strip_all_tags( $translated->get_error_message() );
				} else {
					$translated['status'] = 'auto';
					$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
					$translated['updated'] = current_time( 'mysql' );
					update_post_meta( $id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
					delete_post_meta( $id, '_ua_multilang_auto_error' );
				}
			}
		}
		$state['processed']++;
		$state['current'] = 0;
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_bulk_worker_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_bulk_worker' ); }
	}

	private function request_translation( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'ua_multilang_invalid_post', 'Запис не знайдено.' );
		}
		$endpoint = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang/translate';
		$response = wp_safe_remote_post( $endpoint, array(
			'timeout' => 120,
			'redirection' => 0,
			'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ),
			'body' => array(
				'domain' => $this->current_domain(),
				'title' => $post->post_title,
				'excerpt' => $post->post_excerpt,
				'content' => $post->post_content,
			),
		) );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'ua_multilang_ai_connection', 'Не вдалося з’єднатися з центральним AI-сервісом UA Project Manager: ' . $response->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$translated = isset( $data['translation'] ) && is_array( $data['translation'] ) ? $data['translation'] : array();
		if ( $code < 200 || $code >= 300 || empty( $translated['title'] ) || empty( $translated['content'] ) ) {
			$message = ! empty( $data['message'] ) ? sanitize_text_field( $data['message'] ) : 'Центральний AI-сервіс не повернув коректний переклад.';
			return new WP_Error( 'ua_multilang_ai_invalid', $message );
		}
		return array(
			'title' => sanitize_text_field( $translated['title'] ),
			'excerpt' => isset( $translated['excerpt'] ) ? sanitize_textarea_field( $translated['excerpt'] ) : '',
			'content' => wp_kses_post( $translated['content'] ),
		);
	}


	public function ajax_generate_translation() {
		check_ajax_referer( 'ua_multilang_generate', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this content.', 'ua-multilang' ) ), 403 );
		}
		if ( ! $this->is_pro() ) {
			wp_send_json_error( array( 'message' => 'Функція доступна лише у PRO. Перевірте доступ у UA Project Manager.' ), 403 );
		}
		$post = get_post( $post_id );
		if ( ! $post ) { wp_send_json_error( array( 'message' => __( 'Content not found.', 'ua-multilang' ) ), 404 ); }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			wp_send_json_error( array( 'message' => $translated->get_error_message() ), 502 );
		}
		$translated['status'] = 'manual';
		$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		wp_send_json_success( $translated );
	}




	public function translate_admin_strings( $translated, $original, $domain ) {
		if ( ! is_admin() && 'en' === $this->request_language ) {
			$map = $this->system_translation_map();
			if ( isset( $map[ $original ] ) ) { return $map[ $original ]; }
			if ( isset( $map[ $translated ] ) ) { return $map[ $translated ]; }
			return $translated;
		}
		if ( ! is_admin() || 'ua-multilang' !== $domain || 0 !== strpos( strtolower( (string) get_locale() ), 'uk' ) ) { return $translated; }
		$map = array(
			'UA Multilang — English version' => 'UA Multilang — англійська версія',
			'The English version is stored with this post. No duplicate WordPress page or post is created.' => 'Англійська версія зберігається разом із цим записом. Дублікат сторінки або запису WordPress не створюється.',
			'English title' => 'Заголовок англійською',
			'English excerpt' => 'Короткий опис англійською',
			'English content' => 'Вміст англійською',
			'Translation saved: %s' => 'Переклад збережено: %s',
			'No English translation saved yet.' => 'Англійський переклад ще не збережено.',
			'Generate with AI (PRO)' => 'Створити переклад за допомогою AI (PRO)',
			'Generating…' => 'Створення перекладу…',
			'Generated. Update the post to save the translation.' => 'Переклад створено. Оновіть запис, щоб зберегти його.',
			'You are not allowed to edit this content.' => 'Недостатньо прав для редагування цього вмісту.',
			'Content not found.' => 'Вміст не знайдено.',
			'Language' => 'Мова',
			'Settings' => 'Налаштування',
			'WordPress tools, plugins and hosting solutions.' => 'Інструменти WordPress, плагіни та хостинг.',
		);
		return isset( $map[ $original ] ) ? $map[ $original ] : $translated;
	}

	public function admin_footer_ad() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! function_exists( 'get_current_screen' ) ) { return; }
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, 'ua-multilang' ) ) { return; }

		$headers = array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang-Admin-Promo/' . UA_MULTILANG_VERSION );
		$config_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/project-config/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$config = array();
		if ( ! is_wp_error( $config_response ) && 200 === (int) wp_remote_retrieve_response_code( $config_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $config_response ), true );
			if ( is_array( $decoded ) ) { $config = $decoded; }
		}

		$ad_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/ad/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$ad = array();
		if ( ! is_wp_error( $ad_response ) && 200 === (int) wp_remote_retrieve_response_code( $ad_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $ad_response ), true );
			if ( is_array( $decoded ) ) { $ad = $decoded; }
		}

		$ad_html = ! empty( $ad['active'] ) && ! empty( $ad['html'] ) ? wp_kses_post( (string) $ad['html'] ) : '';
		$banner_html = ! empty( $config['project_banner_html'] ) ? wp_kses_post( (string) $config['project_banner_html'] ) : '';
		$projects_url = ! empty( $config['all_projects_url'] ) ? esc_url( $config['all_projects_url'] ) : 'https://uaserver.pp.ua/projects/';
		echo '<div class="ua-multilang-admin-promo" style="box-sizing:border-box;margin:18px 20px 24px 0;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:8px;text-align:center;">';
		if ( '' !== trim( $ad_html ) ) { echo '<div class="ua-multilang-admin-ad">' . $ad_html . '</div>'; }
		if ( '' !== trim( $banner_html ) ) { echo '<div class="ua-multilang-admin-banner" style="margin-top:10px;">' . $banner_html . '</div>'; }
		if ( $projects_url ) { echo '<p style="margin:10px 0 0;"><a href="' . esc_url( $projects_url ) . '" target="_blank" rel="noopener noreferrer">Усі наші проєкти →</a></p>'; }
		echo '</div>';
	}

	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=ua-multilang' ) ) . '">' . esc_html__( 'Settings', 'ua-multilang' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}


}

register_activation_hook( __FILE__, array( 'UA_Multilang', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'UA_Multilang', 'deactivate' ) );
UA_Multilang::instance();

/**
 * GitHub Releases updater. Uses the UAServer plugin-update flow.
 */
final class UA_Multilang_GitHub_Updater {
	const REPO = 'portallcomua/UA-multilang';
	const CACHE = 'ua_multilang_latest_release';
	const PLUGIN = 'UA-Multilang/UA-Multilang.php';
	private static $cache = null;

	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'native_update' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'inject_update' ) );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'inject_update' ), 20 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_action( 'load-plugins.php', array( __CLASS__, 'refresh_plugins_screen' ), 1 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_package_directory' ), 10, 4 );
	}

	private static function release() {
		if ( is_array( self::$cache ) ) { return self::$cache; }
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && ! empty( $cached['tag_name'] ) ) {
			self::$cache = $cached;
			return $cached;
		}
		$url = 'https://api.github.com/repos/' . self::REPO . '/releases/latest';
		$args = array(
			'timeout' => 20,
			'redirection' => 3,
			'headers' => array(
				'Accept' => 'application/vnd.github+json',
				'User-Agent' => 'UA-Multilang-WordPress-Updater',
				'X-GitHub-Api-Version' => '2022-11-28',
			),
		);
		$response = wp_remote_get( $url, $args );
		$data = array();
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
		}
		// Fallback: GitHub's public release page may still work when API rate limits are reached.
		if ( empty( $data['tag_name'] ) ) {
			$page = wp_remote_get( 'https://github.com/' . self::REPO . '/releases/latest', array(
				'timeout' => 20,
				'redirection' => 5,
				'headers' => array( 'Accept' => 'text/html', 'User-Agent' => 'UA-Multilang-WordPress-Updater' ),
			) );
			if ( ! is_wp_error( $page ) && 200 === (int) wp_remote_retrieve_response_code( $page ) ) {
				$html = (string) wp_remote_retrieve_body( $page );
				$repo_q = preg_quote( self::REPO, '~' );
				if ( preg_match( '~/' . $repo_q . '/releases/tag/([^"?#/<>]+)~i', $html, $match ) ) {
					$tag = rawurldecode( html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' ) );
					$version = ltrim( $tag, 'vV' );
					if ( preg_match( '/^\d+(?:\.\d+){1,3}(?:[-+][a-zA-Z0-9.-]+)?$/', $version ) ) {
						$encoded_tag = rawurlencode( $tag );
						$data = array(
							'tag_name' => $tag,
							'html_url' => 'https://github.com/' . self::REPO . '/releases/tag/' . $encoded_tag,
							'zipball_url' => 'https://github.com/' . self::REPO . '/archive/refs/tags/' . $encoded_tag . '.zip',
							'assets' => array(
								array(
									'name' => 'ua-multilang-free.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-free.zip',
								),
								array(
									'name' => 'ua-multilang-pro.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-pro.zip',
								),
							),
						);
					}
				}
			}
		}
		if ( empty( $data['tag_name'] ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return array();
		}
		self::$cache = $data;
		set_transient( self::CACHE, $data, 15 * MINUTE_IN_SECONDS );
		return $data;
	}
	private static function version( $release ) {
		return isset( $release['tag_name'] ) ? ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' ) : '';
	}

	private static function package( $release ) {
		$asset_name = ( defined( 'UA_MULTILANG_EDITION' ) && 'free' === UA_MULTILANG_EDITION )
			? 'ua-multilang-free.zip'
			: 'ua-multilang-pro.zip';
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( ! empty( $asset['name'] ) && $asset_name === strtolower( $asset['name'] ) && ! empty( $asset['browser_download_url'] ) ) {
					return esc_url_raw( $asset['browser_download_url'] );
				}
			}
		}
		return '';
	}

	private static function update_object( $plugin, $release ) {
		$version = self::version( $release );
		$package = self::package( $release );
		if ( ! $version || ! $package ) { return false; }
		return (object) array(
			'id' => 'https://github.com/' . self::REPO,
			'slug' => 'ua-multilang',
			'plugin' => $plugin,
			'new_version' => $version,
			'url' => ! empty( $release['html_url'] ) ? esc_url_raw( $release['html_url'] ) : 'https://github.com/' . self::REPO . '/releases/latest',
			'package' => $package,
			'tested' => get_bloginfo( 'version' ),
		);
	}

	public static function native_update( $update, $plugin_data, $plugin_file, $locales = array() ) {
		$uri = isset( $plugin_data['UpdateURI'] ) ? $plugin_data['UpdateURI'] : ( isset( $plugin_data['Update URI'] ) ? $plugin_data['Update URI'] : '' );
		if ( ! $uri || false === strpos( $uri, 'github.com/' . self::REPO ) ) { return $update; }
		$release = self::release();
		$remote = self::version( $release );
		$local = isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : UA_MULTILANG_VERSION;
		if ( ! $remote || ! version_compare( $remote, $local, '>' ) ) { return $update; }
		return self::update_object( $plugin_file, $release ) ?: $update;
	}

	public static function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) { return $transient; }
		$release = self::release();
		$remote = self::version( $release );
		if ( ! $remote || ! version_compare( $remote, UA_MULTILANG_VERSION, '>' ) ) { return $transient; }
		$update = self::update_object( self::PLUGIN, $release );
		if ( $update ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) { $transient->response = array(); }
			$transient->response[ self::PLUGIN ] = $update;
		}
		return $transient;
	}

	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ua-multilang' !== $args->slug ) { return $result; }
		$release = self::release();
		if ( ! $release ) { return $result; }
		return (object) array(
			'name' => 'UA Multilang',
			'slug' => 'ua-multilang',
			'version' => self::version( $release ),
			'author' => '<a href="https://uaserver.pp.ua/">UAServer</a>',
			'homepage' => 'https://github.com/' . self::REPO,
			'download_link' => self::package( $release ),
			'sections' => array( 'description' => 'Two language versions for WordPress without duplicate posts.', 'changelog' => isset( $release['body'] ) ? wp_kses_post( $release['body'] ) : '' ),
		);
	}

	public static function refresh_plugins_screen() {
		if ( ! current_user_can( 'update_plugins' ) ) { return; }
		delete_transient( self::CACHE );
		if ( function_exists( 'wp_update_plugins' ) ) { wp_update_plugins(); }
	}

	public static function fix_package_directory( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( empty( $hook_extra['plugin'] ) || self::PLUGIN !== $hook_extra['plugin'] ) { return $source; }
		$expected = trailingslashit( $remote_source ) . 'UA-Multilang/';
		if ( is_dir( $expected ) ) { return $expected; }
		return $source;
	}
}
add_action( 'plugins_loaded', array( 'UA_Multilang_GitHub_Updater', 'init' ), 30 );
, 'index.php?ua_multilang_lang=en&ua_multilang_path=$matches[1]', 'top' );
	}

	public function query_vars( $vars ) {
		$vars[] = 'ua_multilang_lang';
		$vars[] = 'ua_multilang_sitemap';
		$vars[] = 'ua_multilang_path';
		return $vars;
	}

	public function resolve_language_request( $vars ) {
		if ( empty( $vars['ua_multilang_lang'] ) || 'en' !== $vars['ua_multilang_lang'] || empty( $vars['ua_multilang_path'] ) ) {
			return $vars;
		}

		$path = trim( sanitize_text_field( wp_unslash( $vars['ua_multilang_path'] ) ), '/' );
		$source_url = home_url( '/' . trailingslashit( $path ) );
		$post_id = url_to_postid( $source_url );
		$post = $post_id ? get_post( $post_id ) : get_page_by_path( $path, OBJECT, array( 'page', 'post' ) );

		// Resolve translated category archives before returning a 404.
		if ( ! $post ) {
			$segments = explode( '/', trim( $path, '/' ) );
			$slug = sanitize_title( end( $segments ) );
			$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
			if ( $term && ! is_wp_error( $term ) ) {
				$term_url = get_term_link( $term );
				$term_path = ! is_wp_error( $term_url ) ? trim( (string) wp_parse_url( $term_url, PHP_URL_PATH ), '/' ) : '';
				$requested_path = trim( (string) wp_parse_url( home_url( '/' . $path . '/' ), PHP_URL_PATH ), '/' );
				$term_data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( $term_path === $requested_path && is_array( $term_data ) && ! empty( $term_data['name'] ) ) {
					$this->request_language = 'en';
					unset( $vars['ua_multilang_path'] );
					$vars['cat'] = (int) $term->term_id;
					$vars['ua_multilang_lang'] = 'en';
					return $vars;
				}
			}
			return array( 'error' => '404' );
		}

		if ( 'publish' !== $post->post_status ) {
			return $vars;
		}

		$translations = get_post_meta( $post->ID, self::META_KEY, true );
		if ( ! is_array( $translations ) || empty( $translations['en']['content'] ) ) {
			// Never serve the Ukrainian source as English or create duplicate-language pages.
			return array( 'error' => '404' );
		}

		$this->request_language = 'en';
		unset( $vars['ua_multilang_path'] );
		if ( 'page' === $post->post_type ) {
			$vars['page_id'] = (int) $post->ID;
		} else {
			$vars['p'] = (int) $post->ID;
		}
		$vars['ua_multilang_lang'] = 'en';
		return $vars;
	}

	public function capture_language( $query ) {
		if ( ! is_admin() && $query->is_main_query() && 'en' === get_query_var( 'ua_multilang_lang' ) ) {
			$this->request_language = 'en';
		}
	}

	private function translation_for( $post_id ) {
		$data = get_post_meta( $post_id, self::META_KEY, true );
		return ( is_array( $data ) && isset( $data['en'] ) && is_array( $data['en'] ) ) ? $data['en'] : array();
	}

	public function filter_title( $title, $post_id = 0 ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post_id ) {
			return $title;
		}
		$data = $this->translation_for( $post_id );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_content( $content ) {
		if ( 'en' !== $this->request_language || is_admin() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		$data = $this->translation_for( $post_id );
		return isset( $data['content'] ) && '' !== $data['content'] ? wp_kses_post( $data['content'] ) : $content;
	}

	public function filter_excerpt( $excerpt, $post ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $post instanceof WP_Post ) {
			return $excerpt;
		}
		$data = $this->translation_for( $post->ID );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $excerpt;
	}


	/**
	 * Category translations and a small site-wide manual dictionary.
	 */
	public function filter_archive_title( $title ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $title; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
	}

	public function filter_archive_description( $description ) {
		if ( 'en' !== $this->request_language || ! is_category() ) { return $description; }
		$term = get_queried_object();
		$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
		return is_array( $data ) && ! empty( $data['description'] ) ? wp_kses_post( $data['description'] ) : $description;
	}

	public function category_add_fields() {
		?>
		<div class="form-field"><label for="ua_multilang_term_en_name">English category name</label><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value=""><p class="description">An English archive is enabled when this field is filled.</p></div>
		<div class="form-field"><label for="ua_multilang_term_en_description">English category description</label><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"></textarea></div>
		<?php
	}

	public function category_edit_fields( $term ) {
		$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
		$data = is_array( $data ) ? $data : array();
		?>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_name">English category name</label></th><td><input name="ua_multilang_term_en_name" id="ua_multilang_term_en_name" type="text" value="<?php echo esc_attr( $data['name'] ?? '' ); ?>"></td></tr>
		<tr class="form-field"><th scope="row"><label for="ua_multilang_term_en_description">English category description</label></th><td><textarea name="ua_multilang_term_en_description" id="ua_multilang_term_en_description" rows="4"><?php echo esc_textarea( $data['description'] ?? '' ); ?></textarea></td></tr>
		<?php
	}

	public function save_category_translation( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['ua_multilang_term_en_name'] ) ) { return; }
		$name = sanitize_text_field( wp_unslash( $_POST['ua_multilang_term_en_name'] ) );
		$description = isset( $_POST['ua_multilang_term_en_description'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_term_en_description'] ) ) : '';
		update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $name, 'description' => $description, 'status' => 'manual', 'updated' => current_time( 'mysql' ) ) );
		if ( '' === $name && $this->is_pro() ) { wp_schedule_single_event( time() + 5, 'ua_multilang_translate_category', array( (int) $term_id ) ); }
	}

	private function system_translation_map() {
		$settings = get_option( self::OPT_KEY, array() );
		$raw = (string) ( $settings['system_dictionary'] ?? '' );
		$map = array();
		foreach ( preg_split( '/\\r\\n|\\r|\\n/', $raw ) as $line ) {
			$parts = explode( '|', $line, 2 );
			if ( 2 === count( $parts ) && '' !== trim( $parts[0] ) && '' !== trim( $parts[1] ) ) {
				$map[ trim( wp_strip_all_tags( $parts[0] ) ) ] = trim( wp_strip_all_tags( $parts[1] ) );
			}
		}
		return $map;
	}

	public function filter_date_i18n( $date, $format, $timestamp, $gmt ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $date; }
		$months = array(
			'Січня' => 'January', 'Січень' => 'January', 'Лютого' => 'February', 'Лютий' => 'February',
			'Березня' => 'March', 'Березень' => 'March', 'Квітня' => 'April', 'Квітень' => 'April',
			'Травня' => 'May', 'Травень' => 'May', 'Червня' => 'June', 'Червень' => 'June',
			'Липня' => 'July', 'Липень' => 'July', 'Серпня' => 'August', 'Серпень' => 'August',
			'Вересня' => 'September', 'Вересень' => 'September', 'Жовтня' => 'October', 'Жовтень' => 'October',
			'Листопада' => 'November', 'Листопад' => 'November', 'Грудня' => 'December', 'Грудень' => 'December',
		);
		return str_replace( array_keys( $months ), array_values( $months ), $date );
	}

	public function filter_system_text( $text ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $text; }
		$key = trim( wp_strip_all_tags( (string) $text ) );
		$map = $this->system_translation_map();
		return isset( $map[ $key ] ) ? str_replace( $key, $map[ $key ], $text ) : $text;
	}

	public function filter_site_name( $name ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $name; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : $name;
	}

	public function filter_custom_logo( $html ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $html; }
		$settings = get_option( self::OPT_KEY, array() );
		$logo = ! empty( $settings['site_logo_en'] ) ? esc_url( $settings['site_logo_en'] ) : '';
		if ( ! $logo ) { return $html; }
		$alt = ! empty( $settings['site_name_en'] ) ? $settings['site_name_en'] : get_bloginfo( 'name' );
		return '<a href="' . esc_url( home_url( '/' ) ) . '" class="custom-logo-link" rel="home"><img src="' . $logo . '" class="custom-logo" alt="' . esc_attr( $alt ) . '" decoding="async" /></a>';
	}

	public function filter_site_description( $description ) {
		if ( 'en' !== $this->request_language || is_admin() ) { return $description; }
		$settings = get_option( self::OPT_KEY, array() );
		return ! empty( $settings['site_description_en'] ) ? $settings['site_description_en'] : $description;
	}

	public function filter_login_url( $login_url, $redirect, $force_reauth ) {
		if ( 'en' !== $this->request_language || empty( $redirect ) ) { return $login_url; }
		$redirect = esc_url_raw( $redirect );
		$post_id = url_to_postid( $redirect );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) {
				$redirect = trailingslashit( get_permalink( $post_id ) ) . 'en/';
			}
		} else {
			$path = trim( (string) wp_parse_url( $redirect, PHP_URL_PATH ), '/' );
			$parts = explode( '/', $path );
			$term = get_term_by( 'slug', sanitize_title( end( $parts ) ), 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				$term_url = get_term_link( $term );
				if ( is_array( $data ) && ! empty( $data['name'] ) && ! is_wp_error( $term_url ) ) {
					$redirect = trailingslashit( $term_url ) . 'en/';
				}
			}
		}
		return add_query_arg( 'redirect_to', $redirect, remove_query_arg( 'redirect_to', $login_url ) );
	}

	public function translate_menu_link( $atts, $item, $args, $depth ) {
		if ( 'en' !== $this->request_language || empty( $atts['href'] ) ) { return $atts; }
		$url = $atts['href'];
		$query = array();
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		foreach ( array( 'redirect', 'redirect_to' ) as $redirect_key ) {
			if ( empty( $query[ $redirect_key ] ) ) { continue; }
			$redirect_url = esc_url_raw( $query[ $redirect_key ] );
			$source_redirect = preg_replace( '~/en/?$~', '/', $redirect_url );
			$redirect_post_id = url_to_postid( $source_redirect );
			if ( $redirect_post_id ) {
				$redirect_translation = $this->translation_for( $redirect_post_id );
				if ( ! empty( $redirect_translation['title'] ) || ! empty( $redirect_translation['content'] ) ) {
					$query[ $redirect_key ] = trailingslashit( get_permalink( $redirect_post_id ) ) . 'en/';
					$url = add_query_arg( $query, remove_query_arg( array( 'redirect', 'redirect_to' ), $url ) );
					$atts['href'] = $url;
				}
			}
		}
		$slug_path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( '' === $slug_path || preg_match( '~(^|/)en/?$~', $slug_path ) ) { return $atts; }
		$segments = explode( '/', $slug_path );
		$slug = sanitize_title( end( $segments ) );
		$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
		if ( $term && ! is_wp_error( $term ) ) {
			$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
			return $atts;
		}
		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) { $atts['href'] = trailingslashit( $url ) . 'en/'; }
		}
		return $atts;
	}

	public function schedule_comment_translation( $comment_id, $comment_approved, $commentdata ) {
		if ( $this->is_pro() && 1 === (int) $comment_approved ) {
			wp_schedule_single_event( time() + 10, 'ua_multilang_translate_comment', array( (int) $comment_id ) );
		}
	}

	public function run_comment_translation( $comment_id ) {
		if ( ! $this->is_pro() ) { return; }
		$comment = get_comment( $comment_id );
		if ( ! $comment || '' === trim( (string) $comment->comment_content ) || get_comment_meta( $comment_id, '_ua_multilang_comment_en', true ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => 'Website comment', 'post_excerpt' => '', 'post_content' => $comment->comment_content, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['content'] ) ) { update_comment_meta( $comment_id, '_ua_multilang_comment_en', wp_kses_post( $result['content'] ) ); }
	}

	public function filter_comment_text( $text, $comment = null, $args = array() ) {
		if ( 'en' !== $this->request_language || is_admin() || ! $comment instanceof WP_Comment ) { return $text; }
		$translated = get_comment_meta( $comment->comment_ID, '_ua_multilang_comment_en', true );
		return $translated ? $translated : $text;
	}

	public function run_category_translation( $term_id ) {
		if ( ! $this->is_pro() ) { return; }
		$term = get_term( $term_id, 'category' );
		if ( ! $term || is_wp_error( $term ) ) { return; }
		$existing = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $existing ) && ! empty( $existing['name'] ) ) { return; }
		$fake = new WP_Post( (object) array( 'ID' => 0, 'post_title' => $term->name, 'post_excerpt' => $term->description, 'post_content' => $term->description ? $term->description : $term->name, 'post_type' => 'post', 'post_status' => 'publish' ) );
		$result = $this->request_translation( $fake );
		if ( ! is_wp_error( $result ) && ! empty( $result['title'] ) ) {
			update_term_meta( $term_id, '_ua_multilang_term_en', array( 'name' => $result['title'], 'description' => $result['content'], 'status' => 'auto', 'updated' => current_time( 'mysql' ) ) );
		}
	}

	public function ajax_category_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад категорій доступний у PRO.' ), 403 ); }
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) ) { wp_send_json_error( array( 'message' => $terms->get_error_message() ), 500 ); }
		$queue = array();
		foreach ( $terms as $term_id ) {
			$data = get_term_meta( $term_id, '_ua_multilang_term_en', true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) { continue; }
			$queue[] = (int) $term_id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => array() );
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_category_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу перекладу категорій запущено.' : 'Усі категорії вже мають англійські назви.', 'total' => count( $queue ) ) );
	}

	public function ajax_category_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Переклад категорій виконується у фоні.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Переклад категорій завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_category_bulk_worker() {
		if ( get_transient( 'ua_multilang_category_bulk_lock' ) ) { return; }
		set_transient( 'ua_multilang_category_bulk_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_category_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_category_bulk_lock' );
			return;
		}
		$term_id = (int) array_shift( $state['ids'] );
		$before = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		$this->run_category_translation( $term_id );
		$after = get_term_meta( $term_id, '_ua_multilang_term_en', true );
		if ( is_array( $after ) && ! empty( $after['name'] ) && ( ! is_array( $before ) || empty( $before['name'] ) ) ) {
			$state['processed']++;
		} else {
			$state['failed']++;
			$state['errors'][] = 'Категорія #' . $term_id . ': переклад не створено або сервіс повернув порожню відповідь.';
		}
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_category_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_category_bulk_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_category_bulk_worker' ); }
	}

	public function add_translation_status_column( $columns ) {
		$columns['ua_multilang_translation'] = 'EN';
		return $columns;
	}

	public function render_translation_status_column( $column, $post_id ) {
		if ( 'ua_multilang_translation' !== $column ) { return; }
		$post = get_post( $post_id );
		if ( ! $post ) { echo '—'; return; }
		$data = $this->translation_for( $post_id );
		if ( empty( $data['title'] ) && empty( $data['content'] ) ) {
			echo '<span style="color:#b32d2e" title="English translation missing">✕</span>';
			return;
		}
		$hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		if ( 'needs_review' === ( $data['status'] ?? '' ) || ( ! empty( $data['source_hash'] ) && $data['source_hash'] !== $hash ) ) {
			echo '<span style="color:#996800" title="Translation needs review">!</span>';
			return;
		}
		echo '<span style="color:#16803c" title="English translation available">✓</span>';
	}

	public function add_meta_box() {
		foreach ( array( 'post', 'page' ) as $type ) {
			add_meta_box( 'ua-multilang-box', __( 'UA Multilang — English version', 'ua-multilang' ), array( $this, 'render_meta_box' ), $type, 'normal', 'high' );
		}
	}

	public function render_meta_box( $post ) {
		$data = $this->translation_for( $post->ID );
		wp_nonce_field( 'ua_multilang_save_' . $post->ID, 'ua_multilang_nonce' );
		?>
		<div class="ua-multilang-editor">
			<p><?php esc_html_e( 'The English version is stored with this post. No duplicate WordPress page or post is created.', 'ua-multilang' ); ?></p>
			<p><label for="ua_multilang_title"><strong><?php esc_html_e( 'English title', 'ua-multilang' ); ?></strong></label></p>
			<input class="widefat" id="ua_multilang_title" name="ua_multilang_title" type="text" value="<?php echo esc_attr( isset( $data['title'] ) ? $data['title'] : '' ); ?>">
			<p><label for="ua_multilang_excerpt"><strong><?php esc_html_e( 'English excerpt', 'ua-multilang' ); ?></strong></label></p>
			<textarea class="widefat" rows="3" id="ua_multilang_excerpt" name="ua_multilang_excerpt"><?php echo esc_textarea( isset( $data['excerpt'] ) ? $data['excerpt'] : '' ); ?></textarea>
			<p><strong><?php esc_html_e( 'English content', 'ua-multilang' ); ?></strong></p>
			<?php
			wp_editor(
				isset( $data['content'] ) ? $data['content'] : '',
				'ua_multilang_content',
				array( 'textarea_name' => 'ua_multilang_content', 'textarea_rows' => 12, 'media_buttons' => false )
			);
			?>
			<p class="description">
				<?php
				if ( ! empty( $data['updated'] ) ) {
					printf( esc_html__( 'Translation saved: %s', 'ua-multilang' ), esc_html( $data['updated'] ) );
				} else {
					esc_html_e( 'No English translation saved yet.', 'ua-multilang' );
				}
				?>
			</p>
			<p><button type="button" class="button" id="ua-multilang-generate" data-post="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Generate with AI (PRO)', 'ua-multilang' ); ?></button> <span id="ua-multilang-generate-status" aria-live="polite"></span></p>
		</div>
		<script>
		(function(){
			var button=document.getElementById('ua-multilang-generate');
			if(!button || button.dataset.bound){return;} button.dataset.bound='1';
			button.addEventListener('click',function(){
				var status=document.getElementById('ua-multilang-generate-status');
				button.disabled=true; status.textContent=<?php echo wp_json_encode( __( 'Generating…', 'ua-multilang' ) ); ?>;
				var body=new URLSearchParams({action:'ua_multilang_generate',post_id:button.dataset.post,nonce:<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_generate' ) ); ?>});
				fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()})
					.then(function(r){return r.json();}).then(function(r){
						if(!r.success){throw new Error(r.data && r.data.message ? r.data.message : 'Generation failed');}
						document.getElementById('ua_multilang_title').value=r.data.title||'';
						document.getElementById('ua_multilang_excerpt').value=r.data.excerpt||'';
						if(window.tinymce && tinymce.get('ua_multilang_content')){tinymce.get('ua_multilang_content').setContent(r.data.content||'');}
						else{document.getElementById('ua_multilang_content').value=r.data.content||'';}
						status.textContent=<?php echo wp_json_encode( __( 'Generated. Update the post to save the translation.', 'ua-multilang' ) ); ?>;
					}).catch(function(e){status.textContent=e.message;}).finally(function(){button.disabled=false;});
			});
		})();
		</script>
		<?php
	}

	public function save_translation( $post_id, $post ) {
		if ( ! isset( $_POST['ua_multilang_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ua_multilang_nonce'] ) ), 'ua_multilang_save_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		$old = $this->translation_for( $post_id );
		$title = isset( $_POST['ua_multilang_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ua_multilang_title'] ) ) : '';
		$excerpt = isset( $_POST['ua_multilang_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ua_multilang_excerpt'] ) ) : '';
		$content = isset( $_POST['ua_multilang_content'] ) ? wp_kses_post( wp_unslash( $_POST['ua_multilang_content'] ) ) : '';
		$has_new_translation = ( '' !== $title || '' !== $content );
		$had_translation = ( ! empty( $old['title'] ) || ! empty( $old['content'] ) );
		if ( $has_new_translation && ! $had_translation && ! $this->is_pro() ) {
			$project = $this->central_project_data();
			$limit = $this->free_translation_limit( $project );
			$used = $this->free_translation_count();
			if ( $limit > 0 && $used >= $limit ) {
				set_transient( 'ua_multilang_free_limit_notice_' . get_current_user_id(), 1, 2 * MINUTE_IN_SECONDS );
				return;
			}
		}
		$current_source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$same_translation = isset( $old['title'], $old['excerpt'], $old['content'] )
			&& $old['title'] === $title && $old['excerpt'] === $excerpt && $old['content'] === $content;
		$was_auto = ! empty( $old['status'] ) && 'auto' === $old['status'] && $same_translation;
		$data = array(
			'title' => $title,
			'excerpt' => $excerpt,
			'content' => $content,
			'status' => $was_auto ? 'auto' : ( ( $title || $content ) ? 'manual' : 'empty' ),
			'source_hash' => $was_auto && ! empty( $old['source_hash'] ) ? $old['source_hash'] : $current_source_hash,
			'updated' => $was_auto && ! empty( $old['updated'] ) ? $old['updated'] : current_time( 'mysql' ),
		);
		if ( ! $was_auto && ! empty( $old['source_hash'] ) && $old['source_hash'] !== $current_source_hash && ! empty( $old['content'] ) ) {
			$data['status'] = 'needs_review';
		}
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $data, 'schema' => 1 ) );
	}

	public function admin_menu() {
		add_options_page( 'UA Multilang', 'UA Multilang', 'manage_options', 'ua-multilang', array( $this, 'settings_page' ) );
	}

	public function register_settings() {
		register_setting( 'ua_multilang_settings_group', self::OPT_KEY, array( $this, 'sanitize_settings' ) );
	}

	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'switcher_style' => isset( $input['switcher_style'] ) && in_array( $input['switcher_style'], array( 'flags', 'dropdown', 'codes', 'flag_label' ), true ) ? $input['switcher_style'] : 'flag_label',
			'switcher_position' => isset( $input['switcher_position'] ) && in_array( $input['switcher_position'], array( 'shortcode', 'menu', 'header', 'widget' ), true ) ? $input['switcher_position'] : 'shortcode',
			'language_mode' => isset( $input['language_mode'] ) && in_array( $input['language_mode'], array( 'off', 'browser', 'browser_region', 'uk', 'en' ), true ) ? $input['language_mode'] : 'browser',
			'auto_detect' => ( ! isset( $input['language_mode'] ) || 'off' !== $input['language_mode'] ) ? 1 : 0,
			'auto_translate' => isset( $input['auto_translate'] ) ? 1 : 0,
			'custom_css' => isset( $input['custom_css'] ) ? sanitize_textarea_field( $input['custom_css'] ) : '',
			'site_name_en' => isset( $input['site_name_en'] ) ? sanitize_text_field( $input['site_name_en'] ) : '',
			'site_description_en' => isset( $input['site_description_en'] ) ? sanitize_text_field( $input['site_description_en'] ) : '',
			'site_logo_en' => isset( $input['site_logo_en'] ) ? esc_url_raw( $input['site_logo_en'] ) : '',
			'system_dictionary' => isset( $input['system_dictionary'] ) ? sanitize_textarea_field( $input['system_dictionary'] ) : '',
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$t = static function( $ua, $en ) use ( $uk ) { return $uk ? $ua : $en; };
		$project = $this->central_project_data();
		$service = $this->central_service_data();
		$license = $this->license_status( true );
		?>
		<div class="wrap">
			<h1>UA Multilang</h1>
			<?php if ( $project ) : ?>
				<section class="ua-multilang-plan" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px;margin:16px 0">
					<h2><?php echo esc_html( $project['name'] ?? 'UA Multilang' ); ?></h2>
					<?php
					$description = trim( strip_shortcodes( (string) ( $project['product_description'] ?? '' ) ) );
					if ( '' === $description ) { $description = (string) ( $project['promo_short'] ?? '' ); }
					if ( '' === trim( $description ) ) { $description = (string) ( $project['description'] ?? '' ); }
					if ( '' !== trim( $description ) ) {
						echo '<div class="ua-multilang-product-description">' . wp_kses_post( wpautop( strip_shortcodes( $description ) ) ) . '</div>';
					}
					$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
					if ( $plans ) {
						echo '<div class="ua-multilang-plans" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px">';
						foreach ( $plans as $plan ) {
							$type = sanitize_key( $plan['type'] ?? '' );
							if ( ! in_array( $type, array( 'free', 'pro' ), true ) ) { continue; }
							echo '<div class="ua-multilang-plan ua-multilang-plan--' . esc_attr( $type ) . '" style="border:1px solid #dcdcde;border-radius:6px;padding:14px">';
							echo '<h3>' . esc_html( strtoupper( $type ) ) . '</h3>';
							if ( ! empty( $plan['name'] ) ) { echo '<strong>' . esc_html( $plan['name'] ) . '</strong>'; }
							if ( ! empty( $plan['description'] ) ) { echo wpautop( esc_html( $plan['description'] ) ); }
							$features = $this->render_central_plan_items( $plan['features'] ?? array() );
						$limits = $this->render_central_plan_items( $plan['limits'] ?? array() );
							if ( $features ) { echo '<h4>' . esc_html( $t( 'Можливості', 'Features' ) ) . '</h4><ul>' . $features . '</ul>'; }
							if ( $limits ) { echo '<h4>' . esc_html( $t( 'Обмеження', 'Limitations' ) ) . '</h4><ul>' . $limits . '</ul>'; }
							echo '</div>';
						}
						echo '</div>';
					} else {
						foreach ( array( 'free_benefits' => 'FREE', 'pro_benefits' => 'PRO' ) as $key => $label ) {
							if ( ! empty( $project[ $key ] ) ) { echo '<h3>' . esc_html( $label ) . '</h3>' . wpautop( esc_html( $project[ $key ] ) ); }
						}
					}
					$usage = $this->free_usage_summary( $project );
					if ( $usage && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-free-usage"><strong>' . esc_html( $t( 'Використання FREE:', 'FREE usage:' ) ) . '</strong> ' . esc_html( $usage ) . '</p>'; }
					$price = ! empty( $service['price'] ) ? (string) $service['price'] : '';
					if ( '' === $price ) {
						foreach ( $plans as $plan ) {
							if ( 'pro' === sanitize_key( $plan['type'] ?? '' ) && ! empty( $plan['price'] ) ) {
								$price = number_format_i18n( (float) $plan['price'], 2 ) . ' ' . sanitize_text_field( $plan['currency'] ?? 'UAH' );
								break;
							}
						}
					}
					if ( $price && empty( $license['valid'] ) ) { echo '<p class="ua-multilang-pro-price"><strong>' . esc_html( $t( 'Ціна PRO:', 'PRO price:' ) ) . '</strong> ' . esc_html( $price ) . '</p>'; }
					// Use Freemius checkout first; product page is only a fallback.
					$target = ! empty( $service['checkout_url'] ) ? $service['checkout_url'] : ( ! empty( $service['url'] ) ? $service['url'] : ( $project['product_page_url'] ?? '' ) );
					if ( ! empty( $license['valid'] ) ) {
						$status_label = 'whitelist' === ( $license['environment'] ?? '' )
							? $t( 'PRO активовано через білий список PayBox', 'PRO activated by PayBox whitelist' )
							: $t( 'PRO активовано', 'PRO activated' );
						echo '<p class="ua-multilang-license-status" style="color:#16803c;font-weight:600;">' . esc_html( $status_label ) . '</p>';
					} elseif ( ! empty( $service['enabled'] ) && $target && wp_http_validate_url( $target ) ) {
						echo '<p><a class="button button-primary" href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $t( 'Перейти до PRO', 'Go to PRO' ) ) . '</a></p>';
					} else {
						echo '<p class="ua-multilang-license-status">' . esc_html( $t( 'Статус: FREE. Перевірка оплати тимчасово недоступна.', 'Status: FREE. Payment verification is temporarily unavailable.' ) ) . '</p>';
					}
					?>
				</section>
			<?php else : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $t( 'Не вдалося отримати дані UA Multilang із центрального UA Project Manager. Перевірте доступність проєкту ua-multilang на uaserver.pp.ua.', 'Could not load UA Multilang data from the central UA Project Manager. Check that the ua-multilang project is available on uaserver.pp.ua.' ) ); ?></p></div>
			<?php endif; ?>

			<h2><?php echo esc_html( $t( 'Налаштування перемикача мов', 'Language switcher settings' ) ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'ua_multilang_settings_group' ); ?>
				<table class="form-table">
					<tr><th scope="row"><label for="uaal-style"><?php echo esc_html( $t( 'Вигляд перемикача', 'Switcher appearance' ) ); ?></label></th><td>
						<select id="uaal-style" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_style]">
							<option value="flags" <?php selected( $settings['switcher_style'] ?? '', 'flags' ); ?>>🇺🇦 🇬🇧</option>
							<option value="dropdown" <?php selected( $settings['switcher_style'] ?? '', 'dropdown' ); ?>><?php echo esc_html( $t( 'Випадаючий список', 'Dropdown' ) ); ?></option>
							<option value="codes" <?php selected( $settings['switcher_style'] ?? '', 'codes' ); ?>>UK | EN</option>
							<option value="flag_label" <?php selected( $settings['switcher_style'] ?? 'flag_label', 'flag_label' ); ?>>🇺🇦 Українська | 🇬🇧 English</option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-position"><?php echo esc_html( $t( 'Розташування перемикача', 'Switcher position' ) ); ?></label></th><td>
						<select id="uaal-position" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_position]">
							<option value="shortcode" <?php selected( $settings['switcher_position'] ?? 'shortcode', 'shortcode' ); ?>><?php echo esc_html( $t( 'Лише шорткод', 'Shortcode only' ) ); ?></option>
							<option value="menu" <?php selected( $settings['switcher_position'] ?? '', 'menu' ); ?>><?php echo esc_html( $t( 'Меню навігації', 'Navigation menu' ) ); ?></option>
							<option value="header" <?php selected( $settings['switcher_position'] ?? '', 'header' ); ?>><?php echo esc_html( $t( 'Область шапки', 'Header area' ) ); ?></option>
							<option value="widget" <?php selected( $settings['switcher_position'] ?? '', 'widget' ); ?>><?php echo esc_html( $t( 'Область віджетів', 'Widget area' ) ); ?></option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-language-mode"><?php echo esc_html( $t( 'Автоматичний вибір мови', 'Automatic language selection' ) ); ?></label></th><td><select id="uaal-language-mode" name="<?php echo esc_attr( self::OPT_KEY ); ?>[language_mode]"><option value="browser" <?php selected( $settings['language_mode'] ?? 'browser', 'browser' ); ?>><?php echo esc_html( $t( 'За мовою браузера / пристрою', 'Browser / device language' ) ); ?></option><option value="browser_region" <?php selected( $settings['language_mode'] ?? '', 'browser_region' ); ?>><?php echo esc_html( $t( 'Мова браузера + регіональний часовий пояс', 'Browser language + regional time zone' ) ); ?></option><option value="uk" <?php selected( $settings['language_mode'] ?? '', 'uk' ); ?>><?php echo esc_html( $t( 'Завжди українська (якщо є переклад)', 'Always Ukrainian (when translation exists)' ) ); ?></option><option value="en" <?php selected( $settings['language_mode'] ?? '', 'en' ); ?>><?php echo esc_html( $t( 'Завжди англійська (якщо є переклад)', 'Always English (when translation exists)' ) ); ?></option><option value="off" <?php selected( $settings['language_mode'] ?? '', 'off' ); ?>><?php echo esc_html( $t( 'Вимкнено', 'Disabled' ) ); ?></option></select><p class="description"><?php echo esc_html( $t( 'Ручний вибір у перемикачі має пріоритет і зберігається 30 днів. Регіон визначається приблизно за часовим поясом, без запиту GPS-доступу.', 'A manual switcher choice takes priority and is remembered for 30 days. Region is estimated from the time zone; no GPS permission is requested.' ) ); ?></p></td></tr>
					<tr><th scope="row"><?php echo esc_html( $t( 'Автоматичний переклад', 'Automatic translation' ) ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT_KEY ); ?>[auto_translate]" value="1" <?php checked( ! empty( $settings['auto_translate'] ) ); ?>> <?php echo esc_html( $t( 'Автоматично створювати або оновлювати англійську версію після збереження запису (PRO).', 'Automatically create or refresh the English version after saving a post (PRO).' ) ); ?></label></td></tr>
					<tr><th scope="row"><label for="uaal-css"><?php echo esc_html( $t( 'Власний CSS', 'Custom CSS' ) ); ?></label></th><td><textarea id="uaal-css" class="large-text code" rows="5" name="<?php echo esc_attr( self::OPT_KEY ); ?>[custom_css]"><?php echo esc_textarea( $settings['custom_css'] ?? '' ); ?></textarea></td></tr>
					<tr><th scope="row"><label for="uaal-site-name-en"><?php echo esc_html( $t( 'Назва сайту англійською', 'English site name' ) ); ?></label></th><td><input class="regular-text" id="uaal-site-name-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_name_en]" value="<?php echo esc_attr( $settings['site_name_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-desc-en"><?php echo esc_html( $t( 'Опис сайту англійською', 'English site tagline' ) ); ?></label></th><td><input class="large-text" id="uaal-site-desc-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_description_en]" value="<?php echo esc_attr( $settings['site_description_en'] ?? '' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-site-logo-en"><?php echo esc_html( $t( 'URL логотипа англійської версії', 'English logo URL' ) ); ?></label></th><td><input class="large-text" type="url" id="uaal-site-logo-en" name="<?php echo esc_attr( self::OPT_KEY ); ?>[site_logo_en]" value="<?php echo esc_attr( $settings['site_logo_en'] ?? '' ); ?>"><p class="description"><?php echo esc_html( $t( 'Необов’язково. Вставте URL окремого логотипа для англійської версії.', 'Optional. Enter the URL of a separate logo for the English version.' ) ); ?></p></td></tr>
					<tr><th scope="row"><label for="uaal-dictionary"><?php echo esc_html( $t( 'Системні переклади, меню та віджети', 'System, menu and widget translations' ) ); ?></label></th><td><textarea class="large-text code" rows="8" id="uaal-dictionary" name="<?php echo esc_attr( self::OPT_KEY ); ?>[system_dictionary]"><?php echo esc_textarea( $settings['system_dictionary'] ?? '' ); ?></textarea><p class="description"><?php echo esc_html( $t( 'Один рядок: Український текст | English text. Наприклад: Останні новини | Latest news. Застосовується до назв меню та заголовків віджетів.', 'One line per mapping: Ukrainian text | English text. Example: Останні новини | Latest news. Applies to menu labels and widget titles.' ) ); ?></p></td></tr>
				</table>
				<?php submit_button( $t( 'Зберегти налаштування', 'Save settings' ) ); ?>
			</form>
			<hr>
			<h2><?php echo esc_html( $t( 'Масовий переклад', 'Bulk translation' ) ); ?></h2>
			<p><?php echo esc_html( $t( 'Запустіть переклад усіх опублікованих матеріалів відповідного типу. Уже готові актуальні та вручну відредаговані переклади не перезаписуються.', 'Translate all published content of the selected type. Current translations and manually edited translations are never overwritten.' ) ); ?></p>
			<p><button type="button" class="button button-primary ua-multilang-bulk-start" data-type="post"><?php echo esc_html( $t( 'Перекласти всі записи', 'Translate all posts' ) ); ?></button> <button type="button" class="button button-primary ua-multilang-bulk-start" data-type="page"><?php echo esc_html( $t( 'Перекласти всі сторінки', 'Translate all pages' ) ); ?></button></p>
			<p><button type="button" class="button button-secondary" id="ua-multilang-category-bulk"><?php echo esc_html( $t( 'Перекласти всі категорії (PRO)', 'Translate all categories (PRO)' ) ); ?></button> <span id="ua-multilang-category-status" aria-live="polite"></span></p>
			<script>(function(){var b=document.getElementById('ua-multilang-category-bulk'),s=document.getElementById('ua-multilang-category-status');if(!b||b.dataset.bound){return;}b.dataset.bound='1';var nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action){var p=new URLSearchParams({action:action,nonce:nonce});return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_category_bulk_status').then(function(d){s.textContent=d.message+' '+d.processed+'/'+d.total+'; errors: '+d.failed;if(d.status==='running'){window.setTimeout(poll,3000);}else{b.disabled=false;}}).catch(function(e){s.textContent=e.message;b.disabled=false;});}b.addEventListener('click',function(){if(!window.confirm('Запустити фоновий переклад усіх категорій без наявного англійського перекладу?')){return;}b.disabled=true;s.textContent='Запуск черги…';call('ua_multilang_category_bulk_start').then(function(d){s.textContent=d.message;poll();}).catch(function(e){s.textContent=e.message;b.disabled=false;});});})();</script>
			<div id="ua-multilang-bulk-status" class="notice notice-info inline" style="display:none;padding:10px 14px;max-width:760px"><p class="ua-multilang-bulk-message"></p><div style="height:10px;background:#dcdcde;border-radius:8px;overflow:hidden"><div class="ua-multilang-bulk-bar" style="height:10px;width:0;background:#2271b1"></div></div><p class="ua-multilang-bulk-details"></p><ul class="ua-multilang-bulk-errors"></ul></div>
			<script>(function(){var box=document.getElementById('ua-multilang-bulk-status');if(!box||box.dataset.bound){return;}box.dataset.bound='1';var msg=box.querySelector('.ua-multilang-bulk-message'),details=box.querySelector('.ua-multilang-bulk-details'),bar=box.querySelector('.ua-multilang-bulk-bar'),errors=box.querySelector('.ua-multilang-bulk-errors'),nonce=<?php echo wp_json_encode( wp_create_nonce( 'ua_multilang_bulk' ) ); ?>;function call(action,data){var p=new URLSearchParams(Object.assign({action:action,nonce:nonce},data||{}));return fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()}).then(function(r){return r.json();}).then(function(r){if(!r.success){throw new Error(r.data&&r.data.message?r.data.message:'Request failed');}return r.data;});}function poll(){call('ua_multilang_bulk_status').then(function(d){box.style.display='block';msg.textContent=d.message;var pct=d.total?Math.round((d.processed/d.total)*100):100;bar.style.width=pct+'%';details.textContent=d.processed+' / '+d.total+' · '+<?php echo wp_json_encode( $t( 'пропущено', 'skipped' ) ); ?>+': '+d.skipped+' · '+<?php echo wp_json_encode( $t( 'помилок', 'errors' ) ); ?>+': '+d.failed;errors.innerHTML='';(d.errors||[]).slice(-5).forEach(function(e){var li=document.createElement('li');li.textContent=e;errors.appendChild(li);});if(d.status==='running'){window.setTimeout(poll,3000);}else{document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});}}).catch(function(e){msg.textContent=e.message;});}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(btn){btn.addEventListener('click',function(){var type=btn.dataset.type,label=type==='post'?<?php echo wp_json_encode( $t( 'усі опубліковані записи', 'all published posts' ) ); ?>:<?php echo wp_json_encode( $t( 'усі опубліковані сторінки', 'all published pages' ) ); ?>;if(!window.confirm(<?php echo wp_json_encode( $t( 'Запустити фоновий переклад: ', 'Start background translation for ' ) ); ?>+label+'?')){return;}document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=true;});box.style.display='block';msg.textContent=<?php echo wp_json_encode( $t( 'Запускаємо чергу…', 'Starting queue…' ) ); ?>;call('ua_multilang_bulk_start',{type:type}).then(function(d){msg.textContent=d.message;poll();}).catch(function(e){msg.textContent=e.message;document.querySelectorAll('.ua-multilang-bulk-start').forEach(function(b){b.disabled=false;});});});});poll();})();</script>
			<hr><p><strong><?php echo esc_html( $t( 'Шорткод перемикача:', 'Switcher shortcode:' ) ); ?></strong> <code>[ua_multilang_switcher]</code></p>
		</div>
		<?php
	}

	private function central_project_data( $refresh = false ) {
		$cached = get_transient( 'ua_multilang_central_project' );
		$snapshot = get_option( 'ua_multilang_central_project_snapshot', array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang';
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$project = isset( $data['project'] ) && is_array( $data['project'] ) ? $data['project'] : array();
		if ( empty( $project['slug'] ) || 'ua-multilang' !== sanitize_title( $project['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( 'ua_multilang_central_project', $project, 10 * MINUTE_IN_SECONDS );
		update_option( 'ua_multilang_central_project_snapshot', $project, false );
		return $project;
	}

	private function central_service_data( $refresh = false ) {
		$locale = determine_locale();
		$cache_key = 'ua_multilang_central_service_' . md5( $locale );
		$snapshot_key = 'ua_multilang_central_service_snapshot_' . md5( $locale );
		$cached = get_transient( $cache_key );
		$snapshot = get_option( $snapshot_key, array() );
		if ( ! $refresh && is_array( $cached ) && ! empty( $cached['slug'] ) ) { return $cached; }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'locale' => $locale ), 'https://uaserver.pp.ua/wp-json/upb/v1/service' );
		$response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['slug'] ) || 'ua-multilang' !== sanitize_title( $data['slug'] ) ) {
			return is_array( $snapshot ) && ! empty( $snapshot['slug'] ) ? $snapshot : array();
		}
		set_transient( $cache_key, $data, 10 * MINUTE_IN_SECONDS );
		update_option( $snapshot_key, $data, false );
		return $data;
	}

	private function render_central_plan_items( $data ) {
		if ( is_string( $data ) ) {
			$decoded = json_decode( $data, true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
			else { return '' !== trim( $data ) ? '<li>' . esc_html( $data ) . '</li>' : ''; }
		}
		if ( ! is_array( $data ) || ! $data ) { return ''; }
		$html = '';
		foreach ( $data as $key => $value ) {
			$label = is_string( $key ) && ! is_numeric( $key ) ? sanitize_text_field( $key ) : '';
			if ( is_array( $value ) ) {
				$nested = $this->render_central_plan_items( $value );
				if ( $nested ) { $html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . '</strong>' : '' ) . '<ul>' . $nested . '</ul></li>'; }
			} elseif ( is_bool( $value ) ) {
				if ( $value ) { $html .= '<li>' . esc_html( $label ?: 'Так' ) . '</li>'; }
			} elseif ( null !== $value && '' !== (string) $value ) {
				$html .= '<li>' . ( $label ? '<strong>' . esc_html( $label ) . ':</strong> ' : '' ) . esc_html( (string) $value ) . '</li>';
			}
		}
		return $html;
	}

	private function free_translation_limit( $project ) {
		$plans = isset( $project['plans'] ) && is_array( $project['plans'] ) ? $project['plans'] : array();
		foreach ( $plans as $plan ) {
			if ( 'free' === sanitize_key( $plan['type'] ?? '' ) ) {
				return $this->find_free_translation_limit( $plan['limits'] ?? array() );
			}
		}
		return 0;
	}

	private function free_translation_count( $exclude_post_id = 0 ) {
		$posts = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => array( 'publish', 'draft', 'private', 'pending' ),
			'numberposts' => -1,
			'fields' => 'ids',
			'meta_key' => self::META_KEY,
			'suppress_filters' => true,
		) );
		$used = 0;
		foreach ( (array) $posts as $post_id ) {
			if ( absint( $exclude_post_id ) === absint( $post_id ) ) { continue; }
			$data = $this->translation_for( $post_id );
			if ( ! empty( $data['content'] ) || ! empty( $data['title'] ) ) { $used++; }
		}
		return $used;
	}

	private function free_usage_summary( $project ) {
		$limit = $this->free_translation_limit( $project );
		$used = $this->free_translation_count();
		if ( $limit > 0 ) {
			return sprintf(
				'%1$d / %2$d · %3$s %4$d',
				$used,
				$limit,
				0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'залишилося:' : 'remaining:',
				max( 0, $limit - $used )
			);
		}
		return sprintf(
			0 === strpos( strtolower( (string) get_locale() ), 'uk' ) ? 'Створено перекладів: %d' : 'Translations created: %d',
			$used
		);
	}

	public function render_free_limit_notice() {
		$key = 'ua_multilang_free_limit_notice_' . get_current_user_id();
		if ( ! get_transient( $key ) ) { return; }
		delete_transient( $key );
		$project = $this->central_project_data();
		$target = ! empty( $project['product_page_url'] ) ? $project['product_page_url'] : '';
		$uk = 0 === strpos( strtolower( (string) get_locale() ), 'uk' );
		$message = $uk
			? 'Безкоштовний ліміт перекладів вичерпано. Наявні переклади збережені; для додавання нових перейдіть на PRO.'
			: 'The Free translation limit has been reached. Existing translations are preserved; upgrade to PRO to add more.';
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message );
		if ( $target && wp_http_validate_url( $target ) ) {
			echo ' <a href="' . esc_url( $target ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $uk ? 'Перейти до PRO' : 'Go to PRO' ) . '</a>';
		}
		echo '</p></div>';
	}


	private function find_free_translation_limit( $data ) {
		if ( is_string( $data ) ) { $decoded = json_decode( $data, true ); if ( is_array( $decoded ) ) { $data = $decoded; } }
		foreach ( (array) $data as $key => $value ) {
			$key_text = strtolower( (string) $key );
			if ( is_array( $value ) ) { $nested = $this->find_free_translation_limit( $value ); if ( $nested > 0 ) { return $nested; } continue; }
			if ( preg_match( '/translation|переклад|перекладів|translated|сторін|pages|posts|запис/i', $key_text ) ) {
				$number = is_numeric( $value ) ? (int) $value : ( preg_match( '/\\d+/', (string) $value, $m ) ? (int) $m[0] : 0 );
				if ( $number > 0 ) { return $number; }
			}
		}
		return 0;
	}

	public function switcher_shortcode() {
		$uk_url = home_url( '/' );
		$en_url = '';
		if ( is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term && 'category' === $term->taxonomy ) {
				$uk_url = get_term_link( $term );
				$data = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_wp_error( $uk_url ) && is_array( $data ) && ! empty( $data['name'] ) ) {
					$en_url = trailingslashit( $uk_url ) . 'en/';
				}
			}
		} else {
			$post_id = get_queried_object_id();
			if ( ! $post_id && is_front_page() ) { $post_id = absint( get_option( 'page_on_front' ) ); }
			$post = $post_id ? get_post( $post_id ) : null;
			$data = $post_id ? $this->translation_for( $post_id ) : array();
			$uk_url = $post ? get_permalink( $post_id ) : home_url( '/' );
			if ( ! empty( $data['title'] ) || ! empty( $data['content'] ) ) { $en_url = trailingslashit( $uk_url ) . 'en/'; }
		}
		$settings = get_option( self::OPT_KEY, array() );
		$style = $settings['switcher_style'] ?? 'flag_label';
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		$uk_label = 'flags' === $style ? '🇺🇦' : ( 'codes' === $style ? 'UK' : '🇺🇦 Українська' );
		$en_label = 'flags' === $style ? '🇬🇧' : ( 'codes' === $style ? 'EN' : '🇬🇧 English' );
		if ( 'dropdown' === $style ) {
			$html = '<label class="ua-multilang-switcher-label"><span class="screen-reader-text">Language</span><select class="ua-multilang-switcher" onchange="if(this.value){window.location.href=this.value}">';
			$html .= '<option value="' . esc_url( $uk_url ) . '"' . selected( $current, 'uk', false ) . '>' . esc_html( $uk_label ) . '</option>';
			$html .= $en_url ? '<option value="' . esc_url( $en_url ) . '"' . selected( $current, 'en', false ) . '>' . esc_html( $en_label ) . '</option>' : '<option value="" disabled>🇬🇧 English — translation unavailable</option>';
			return $html . '</select></label>';
		}
		$html = '<nav class="ua-multilang-switcher" aria-label="Language">';
		$html .= '<a href="' . esc_url( $uk_url ) . '" hreflang="uk"' . ( 'uk' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $uk_label ) . '</a> ';
		$html .= $en_url ? '<a href="' . esc_url( $en_url ) . '" hreflang="en"' . ( 'en' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $en_label ) . '</a>' : '<span class="ua-multilang-language-unavailable" aria-disabled="true">' . esc_html( $en_label ) . '</span>';
		return $html . '</nav>';
	}

	public function render_language_sitemap() {
		if ( ! get_query_var( 'ua_multilang_sitemap' ) ) { return; }
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		$ids = get_posts( array(
			'post_type' => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => 1000,
			'orderby' => 'ID',
			'order' => 'ASC',
			'fields' => 'ids',
			'no_found_rows' => true,
			'suppress_filters' => true,
		) );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( $ids as $post_id ) {
			$data = $this->translation_for( $post_id );
			if ( empty( $data['content'] ) && empty( $data['title'] ) ) { continue; }
			$uk = get_permalink( $post_id );
			$en = trailingslashit( $uk ) . 'en/';
			$modified = get_post_field( 'post_modified_gmt', $post_id );
			echo "<url><loc>" . esc_xml( $en ) . "</loc>";
			if ( $modified && '0000-00-00 00:00:00' !== $modified ) {
				echo '<lastmod>' . esc_xml( gmdate( 'c', strtotime( $modified . ' GMT' ) ) ) . '</lastmod>';
			}
			echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
			echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
			echo "</url>\n";
		}
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$translation = get_term_meta( $term->term_id, '_ua_multilang_term_en', true );
				if ( ! is_array( $translation ) || empty( $translation['name'] ) ) { continue; }
				$uk = get_term_link( $term );
				if ( is_wp_error( $uk ) ) { continue; }
				$en = trailingslashit( $uk ) . 'en/';
				echo "<url><loc>" . esc_xml( $en ) . "</loc>";
				echo '<xhtml:link rel="alternate" hreflang="uk" href="' . esc_url( $uk ) . '" />';
				echo '<xhtml:link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />';
				echo "</url>\n";
			}
		}
		echo "</urlset>";
		exit;
	}

	public function print_hreflang() {
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			if ( ! is_array( $data ) || empty( $data['name'] ) ) { return; }
			$uk = get_term_link( $term );
			if ( is_wp_error( $uk ) ) { return; }
			$en = trailingslashit( $uk ) . 'en/';
			echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
			echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
			return;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return; }
		$post_id = get_queried_object_id();
		$data = $this->translation_for( $post_id );
		if ( empty( $data['content'] ) && empty( $data['title'] ) ) { return; }
		$uk = get_permalink( $post_id );
		$en = trailingslashit( $uk ) . 'en/';
		echo "\n<link rel=\"alternate\" hreflang=\"uk\" href=\"" . esc_url( $uk ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"en\" href=\"" . esc_url( $en ) . "\" />\n";
		echo "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $uk ) . "\" />\n";
	}

	public function filter_seo_canonical( $canonical ) {
		if ( 'en' === $this->request_language && is_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$url = get_term_link( $term );
				if ( ! is_wp_error( $url ) ) { return trailingslashit( $url ) . 'en/'; }
			}
		}
		if ( 'en' === $this->request_language && is_singular( array( 'post', 'page' ) ) ) {
			return trailingslashit( get_permalink( get_queried_object_id() ) ) . 'en/';
		}
		return $canonical;
	}


	public function filter_seo_title( $title ) {
		if ( 'en' !== $this->request_language ) { return $title; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['name'] ) ? $data['name'] : $title;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $title; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_seo_description( $description ) {
		if ( 'en' !== $this->request_language ) { return $description; }
		if ( is_category() ) {
			$term = get_queried_object();
			$data = ( $term instanceof WP_Term ) ? get_term_meta( $term->term_id, '_ua_multilang_term_en', true ) : array();
			return is_array( $data ) && ! empty( $data['description'] ) ? wp_strip_all_tags( $data['description'] ) : $description;
		}
		if ( ! is_singular( array( 'post', 'page' ) ) ) { return $description; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['excerpt'] ) ? $data['excerpt'] : $description;
	}

	public function disable_english_redirect( $redirect, $requested ) {
		return 'en' === $this->request_language ? false : $redirect;
	}


	public function auto_switcher_header() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'header' === $settings['switcher_position'] ) {
			echo '<div class="ua-multilang-auto ua-multilang-header">' . $this->switcher_shortcode() . '</div>';
		}
	}

	/**
	 * Move or inject the switcher for themes that omit WordPress header/menu hooks.
	 * The existing server-rendered switcher is reused where possible to avoid duplicates.
	 */
	public function auto_switcher_theme_fallback() {
		$settings = get_option( self::OPT_KEY, array() );
		$position = isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : 'shortcode';
		if ( ! in_array( $position, array( 'header', 'menu' ), true ) ) { return; }
		?>
		<div class="ua-multilang-auto ua-multilang-theme-fallback-source" style="display:none" aria-hidden="true"><?php echo $this->switcher_shortcode(); ?></div>
		<script id="ua-multilang-theme-fallback">
		(function(){
			function placeSwitcher(){
				var position=<?php echo wp_json_encode( $position ); ?>;
				var existing=document.querySelector('.ua-multilang-auto .ua-multilang-switcher, .ua-multilang-auto .ua-multilang-switcher-label, .ua-multilang-menu-item .ua-multilang-switcher, .ua-multilang-menu-item .ua-multilang-switcher-label');
				if(!existing){return;}
				if(position==='header'){
					var header=document.querySelector('.elementor-location-header, #masthead, .site-header, header[role="banner"], header');
					if(!header){return;}
					var target=header.querySelector('.header-inner, .site-header-inner, .container, .inside-header, .elementor-container')||header;
					var wrapper=existing.closest('.ua-multilang-auto')||existing.closest('.ua-multilang-menu-item');
					if(wrapper && wrapper.parentNode!==target){target.appendChild(wrapper); wrapper.style.display=''; wrapper.removeAttribute('aria-hidden');}
					return;
				}
				if(position==='menu' && !document.querySelector('.ua-multilang-menu-item')){
					var nav=document.querySelector('.elementor-location-header nav, #masthead nav, .site-header nav, header nav, nav');
					if(!nav){return;}
					var list=nav.querySelector('ul');
					if(list){
						var item=document.createElement('li'); item.className='menu-item ua-multilang-menu-item';
						item.appendChild(existing.cloneNode(true)); list.appendChild(item);
					}else{
						var fallback=document.createElement('div'); fallback.className='ua-multilang-auto ua-multilang-menu-fallback';
						fallback.appendChild(existing.cloneNode(true)); nav.appendChild(fallback);
					}
				}
			}
			if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',placeSwitcher);}else{placeSwitcher();}
		})();
		</script>
		<?php
	}

	public function auto_switcher_menu( $items, $args ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'menu' === $settings['switcher_position'] ) {
			$items .= '<li class="menu-item ua-multilang-menu-item">' . $this->switcher_shortcode() . '</li>';
		}
		return $items;
	}

	public function auto_switcher_widget( $index, $has_widgets ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['switcher_position'] ) && 'widget' === $settings['switcher_position'] ) {
			echo '<div class="widget ua-multilang-auto ua-multilang-widget">' . $this->switcher_shortcode() . '</div>';
		}
	}


	public function auto_detect_language_script() {
		if ( is_admin() || ! is_singular( array( 'post', 'page' ) ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$mode = isset( $settings['language_mode'] ) ? $settings['language_mode'] : ( ( ! isset( $settings['auto_detect'] ) || ! empty( $settings['auto_detect'] ) ) ? 'browser' : 'off' );
		if ( 'off' === $mode ) { return; }
		$post_id = get_queried_object_id();
		$data = $this->translation_for( $post_id );
		if ( empty( $data['content'] ) && empty( $data['title'] ) ) { return; }
		$uk_url = get_permalink( $post_id );
		$en_url = trailingslashit( $uk_url ) . 'en/';
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		?>
		<script id="ua-multilang-language-detection">
		(function(){
			var cookieName='ua_multilang_lang';
			function readCookie(){var m=document.cookie.match(new RegExp('(?:^|; )'+cookieName+'=([^;]*)'));return m?decodeURIComponent(m[1]):'';}
			function saveChoice(lang){document.cookie=cookieName+'='+encodeURIComponent(lang)+'; path=/; max-age=2592000; SameSite=Lax';}
			document.addEventListener('click',function(event){var link=event.target.closest?event.target.closest('.ua-multilang-switcher a[hreflang]'):null;if(link){saveChoice(link.getAttribute('hreflang'));}});
			var select=document.querySelector('.ua-multilang-switcher-label select');if(select){select.addEventListener('change',function(){saveChoice(this.value.indexOf('/en/')!==-1?'en':'uk');},true);}
			var saved=readCookie();if(saved==='uk'||saved==='en'){return;}
			if(/bot|crawler|spider|slurp|googlebot|bingbot/i.test(navigator.userAgent)){return;}
			var mode=<?php echo wp_json_encode( $mode ); ?>;
			var browser=(navigator.languages&&navigator.languages.length?navigator.languages[0]:navigator.language||'uk').toLowerCase();
			var preferred=mode==='uk'?'uk':(mode==='en'?'en':(browser.indexOf('en')===0?'en':(browser.indexOf('uk')===0?'uk':'uk')));
			if(mode==='browser_region'&&browser.indexOf('en')!==0&&browser.indexOf('uk')!==0){var zone='';try{zone=Intl.DateTimeFormat().resolvedOptions().timeZone||'';}catch(e){}preferred=zone==='Europe/Kyiv'?'uk':'en';}
			var current=<?php echo wp_json_encode( $current ); ?>;
			var target=preferred==='en'?<?php echo wp_json_encode( $en_url ); ?>:<?php echo wp_json_encode( $uk_url ); ?>;
			saveChoice(preferred);if(preferred!==current){window.location.replace(target);}
		})();
		</script>
		<?php
	}
	public function print_custom_css() {
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! empty( $settings['custom_css'] ) ) {
			echo "<style id=\"ua-multilang-custom-css\">" . wp_strip_all_tags( $settings['custom_css'] ) . "</style>\n";
		}
	}

	private function current_domain() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = strtolower( preg_replace( '/^www\\./i', '', $host ) );
		return sanitize_text_field( $host );
	}

	private function is_local_site() {
		$host = $this->current_domain();
		return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true )
			|| '.local' === substr( $host, -6 )
			|| '.test' === substr( $host, -5 )
			|| '.localhost' === substr( $host, -10 );
	}

	public function license_status( $force = false ) {
		// PayBox whitelist grants PRO to both FREE and PRO archives.
		// Do not cache: whitelist changes must be reflected on the next request.
		if ( $this->is_local_site() ) { return array( 'valid' => true, 'status' => 'localhost', 'environment' => 'local' ); }
		$url = add_query_arg( array( 'service' => 'ua-multilang', 'domain' => $this->current_domain() ), 'https://uaserver.pp.ua/wp-json/upb/v1/status' );
		$response = wp_remote_get( $url, array( 'timeout' => 15, 'redirection' => 3, 'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ) ) );
		$result = array( 'valid' => false, 'status' => 'unavailable', 'environment' => '' );
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) ) {
				$result = array(
					'valid' => ! empty( $data['premium'] ) || ! empty( $data['valid'] ),
					'status' => sanitize_key( $data['state'] ?? $data['status'] ?? 'unknown' ),
					'environment' => sanitize_key( $data['environment'] ?? '' ),
					'expires' => absint( $data['expires'] ?? 0 ),
					'days_left' => absint( $data['days_left'] ?? 0 ),
				);
			}
		}
		return $result;
	}

	public function is_pro( $default = false ) {
		$license = $this->license_status( true );
		return ! empty( $license['valid'] );
	}


	public function schedule_auto_translation( $post_id, $post, $update ) {
		if ( ! is_object( $post ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) || 'publish' !== $post->post_status ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		if ( empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		if ( ! wp_next_scheduled( 'ua_multilang_auto_translate', array( (int) $post_id ) ) ) {
			wp_schedule_single_event( time() + 20, 'ua_multilang_auto_translate', array( (int) $post_id ) );
		}
	}

	public function run_auto_translation( $post_id ) {
		$post = get_post( absint( $post_id ) );
		$settings = get_option( self::OPT_KEY, array() );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || empty( $settings['auto_translate'] ) || ! $this->is_pro() ) { return; }
		$source_hash = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$existing = $this->translation_for( $post->ID );
		if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) { return; }
		if ( ! empty( $existing['source_hash'] ) && hash_equals( $existing['source_hash'], $source_hash ) && ! empty( $existing['content'] ) ) { return; }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			update_post_meta( $post->ID, '_ua_multilang_auto_error', sanitize_text_field( $translated->get_error_message() ) );
			return;
		}
		$translated['status'] = 'auto';
		$translated['source_hash'] = $source_hash;
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post->ID, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		delete_post_meta( $post->ID, '_ua_multilang_auto_error' );
	}

	public function ajax_bulk_start() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		if ( ! $this->is_pro() ) { wp_send_json_error( array( 'message' => 'Масовий переклад доступний у PRO. Перевірте активацію домену через PayBox.' ), 403 ); }
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		if ( ! in_array( $type, array( 'post', 'page' ), true ) ) { wp_send_json_error( array( 'message' => 'Невідомий тип матеріалів.' ), 400 ); }
		$active = get_option( 'ua_multilang_bulk_queue', array() );
		if ( is_array( $active ) && isset( $active['status'] ) && 'running' === $active['status'] ) { wp_send_json_error( array( 'message' => 'Інша черга перекладу вже виконується.' ), 409 ); }
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true, 'suppress_filters' => true ) );
		$queue = array(); $skipped = 0;
		foreach ( $posts as $id ) {
			$translation = $this->translation_for( $id );
			$source = get_post( $id );
			if ( ! $source ) { $skipped++; continue; }
			$hash = hash( 'sha256', $source->post_title . "\n" . $source->post_excerpt . "\n" . $source->post_content );
			if ( ! empty( $translation['status'] ) && in_array( $translation['status'], array( 'manual', 'needs_review' ), true ) ) { $skipped++; continue; }
			if ( ! empty( $translation['content'] ) && ! empty( $translation['source_hash'] ) && hash_equals( $translation['source_hash'], $hash ) ) { $skipped++; continue; }
			$queue[] = (int) $id;
		}
		$state = array( 'status' => $queue ? 'running' : 'completed', 'type' => $type, 'ids' => $queue, 'total' => count( $queue ), 'processed' => 0, 'failed' => 0, 'skipped' => $skipped, 'current' => 0, 'errors' => array(), 'started' => current_time( 'mysql' ) );
		update_option( 'ua_multilang_bulk_queue', $state, false );
		if ( $queue ) { wp_schedule_single_event( time() + 2, 'ua_multilang_bulk_worker' ); }
		wp_send_json_success( array( 'message' => $queue ? 'Чергу створено. До перекладу: ' . count( $queue ) . '. Сторінка може бути закрита — черга зберігається на сайті.' : 'Усі матеріали вже перекладені або мають ручний переклад.', 'total' => count( $queue ) ) );
	}

	public function ajax_bulk_status() {
		check_ajax_referer( 'ua_multilang_bulk', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Недостатньо прав.' ), 403 ); }
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || empty( $state ) ) { $state = array( 'status' => 'idle', 'total' => 0, 'processed' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => array() ); }
		$state['message'] = 'running' === ( $state['status'] ?? '' ) ? 'Масовий переклад виконується у фоновому режимі.' : ( 'completed' === ( $state['status'] ?? '' ) ? 'Масовий переклад завершено.' : 'Черга ще не запускалася.' );
		wp_send_json_success( $state );
	}

	public function run_bulk_worker() {
		if ( get_transient( 'ua_multilang_bulk_worker_lock' ) ) { return; }
		set_transient( 'ua_multilang_bulk_worker_lock', 1, 3 * MINUTE_IN_SECONDS );
		$state = get_option( 'ua_multilang_bulk_queue', array() );
		if ( ! is_array( $state ) || 'running' !== ( $state['status'] ?? '' ) || empty( $state['ids'] ) ) {
			delete_transient( 'ua_multilang_bulk_worker_lock' );
			return;
		}
		$id = (int) array_shift( $state['ids'] );
		$state['current'] = $id;
		update_option( 'ua_multilang_bulk_queue', $state, false );
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			$state['failed']++;
			$state['errors'][] = 'Матеріал #' . $id . ': не знайдено або він більше не опублікований.';
		} else {
			$existing = $this->translation_for( $id );
			if ( ! empty( $existing['status'] ) && in_array( $existing['status'], array( 'manual', 'needs_review' ), true ) ) {
				$state['skipped']++;
			} else {
				$translated = $this->request_translation( $post );
				if ( is_wp_error( $translated ) ) {
					$state['failed']++;
					$state['errors'][] = '#' . $id . ' ' . wp_strip_all_tags( $translated->get_error_message() );
				} else {
					$translated['status'] = 'auto';
					$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
					$translated['updated'] = current_time( 'mysql' );
					update_post_meta( $id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
					delete_post_meta( $id, '_ua_multilang_auto_error' );
				}
			}
		}
		$state['processed']++;
		$state['current'] = 0;
		if ( empty( $state['ids'] ) ) { $state['status'] = 'completed'; $state['finished'] = current_time( 'mysql' ); }
		update_option( 'ua_multilang_bulk_queue', $state, false );
		delete_transient( 'ua_multilang_bulk_worker_lock' );
		if ( 'running' === $state['status'] ) { wp_schedule_single_event( time() + 3, 'ua_multilang_bulk_worker' ); }
	}

	private function request_translation( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'ua_multilang_invalid_post', 'Запис не знайдено.' );
		}
		$endpoint = 'https://uaserver.pp.ua/wp-json/uapm/v1/projects/ua-multilang/translate';
		$response = wp_safe_remote_post( $endpoint, array(
			'timeout' => 120,
			'redirection' => 0,
			'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang/' . UA_MULTILANG_VERSION ),
			'body' => array(
				'domain' => $this->current_domain(),
				'title' => $post->post_title,
				'excerpt' => $post->post_excerpt,
				'content' => $post->post_content,
			),
		) );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'ua_multilang_ai_connection', 'Не вдалося з’єднатися з центральним AI-сервісом UA Project Manager: ' . $response->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$translated = isset( $data['translation'] ) && is_array( $data['translation'] ) ? $data['translation'] : array();
		if ( $code < 200 || $code >= 300 || empty( $translated['title'] ) || empty( $translated['content'] ) ) {
			$message = ! empty( $data['message'] ) ? sanitize_text_field( $data['message'] ) : 'Центральний AI-сервіс не повернув коректний переклад.';
			return new WP_Error( 'ua_multilang_ai_invalid', $message );
		}
		return array(
			'title' => sanitize_text_field( $translated['title'] ),
			'excerpt' => isset( $translated['excerpt'] ) ? sanitize_textarea_field( $translated['excerpt'] ) : '',
			'content' => wp_kses_post( $translated['content'] ),
		);
	}


	public function ajax_generate_translation() {
		check_ajax_referer( 'ua_multilang_generate', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this content.', 'ua-multilang' ) ), 403 );
		}
		if ( ! $this->is_pro() ) {
			wp_send_json_error( array( 'message' => 'Функція доступна лише у PRO. Перевірте доступ у UA Project Manager.' ), 403 );
		}
		$post = get_post( $post_id );
		if ( ! $post ) { wp_send_json_error( array( 'message' => __( 'Content not found.', 'ua-multilang' ) ), 404 ); }
		$translated = $this->request_translation( $post );
		if ( is_wp_error( $translated ) ) {
			wp_send_json_error( array( 'message' => $translated->get_error_message() ), 502 );
		}
		$translated['status'] = 'manual';
		$translated['source_hash'] = hash( 'sha256', $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
		$translated['updated'] = current_time( 'mysql' );
		update_post_meta( $post_id, self::META_KEY, array( 'en' => $translated, 'schema' => 1 ) );
		wp_send_json_success( $translated );
	}




	public function translate_admin_strings( $translated, $original, $domain ) {
		if ( ! is_admin() && 'en' === $this->request_language ) {
			$map = $this->system_translation_map();
			if ( isset( $map[ $original ] ) ) { return $map[ $original ]; }
			if ( isset( $map[ $translated ] ) ) { return $map[ $translated ]; }
			return $translated;
		}
		if ( ! is_admin() || 'ua-multilang' !== $domain || 0 !== strpos( strtolower( (string) get_locale() ), 'uk' ) ) { return $translated; }
		$map = array(
			'UA Multilang — English version' => 'UA Multilang — англійська версія',
			'The English version is stored with this post. No duplicate WordPress page or post is created.' => 'Англійська версія зберігається разом із цим записом. Дублікат сторінки або запису WordPress не створюється.',
			'English title' => 'Заголовок англійською',
			'English excerpt' => 'Короткий опис англійською',
			'English content' => 'Вміст англійською',
			'Translation saved: %s' => 'Переклад збережено: %s',
			'No English translation saved yet.' => 'Англійський переклад ще не збережено.',
			'Generate with AI (PRO)' => 'Створити переклад за допомогою AI (PRO)',
			'Generating…' => 'Створення перекладу…',
			'Generated. Update the post to save the translation.' => 'Переклад створено. Оновіть запис, щоб зберегти його.',
			'You are not allowed to edit this content.' => 'Недостатньо прав для редагування цього вмісту.',
			'Content not found.' => 'Вміст не знайдено.',
			'Language' => 'Мова',
			'Settings' => 'Налаштування',
			'WordPress tools, plugins and hosting solutions.' => 'Інструменти WordPress, плагіни та хостинг.',
		);
		return isset( $map[ $original ] ) ? $map[ $original ] : $translated;
	}

	public function admin_footer_ad() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! function_exists( 'get_current_screen' ) ) { return; }
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, 'ua-multilang' ) ) { return; }

		$headers = array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang-Admin-Promo/' . UA_MULTILANG_VERSION );
		$config_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/project-config/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$config = array();
		if ( ! is_wp_error( $config_response ) && 200 === (int) wp_remote_retrieve_response_code( $config_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $config_response ), true );
			if ( is_array( $decoded ) ) { $config = $decoded; }
		}

		$ad_response = wp_safe_remote_get( 'https://uaserver.pp.ua/wp-json/uapm/v1/ad/ua-multilang', array( 'timeout' => 6, 'redirection' => 2, 'headers' => $headers ) );
		$ad = array();
		if ( ! is_wp_error( $ad_response ) && 200 === (int) wp_remote_retrieve_response_code( $ad_response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $ad_response ), true );
			if ( is_array( $decoded ) ) { $ad = $decoded; }
		}

		$ad_html = ! empty( $ad['active'] ) && ! empty( $ad['html'] ) ? wp_kses_post( (string) $ad['html'] ) : '';
		$banner_html = ! empty( $config['project_banner_html'] ) ? wp_kses_post( (string) $config['project_banner_html'] ) : '';
		$projects_url = ! empty( $config['all_projects_url'] ) ? esc_url( $config['all_projects_url'] ) : 'https://uaserver.pp.ua/projects/';
		echo '<div class="ua-multilang-admin-promo" style="box-sizing:border-box;margin:18px 20px 24px 0;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:8px;text-align:center;">';
		if ( '' !== trim( $ad_html ) ) { echo '<div class="ua-multilang-admin-ad">' . $ad_html . '</div>'; }
		if ( '' !== trim( $banner_html ) ) { echo '<div class="ua-multilang-admin-banner" style="margin-top:10px;">' . $banner_html . '</div>'; }
		if ( $projects_url ) { echo '<p style="margin:10px 0 0;"><a href="' . esc_url( $projects_url ) . '" target="_blank" rel="noopener noreferrer">Усі наші проєкти →</a></p>'; }
		echo '</div>';
	}

	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=ua-multilang' ) ) . '">' . esc_html__( 'Settings', 'ua-multilang' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}


}

register_activation_hook( __FILE__, array( 'UA_Multilang', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'UA_Multilang', 'deactivate' ) );
UA_Multilang::instance();

/**
 * GitHub Releases updater. Uses the UAServer plugin-update flow.
 */
final class UA_Multilang_GitHub_Updater {
	const REPO = 'portallcomua/UA-multilang';
	const CACHE = 'ua_multilang_latest_release';
	const PLUGIN = 'UA-Multilang/UA-Multilang.php';
	private static $cache = null;

	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'native_update' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'inject_update' ) );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'inject_update' ), 20 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_action( 'load-plugins.php', array( __CLASS__, 'refresh_plugins_screen' ), 1 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_package_directory' ), 10, 4 );
	}

	private static function release() {
		if ( is_array( self::$cache ) ) { return self::$cache; }
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && ! empty( $cached['tag_name'] ) ) {
			self::$cache = $cached;
			return $cached;
		}
		$url = 'https://api.github.com/repos/' . self::REPO . '/releases/latest';
		$args = array(
			'timeout' => 20,
			'redirection' => 3,
			'headers' => array(
				'Accept' => 'application/vnd.github+json',
				'User-Agent' => 'UA-Multilang-WordPress-Updater',
				'X-GitHub-Api-Version' => '2022-11-28',
			),
		);
		$response = wp_remote_get( $url, $args );
		$data = array();
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
		}
		// Fallback: GitHub's public release page may still work when API rate limits are reached.
		if ( empty( $data['tag_name'] ) ) {
			$page = wp_remote_get( 'https://github.com/' . self::REPO . '/releases/latest', array(
				'timeout' => 20,
				'redirection' => 5,
				'headers' => array( 'Accept' => 'text/html', 'User-Agent' => 'UA-Multilang-WordPress-Updater' ),
			) );
			if ( ! is_wp_error( $page ) && 200 === (int) wp_remote_retrieve_response_code( $page ) ) {
				$html = (string) wp_remote_retrieve_body( $page );
				$repo_q = preg_quote( self::REPO, '~' );
				if ( preg_match( '~/' . $repo_q . '/releases/tag/([^"?#/<>]+)~i', $html, $match ) ) {
					$tag = rawurldecode( html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' ) );
					$version = ltrim( $tag, 'vV' );
					if ( preg_match( '/^\d+(?:\.\d+){1,3}(?:[-+][a-zA-Z0-9.-]+)?$/', $version ) ) {
						$encoded_tag = rawurlencode( $tag );
						$data = array(
							'tag_name' => $tag,
							'html_url' => 'https://github.com/' . self::REPO . '/releases/tag/' . $encoded_tag,
							'zipball_url' => 'https://github.com/' . self::REPO . '/archive/refs/tags/' . $encoded_tag . '.zip',
							'assets' => array(
								array(
									'name' => 'ua-multilang-free.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-free.zip',
								),
								array(
									'name' => 'ua-multilang-pro.zip',
									'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang-pro.zip',
								),
							),
						);
					}
				}
			}
		}
		if ( empty( $data['tag_name'] ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return array();
		}
		self::$cache = $data;
		set_transient( self::CACHE, $data, 15 * MINUTE_IN_SECONDS );
		return $data;
	}
	private static function version( $release ) {
		return isset( $release['tag_name'] ) ? ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' ) : '';
	}

	private static function package( $release ) {
		$asset_name = ( defined( 'UA_MULTILANG_EDITION' ) && 'free' === UA_MULTILANG_EDITION )
			? 'ua-multilang-free.zip'
			: 'ua-multilang-pro.zip';
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( ! empty( $asset['name'] ) && $asset_name === strtolower( $asset['name'] ) && ! empty( $asset['browser_download_url'] ) ) {
					return esc_url_raw( $asset['browser_download_url'] );
				}
			}
		}
		return '';
	}

	private static function update_object( $plugin, $release ) {
		$version = self::version( $release );
		$package = self::package( $release );
		if ( ! $version || ! $package ) { return false; }
		return (object) array(
			'id' => 'https://github.com/' . self::REPO,
			'slug' => 'ua-multilang',
			'plugin' => $plugin,
			'new_version' => $version,
			'url' => ! empty( $release['html_url'] ) ? esc_url_raw( $release['html_url'] ) : 'https://github.com/' . self::REPO . '/releases/latest',
			'package' => $package,
			'tested' => get_bloginfo( 'version' ),
		);
	}

	public static function native_update( $update, $plugin_data, $plugin_file, $locales = array() ) {
		$uri = isset( $plugin_data['UpdateURI'] ) ? $plugin_data['UpdateURI'] : ( isset( $plugin_data['Update URI'] ) ? $plugin_data['Update URI'] : '' );
		if ( ! $uri || false === strpos( $uri, 'github.com/' . self::REPO ) ) { return $update; }
		$release = self::release();
		$remote = self::version( $release );
		$local = isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : UA_MULTILANG_VERSION;
		if ( ! $remote || ! version_compare( $remote, $local, '>' ) ) { return $update; }
		return self::update_object( $plugin_file, $release ) ?: $update;
	}

	public static function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) { return $transient; }
		$release = self::release();
		$remote = self::version( $release );
		if ( ! $remote || ! version_compare( $remote, UA_MULTILANG_VERSION, '>' ) ) { return $transient; }
		$update = self::update_object( self::PLUGIN, $release );
		if ( $update ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) { $transient->response = array(); }
			$transient->response[ self::PLUGIN ] = $update;
		}
		return $transient;
	}

	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ua-multilang' !== $args->slug ) { return $result; }
		$release = self::release();
		if ( ! $release ) { return $result; }
		return (object) array(
			'name' => 'UA Multilang',
			'slug' => 'ua-multilang',
			'version' => self::version( $release ),
			'author' => '<a href="https://uaserver.pp.ua/">UAServer</a>',
			'homepage' => 'https://github.com/' . self::REPO,
			'download_link' => self::package( $release ),
			'sections' => array( 'description' => 'Two language versions for WordPress without duplicate posts.', 'changelog' => isset( $release['body'] ) ? wp_kses_post( $release['body'] ) : '' ),
		);
	}

	public static function refresh_plugins_screen() {
		if ( ! current_user_can( 'update_plugins' ) ) { return; }
		delete_transient( self::CACHE );
		if ( function_exists( 'wp_update_plugins' ) ) { wp_update_plugins(); }
	}

	public static function fix_package_directory( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( empty( $hook_extra['plugin'] ) || self::PLUGIN !== $hook_extra['plugin'] ) { return $source; }
		$expected = trailingslashit( $remote_source ) . 'UA-Multilang/';
		if ( is_dir( $expected ) ) { return $expected; }
		return $source;
	}
}
add_action( 'plugins_loaded', array( 'UA_Multilang_GitHub_Updater', 'init' ), 30 );
