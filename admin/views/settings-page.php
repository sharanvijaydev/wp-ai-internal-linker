<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$settings  = get_option( 'wail_settings', array() );
$provider  = isset( $settings['ai_provider'] ) ? $settings['ai_provider'] : 'gemini';
$max_sugg  = isset( $settings['max_suggestions'] ) ? $settings['max_suggestions'] : 8;
$providers = WAIL_AI_Provider::get_providers_info();
?>

<div class="wrap">
    <h1>🔗 AI Internal Linker — Settings</h1>

    <!-- Provider Comparison Table -->
    <div class="wail-card" style="margin-top: 20px;">
        <h2>AI Provider Comparison</h2>
        <table class="widefat" style="max-width: 700px;">
            <thead>
                <tr>
                    <th>Provider</th>
                    <th>Free Tier</th>
                    <th>Est. Cost</th>
                    <th>Get API Key</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $providers as $key => $info ) : ?>
                <tr>
                    <td><strong><?php echo esc_html( $info['name'] ); ?></strong></td>
                    <td><?php echo $info['free_tier'] ? '✅ Yes' : '❌ No'; ?></td>
                    <td><?php echo esc_html( $info['cost'] ); ?></td>
                    <td><a href="<?php echo esc_url( $info['key_url'] ); ?>" target="_blank" rel="noopener">Get Key ↗</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Settings Form -->
    <div class="wail-card" style="margin-top: 20px;">
        <h2>Configuration</h2>

        <table class="form-table">
            <tr>
                <th><label for="wail-provider">AI Provider</label></th>
                <td>
                    <select id="wail-provider">
                        <?php foreach ( $providers as $key => $info ) : ?>
                            <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $provider, $key ); ?>>
                                <?php echo esc_html( $info['name'] ); ?>
                                <?php echo $info['free_tier'] ? ' (Has free tier)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>

            <tr>
                <th><label for="wail-max-suggestions">Max Suggestions Per Post</label></th>
                <td>
                    <input type="number" id="wail-max-suggestions" value="<?php echo esc_attr( $max_sugg ); ?>" min="3" max="15" class="small-text" />
                    <p class="description">Recommended: 5-8 links per post for optimal SEO.</p>
                </td>
            </tr>
        </table>

        <!-- Provider-specific settings -->
        <?php foreach ( $providers as $key => $info ) :
            $p_settings = isset( $settings[ $key ] ) ? $settings[ $key ] : array();
        ?>
        <div class="wail-provider-config" data-provider="<?php echo esc_attr( $key ); ?>" style="<?php echo $key !== $provider ? 'display:none;' : ''; ?>">
            <h3><?php echo esc_html( $info['name'] ); ?> Settings</h3>

            <table class="form-table">
                <?php if ( $key === 'ollama' ) : ?>
                    <tr>
                        <th><label>Server URL</label></th>
                        <td>
                            <input type="url" class="regular-text wail-ollama-url"
                                value="<?php echo esc_attr( isset( $p_settings['url'] ) ? $p_settings['url'] : 'http://localhost:11434' ); ?>"
                                placeholder="http://localhost:11434" />
                            <p class="description">Default: http://localhost:11434 — Ollama must be running and accessible from your server.</p>
                        </td>
                    </tr>
                    <tr>
                        <th><label>Model</label></th>
                        <td>
                            <input type="text" class="regular-text wail-ollama-model"
                                value="<?php echo esc_attr( isset( $p_settings['model'] ) ? $p_settings['model'] : 'llama3.2' ); ?>"
                                placeholder="llama3.2" />
                            <p class="description">Common models: llama3.2, mistral, gemma2, phi3. Install via: <code>ollama pull modelname</code></p>
                        </td>
                    </tr>
                <?php else : ?>
                    <tr>
                        <th><label>API Key</label></th>
                        <td>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <input type="password" class="regular-text wail-api-key"
                                    value="<?php echo esc_attr( isset( $p_settings['api_key'] ) ? $p_settings['api_key'] : '' ); ?>"
                                    placeholder="Enter your API key" />
                                <button type="button" class="button wail-toggle-key">👁️</button>
                            </div>
                            <p class="description">
                                <a href="<?php echo esc_url( $info['key_url'] ); ?>" target="_blank" rel="noopener">
                                    Get your <?php echo esc_html( $info['name'] ); ?> API key ↗
                                </a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th><label>Model</label></th>
                        <td>
                            <?php if ( ! empty( $info['models'] ) ) : ?>
                                <select class="wail-model">
                                    <?php foreach ( $info['models'] as $mkey => $mlabel ) : ?>
                                        <option value="<?php echo esc_attr( $mkey ); ?>"
                                            <?php selected( isset( $p_settings['model'] ) ? $p_settings['model'] : '', $mkey ); ?>>
                                            <?php echo esc_html( $mlabel ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>

                <tr>
                    <th></th>
                    <td>
                        <button type="button" class="button wail-test-btn" data-provider="<?php echo esc_attr( $key ); ?>">
                            🔌 Test Connection
                        </button>
                        <span class="wail-test-result"></span>
                    </td>
                </tr>
            </table>
        </div>
        <?php endforeach; ?>

        <p class="submit">
            <button type="button" id="wail-save-settings" class="button button-primary button-large">💾 Save Settings</button>
            <span id="wail-save-status" style="margin-left: 15px;"></span>
        </p>
    </div>
</div>