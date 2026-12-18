<?php
/**
 * Polyblog SEO: titles, meta descriptions, canonical + hreflang, html lang/dir,
 * Open Graph / Twitter tags and schema.org JSON-LD.
 *
 * Built into the theme so it keeps working after WPML is removed (it reads the
 * language helpers in inc/language.php). If Yoast SEO or Rank Math is ever
 * installed, the overlapping parts switch themselves off.
 *
 * @package polyblog
 */

define( 'POLYBLOG_BRAND', 'Polyblog Lebanon' );
define( 'POLYBLOG_BRAND_AR', 'بوليبلوغ لبنان' );
define( 'POLYBLOG_HOME_TAGLINE', 'Analysis of Lebanese Politics, Sovereignty & Security' );
define( 'POLYBLOG_DEFAULT_DESCRIPTION', 'Deep analytical coverage of Lebanese politics, state sovereignty, and regional security. Expert analysis on governance, geopolitics, and policy impact.' );
define( 'POLYBLOG_DEFAULT_DESCRIPTION_AR', 'تغطية تحليلية معمّقة للسياسة اللبنانية، وسيادة الدولة، والأمن الإقليمي. تحليلات متخصصة حول الحوكمة، والجيوسياسة، وتأثير السياسات العامة.' );
define( 'POLYBLOG_LOGO_URL', 'https://polybloglb.com/wp-content/uploads/2026/05/logo-poly.png' );

/**
 * True when a full SEO plugin is handling titles, descriptions and schema.
 */
function polyblog_seo_plugin_active() {
    return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
}

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */

/**
 * Plain text, whitespace collapsed, cut at a word boundary (no "[…]").
 */
function polyblog_clean_text( $text, $max = 160 ) {
    $text = strip_shortcodes( (string) $text );
    // Keep a space where paragraphs, headings and line breaks end.
    $text = preg_replace( '#<(/p|/h[1-6]|/li|/div|br\s*/?)\s*>#i', ' ', $text );
    $text = wp_strip_all_tags( $text, true );
    $text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
    $text = preg_replace( '/\s*\[(…|&hellip;|\.\.\.)\]\s*$/u', '', $text );
    $text = trim( preg_replace( '/\s+/u', ' ', $text ) );
    if ( $max && mb_strlen( $text ) > $max ) {
        $cut   = mb_substr( $text, 0, $max );
        $space = mb_strrpos( $cut, ' ' );
        if ( false !== $space && $space > $max * 0.6 ) {
            $cut = mb_substr( $cut, 0, $space );
        }
        $text = rtrim( $cut, " \t,.;:-–—،؛" ) . '…';
    }
    return $text;
}

/**
 * Language of the current page: 'ar' or 'en'.
 */
function polyblog_current_lang() {
    if ( is_singular() ) {
        return polyblog_post_lang( get_queried_object_id() );
    }
    if ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term && isset( $term->name ) ) {
            return preg_match( '/[\x{0600}-\x{06FF}]/u', $term->name ) ? 'ar' : 'en';
        }
    }
    return 'en';
}

/**
 * ACF author post IDs (main + secondary) for an article.
 */
function polyblog_article_author_ids( $post_id ) {
    $ids = array();
    if ( function_exists( 'get_field' ) ) {
        foreach ( array( 'author', 'secondary_author' ) as $field ) {
            $value = get_field( $field, $post_id );
            if ( is_object( $value ) && isset( $value->ID ) ) {
                $value = $value->ID;
            }
            if ( $value && is_numeric( $value ) ) {
                $ids[] = (int) $value;
            }
        }
    }
    return array_values( array_unique( $ids ) );
}

/**
 * Social profile URLs from the theme options (for Organization sameAs).
 */
function polyblog_social_urls() {
    if ( ! function_exists( 'get_field' ) ) {
        return array();
    }
    $footer = get_field( 'footer', 'options' );
    $links  = ( is_array( $footer ) && ! empty( $footer['footer_social_links'] ) ) ? $footer['footer_social_links'] : array();
    $urls   = array();
    foreach ( (array) $links as $url ) {
        if ( is_string( $url ) && 0 === strpos( $url, 'http' ) ) {
            $urls[] = esc_url_raw( $url );
        }
    }
    return array_values( array_unique( $urls ) );
}

/**
 * Site root URL (the un-prefixed home, never /en/).
 */
function polyblog_root_url() {
    return trailingslashit( get_option( 'home' ) );
}

/* -------------------------------------------------------------------------
 * <title>
 * ---------------------------------------------------------------------- */

add_filter( 'document_title_separator', function () {
    return '|';
} );

