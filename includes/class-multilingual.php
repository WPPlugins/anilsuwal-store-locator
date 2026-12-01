<?php
/**
 * WPML and Polylang compatibility.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Basic multilingual support.
 *
 * Setting strings are declared in wpml-config.xml, which both WPML and
 * Polylang read. Searches only return stores in the visitor's language
 * when the store post type is set to be translated.
 */
class Multilingual {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'multstlo_search_where', array( __CLASS__, 'search_where' ), 10, 2 );
	}

	/**
	 * Current language code, or an empty string when no multilingual plugin is active.
	 *
	 * @return string
	 */
	public static function current_language() {
		if ( function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language( 'slug' );
			return is_string( $lang ) ? $lang : '';
		}

		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$lang = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
			return is_string( $lang ) && 'all' !== $lang ? $lang : '';
		}

		return '';
	}

	/**
	 * Restricts search results to one language.
	 *
	 * @param string[] $conditions Extra SQL conditions.
	 * @param array    $args       Search arguments.
	 * @return string[]
	 */
	public static function search_where( $conditions, $args ) {
		global $wpdb;

		$lang = isset( $args['lang'] ) ? (string) $args['lang'] : '';
		if ( '' === $lang ) {
			return $conditions;
		}

		// Polylang stores the language as a taxonomy term.
		if ( function_exists( 'pll_is_translated_post_type' ) ) {
			if ( ! pll_is_translated_post_type( Post_Types::POST_TYPE ) ) {
				return $conditions;
			}
			$term = get_term_by( 'slug', $lang, 'language' );
			if ( $term && ! is_wp_error( $term ) ) {
				$conditions[] = $wpdb->prepare(
					"p.ID IN ( SELECT tr.object_id FROM {$wpdb->term_relationships} tr WHERE tr.term_taxonomy_id = %d )",
					(int) $term->term_taxonomy_id
				);
			}
			return $conditions;
		}

		// WPML keeps languages in its own table.
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$translated = apply_filters( 'wpml_is_translated_post_type', false, Post_Types::POST_TYPE ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
			if ( $translated ) {
				$conditions[] = $wpdb->prepare(
					"p.ID IN ( SELECT icl.element_id FROM {$wpdb->prefix}icl_translations icl WHERE icl.element_type = %s AND icl.language_code = %s )",
					'post_' . Post_Types::POST_TYPE,
					$lang
				);
			}
		}

		return $conditions;
	}
}
