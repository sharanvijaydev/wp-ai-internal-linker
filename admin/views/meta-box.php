<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$is_saved     = ( $post->post_status !== 'auto-draft' && ! empty( $post->post_content ) );
$link_count   = $is_saved ? WAIL_Scanner::count_post_internal_links( $post->ID ) : 0;
$settings     = get_option( 'wail_settings', array() );
$has_provider = false;

$provider = isset( $settings['ai_provider'] ) ? $settings['ai_provider'] : 'gemini';
if ( $provider === 'ollama' ) {
    $has_provider = ! empty( $settings['ollama']['url'] );
} else {
    $has_provider = ! empty( $settings[ $provider ]['api_key'] );
}
?>

<div id="wail-metabox" data-post-id="<?php echo esc_attr( $post->ID ); ?>">

    <?php if ( ! $has_provider ) : ?>
        <p class="wail-notice">
            ⚠️ <a href="<?php echo esc_url( admin_url( 'admin.php?page=wail-settings' ) ); ?>">Configure your AI provider</a> to start getting link suggestions.
        </p>
    <?php elseif ( ! $is_saved ) : ?>
        <p class="wail-notice">
            💡 Save this post as a draft first, then analyze for internal link suggestions.
        </p>
    <?php else : ?>
        <p class="wail-meta-info">
            📊 Current internal links in this post: <strong><?php echo esc_html( $link_count ); ?></strong>
        </p>

        <button type="button" id="wail-analyze-btn" class="button button-primary">
            🤖 Analyze & Suggest Links
        </button>
        <span id="wail-analyze-status" class="wail-status-text"></span>

        <div id="wail-suggestions-list" style="display: none; margin-top: 15px;">
            <!-- Populated by JavaScript -->
        </div>
    <?php endif; ?>
</div>