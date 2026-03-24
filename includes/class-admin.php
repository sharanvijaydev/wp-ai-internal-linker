<?php
/**
 * Admin — Menus, Pages, Meta Box, Assets
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WAIL_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
    }

    public function register_menus() {

        add_menu_page(
            'AI Internal Linker',
            'AI Linker',
            'manage_options',
            'wail-orphan-report',
            array( $this, 'render_orphan_report' ),
            'dashicons-admin-links',
            31
        );

        add_submenu_page(
            'wail-orphan-report',
            'Orphan Report',
            'Orphan Report',
            'manage_options',
            'wail-orphan-report',
            array( $this, 'render_orphan_report' )
        );

        add_submenu_page(
            'wail-orphan-report',
            'Settings',
            'Settings',
            'manage_options',
            'wail-settings',
            array( $this, 'render_settings' )
        );
    }

    public function enqueue_assets( $hook ) {

        $is_our_page = ( strpos( $hook, 'wail' ) !== false );
        $is_editor   = ( $hook === 'post.php' || $hook === 'post-new.php' );

        if ( ! $is_our_page && ! $is_editor ) {
            return;
        }

        wp_enqueue_style( 'wail-admin-css', WAIL_PLUGIN_URL . 'admin/css/admin-style.css', array(), WAIL_VERSION );

        wp_enqueue_script( 'wail-admin-js', WAIL_PLUGIN_URL . 'admin/js/admin-script.js', array( 'jquery' ), WAIL_VERSION, true );

        wp_localize_script( 'wail-admin-js', 'wail_ajax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'wail_nonce' ),
        ) );
    }

    /**
     * Register meta box for post editor
     */
    public function register_meta_box() {

        $settings   = get_option( 'wail_settings', array() );
        $post_types = isset( $settings['post_types'] ) ? $settings['post_types'] : array( 'post', 'page' );

        foreach ( $post_types as $pt ) {
            add_meta_box(
                'wail_link_suggestions',
                '🔗 AI Internal Link Suggestions',
                array( $this, 'render_meta_box' ),
                $pt,
                'normal',
                'default'
            );
        }
    }

    public function render_meta_box( $post ) {
        include WAIL_PLUGIN_DIR . 'admin/views/meta-box.php';
    }

    public function render_orphan_report() {
        include WAIL_PLUGIN_DIR . 'admin/views/orphan-report.php';
    }

    public function render_settings() {
        include WAIL_PLUGIN_DIR . 'admin/views/settings-page.php';
    }
}