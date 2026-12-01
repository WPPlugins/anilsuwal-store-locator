<?php
/**
 * Store post type, taxonomies and meta.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the store post type, its taxonomies and its meta fields.
 */
class Post_Types {

	const POST_TYPE = 'multstlo_store';
	const CATEGORY  = 'multstlo_category';
	const TAG       = 'multstlo_tag';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'use_block_editor' ), 10, 2 );
	}

	/**
	 * Registers everything.
	 */
	public static function register() {
		self::register_post_type();
		self::register_taxonomies();
		self::register_meta();
	}

	/**
	 * Store post type.
	 */
	private static function register_post_type() {
		$labels = array(
			'name'                  => _x( 'Stores', 'post type general name', 'anilsuwal-store-locator' ),
			'singular_name'         => _x( 'Store', 'post type singular name', 'anilsuwal-store-locator' ),
			'menu_name'             => _x( 'Multiple Store Locator', 'admin menu', 'anilsuwal-store-locator' ),
			'name_admin_bar'        => _x( 'Store', 'add new on admin bar', 'anilsuwal-store-locator' ),
			'add_new'               => __( 'Add New Store', 'anilsuwal-store-locator' ),
			'add_new_item'          => __( 'Add New Store', 'anilsuwal-store-locator' ),
			'edit_item'             => __( 'Edit Store', 'anilsuwal-store-locator' ),
			'new_item'              => __( 'New Store', 'anilsuwal-store-locator' ),
			'view_item'             => __( 'View Store', 'anilsuwal-store-locator' ),
			'view_items'            => __( 'View Stores', 'anilsuwal-store-locator' ),
			'search_items'          => __( 'Search Stores', 'anilsuwal-store-locator' ),
			'not_found'             => __( 'No stores found.', 'anilsuwal-store-locator' ),
			'not_found_in_trash'    => __( 'No stores found in Trash.', 'anilsuwal-store-locator' ),
			'all_items'             => __( 'All Stores', 'anilsuwal-store-locator' ),
			'archives'              => __( 'Store Archives', 'anilsuwal-store-locator' ),
			'attributes'            => __( 'Store Attributes', 'anilsuwal-store-locator' ),
			'featured_image'        => __( 'Store image', 'anilsuwal-store-locator' ),
			'set_featured_image'    => __( 'Set store image', 'anilsuwal-store-locator' ),
			'remove_featured_image' => __( 'Remove store image', 'anilsuwal-store-locator' ),
			'use_featured_image'    => __( 'Use as store image', 'anilsuwal-store-locator' ),
			'items_list'            => __( 'Stores list', 'anilsuwal-store-locator' ),
			'item_published'        => __( 'Store published.', 'anilsuwal-store-locator' ),
			'item_updated'          => __( 'Store updated.', 'anilsuwal-store-locator' ),
		);

		$single_pages = (bool) Settings::get( 'single_pages' );

		$args = array(
			'labels'              => $labels,
			'public'              => true,
			'publicly_queryable'  => $single_pages,
			'exclude_from_search' => ! $single_pages,
			'show_in_rest'        => true,
			'menu_icon'           => 'dashicons-location',
			'menu_position'       => 25,
			// The description is edited in its own box (Store_Meta_Boxes), so no editor here.
			'supports'            => array( 'title', 'thumbnail' ),
			'has_archive'         => false,
			'rewrite'             => $single_pages ? array(
				'slug'       => Settings::store_slug(),
				'with_front' => false,
			) : false,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
		);

		/**
		 * Filters the store post type arguments.
		 *
		 * @param array $args Post type arguments.
		 */
		register_post_type( self::POST_TYPE, apply_filters( 'multstlo_post_type_args', $args ) );
	}

	/**
	 * Category and tag taxonomies.
	 */
	private static function register_taxonomies() {
		$category_args = array(
			'labels'            => array(
				'name'          => _x( 'Categories', 'taxonomy general name', 'anilsuwal-store-locator' ),
				'singular_name' => _x( 'Category', 'taxonomy singular name', 'anilsuwal-store-locator' ),
				'menu_name'     => __( 'Categories', 'anilsuwal-store-locator' ),
				'all_items'     => __( 'All Categories', 'anilsuwal-store-locator' ),
				'edit_item'     => __( 'Edit Category', 'anilsuwal-store-locator' ),
				'add_new_item'  => __( 'Add New Category', 'anilsuwal-store-locator' ),
				'search_items'  => __( 'Search Categories', 'anilsuwal-store-locator' ),
				'not_found'     => __( 'No categories found.', 'anilsuwal-store-locator' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => 'store-category',
				'with_front' => false,
			),
		);

		$tag_args = array(
			'labels'            => array(
				'name'                       => _x( 'Brands', 'taxonomy general name', 'anilsuwal-store-locator' ),
				'singular_name'              => _x( 'Brand', 'taxonomy singular name', 'anilsuwal-store-locator' ),
				'menu_name'                  => __( 'Brands', 'anilsuwal-store-locator' ),
				'all_items'                  => __( 'All Brands', 'anilsuwal-store-locator' ),
				'edit_item'                  => __( 'Edit Brand', 'anilsuwal-store-locator' ),
				'add_new_item'               => __( 'Add New Brand', 'anilsuwal-store-locator' ),
				'search_items'               => __( 'Search Brands', 'anilsuwal-store-locator' ),
				'not_found'                  => __( 'No brands found.', 'anilsuwal-store-locator' ),
				'separate_items_with_commas' => __( 'Separate brands with commas', 'anilsuwal-store-locator' ),
				'add_or_remove_items'        => __( 'Add or remove brands', 'anilsuwal-store-locator' ),
				'choose_from_most_used'      => __( 'Choose from the most used brands', 'anilsuwal-store-locator' ),
			),
			'hierarchical'      => false,
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => false,
			'rewrite'           => array(
				'slug'       => 'store-brand',
				'with_front' => false,
			),
		);

		/** This filter is documented in includes/class-post-types.php */
		register_taxonomy( self::CATEGORY, self::POST_TYPE, apply_filters( 'multstlo_taxonomy_args', $category_args, self::CATEGORY ) );
		/**
		 * Filters taxonomy arguments.
		 *
		 * @param array  $args     Taxonomy arguments.
		 * @param string $taxonomy Taxonomy name.
		 */
		register_taxonomy( self::TAG, self::POST_TYPE, apply_filters( 'multstlo_taxonomy_args', $tag_args, self::TAG ) );
	}

	/**
	 * Registers meta so values are sanitized everywhere and exposed to the REST API.
	 */
	private static function register_meta() {
		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};

		$text_fields = array(
			'street'   => 'sanitize_text_field',
			'city'     => 'sanitize_text_field',
			'state'    => 'sanitize_text_field',
			'zip'      => 'sanitize_text_field',
			'country'  => 'sanitize_text_field',
			'phone'    => array( Store::class, 'sanitize_phone' ),
			'whatsapp' => array( Store::class, 'sanitize_phone' ),
			'email'    => 'sanitize_email',
			'website'  => 'esc_url_raw',
			'lat'      => array( Store::class, 'sanitize_lat' ),
			'lng'      => array( Store::class, 'sanitize_lng' ),
			'status'   => array( Store::class, 'sanitize_status' ),
			'custom_1' => 'sanitize_text_field',
			'custom_2' => 'sanitize_text_field',
			'custom_3' => 'sanitize_text_field',
		);

		foreach ( $text_fields as $field => $sanitize ) {
			register_post_meta(
				self::POST_TYPE,
				Store::meta_key( $field ),
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'sanitize_callback' => $sanitize,
					'auth_callback'     => $auth,
					'show_in_rest'      => true,
				)
			);
		}

		$day_schema = array(
			'type'                 => 'object',
			'properties'           => array(
				'closed' => array( 'type' => 'boolean' ),
				'open'   => array( 'type' => 'string' ),
				'close'  => array( 'type' => 'string' ),
			),
			'additionalProperties' => false,
		);

		$day_properties = array();
		foreach ( array_keys( Store::days() ) as $day ) {
			$day_properties[ $day ] = $day_schema;
		}

		register_post_meta(
			self::POST_TYPE,
			Store::meta_key( 'hours' ),
			array(
				'type'              => 'object',
				'single'            => true,
				'sanitize_callback' => array( Store::class, 'sanitize_hours' ),
				'auth_callback'     => $auth,
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'properties'           => $day_properties,
						'additionalProperties' => false,
					),
				),
			)
		);

		register_post_meta(
			self::POST_TYPE,
			Store::meta_key( 'special_hours' ),
			array(
				'type'              => 'array',
				'single'            => true,
				'sanitize_callback' => array( Store::class, 'sanitize_special_hours' ),
				'auth_callback'     => $auth,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'properties'           => array(
								'date'   => array( 'type' => 'string' ),
								'label'  => array( 'type' => 'string' ),
								'closed' => array( 'type' => 'boolean' ),
								'open'   => array( 'type' => 'string' ),
								'close'  => array( 'type' => 'string' ),
							),
							'additionalProperties' => false,
						),
					),
				),
			)
		);
	}

	/**
	 * Stores use the classic editor so the address, map and hours boxes sit together.
	 *
	 * @param bool   $use_block_editor Whether to use the block editor.
	 * @param string $post_type        Post type.
	 * @return bool
	 */
	public static function use_block_editor( $use_block_editor, $post_type ) {
		if ( self::POST_TYPE !== $post_type ) {
			return $use_block_editor;
		}

		/**
		 * Filters whether stores use the block editor.
		 *
		 * @param bool $use_block_editor Default false.
		 */
		return (bool) apply_filters( 'multstlo_use_block_editor', false );
	}
}