add_filter( 'document_title_parts', function ( $parts ) {
    if ( polyblog_seo_plugin_active() ) {
        return $parts;
    }
    if ( is_front_page() ) {
        return array(
            'title'   => POLYBLOG_BRAND,
            'tagline' => POLYBLOG_HOME_TAGLINE,
        );
    }
    $parts['site'] = POLYBLOG_BRAND;
    unset( $parts['tagline'] );
    return $parts;
}, 20 );

/* -------------------------------------------------------------------------
 * Meta description
 * ---------------------------------------------------------------------- */

function polyblog_meta_description() {
    $lang     = polyblog_current_lang();
    $fallback = ( 'ar' === $lang ) ? POLYBLOG_DEFAULT_DESCRIPTION_AR : POLYBLOG_DEFAULT_DESCRIPTION;

    if ( is_front_page() ) {
        return POLYBLOG_DEFAULT_DESCRIPTION;
    }

    if ( is_singular( 'post' ) ) {
        $post = get_queried_object();
        $text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
        $text = polyblog_clean_text( $text );
        return $text ? $text : $fallback;
    }

    if ( is_singular( 'authors' ) && function_exists( 'get_field' ) ) {
        $id  = get_queried_object_id();
        $bio = get_field( 'author_bio_en', $id );
        if ( ! $bio ) {
            $bio = get_field( 'author_bio_ar', $id );
        }
        $text = polyblog_clean_text( $bio );
        if ( $text ) {
            return $text;
        }
        return sprintf( '%s writes analysis of Lebanese politics for %s.', get_the_title( $id ), POLYBLOG_BRAND );
    }

    if ( is_singular() ) {
        $post = get_queried_object();
        $text = polyblog_clean_text( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content );
        return $text ? $text : $fallback;
    }

    if ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        $text = polyblog_clean_text( term_description( $term ) );
        if ( $text ) {
            return $text;
        }
        if ( 'ar' === $lang ) {
            return sprintf( 'مقالات وتحليلات حول «%s» على %s: تحليل معمّق للسياسة اللبنانية والسيادة والأمن.', $term->name, POLYBLOG_BRAND_AR );
        }
        return sprintf( 'Articles and analysis about %s on %s: in-depth coverage of Lebanese politics, sovereignty and security.', $term->name, POLYBLOG_BRAND );
    }

    return $fallback;
}

/* -------------------------------------------------------------------------
 * Canonical, hreflang, html lang/dir, robots
 * ---------------------------------------------------------------------- */

// Point duplicate copies (and WPML's /en/ fallback copies) to the real article.
add_filter( 'get_canonical_url', function ( $url, $post ) {
    if ( is_front_page() ) {
        return polyblog_root_url();
    }
    if ( $post && 'post' === $post->post_type ) {
        return polyblog_version_url( polyblog_canonical_post_id( $post->ID ) );
    }
    return $url;
}, 99, 2 );

// WPML's hreflang tags pair copies by its own (often wrong) language labels; replace them.
add_filter( 'wpml_hreflangs', '__return_empty_array', 99 );
add_filter( 'wpml_hreflangs_html', '__return_empty_string', 99 );

function polyblog_output_hreflang() {
    if ( ! is_singular( 'post' ) ) {
        return;
    }
    $versions = polyblog_language_versions( polyblog_canonical_post_id( get_queried_object_id() ) );
    if ( count( $versions ) < 2 ) {
        return; // Only one language: the canonical tag is enough.
    }
    foreach ( $versions as $lang => $id ) {
        printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $lang ), esc_url( polyblog_version_url( $id ) ) );
    }
    $default_id = isset( $versions['ar'] ) ? $versions['ar'] : reset( $versions );
    printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( polyblog_version_url( $default_id ) ) );
}

// lang/dir on <html> follow the article's real language.
add_filter( 'language_attributes', function ( $output, $doctype ) {
    if ( is_admin() || 'html' !== $doctype ) {
        return $output;
    }
    if ( is_singular( 'post' ) ) {
        return 'ar' === polyblog_post_lang( get_queried_object_id() ) ? 'lang="ar" dir="rtl"' : 'lang="en" dir="ltr"';
    }
    return $output;
}, 99, 2 );

// Keep internal search results out of the index.
add_filter( 'wp_robots', function ( $robots ) {
    if ( is_search() || is_404() ) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
    }
    return $robots;
} );

/* -------------------------------------------------------------------------
 * Social share data
 * ---------------------------------------------------------------------- */

