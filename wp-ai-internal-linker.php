<?php
/**
 * Plugin Name: AI Internal Linking Suggester
 * Plugin URI:  https://github.com/sharanvijaydev/wp-ai-internal-linker
 * Description: AI-powered internal linking suggestions. Scans your content, finds linking opportunities, detects orphan pages — supports OpenAI, Gemini, Claude, OpenRouter & Ollama.
 * Version:     1.0.0
 * Author:      Sharanvijay
 * Author URI:  https://thozhilnutpamtech.com
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-ai-linker
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WAIL_VERSION', '1.0.0' );
define( 'WAIL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAIL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WAIL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once WAIL_PLUGIN_DIR . 'includes/class-ai-provider.php';
require_once WAIL_PLUGIN_DIR . 'includes/class-scanner.php';
require_once WAIL_PLUGIN_DIR . 'includes/class-admin.php';
require_once WAIL_PLUGIN_DIR . 'includes/class-ajax-handler.php';

function wail_init() {
    new WAIL_Admin();
    new WAIL_Ajax_Handler();
}
add_action( 'plugins_loaded', 'wail_init' );

/**
 * Activation — set defaults
 */
register_activation_hook( __FILE__, function () {
    $defaults = array(
        'ai_provider'    => 'gemini',
        'max_suggestions' => 8,
        'post_types'     => array( 'post', 'page' ),
        'openai'         => array( 'api_key' => '', 'model' => 'gpt-4o-mini' ),
        'gemini'         => array( 'api_key' => '', 'model' => 'gemini-2.0-flash' ),
        'claude'         => array( 'api_key' => '', 'model' => 'claude-3-haiku-20240307' ),
        'openrouter'     => array( 'api_key' => '', 'model' => 'meta-llama/llama-3.1-8b-instruct:free' ),
        'ollama'         => array( 'url' => 'http://localhost:11434', 'model' => 'llama3.2' ),
    );
    add_option( 'wail_settings', $defaults );
});

/**
 * Deactivation — clean transients
 */
register_deactivation_hook( __FILE__, function () {
    delete_transient( 'wail_content_index' );
    delete_transient( 'wail_link_map' );
});

/**
 * Invalidate content index when posts change
 */
add_action( 'save_post', function () {
    delete_transient( 'wail_content_index' );
    delete_transient( 'wail_link_map' );
});

/**
 * Settings link on plugins page
 */
add_filter( 'plugin_action_links_' . WAIL_PLUGIN_BASENAME, function ( $links ) {
    $url = admin_url( 'admin.php?page=wail-settings' );
    array_unshift( $links, '<a href="' . $url . '">Settings</a>' );
    return $links;
});