<?php
/**
 * Schema and sitemaps.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * LocalBusiness JSON-LD and sitemap integration for core, Yoast SEO and Rank Math.
 */
class Seo {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_schema' ) );

		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'core_post_types' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'core_taxonomies' ) );
		add_filter( 'wpseo_sitemap_exclude_post_type', array( __CLASS__, 'exclude_post_type' ), 10, 2 );
		add_filter( 'wpseo_sitemap_exclude_taxonomy', array( __CLASS__, 'exclude_taxonomy' ), 10, 2 );
		add_filter( 'rank_math/sitemap/exclude_post_type', array( __CLASS__, 'exclude_post_type' ), 10, 2 );
		add_filter( 'rank_math/sitemap/exclude_taxonomy', array( __CLASS__, 'exclude_taxonomy' ), 10, 2 );
	}

	/**
	 * Prints JSON-LD on store pages.
	 */
	public static function print_schema() {
		if ( ! is_singular( Post_Types::POST_TYPE ) || ! Settings::get( 'schema' ) || post_password_required() ) {
			return;
		}

		$schema = self::schema( get_queried_object_id() );
		if ( ! $schema ) {
			return;
		}

		printf(
			"<script type=\"application/ld+json\">%s</script>\n",
			wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP )
		);
	}

	/**
	 * Builds the LocalBusiness schema.
	 *
	 * @param int $post_id Store ID.
	 * @return array
	 */
	public static function schema( $post_id ) {
		$store = Store::get( $post_id );
		if ( ! $store ) {
			return array();
		}

		/**
		 * Filters the schema.org type. Use a more specific LocalBusiness type, such as Store or Restaurant, if it fits.
		 *
		 * @param string $type  Schema type.
		 * @param array  $store Store data.
		 */
		$type = apply_filters( 'multstlo_schema_type', 'LocalBusiness', $store );

		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => $type,
			'@id'      => $store['url'] . '#store',
			'name'     => $store['name'],
			'url'      => $store['url'],
		);

		$address = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $store['street'],
				'addressLocality' => $store['city'],
				'addressRegion'   => $store['state'],
				'postalCode'      => $store['zip'],
				'addressCountry'  => $store['country'],
			)
		);
		if ( count( $address ) > 1 ) {
			$schema['address'] = $address;
		}

		if ( null !== $store['lat'] && null !== $store['lng'] ) {
			$schema['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $store['lat'],
				'longitude' => $store['lng'],
			);
		}

		if ( $store['phone'] ) {
			$schema['telephone'] = $store['phone'];
		}
		if ( $store['email'] ) {
			$schema['email'] = $store['email'];
		}
		if ( $store['thumbnail'] ) {
			$schema['image'] = (string) get_the_post_thumbnail_url( $post_id, 'full' );
		}
		if ( $store['website'] ) {
			$schema['sameAs'] = array( $store['website'] );
		}

		/**
		 * Filters the LocalBusiness JSON-LD for a store.
		 *
		 * @param array $schema Schema.
		 * @param array $store  Store data.
		 */
		return apply_filters( 'multstlo_schema', $schema, $store );
	}

	/**
	 * Core sitemap post types.
	 *
	 * @param array $post_types Post types.
	 * @return array
	 */
	public static function core_post_types( $post_types ) {
		if ( ! Settings::get( 'sitemap' ) ) {
			unset( $post_types[ Post_Types::POST_TYPE ] );
		}
		return $post_types;
	}

	/**
	 * Core sitemap taxonomies.
	 *
	 * @param array $taxonomies Taxonomies.
	 * @return array
	 */
	public static function core_taxonomies( $taxonomies ) {
		if ( ! Settings::get( 'sitemap' ) ) {
			unset( $taxonomies[ Post_Types::CATEGORY ], $taxonomies[ Post_Types::TAG ] );
		}
		return $taxonomies;
	}

	/**
	 * Yoast SEO and Rank Math: exclude store pages only when the setting is off.
	 *
	 * @param bool   $exclude   Whether to exclude.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function exclude_post_type( $exclude, $post_type ) {
		if ( Post_Types::POST_TYPE === $post_type ) {
			return ! Settings::get( 'sitemap' );
		}
		return $exclude;
	}

	/**
	 * Yoast SEO and Rank Math: exclude store taxonomies only when the setting is off.
	 *
	 * @param bool   $exclude  Whether to exclude.
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	public static function exclude_taxonomy( $exclude, $taxonomy ) {
		if ( in_array( $taxonomy, array( Post_Types::CATEGORY, Post_Types::TAG ), true ) ) {
			return ! Settings::get( 'sitemap' ) ? true : $exclude;
		}
		return $exclude;
	}
}
