<?php
/**
 * Content Scanner — Builds index, parses links, finds orphans
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WAIL_Scanner {

    /**
     * Build content index of all published posts/pages
     */
    public static function build_content_index( $exclude_id = 0 ) {

        $cached = get_transient( 'wail_content_index' );
        if ( false !== $cached && $exclude_id === 0 ) {
            return $cached;
        }

        $settings   = get_option( 'wail_settings', array() );
        $post_types = isset( $settings['post_types'] ) ? $settings['post_types'] : array( 'post', 'page' );

        $posts = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => 'publish',
            'posts_per_page' => 300,
            'post__not_in'   => $exclude_id ? array( $exclude_id ) : array(),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $index = array();
        foreach ( $posts as $p ) {
            $index[] = array(
                'id'      => $p->ID,
                'title'   => $p->post_title,
                'url'     => get_permalink( $p->ID ),
                'path'    => wp_make_link_relative( get_permalink( $p->ID ) ),
                'excerpt' => wp_trim_words( wp_strip_all_tags( $p->post_content ), 15, '...' ),
            );
        }

        if ( $exclude_id === 0 ) {
            set_transient( 'wail_content_index', $index, DAY_IN_SECONDS );
        }

        return $index;
    }

    /**
     * Format index as text for AI prompt
     */
    public static function format_index_for_prompt( $index ) {

        $lines = array();
        foreach ( $index as $i => $item ) {
            $num     = $i + 1;
            $lines[] = "{$num}. \"{$item['title']}\" | {$item['path']} | {$item['excerpt']}";
        }
        return implode( "\n", $lines );
    }

    /**
     * Scan all posts for internal link structure
     */
    public static function scan_links() {

        $cached = get_transient( 'wail_link_map' );
        if ( false !== $cached ) {
            return $cached;
        }

        $settings   = get_option( 'wail_settings', array() );
        $post_types = isset( $settings['post_types'] ) ? $settings['post_types'] : array( 'post', 'page' );
        $site_url   = home_url();

        $posts = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ) );

        // Build URL → Post ID map
        $url_map = array();
        foreach ( $posts as $p ) {
            $relative = wp_make_link_relative( get_permalink( $p->ID ) );
            $url_map[ $relative ] = $p->ID;
        }

        $incoming  = array(); // post_id => count of incoming internal links
        $outgoing  = array(); // post_id => count of outgoing internal links
        $all_posts = array(); // post_id => post data

        foreach ( $posts as $p ) {
            $incoming[ $p->ID ]  = 0;
            $outgoing[ $p->ID ]  = 0;
            $all_posts[ $p->ID ] = array(
                'id'    => $p->ID,
                'title' => $p->post_title,
                'url'   => get_permalink( $p->ID ),
                'edit'  => get_edit_post_link( $p->ID, 'raw' ),
                'date'  => $p->post_date,
            );
        }

        // Parse each post's content for internal links
        foreach ( $posts as $p ) {
            $links = self::extract_internal_links( $p->post_content, $site_url );

            foreach ( $links as $link_url ) {
                $relative = wp_make_link_relative( $link_url );
                // Normalize trailing slashes
                $relative = trailingslashit( $relative );

                // Check all url_map keys with and without trailing slash
                $found_id = null;
                if ( isset( $url_map[ $relative ] ) ) {
                    $found_id = $url_map[ $relative ];
                } else {
                    $no_slash = untrailingslashit( $relative );
                    if ( isset( $url_map[ $no_slash ] ) ) {
                        $found_id = $url_map[ $no_slash ];
                    }
                }

                if ( $found_id && $found_id !== $p->ID ) {
                    $incoming[ $found_id ] = ( $incoming[ $found_id ] ?? 0 ) + 1;
                    $outgoing[ $p->ID ]    = ( $outgoing[ $p->ID ] ?? 0 ) + 1;
                }
            }
        }

        // Build results
        $orphans   = array(); // Posts with 0 incoming links
        $dead_ends = array(); // Posts with 0 outgoing links

        foreach ( $all_posts as $id => $data ) {
            $data['incoming'] = $incoming[ $id ];
            $data['outgoing'] = $outgoing[ $id ];

            if ( $incoming[ $id ] === 0 ) {
                $orphans[] = $data;
            }
            if ( $outgoing[ $id ] === 0 ) {
                $dead_ends[] = $data;
            }
        }

        $result = array(
            'total_posts'  => count( $posts ),
            'orphans'      => $orphans,
            'dead_ends'    => $dead_ends,
            'orphan_count' => count( $orphans ),
            'dead_end_count' => count( $dead_ends ),
        );

        set_transient( 'wail_link_map', $result, HOUR_IN_SECONDS );

        return $result;
    }

    /**
     * Extract internal links from HTML content
     */
    private static function extract_internal_links( $content, $site_url ) {

        $links = array();

        if ( empty( $content ) ) {
            return $links;
        }

        // Find all <a href="..."> tags
        preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>/i', $content, $matches );

        if ( empty( $matches[1] ) ) {
            return $links;
        }

        $site_host = wp_parse_url( $site_url, PHP_URL_HOST );

        foreach ( $matches[1] as $url ) {
            // Skip anchors, mailto, tel, external
            if ( strpos( $url, '#' ) === 0 || strpos( $url, 'mailto:' ) === 0 || strpos( $url, 'tel:' ) === 0 ) {
                continue;
            }

            // Relative URL — definitely internal
            if ( strpos( $url, '/' ) === 0 && strpos( $url, '//' ) !== 0 ) {
                $links[] = $site_url . $url;
                continue;
            }

            // Absolute URL — check if same host
            $link_host = wp_parse_url( $url, PHP_URL_HOST );
            if ( $link_host && $link_host === $site_host ) {
                $links[] = $url;
            }
        }

        return $links;
    }

    /**
     * Count existing internal links in a specific post
     */
    public static function count_post_internal_links( $post_id ) {

        $post = get_post( $post_id );
        if ( ! $post ) {
            return 0;
        }

        $links = self::extract_internal_links( $post->post_content, home_url() );
        return count( $links );
    }

    /**
     * Apply a link to post content
     */
    public static function apply_link( $post_id, $anchor_text, $target_url ) {

        $post = get_post( $post_id );
        if ( ! $post ) {
            return new WP_Error( 'not_found', 'Post not found.' );
        }

        $content = $post->post_content;

        // Check if anchor text exists in content
        if ( stripos( $content, $anchor_text ) === false ) {
            return new WP_Error( 'not_found', 'Anchor text "' . $anchor_text . '" not found in post content.' );
        }

        // Build link HTML
        $link_html = '<a href="' . esc_url( $target_url ) . '">' . $anchor_text . '</a>';

        // Replace only the first occurrence that is NOT already inside a link
        // Use a callback to check context
        $pattern = '/(?<!["\'=>\/])(' . preg_quote( $anchor_text, '/' ) . ')(?![^<]*<\/a>)/i';
        $new_content = preg_replace( $pattern, $link_html, $content, 1 );

        if ( $new_content === $content ) {
            return new WP_Error( 'already_linked', 'This text is already linked or could not be matched.' );
        }

        // Update post
        $updated = wp_update_post( array(
            'ID'           => $post_id,
            'post_content' => $new_content,
        ), true );

        if ( is_wp_error( $updated ) ) {
            return $updated;
        }

        // Clear caches
        delete_transient( 'wail_link_map' );

        return true;
    }
}