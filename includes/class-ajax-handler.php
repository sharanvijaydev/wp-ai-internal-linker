<?php
/**
 * AJAX Handler — All admin AJAX endpoints
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WAIL_Ajax_Handler {

    public function __construct() {
        add_action( 'wp_ajax_wail_suggest_links', array( $this, 'handle_suggest_links' ) );
        add_action( 'wp_ajax_wail_apply_link', array( $this, 'handle_apply_link' ) );
        add_action( 'wp_ajax_wail_scan_orphans', array( $this, 'handle_scan_orphans' ) );
        add_action( 'wp_ajax_wail_save_settings', array( $this, 'handle_save_settings' ) );
        add_action( 'wp_ajax_wail_test_connection', array( $this, 'handle_test_connection' ) );
    }

    /**
     * Generate internal link suggestions for a post
     */
    public function handle_suggest_links() {

        check_ajax_referer( 'wail_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        if ( ! $post_id ) {
            wp_send_json_error( 'Invalid post ID.' );
        }

        $post = get_post( $post_id );
        if ( ! $post || empty( $post->post_content ) ) {
            wp_send_json_error( 'Post has no content. Save the post first.' );
        }

        // Get clean text
        $content = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
        $content = preg_replace( '/\s+/', ' ', $content ); // Normalize whitespace

        // Trim to ~3000 words to manage tokens
        $words = explode( ' ', $content );
        if ( count( $words ) > 3000 ) {
            $content = implode( ' ', array_slice( $words, 0, 3000 ) );
        }

        // Build content index
        $index       = WAIL_Scanner::build_content_index( $post_id );
        $index_text  = WAIL_Scanner::format_index_for_prompt( $index );

        if ( empty( $index ) ) {
            wp_send_json_error( 'No other published content found to link to.' );
        }

        $settings       = get_option( 'wail_settings', array() );
        $max_suggestions = isset( $settings['max_suggestions'] ) ? intval( $settings['max_suggestions'] ) : 8;

        // Build the prompt
        $prompt = "You are an SEO expert specializing in internal linking strategy.

TASK: Analyze the blog post content below and suggest internal links to other pages on the same website.

CURRENT POST TITLE: \"{$post->post_title}\"

CURRENT POST CONTENT:
{$content}

AVAILABLE PAGES TO LINK TO:
{$index_text}

RULES:
1. Find phrases or concepts in the current post that naturally relate to the available pages
2. Suggest up to {$max_suggestions} internal links (quality over quantity)
3. Choose EXACT phrases from the current post as anchor text (2-8 words that already exist in the content)
4. Do NOT suggest linking to the same page twice
5. Do NOT suggest anchor text inside headings
6. Prioritize topically strong links over generic ones
7. The anchor text MUST be an exact match of text in the current post content

RESPOND WITH ONLY a JSON array in this exact format (no other text):
[
  {
    \"anchor_text\": \"exact phrase from the post\",
    \"target_url\": \"/the-target-page-url/\",
    \"target_title\": \"Title of Target Page\",
    \"reason\": \"Brief explanation of why this link is relevant\"
  }
]

If no good linking opportunities exist, return: []";

        // Call AI
        $ai       = new WAIL_AI_Provider();
        $response = $ai->send_prompt( $prompt );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( $response->get_error_message() );
        }

        // Parse JSON from response
        $suggestions = WAIL_AI_Provider::extract_json( $response );

        if ( is_wp_error( $suggestions ) ) {
            wp_send_json_error( 'AI returned invalid response. Please try again.' );
        }

        // Validate each suggestion — verify anchor text exists in content
        $valid = array();
        foreach ( $suggestions as $s ) {
            if ( empty( $s['anchor_text'] ) || empty( $s['target_url'] ) ) {
                continue;
            }
            // Check anchor text exists in original content (case-insensitive)
            if ( stripos( $post->post_content, $s['anchor_text'] ) !== false ) {
                $valid[] = $s;
            }
        }

        $link_count = WAIL_Scanner::count_post_internal_links( $post_id );

        wp_send_json_success( array(
            'suggestions'    => $valid,
            'existing_links' => $link_count,
        ) );
    }

    /**
     * Apply a link to post content
     */
    public function handle_apply_link() {

        check_ajax_referer( 'wail_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        $post_id     = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        $anchor_text = isset( $_POST['anchor_text'] ) ? sanitize_text_field( wp_unslash( $_POST['anchor_text'] ) ) : '';
        $target_url  = isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : '';

        if ( ! $post_id || empty( $anchor_text ) || empty( $target_url ) ) {
            wp_send_json_error( 'Missing required fields.' );
        }

        $result = WAIL_Scanner::apply_link( $post_id, $anchor_text, $target_url );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        wp_send_json_success( 'Link applied successfully! Refresh the editor to see changes.' );
    }

    /**
     * Scan for orphan pages
     */
    public function handle_scan_orphans() {

        check_ajax_referer( 'wail_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        // Force fresh scan
        delete_transient( 'wail_link_map' );
        $results = WAIL_Scanner::scan_links();

        wp_send_json_success( $results );
    }

    /**
     * Save plugin settings
     */
    public function handle_save_settings() {

        check_ajax_referer( 'wail_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        $current  = get_option( 'wail_settings', array() );
        $provider = isset( $_POST['ai_provider'] ) ? sanitize_text_field( wp_unslash( $_POST['ai_provider'] ) ) : 'gemini';
        $max_sugg = isset( $_POST['max_suggestions'] ) ? intval( $_POST['max_suggestions'] ) : 8;

        $allowed_providers = array( 'openai', 'gemini', 'claude', 'openrouter', 'ollama' );
        if ( ! in_array( $provider, $allowed_providers, true ) ) {
            $provider = 'gemini';
        }

        $max_sugg = max( 3, min( 15, $max_sugg ) );

        // Update provider-specific settings
        $updated = array(
            'ai_provider'     => $provider,
            'max_suggestions' => $max_sugg,
            'post_types'      => isset( $current['post_types'] ) ? $current['post_types'] : array( 'post', 'page' ),
        );

        // Preserve all provider configs, update current one
        foreach ( $allowed_providers as $p ) {
            if ( $p === 'ollama' ) {
                $updated[ $p ] = array(
                    'url'   => isset( $_POST['ollama_url'] ) ? esc_url_raw( wp_unslash( $_POST['ollama_url'] ) ) : ( isset( $current['ollama']['url'] ) ? $current['ollama']['url'] : 'http://localhost:11434' ),
                    'model' => isset( $_POST['ollama_model'] ) ? sanitize_text_field( wp_unslash( $_POST['ollama_model'] ) ) : ( isset( $current['ollama']['model'] ) ? $current['ollama']['model'] : 'llama3.2' ),
                );
            } else {
                $key_field   = $p . '_api_key';
                $model_field = $p . '_model';

                $updated[ $p ] = array(
                    'api_key' => isset( $_POST[ $key_field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key_field ] ) ) : ( isset( $current[ $p ]['api_key'] ) ? $current[ $p ]['api_key'] : '' ),
                    'model'   => isset( $_POST[ $model_field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $model_field ] ) ) : ( isset( $current[ $p ]['model'] ) ? $current[ $p ]['model'] : '' ),
                );
            }
        }

        update_option( 'wail_settings', $updated );

        wp_send_json_success( 'Settings saved successfully.' );
    }

    /**
     * Test AI provider connection
     */
    public function handle_test_connection() {

        check_ajax_referer( 'wail_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        $provider = isset( $_POST['provider'] ) ? sanitize_text_field( wp_unslash( $_POST['provider'] ) ) : '';

        if ( $provider === 'ollama' ) {
            $config = array(
                'url'   => isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : 'http://localhost:11434',
                'model' => isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : 'llama3.2',
            );
        } else {
            $config = array(
                'api_key' => isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '',
                'model'   => isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '',
            );
        }

        $ai     = new WAIL_AI_Provider();
        $result = $ai->test_connection( $provider, $config );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        wp_send_json_success( 'Connection successful! AI provider is working.' );
    }
}