function polyblog_share_image( $post_id = 0 ) {
    if ( $post_id && has_post_thumbnail( $post_id ) ) {
        $src = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'full' );
        if ( $src ) {
            return array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2] );
        }
    }
    // A default share image set in Theme options (ACF image field "default_share_image"), if added.
    if ( function_exists( 'get_field' ) ) {
        $opt = get_field( 'default_share_image', 'options' );
        if ( is_array( $opt ) && ! empty( $opt['url'] ) ) {
            return array( 'url' => $opt['url'], 'width' => $opt['width'], 'height' => $opt['height'] );
        }
        if ( is_string( $opt ) && $opt ) {
            return array( 'url' => $opt, 'width' => '', 'height' => '' );
        }
    }
    // Branded 1200x630 image shipped with the theme.
    $file = get_template_directory() . '/inc/assets/images/og-default.jpg';
    if ( file_exists( $file ) ) {
        $size = @getimagesize( $file );
        return array(
            'url'    => get_template_directory_uri() . '/inc/assets/images/og-default.jpg',
            'width'  => $size ? $size[0] : '',
            'height' => $size ? $size[1] : '',
        );
    }
    $logo_id = get_theme_mod( 'custom_logo' );
    if ( $logo_id ) {
        $src = wp_get_attachment_image_src( $logo_id, 'full' );
        if ( $src ) {
            return array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2] );
        }
    }
    return array( 'url' => POLYBLOG_LOGO_URL, 'width' => '', 'height' => '' );
}

/* -------------------------------------------------------------------------
 * <head> output
 * ---------------------------------------------------------------------- */

function polyblog_output_head_meta() {
    if ( polyblog_seo_plugin_active() ) {
        return;
    }
    $lang        = polyblog_current_lang();
    $description = polyblog_meta_description();
    $title       = wp_get_document_title();
    $type        = 'website';
    $url         = is_front_page() ? polyblog_root_url() : '';
    $post_id     = 0;

    if ( is_singular() ) {
        $post_id = get_queried_object_id();
        $url     = wp_get_canonical_url( $post_id );
        $title   = get_the_title( $post_id );
        $type    = is_singular( 'post' ) ? 'article' : ( is_singular( 'authors' ) ? 'profile' : 'website' );
    } elseif ( is_category() || is_tag() || is_tax() ) {
        $url = get_term_link( get_queried_object() );
    }
    if ( ! $url || is_wp_error( $url ) ) {
        $url = polyblog_root_url();
    }

    $image = polyblog_share_image( $post_id );

    echo "\n<!-- Polyblog SEO -->\n";
    printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
    if ( is_front_page() ) {
        echo '<meta name="keywords" content="Lebanon, Lebanese politics, political analysis, sovereignty, security, governance, Middle East, Hezbollah, Joseph Aoun, Nawaf Salam, Nabih Berri, Parliament, Beirut, لبنان، سياسة، تحليل سياسي، السيادة، الأمن">' . "\n";
    }
    polyblog_output_hreflang();

    printf( '<meta property="og:locale" content="%s">' . "\n", 'ar' === $lang ? 'ar_AR' : 'en_US' );
    if ( is_singular( 'post' ) ) {
        $versions = polyblog_language_versions( $post_id );
        foreach ( array_keys( $versions ) as $other ) {
            if ( $other !== $lang ) {
                printf( '<meta property="og:locale:alternate" content="%s">' . "\n", 'ar' === $other ? 'ar_AR' : 'en_US' );
            }
        }
    }
    printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $type ) );
    printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
    printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( POLYBLOG_BRAND ) );
    printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
    printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
    printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image['url'] ) );
    if ( $image['width'] && $image['height'] ) {
        printf( '<meta property="og:image:width" content="%d">' . "\n", (int) $image['width'] );
        printf( '<meta property="og:image:height" content="%d">' . "\n", (int) $image['height'] );
    }
    printf( '<meta property="og:image:alt" content="%s">' . "\n", esc_attr( $title ) );

    if ( is_singular( 'post' ) ) {
        printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'c', $post_id ) ) );
        printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c', $post_id ) ) );
        foreach ( (array) get_the_category( $post_id ) as $cat ) {
            printf( '<meta property="article:section" content="%s">' . "\n", esc_attr( $cat->name ) );
            break;
        }
        foreach ( (array) get_the_tags( $post_id ) as $tag ) {
            if ( $tag ) {
                printf( '<meta property="article:tag" content="%s">' . "\n", esc_attr( $tag->name ) );
            }
        }
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
    printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );
    printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image['url'] ) );
    printf( '<meta name="twitter:image:alt" content="%s">' . "\n", esc_attr( $title ) );

    polyblog_output_schema( $description, $image );
    echo "<!-- /Polyblog SEO -->\n";
}
add_action( 'wp_head', 'polyblog_output_head_meta', 2 );

/* -------------------------------------------------------------------------
 * Schema.org JSON-LD
 * ---------------------------------------------------------------------- */

