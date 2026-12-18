<?php
/**
 * Polyblog language helpers.
 *
 * These helpers decide an article's language and find its other-language
 * version WITHOUT trusting WPML's language label (many English articles are
 * labelled "Arabic" in WPML, and WPML also serves every Arabic article again
 * under /en/ as a fallback copy).
 *
 * Sources, in order:
 *   1. Post meta `_polyblog_lang` ('ar' or 'en') and `_polyblog_twin_id`
 *      (the ID of the other-language version). These are what the planned
 *      custom AR/EN switch will use once WPML is removed.
 *   2. While WPML is still active, its translation group.
 *   3. The script of the title (Arabic letters = 'ar', otherwise 'en').
 *
 * @package polyblog
 */

if ( ! function_exists( 'polyblog_post_lang' ) ) {
    /**
     * Real language of a post: 'ar' or 'en'.
     */
    function polyblog_post_lang( $post = null ) {
        $post = get_post( $post );
        if ( ! $post ) {
            return 'ar';
        }
        $lang = get_post_meta( $post->ID, '_polyblog_lang', true );
        if ( 'ar' === $lang || 'en' === $lang ) {
            return $lang;
        }
        $text = trim( $post->post_title );
        if ( '' === $text ) {
            $text = wp_strip_all_tags( $post->post_content );
        }
        return preg_match( '/[\x{0600}-\x{06FF}]/u', $text ) ? 'ar' : 'en';
    }
}

/**
 * Language code WPML has stored for a post ('' when WPML is not active).
 */
function polyblog_wpml_lang( $post_id ) {
    $details = apply_filters( 'wpml_post_language_details', null, (int) $post_id );
    if ( is_array( $details ) && ! empty( $details['language_code'] ) ) {
        return $details['language_code'];
    }
    return '';
}

/**
 * WPML default language (the one served without a /xx/ URL prefix).
 */
function polyblog_wpml_default_lang() {
    $lang = apply_filters( 'wpml_default_language', null );
    return $lang ? $lang : '';
}

/**
 * The published versions of an article, one per real language.
 *
 * Returns array( 'ar' => post_id, 'en' => post_id ), only with the languages
 * that exist. When two posts have the same real language (e.g. an English
 * article saved both as "Arabic" and "English" in WPML), the one served at the
 * un-prefixed URL wins, then the oldest. That keeps the URL that will survive
 * WPML's removal as the canonical one.
 */
function polyblog_language_versions( $post_id ) {
    static $cache = array();
    $post_id = (int) $post_id;
    if ( ! $post_id ) {
        return array();
    }
    if ( isset( $cache[ $post_id ] ) ) {
        return $cache[ $post_id ];
    }

    $ids  = array( $post_id );
    $twin = (int) get_post_meta( $post_id, '_polyblog_twin_id', true );
    if ( $twin && 'publish' === get_post_status( $twin ) ) {
        $ids[] = $twin;
    }
    if ( 'post' === get_post_type( $post_id ) && function_exists( 'polyblog_get_wpml_post_ids' ) ) {
        $ids = array_merge( $ids, polyblog_get_wpml_post_ids( $post_id ) );
    }
    $ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
    sort( $ids );

    $default  = polyblog_wpml_default_lang();
    $versions = array();
    $scores   = array();
    foreach ( $ids as $id ) {
        if ( $id !== $post_id && 'publish' !== get_post_status( $id ) ) {
            continue;
        }
        $lang  = polyblog_post_lang( $id );
        $score = ( $default && polyblog_wpml_lang( $id ) === $default ) ? 1 : 0;
        if ( ! isset( $versions[ $lang ] ) || $score > $scores[ $lang ] ) {
            $versions[ $lang ] = $id;
            $scores[ $lang ]   = $score;
        }
    }

    // Arabic first, then English, so buttons keep a stable order.
    uksort( $versions, function ( $a, $b ) {
        return strcmp( $a, $b );
    } );

    $cache[ $post_id ] = $versions;
    return $versions;
}

/**
 * The URL a version is really served at (its own language, never WPML's
 * /en/ fallback copy).
 */
function polyblog_version_url( $post_id ) {
    $url  = get_permalink( $post_id );
    $wlang = polyblog_wpml_lang( $post_id );
    if ( $wlang ) {
        $url = apply_filters( 'wpml_permalink', $url, $wlang, true );
    }
    return $url;
}

/**
 * The canonical post ID for a post: itself, or the preferred copy when the
 * same article exists twice in the same language.
 */
function polyblog_canonical_post_id( $post_id ) {
    $lang     = polyblog_post_lang( $post_id );
    $versions = polyblog_language_versions( $post_id );
    return isset( $versions[ $lang ] ) ? (int) $versions[ $lang ] : (int) $post_id;
}

/**
 * True when this post is a duplicate copy of another post in the same language.
 */
function polyblog_is_duplicate_copy( $post_id ) {
    return polyblog_canonical_post_id( $post_id ) !== (int) $post_id;
}
