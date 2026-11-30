<?php
/**
 * Tests for the Query block's `useCurrentPostType` query setting.
 *
 * @package gutenberg
 *
 * @group blocks
 */
class Tests_Blocks_QueryBlockUseCurrentPostType extends WP_UnitTestCase {

	/**
	 * A post of a public custom post type.
	 *
	 * @var int
	 */
	private static $book_id;

	public static function wpSetUpBeforeClass( WP_UnitTest_Factory $factory ) {
		register_post_type( 'book', array( 'public' => true ) );
		self::$book_id = $factory->post->create(
			array(
				'post_type'   => 'book',
				'post_status' => 'publish',
			)
		);
	}

	public static function wpTearDownAfterClass() {
		wp_delete_post( self::$book_id, true );
		unregister_post_type( 'book' );
	}

	public function tear_down() {
		wp_reset_postdata();
		parent::tear_down();
	}

	/**
	 * Builds the query vars of a Post Template block inside a Query block.
	 *
	 * @param array $query The Query block's `query` attribute.
	 * @return array The query vars.
	 */
	private function get_query_vars( $query ) {
		$block = new WP_Block(
			array( 'blockName' => 'core/post-template' ),
			array( 'query' => $query )
		);
		return build_query_vars_from_query_block( $block, 1 );
	}

	private function view_book() {
		global $post;
		$post = get_post( self::$book_id );
		setup_postdata( $post );
	}

	public function test_uses_the_current_post_type() {
		$this->view_book();

		$query_vars = $this->get_query_vars(
			array(
				'postType'           => 'post',
				'useCurrentPostType' => true,
			)
		);

		$this->assertSame( 'book', $query_vars['post_type'] );
	}

	public function test_keeps_the_selected_post_type_when_disabled() {
		$this->view_book();

		$query_vars = $this->get_query_vars( array( 'postType' => 'post' ) );

		$this->assertSame( 'post', $query_vars['post_type'] );
	}

	public function test_keeps_the_selected_post_type_without_a_current_post() {
		$query_vars = $this->get_query_vars(
			array(
				'postType'           => 'page',
				'useCurrentPostType' => true,
			)
		);

		$this->assertSame( 'page', $query_vars['post_type'] );
	}

	public function test_keeps_the_selected_post_type_for_a_post_type_that_is_not_viewable() {
		register_post_type( 'secret', array( 'public' => false ) );
		global $post;
		$post = get_post(
			self::factory()->post->create( array( 'post_type' => 'secret' ) )
		);
		setup_postdata( $post );

		$query_vars = $this->get_query_vars(
			array(
				'postType'           => 'post',
				'useCurrentPostType' => true,
			)
		);

		unregister_post_type( 'secret' );
		$this->assertSame( 'post', $query_vars['post_type'] );
	}
}