function polyblog_output_schema( $description, $image ) {
    $root    = polyblog_root_url();
    $org_id  = $root . '#organization';
    $site_id = $root . '#website';

    $organization = array(
        '@type'         => 'NewsMediaOrganization',
        '@id'           => $org_id,
        'name'          => POLYBLOG_BRAND,
        'alternateName' => array( 'Polyblog', 'PolyBlog', POLYBLOG_BRAND_AR ),
        'url'           => $root,
        'logo'          => array(
            '@type' => 'ImageObject',
            'url'   => POLYBLOG_LOGO_URL,
        ),
        'description'   => POLYBLOG_DEFAULT_DESCRIPTION,
    );
    $same_as = polyblog_social_urls();
    if ( $same_as ) {
        $organization['sameAs'] = $same_as;
    }

    $graph = array(
        $organization,
        array(
            '@type'           => 'WebSite',
            '@id'             => $site_id,
            'url'             => $root,
            'name'            => POLYBLOG_BRAND,
            'alternateName'   => POLYBLOG_BRAND_AR,
            'description'     => POLYBLOG_DEFAULT_DESCRIPTION,
            'inLanguage'      => array( 'ar', 'en' ),
            'publisher'       => array( '@id' => $org_id ),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $root . '?s={search_term_string}',
                ),
                'query-input' => 'required name=search_term_string',
            ),
        ),
    );

    if ( is_singular( 'post' ) ) {
        $post_id = get_queried_object_id();
        $url     = wp_get_canonical_url( $post_id );
        $authors = array();
        foreach ( polyblog_article_author_ids( $post_id ) as $author_id ) {
            $authors[] = array(
                '@type' => 'Person',
                'name'  => get_the_title( $author_id ),
                'url'   => get_permalink( $author_id ),
            );
        }
        if ( ! $authors ) {
            $authors[] = array( '@type' => 'Organization', 'name' => POLYBLOG_BRAND, 'url' => $root );
        }
        $article = array(
            '@type'            => 'NewsArticle',
            '@id'              => $url . '#article',
            'mainEntityOfPage' => $url,
            'headline'         => mb_substr( wp_strip_all_tags( get_the_title( $post_id ) ), 0, 110 ),
            'description'      => $description,
            'image'            => array( $image['url'] ),
            'datePublished'    => get_the_date( 'c', $post_id ),
            'dateModified'     => get_the_modified_date( 'c', $post_id ),
            'author'           => $authors,
            'publisher'        => array( '@id' => $org_id ),
            'isPartOf'         => array( '@id' => $site_id ),
            'inLanguage'       => polyblog_post_lang( $post_id ),
            'isAccessibleForFree' => true,
        );
        $cats = get_the_category( $post_id );
        if ( $cats ) {
            $article['articleSection'] = wp_list_pluck( $cats, 'name' );
        }
        $tags = get_the_tags( $post_id );
        if ( $tags ) {
            $article['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
        }
        $graph[] = $article;
    } elseif ( is_singular( 'authors' ) ) {
        $author_id = get_queried_object_id();
        $person    = array(
            '@type'       => 'Person',
            '@id'         => get_permalink( $author_id ) . '#person',
            'name'        => get_the_title( $author_id ),
            'url'         => get_permalink( $author_id ),
            'description' => $description,
            'worksFor'    => array( '@id' => $org_id ),
        );
        if ( has_post_thumbnail( $author_id ) ) {
            $person['image'] = get_the_post_thumbnail_url( $author_id, 'full' );
        }
        $graph[] = array(
            '@type'      => 'ProfilePage',
            'url'        => get_permalink( $author_id ),
            'mainEntity' => $person,
            'isPartOf'   => array( '@id' => $site_id ),
        );
    }

    $json = wp_json_encode(
        array( '@context' => 'https://schema.org', '@graph' => $graph ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    echo '<script type="application/ld+json">' . str_replace( '</', '<\/', $json ) . "</script>\n";
}

/* -------------------------------------------------------------------------
 * Footer pop-ups: the slogans are typed as <h1> in Theme options.
 * Turn them into styled paragraphs so each page keeps a single H1.
 * ---------------------------------------------------------------------- */

function polyblog_demote_headings( $html ) {
    if ( ! is_string( $html ) || false === stripos( $html, '<h1' ) ) {
        return $html;
    }
    // Drop empty headings (only spaces, &nbsp; or <br>).
    $html = preg_replace( '#<h1\b[^>]*>(\s|&nbsp;|<br\s*/?>)*</h1>#i', '', $html );
    // Keep the look, lose the heading level.
    $html = preg_replace_callback( '#<h1\b([^>]*)>#i', function ( $m ) {
        $attrs = preg_replace( '#\sclass=("[^"]*"|\'[^\']*\')#i', '', $m[1] );
        return '<p class="h1 modal-slogan"' . $attrs . '>';
    }, $html );
    $html = preg_replace( '#</h1>#i', '</p>', $html );
    return $html;
}
