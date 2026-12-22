<?php
/**
 * Plugin Name: UA Multilang
 * Description: Ukrainian and English language versions for WordPress content, stored without duplicate posts.
 * Version: 1.0.0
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
define( 'UA_MULTILANG_VERSION', '1.0.0' );
define( 'UA_MULTILANG_FILE', __FILE__ );
define( 'UA_MULTILANG_DIR', plugin_dir_path( __FILE__ ) );
define( 'UA_MULTILANG_URL', plugin_dir_url( __FILE__ ) );

final class UA_Multilang {
	const META_KEY = '_ua_multilang_translations';
	const OPT_KEY  = 'ua_multilang_settings';
	const PAYBOX_BASE = 'https://uaserver.pp.ua/wp-json/upb/v1';
	const PAYBOX_SERVICE = 'ua-multilang';
	const TRIAL_DAYS = 7;

	private static $instance = null;
	private $request_language = 'uk';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'register_rewrite' ) );
		add_action( 'template_redirect', array( $this, 'render_language_sitemap' ) );
		add_filter( 'robots_txt', array( $this, 'add_sitemap_to_robots' ), 10, 2 );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_filter( 'request', array( $this, 'resolve_language_request' ) );
		add_action( 'pre_get_posts', array( $this, 'capture_language' ), 1 );
		add_filter( 'the_title', array( $this, 'filter_title' ), 20, 2 );
		add_filter( 'the_content', array( $this, 'filter_content' ), 8 );
		add_filter( 'get_the_excerpt', array( $this, 'filter_excerpt' ), 20, 2 );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_translation' ), 10, 2 );
		add_action( 'save_post', array( $this, 'schedule_auto_translation' ), 20, 3 );
		add_action( 'ua_multilang_auto_translate', array( $this, 'run_auto_translation' ), 10, 1 );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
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
		add_filter( 'wp_nav_menu_items', array( $this, 'auto_switcher_menu' ), 10, 2 );
		add_action( 'dynamic_sidebar_after', array( $this, 'auto_switcher_widget' ), 10, 2 );
		add_action( 'wp_head', array( $this, 'print_custom_css' ), 99 );
		add_action( 'wp_footer', array( $this, 'auto_detect_language_script' ), 99 );
		add_shortcode( 'ua_multilang_switcher', array( $this, 'switcher_shortcode' ) );
		add_action( 'wp_ajax_ua_multilang_generate', array( $this, 'ajax_generate_translation' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice' ) );
		add_action( 'admin_footer', array( $this, 'admin_footer_ad' ), 99 );
		add_action( 'admin_post_ua_multilang_check_license', array( $this, 'handle_check_license' ) );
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
		add_rewrite_rule( '^ua-multilang-sitemap\.xml$', 'index.php?ua_multilang_sitemap=1', 'top' );
		add_rewrite_rule( '^(.+?)/en/?$', 'index.php?ua_multilang_lang=en&ua_multilang_path=$matches[1]', 'top' );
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

		if ( ! $post || 'publish' !== $post->post_status ) {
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
		$old = get_option( self::OPT_KEY, array() );
		$input = is_array( $input ) ? $input : array();
		return array(
			'switcher_style' => isset( $input['switcher_style'] ) && in_array( $input['switcher_style'], array( 'flags', 'dropdown', 'codes', 'flag_label' ), true ) ? $input['switcher_style'] : 'flag_label',
			'switcher_position' => isset( $input['switcher_position'] ) && in_array( $input['switcher_position'], array( 'shortcode', 'menu', 'header', 'widget' ), true ) ? $input['switcher_position'] : 'shortcode',
			'auto_detect' => isset( $input['auto_detect'] ) ? 1 : 0,
			'auto_translate' => isset( $input['auto_translate'] ) ? 1 : 0,
			'admin_footer_ad' => isset( $input['admin_footer_ad'] ) ? 1 : 0,
			'custom_css' => isset( $input['custom_css'] ) ? sanitize_textarea_field( $input['custom_css'] ) : '',
			'openai_key' => ! empty( $input['openai_key'] ) ? sanitize_text_field( $input['openai_key'] ) : ( isset( $old['openai_key'] ) ? $old['openai_key'] : '' ),
			'model' => ! empty( $input['model'] ) ? sanitize_text_field( $input['model'] ) : 'gpt-4o-mini',
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		$license = $this->license_status();
		$trial_started = (int) get_option( 'ua_multilang_trial_started', time() );
		$trial_until = $trial_started + ( self::TRIAL_DAYS * DAY_IN_SECONDS );
		$trial_days_left = max( 0, (int) ceil( ( $trial_until - time() ) / DAY_IN_SECONDS ) );
		$is_pro = $this->is_pro();
		$checkout_url = $this->checkout_url();
		?>
		<div class="wrap">
			<h1>UA Multilang</h1>
			<?php if ( isset( $_GET['uaal_license_checked'] ) ) : ?>
				<div class="notice notice-<?php echo 'active' === sanitize_key( wp_unslash( $_GET['uaal_license_checked'] ) ) ? 'success' : 'warning'; ?> inline"><p><?php echo 'active' === sanitize_key( wp_unslash( $_GET['uaal_license_checked'] ) ) ? esc_html__( 'PayBox confirmed an active PRO license.', 'ua-multilang' ) : esc_html__( 'No active PRO license was found for this domain.', 'ua-multilang' ); ?></p></div>
			<?php endif; ?>
			<div class="notice notice-<?php echo $is_pro ? 'success' : 'warning'; ?> inline"><p>
				<strong><?php echo $is_pro ? esc_html__( 'PRO active', 'ua-multilang' ) : esc_html__( 'Free version', 'ua-multilang' ); ?></strong>
				<?php if ( 'pro' === UA_MULTILANG_EDITION && ! $license['valid'] && ! $this->is_local_site() && $trial_days_left > 0 ) : ?>
					— <?php printf( esc_html__( 'Full-featured trial: %d days left.', 'ua-multilang' ), $trial_days_left ); ?>
				<?php elseif ( 'pro' === UA_MULTILANG_EDITION && ! $license['valid'] && ! $this->is_local_site() ) : ?>
					— <?php esc_html_e( 'Trial ended. Existing translations remain visible; new AI translations are paused.', 'ua-multilang' ); ?>
				<?php elseif ( 'free' === UA_MULTILANG_EDITION ) : ?>
					— <?php esc_html_e( 'Free edition is permanent. Install PRO to start the 7-day full-featured trial.', 'ua-multilang' ); ?>
				<?php endif; ?>
			</p></div>
			<p><?php esc_html_e( 'One WordPress post or page, two language versions, separate language URLs.', 'ua-multilang' ); ?></p>
			<p><?php esc_html_e( 'One WordPress post or page, two language versions, separate language URLs.', 'ua-multilang' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'ua_multilang_settings_group' ); ?>
				<table class="form-table">
					<tr><th scope="row"><label for="uaal-style"><?php esc_html_e( 'Switcher appearance', 'ua-multilang' ); ?></label></th><td>
						<select id="uaal-style" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_style]">
							<option value="flags" <?php selected( isset( $settings['switcher_style'] ) ? $settings['switcher_style'] : '', 'flags' ); ?>>🇺🇦 🇬🇧</option>
							<option value="dropdown" <?php selected( isset( $settings['switcher_style'] ) ? $settings['switcher_style'] : '', 'dropdown' ); ?>><?php esc_html_e( 'Dropdown', 'ua-multilang' ); ?></option>
							<option value="codes" <?php selected( isset( $settings['switcher_style'] ) ? $settings['switcher_style'] : '', 'codes' ); ?>>UK | EN</option>
							<option value="flag_label" <?php selected( isset( $settings['switcher_style'] ) ? $settings['switcher_style'] : 'flag_label', 'flag_label' ); ?>>🇺🇦 Українська | 🇬🇧 English</option>
						</select>
					</td></tr>
					<tr><th scope="row"><label for="uaal-position"><?php esc_html_e( 'Switcher position', 'ua-multilang' ); ?></label></th><td>
						<select id="uaal-position" name="<?php echo esc_attr( self::OPT_KEY ); ?>[switcher_position]">
							<option value="shortcode" <?php selected( isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : 'shortcode', 'shortcode' ); ?>><?php esc_html_e( 'Shortcode only', 'ua-multilang' ); ?></option>
							<option value="menu" <?php selected( isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : '', 'menu' ); ?>><?php esc_html_e( 'Navigation menu', 'ua-multilang' ); ?></option>
							<option value="header" <?php selected( isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : '', 'header' ); ?>><?php esc_html_e( 'Header area', 'ua-multilang' ); ?></option>
							<option value="widget" <?php selected( isset( $settings['switcher_position'] ) ? $settings['switcher_position'] : '', 'widget' ); ?>><?php esc_html_e( 'Widget area', 'ua-multilang' ); ?></option>
						</select>
					</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Automatic language selection', 'ua-multilang' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT_KEY ); ?>[auto_detect]" value="1" <?php checked( ! isset( $settings['auto_detect'] ) || ! empty( $settings['auto_detect'] ) ); ?>> <?php esc_html_e( 'Suggest language using the visitor’s browser language on the first visit. A manual selection is remembered for 30 days.', 'ua-multilang' ); ?></label></td></tr>
					<tr><th scope="row"><label for="uaal-css"><?php esc_html_e( 'Custom CSS', 'ua-multilang' ); ?></label></th><td><textarea id="uaal-css" class="large-text code" rows="5" name="<?php echo esc_attr( self::OPT_KEY ); ?>[custom_css]"><?php echo esc_textarea( isset( $settings['custom_css'] ) ? $settings['custom_css'] : '' ); ?></textarea></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Automatic translation', 'ua-multilang' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT_KEY ); ?>[auto_translate]" value="1" <?php checked( ! empty( $settings['auto_translate'] ) ); ?>> <?php esc_html_e( 'Automatically generate or refresh the English version after saving the Ukrainian post (PRO/trial).', 'ua-multilang' ); ?></label></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Admin footer promotion', 'ua-multilang' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT_KEY ); ?>[admin_footer_ad]" value="1" <?php checked( ! isset( $settings['admin_footer_ad'] ) || ! empty( $settings['admin_footer_ad'] ) ); ?>> <?php esc_html_e( 'Show the UAServer promotion in the WordPress admin footer only.', 'ua-multilang' ); ?></label></td></tr>
					<tr><th scope="row"><label for="uaal-model"><?php esc_html_e( 'OpenAI model (PRO)', 'ua-multilang' ); ?></label></th><td><input id="uaal-model" class="regular-text" name="<?php echo esc_attr( self::OPT_KEY ); ?>[model]" value="<?php echo esc_attr( isset( $settings['model'] ) ? $settings['model'] : 'gpt-4o-mini' ); ?>"></td></tr>
					<tr><th scope="row"><label for="uaal-key"><?php esc_html_e( 'OpenAI API key (PRO)', 'ua-multilang' ); ?></label></th><td><input id="uaal-key" type="password" autocomplete="new-password" class="regular-text" name="<?php echo esc_attr( self::OPT_KEY ); ?>[openai_key]" value="<?php echo esc_attr( isset( $settings['openai_key'] ) ? $settings['openai_key'] : '' ); ?>"><p class="description"><?php esc_html_e( 'Stored on this WordPress site and never printed in the public page source.', 'ua-multilang' ); ?></p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<hr>
			<h2><?php esc_html_e( 'UA Project Manager — PayBox license', 'ua-multilang' ); ?></h2>
			<p><?php echo $license['valid'] ? esc_html__( 'A lifetime PRO license is active for this domain.', 'ua-multilang' ) : esc_html__( 'No active PRO license found for this domain.', 'ua-multilang' ); ?></p>
			<?php if ( ! empty( $license['message'] ) ) : ?><p class="description"><?php echo esc_html( $license['message'] ); ?></p><?php endif; ?>
			<p><code><?php echo esc_html( $this->current_domain() ); ?></code></p>
			<?php if ( $checkout_url ) : ?><p><a class="button button-primary" href="<?php echo esc_url( $checkout_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Buy lifetime PRO — one domain', 'ua-multilang' ); ?></a></p><?php else : ?><p class="description"><?php esc_html_e( 'PayBox service “ua-multilang” is not yet configured or enabled in UA Project Manager.', 'ua-multilang' ); ?></p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ua_multilang_check_license">
				<?php wp_nonce_field( 'ua_multilang_check_license' ); ?>
				<?php submit_button( __( 'Check license now', 'ua-multilang' ), 'secondary', 'submit', false ); ?>
			</form>
			<p class="description"><?php esc_html_e( 'License: lifetime, one production domain. Localhost is allowed. Payments and license status are handled by UA Project Manager PayBox; no Freemius SDK is installed in this plugin.', 'ua-multilang' ); ?></p>
			<hr><p><strong><?php esc_html_e( 'Switcher shortcode:', 'ua-multilang' ); ?></strong> <code>[ua_multilang_switcher]</code></p>
		</div>
		<?php
	}

	public function switcher_shortcode() {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) { return ''; }
		$post = get_post( $post_id );
		if ( ! $post ) { return ''; }
		$translations = $this->translation_for( $post_id );
		$has_en = ! empty( $translations['content'] ) || ! empty( $translations['title'] );
		$uk_url = get_permalink( $post_id );
		$en_url = trailingslashit( $uk_url ) . 'en/';
		$style = get_option( self::OPT_KEY, array() );
		$style = isset( $style['switcher_style'] ) ? $style['switcher_style'] : 'flag_label';
		if ( ! $has_en ) { return ''; }
		$current = 'en' === $this->request_language ? 'en' : 'uk';
		$labels = array(
			'uk' => array( 'flag' => '🇺🇦', 'name' => 'Українська', 'code' => 'UK' ),
			'en' => array( 'flag' => '🇬🇧', 'name' => 'English', 'code' => 'EN' ),
		);
		if ( 'dropdown' === $style ) {
			$html = '<label class="ua-multilang-switcher-label"><span class="screen-reader-text">' . esc_html__( 'Language', 'ua-multilang' ) . '</span><select class="ua-multilang-switcher" onchange="if(this.value){window.location.href=this.value}">';
			$html .= '<option value="' . esc_url( $uk_url ) . '"' . selected( $current, 'uk', false ) . '>🇺🇦 Українська</option>';
			$html .= '<option value="' . esc_url( $en_url ) . '"' . selected( $current, 'en', false ) . '>🇬🇧 English</option>';
			return $html . '</select></label>';
		}
		$html = '<nav class="ua-multilang-switcher" aria-label="' . esc_attr__( 'Language', 'ua-multilang' ) . '">';
		foreach ( array( 'uk', 'en' ) as $lang ) {
			if ( 'en' === $lang && ! $has_en ) { continue; }
			$url = 'en' === $lang ? $en_url : $uk_url;
			$label = 'flags' === $style ? $labels[ $lang ]['flag'] : ( 'codes' === $style ? $labels[ $lang ]['code'] : $labels[ $lang ]['flag'] . ' ' . $labels[ $lang ]['name'] );
			$html .= '<a href="' . esc_url( $url ) . '" hreflang="' . esc_attr( $lang ) . '"' . ( $current === $lang ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a> ';
		}
		return $html . '</nav>';
	}


	public function add_sitemap_to_robots( $output, $public ) {
		if ( $public ) {
			$output .= "\nSitemap: " . home_url( '/ua-multilang-sitemap.xml' ) . "\n";
		}
		return $output;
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
		echo "</urlset>";
		exit;
	}

	public function print_hreflang() {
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
		if ( 'en' === $this->request_language && is_singular( array( 'post', 'page' ) ) ) {
			return trailingslashit( get_permalink( get_queried_object_id() ) ) . 'en/';
		}
		return $canonical;
	}


	public function filter_seo_title( $title ) {
		if ( 'en' !== $this->request_language || ! is_singular( array( 'post', 'page' ) ) ) { return $title; }
		$data = $this->translation_for( get_queried_object_id() );
		return ! empty( $data['title'] ) ? $data['title'] : $title;
	}

	public function filter_seo_description( $description ) {
		if ( 'en' !== $this->request_language || ! is_singular( array( 'post', 'page' ) ) ) { return $description; }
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
		if ( isset( $settings['auto_detect'] ) && empty( $settings['auto_detect'] ) ) { return; }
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
			function readCookie(){
				var match=document.cookie.match(new RegExp('(?:^|; )'+cookieName+'=([^;]*)'));
				return match ? decodeURIComponent(match[1]) : '';
			}
			function saveChoice(lang){
				document.cookie=cookieName+'='+encodeURIComponent(lang)+'; path=/; max-age=2592000; SameSite=Lax';
			}
			document.addEventListener('click',function(event){
				var link=event.target.closest ? event.target.closest('.ua-multilang-switcher a[hreflang]') : null;
				if(link){saveChoice(link.getAttribute('hreflang'));}
			});
			var select=document.querySelector('.ua-multilang-switcher-label select');
			if(select){select.addEventListener('change',function(){saveChoice(this.value.indexOf('/en/')!==-1?'en':'uk');});}
			var saved=readCookie();
			if(saved==='uk'||saved==='en'){return;}
			if(/bot|crawler|spider|slurp/i.test(navigator.userAgent)){return;}
			var browser=(navigator.languages&&navigator.languages.length?navigator.languages[0]:navigator.language||'uk').toLowerCase();
			var preferred=browser.indexOf('en')===0?'en':'uk';
			var current=<?php echo wp_json_encode( $current ); ?>;
			var target=preferred==='en'?<?php echo wp_json_encode( $en_url ); ?>:<?php echo wp_json_encode( $uk_url ); ?>;
			saveChoice(preferred);
			if(preferred!==current){window.location.replace(target);}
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
		$host = strtolower( preg_replace( '/^www\./i', '', $host ) );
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
		if ( 'pro' !== UA_MULTILANG_EDITION ) { return array( 'valid' => false, 'status' => 'free', 'message' => __( 'Install the PRO edition to activate a license.', 'ua-multilang' ) ); }
		if ( $this->is_local_site() ) {
			return array( 'valid' => true, 'status' => 'localhost', 'message' => __( 'Localhost development is allowed.', 'ua-multilang' ) );
		}
		$cached = get_transient( 'ua_multilang_paybox_license' );
		if ( ! $force && is_array( $cached ) && isset( $cached['valid'] ) ) { return $cached; }
		$url = add_query_arg(
			array( 'service' => self::PAYBOX_SERVICE, 'domain' => $this->current_domain() ),
			self::PAYBOX_BASE . '/status'
		);
		$response = wp_remote_get( $url, array(
			'timeout' => 15,
			'redirection' => 3,
			'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang-PayBox/1.0' ),
		) );
		$result = array( 'valid' => false, 'status' => 'unavailable', 'message' => __( 'PayBox license service is temporarily unavailable.', 'ua-multilang' ) );
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) ) {
				$result = array(
					'valid' => ! empty( $data['premium'] ) || ! empty( $data['valid'] ),
					'status' => isset( $data['state'] ) ? sanitize_key( $data['state'] ) : ( isset( $data['status'] ) ? sanitize_key( $data['status'] ) : 'unknown' ),
					'message' => isset( $data['message'] ) ? sanitize_text_field( $data['message'] ) : '',
					'expires' => isset( $data['expires'] ) ? absint( $data['expires'] ) : 0,
					'lifetime' => ! empty( $data['lifetime'] ),
				);
			}
		}
		set_transient( 'ua_multilang_paybox_license', $result, 30 * MINUTE_IN_SECONDS );
		return $result;
	}

	public function is_pro( $default = false ) {
		if ( $this->is_local_site() ) { return true; }
		if ( 'pro' !== UA_MULTILANG_EDITION ) { return false; }
		$license = $this->license_status();
		if ( ! empty( $license['valid'] ) ) { return true; }
		$started = (int) get_option( 'ua_multilang_trial_started', 0 );
		if ( ! $started ) {
			$started = time();
			add_option( 'ua_multilang_trial_started', $started, '', false );
		}
		return time() < ( $started + self::TRIAL_DAYS * DAY_IN_SECONDS );
	}

	private function checkout_url() {
		$cached = get_transient( 'ua_multilang_paybox_service' );
		if ( is_array( $cached ) && isset( $cached['checkout_url'] ) ) { return $cached['checkout_url']; }
		$url = add_query_arg( array( 'service' => self::PAYBOX_SERVICE, 'locale' => 'uk' ), self::PAYBOX_BASE . '/service' );
		$response = wp_remote_get( $url, array(
			'timeout' => 15,
			'redirection' => 3,
			'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Multilang-PayBox/1.0' ),
		) );
		$data = array();
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $decoded ) ) { $data = $decoded; }
		}
		$link = '';
		foreach ( array( 'checkout_url', 'url', 'privat_url' ) as $key ) {
			if ( ! empty( $data[ $key ] ) && wp_http_validate_url( $data[ $key ] ) ) { $link = esc_url_raw( $data[ $key ] ); break; }
		}
		set_transient( 'ua_multilang_paybox_service', array( 'checkout_url' => $link ), 30 * MINUTE_IN_SECONDS );
		return $link;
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

	private function request_translation( $post ) {
		$settings = get_option( self::OPT_KEY, array() );
		if ( empty( $settings['openai_key'] ) ) { return new WP_Error( 'ua_multilang_missing_key', __( 'Add your OpenAI API key in Settings → UA Multilang.', 'ua-multilang' ) ); }
		$payload = array(
			'model' => ! empty( $settings['model'] ) ? $settings['model'] : 'gpt-4o-mini',
			'response_format' => array( 'type' => 'json_object' ),
			'messages' => array(
				array( 'role' => 'system', 'content' => 'Translate the supplied Ukrainian WordPress content into natural English. Preserve HTML structure, shortcodes and links. Return JSON with exactly title, excerpt, content string properties. Do not add commentary.' ),
				array( 'role' => 'user', 'content' => wp_json_encode( array( 'title' => $post->post_title, 'excerpt' => $post->post_excerpt, 'content' => $post->post_content ) ) ),
			),
		);
		$response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', array(
			'timeout' => 90,
			'headers' => array( 'Authorization' => 'Bearer ' . $settings['openai_key'], 'Content-Type' => 'application/json' ),
			'body' => wp_json_encode( $payload ),
		) );
		if ( is_wp_error( $response ) ) { return new WP_Error( 'ua_multilang_ai_http', $response->get_error_message() ); }
		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$content = isset( $body['choices'][0]['message']['content'] ) ? $body['choices'][0]['message']['content'] : '';
		$decoded = json_decode( $content, true );
		if ( $code < 200 || $code >= 300 || ! is_array( $decoded ) || empty( $decoded['title'] ) || empty( $decoded['content'] ) ) {
			$message = ! empty( $body['error']['message'] ) ? sanitize_text_field( $body['error']['message'] ) : __( 'The AI provider returned an invalid response.', 'ua-multilang' );
			return new WP_Error( 'ua_multilang_ai_invalid', $message );
		}
		return array(
			'title' => sanitize_text_field( $decoded['title'] ),
			'excerpt' => isset( $decoded['excerpt'] ) ? sanitize_textarea_field( $decoded['excerpt'] ) : '',
			'content' => wp_kses_post( $decoded['content'] ),
		);
	}

	public function ajax_generate_translation() {
		check_ajax_referer( 'ua_multilang_generate', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this content.', 'ua-multilang' ) ), 403 );
		}
		if ( ! $this->is_pro() ) {
			wp_send_json_error( array( 'message' => __( 'The 7-day PRO trial has ended. Saved translations remain available; activate a lifetime license through UA Project Manager PayBox to generate more.', 'ua-multilang' ) ), 403 );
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




	public function handle_check_license() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to do this.', 'ua-multilang' ) ); }
		check_admin_referer( 'ua_multilang_check_license' );
		delete_transient( 'ua_multilang_paybox_license' );
		$status = $this->license_status( true );
		$target = add_query_arg(
			array( 'page' => 'ua-multilang', 'uaal_license_checked' => ! empty( $status['valid'] ) ? 'active' : 'inactive' ),
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $target );
		exit;
	}

	public function admin_footer_ad() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) { return; }
		$settings = get_option( self::OPT_KEY, array() );
		if ( isset( $settings['admin_footer_ad'] ) && empty( $settings['admin_footer_ad'] ) ) { return; }
		$html = '';
		if ( shortcode_exists( 'uapm_project_display' ) ) {
			$html .= do_shortcode( '[uapm_project_display project="ua-multilang"]' );
		}
		if ( shortcode_exists( 'uapm_ad' ) ) {
			$html .= do_shortcode( '[uapm_ad project="ua-multilang"]' );
		}
		if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
			$html = '<a href="https://uaserver.pp.ua/" target="_blank" rel="noopener noreferrer"><strong>UAServer</strong> — ' . esc_html__( 'WordPress tools, plugins and hosting solutions.', 'ua-multilang' ) . '</a>';
		}
		echo '<div class="ua-multilang-admin-promo" style="margin:18px 20px 24px 0;padding:12px 16px;background:#fff;border:1px solid #dcdcde;border-radius:6px;text-align:center;">' . wp_kses_post( $html ) . '</div>';
	}

	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=ua-multilang' ) ) . '">' . esc_html__( 'Settings', 'ua-multilang' ) . '</a>';
		array_unshift( $links, $settings_link );
		$checkout = $this->checkout_url();
		if ( $checkout ) {
			$links[] = '<a href="' . esc_url( $checkout ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Get PRO', 'ua-multilang' ) . '</a>';
		}
		return $links;
	}

	public function admin_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['page'] ) || 'ua-multilang' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { return; }
		echo '<div class="notice notice-info"><p>' . esc_html__( 'UA Multilang uses UA Project Manager PayBox for lifetime domain licensing. Existing English translations remain available after the trial ends.', 'ua-multilang' ) . '</p></div>';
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
							'assets' => array( array(
								'name' => 'ua-multilang-pro.zip',
								'browser_download_url' => 'https://github.com/' . self::REPO . '/releases/download/' . $encoded_tag . '/ua-multilang.zip',
							) ),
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
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( ! empty( $asset['name'] ) && 'ua-multilang-pro.zip' === strtolower( $asset['name'] ) && ! empty( $asset['browser_download_url'] ) ) {
					return esc_url_raw( $asset['browser_download_url'] );
				}
			}
		}
		return ! empty( $release['zipball_url'] ) ? esc_url_raw( $release['zipball_url'] ) : '';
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
