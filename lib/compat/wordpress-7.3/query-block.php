<?php
/**
 * Temporary compatibility code for new functionalities/changes related to the query block.
 *
 * @package gutenberg
 */

/**
 * Filters the query loop block query vars to use the current post's post type.
 *
 * A non-inherited query has a fixed post type, so a query in a template that
 * several post types share (such as `single`) lists the wrong entries. When
 * `useCurrentPostType` is set, the post type of the post being viewed is
 * used instead.
 *
 * @param array    $query The current query vars.
 * @param WP_Block $block The block instance.
 *
 * @return array The modified query vars.
 */
function gutenberg_filter_query_block_use_current_post_type( $query, $block ) {
	if ( empty( $block->context['query']['useCurrentPostType'] ) ) {
		return $query;
	}

	$current_post_type = get_post_type();
	if ( ! $current_post_type ) {
		return $query;
	}

	$post_type_object = get_post_type_object( $current_post_type );
	if ( ! $post_type_object || ! is_post_type_viewable( $post_type_object ) ) {
		return $query;
	}

	$query['post_type'] = $current_post_type;

	return $query;
}

add_filter( 'query_loop_block_query_vars', 'gutenberg_filter_query_block_use_current_post_type', 10, 2 );
