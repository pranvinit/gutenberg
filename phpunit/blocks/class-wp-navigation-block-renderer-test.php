<?php

/**
 * Test the block WP_Navigation_Block_Renderer class.
 *
 * @package gutenberg
 */

class WP_Navigation_Block_Renderer_Test extends WP_UnitTestCase {

	/**
	 * Test that navigation links are wrapped in list items to preserve accessible markup
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_markup_for_inner_block
	 */
	public function test_gutenberg_default_block_is_enclosed_in_li_tags() {

		$parsed_blocks         = parse_blocks(
			'<!-- wp:navigation-link {"label":"Sample Page","type":"page","kind":"post-type","url":"/hello-world"} /-->'
		);
		$parsed_block          = $parsed_blocks[0];
		$context               = array();
		$navigation_link_block = new WP_Block( $parsed_block, $context );

		// Setup an empty testing instance of `WP_Navigation_Block_Renderer` and save the original.
		$reflection = new ReflectionClass( 'WP_Navigation_Block_Renderer_Gutenberg' );
		$method     = $reflection->getMethod( 'get_markup_for_inner_block' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		// Invoke the private method.
		$result = $method->invoke( null, $navigation_link_block );

		$expected = '<li class="wp-block-navigation-item wp-block-navigation-link"><a class="wp-block-navigation-item__content"  href="/hello-world"><span class="wp-block-navigation-item__label">Sample Page</span></a></li>';
		$this->assertEqualHTML( $expected, $result );
	}

	/**
	 * Test that the site-title block is wrapped in a list item to preserve accessible markup
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_markup_for_inner_block
	 */
	public function test_gutenberg_get_markup_for_inner_block_site_title() {

		// We are testing the site title block because we manually add list items around it.
		$parsed_blocks    = parse_blocks(
			'<!-- wp:site-title /-->'
		);
		$parsed_block     = $parsed_blocks[0];
		$context          = array();
		$site_title_block = new WP_Block( $parsed_block, $context );

		// Setup an empty testing instance of `WP_Navigation_Block_Renderer` and save the original.
		$reflection = new ReflectionClass( 'WP_Navigation_Block_Renderer_Gutenberg' );
		$method     = $reflection->getMethod( 'get_markup_for_inner_block' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		// Invoke the private method.
		$result = $method->invoke( null, $site_title_block );

		$expected = '<li class="wp-block-navigation-item"><h1 class="wp-block-site-title"><a href="http://' . WP_TESTS_DOMAIN . '/" target="_self" rel="home">Test Blog</a></h1></li>';
		$this->assertEqualHTML( $expected, $result );
	}

	/**
	 * Test that a given block will not be automatically wrapped in a list item by default.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_markup_for_inner_block
	 */
	public function test_gutenberg_block_not_automatically_wrapped_with_li_tag() {

		register_block_type(
			'testsuite/sample-block',
			array(
				'api_version'     => 2,
				'render_callback' => function ( $attributes ) {
					return '<div class="wp-block-testsuite-sample-block">' . $attributes['content'] . '</div>';
				},
			)
		);

		// We are testing the site title block because we manually add list items around it.
		$parsed_blocks = parse_blocks(
			'<!-- wp:testsuite/sample-block {"content":"Hello World"} /-->'
		);
		$parsed_block  = $parsed_blocks[0];
		$context       = array();
		$heading_block = new WP_Block( $parsed_block, $context );

		// Setup an empty testing instance of `WP_Navigation_Block_Renderer` and save the original.
		$reflection = new ReflectionClass( 'WP_Navigation_Block_Renderer_Gutenberg' );
		$method     = $reflection->getMethod( 'get_markup_for_inner_block' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		// Invoke the private method.
		$result = $method->invoke( null, $heading_block );

		$expected = '<div class="wp-block-testsuite-sample-block">Hello World</div>';
		$this->assertEqualHTML( $expected, $result );

		unregister_block_type( 'testsuite/sample-block' );
	}

	/**
	 * Test that a block can be added to the list of blocks which require a wrapping list item.
	 * This allows extenders to opt in to the rendering behavior of the Navigation block
	 * which helps to preserve accessible markup.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_markup_for_inner_block
	 */
	public function test_gutenberg_block_is_automatically_wrapped_with_li_tag_when_filtered() {

		register_block_type(
			'testsuite/sample-block',
			array(
				'api_version'     => 2,
				'render_callback' => function ( $attributes ) {
					return '<div class="wp-block-testsuite-sample-block">' . $attributes['content'] . '</div>';
				},
			)
		);

		$filter_needs_list_item_wrapper_function = static function ( $needs_list_item_wrapper ) {
			$needs_list_item_wrapper[] = 'testsuite/sample-block';
			return $needs_list_item_wrapper;
		};

		add_filter(
			'block_core_navigation_listable_blocks',
			$filter_needs_list_item_wrapper_function,
			10,
			1
		);

		// We are testing the site title block because we manually add list items around it.
		$parsed_blocks = parse_blocks(
			'<!-- wp:testsuite/sample-block {"content":"Hello World"} /-->'
		);
		$parsed_block  = $parsed_blocks[0];
		$context       = array();
		$heading_block = new WP_Block( $parsed_block, $context );

		// Setup an empty testing instance of `WP_Navigation_Block_Renderer` and save the original.
		$reflection = new ReflectionClass( 'WP_Navigation_Block_Renderer_Gutenberg' );
		$method     = $reflection->getMethod( 'get_markup_for_inner_block' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		// Invoke the private method.
		$result = $method->invoke( null, $heading_block );

		$expected = '<li class="wp-block-navigation-item"><div class="wp-block-testsuite-sample-block">Hello World</div></li>';
		$this->assertEqualHTML( $expected, $result );

		remove_filter( 'block_core_navigation_listable_blocks', $filter_needs_list_item_wrapper_function, 10, 1 );

		unregister_block_type( 'testsuite/sample-block' );
	}

	/**
	 * Test that the `get_inner_blocks_from_navigation_post` method returns an empty block list for a non-existent post.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_inner_blocks_from_navigation_post
	 */
	public function test_gutenberg_get_inner_blocks_from_navigation_post_returns_empty_block_list() {
		$reflection = new ReflectionClass( 'WP_Navigation_Block_Renderer_Gutenberg' );
		$method     = $reflection->getMethod( 'get_inner_blocks_from_navigation_post' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		$attributes = array( 'ref' => 0 );

		$actual   = $method->invoke( null, $attributes );
		$expected = new WP_Block_List( array(), $attributes );
		$this->assertEquals( $expected, $actual );
		$this->assertCount( 0, $actual );
	}

	/**
	 * Test that gutenberg_block_core_navigation_block_tree_has_block_type finds a block at the top level.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_block_tree_has_block_type
	 */
	public function test_gutenberg_block_core_navigation_block_tree_has_block_type_finds_top_level_block() {
		$parsed_blocks = parse_blocks(
			'<!-- wp:paragraph --><p>Test</p><!-- /wp:paragraph --><!-- wp:navigation-overlay-close /-->'
		);
		$blocks        = new WP_Block_List( $parsed_blocks, array() );

		$result = gutenberg_block_core_navigation_block_tree_has_block_type(
			$blocks,
			'core/navigation-overlay-close'
		);

		$this->assertTrue( $result );
	}

	/**
	 * Test that gutenberg_block_core_navigation_block_tree_has_block_type finds a deeply nested block.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_block_tree_has_block_type
	 */
	public function test_gutenberg_block_core_navigation_block_tree_has_block_type_finds_nested_block() {
		$parsed_blocks = parse_blocks(
			'<!-- wp:group -->
			<div class="wp-block-group">
				<!-- wp:columns -->
				<div class="wp-block-columns">
					<!-- wp:column -->
					<div class="wp-block-column">
						<!-- wp:navigation-overlay-close /-->
					</div>
					<!-- /wp:column -->
				</div>
				<!-- /wp:columns -->
			</div>
			<!-- /wp:group -->'
		);
		$blocks        = new WP_Block_List( $parsed_blocks, array() );

		$result = gutenberg_block_core_navigation_block_tree_has_block_type(
			$blocks,
			'core/navigation-overlay-close'
		);

		$this->assertTrue( $result );
	}

	/**
	 * Test that gutenberg_block_core_navigation_block_tree_has_block_type returns false when block is not found.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_block_tree_has_block_type
	 */
	public function test_gutenberg_block_core_navigation_block_tree_has_block_type_returns_false_when_not_found() {
		$parsed_blocks = parse_blocks(
			'<!-- wp:paragraph --><p>Test</p><!-- /wp:paragraph --><!-- wp:heading --><h2>Title</h2><!-- /wp:heading -->'
		);
		$blocks        = new WP_Block_List( $parsed_blocks, array() );

		$result = gutenberg_block_core_navigation_block_tree_has_block_type(
			$blocks,
			'core/navigation-overlay-close'
		);

		$this->assertFalse( $result );
	}

	/**
	 * Test that gutenberg_block_core_navigation_overlay_html_has_close_block returns true when HTML contains the close button element.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_overlay_html_has_close_block
	 */
	public function test_gutenberg_block_core_navigation_overlay_html_has_close_block_returns_true_when_close_button_present() {
		$html   = '<div class="wp-block-group"><button class="wp-block-navigation-overlay-close" type="button">Close</button></div>';
		$result = gutenberg_block_core_navigation_overlay_html_has_close_block( $html );
		$this->assertTrue( $result );
	}

	/**
	 * Test that gutenberg_block_core_navigation_overlay_html_has_close_block returns false when HTML does not contain the close button.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_overlay_html_has_close_block
	 */
	public function test_gutenberg_block_core_navigation_overlay_html_has_close_block_returns_false_when_absent() {
		$html   = '<div class="wp-block-group"><p>No close button here</p></div>';
		$result = gutenberg_block_core_navigation_overlay_html_has_close_block( $html );
		$this->assertFalse( $result );
	}

	/**
	 * Test that gutenberg_block_core_navigation_overlay_html_has_close_block returns false when class string appears only in text content.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_overlay_html_has_close_block
	 */
	public function test_gutenberg_block_core_navigation_overlay_html_has_close_block_returns_false_when_class_in_text_only() {
		$html   = '<p>Use the wp-block-navigation-overlay-close button to close</p>';
		$result = gutenberg_block_core_navigation_overlay_html_has_close_block( $html );
		$this->assertFalse( $result );
	}

	/**
	 * Test that gutenberg_block_core_navigation_overlay_html_has_close_block finds nested close button.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_overlay_html_has_close_block
	 */
	public function test_block_core_navigation_overlay_html_has_close_block_finds_nested_close_button() {
		$html   = '<div class="wp-block-group"><div class="wp-block-group"><button class="wp-block-navigation-overlay-close" type="button" aria-label="Close"><svg>...</svg></button></div></div>';
		$result = gutenberg_block_core_navigation_overlay_html_has_close_block( $html );
		$this->assertTrue( $result );
	}

	/**
	 * Test that gutenberg_block_core_navigation_overlay_html_has_close_block detects close block when overlay content is a pattern.
	 *
	 * Simulates the bug scenario: template part contains wp:pattern, pattern renders its content including the close block.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_overlay_html_has_close_block
	 */
	public function test_block_core_navigation_overlay_html_has_close_block_detects_close_in_pattern_output() {
		register_block_pattern(
			'test/navigation-overlay-pattern',
			array(
				'title'       => 'Navigation Overlay Pattern',
				'content'     => '<!-- wp:group --><div class="wp-block-group"><!-- wp:navigation-overlay-close /--></div><!-- /wp:group -->',
				'description' => 'Pattern containing navigation-overlay-close (simulates overlay template part using pattern).',
				'categories'  => array( 'navigation' ),
			)
		);

		try {
			// Simulate overlay template part content: just a pattern block (unresolved in block tree).
			$parsed_blocks = parse_blocks( '<!-- wp:pattern {"slug":"test/navigation-overlay-pattern"} /-->' );
			$blocks        = new WP_Block_List( $parsed_blocks, array() );

			// Render blocks (pattern block's render_callback outputs pattern content).
			$html = '';
			foreach ( $blocks as $block ) {
				$html .= $block->render();
			}

			$this->assertTrue(
				gutenberg_block_core_navigation_overlay_html_has_close_block( $html ),
				'Close block should be detected in rendered pattern output (fixes #76567).'
			);
		} finally {
			unregister_block_pattern( 'test/navigation-overlay-pattern' );
		}
	}

	/**
	 * Test that gutenberg_block_core_navigation_block_tree_has_block_type skips searching inside specified block types.
	 *
	 * @group navigation-renderer
	 *
	 * @covers ::gutenberg_block_core_navigation_block_tree_has_block_type
	 */
	public function test_gutenberg_block_core_navigation_block_tree_has_block_type_skips_specified_blocks() {
		$parsed_blocks = parse_blocks(
			'<!-- wp:navigation -->
			<nav class="wp-block-navigation">
				<!-- wp:navigation-link /-->
			</nav>
			<!-- /wp:navigation -->'
		);
		$blocks        = new WP_Block_List( $parsed_blocks, array() );

		// Should NOT find the block because it's inside a navigation block which we're skipping
		$result = gutenberg_block_core_navigation_block_tree_has_block_type(
			$blocks,
			'core/navigation-link',
			array( 'core/navigation' )
		);

		$this->assertFalse( $result );
	}

	/**
	 * Test that shortcodes inside a Navigation Overlay template part are expanded
	 * rather than output as raw shortcode tokens.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 *
	 * @link https://github.com/WordPress/gutenberg/issues/77510
	 */
	public function test_shortcode_block_in_navigation_overlay_is_rendered() {
		add_shortcode(
			'gb_test_overlay_shortcode',
			static function () {
				return 'Hello, World!';
			}
		);

		$current_theme = get_stylesheet();
		$slug          = 'test-overlay-with-shortcode';

		$template_part_id = wp_insert_post(
			array(
				'post_type'    => 'wp_template_part',
				'post_status'  => 'publish',
				'post_title'   => 'Test Overlay With Shortcode',
				'post_name'    => $slug,
				'post_content' => '<!-- wp:shortcode -->[gb_test_overlay_shortcode]<!-- /wp:shortcode -->',
			),
			true
		);
		$this->assertNotWPError( $template_part_id );

		wp_set_post_terms( $template_part_id, array( $current_theme ), 'wp_theme' );
		wp_set_post_terms( $template_part_id, array( 'navigation-overlay' ), 'wp_template_part_area' );

		$output = do_blocks(
			'<!-- wp:navigation {"overlay":"' . $slug . '","overlayMenu":"always"} /-->'
		);

		$this->assertStringContainsString( 'Hello, World!', $output, 'Shortcode inside the navigation overlay should be expanded.' );
		$this->assertStringNotContainsString( '[gb_test_overlay_shortcode]', $output, 'Raw shortcode token should not appear in the overlay output.' );
	}

	/**
	 * Creates a Navigation Overlay template part for the active theme.
	 *
	 * @param string $slug    The template part slug.
	 * @param string $content The template part content.
	 * @return int The template part post ID.
	 */
	private function create_navigation_overlay_template_part( $slug, $content ) {
		$template_part_id = wp_insert_post(
			array(
				'post_type'    => 'wp_template_part',
				'post_status'  => 'publish',
				'post_title'   => 'Test Overlay',
				'post_name'    => $slug,
				'post_content' => $content,
			),
			true
		);
		$this->assertNotWPError( $template_part_id );

		wp_set_post_terms( $template_part_id, array( get_stylesheet() ), 'wp_theme' );
		wp_set_post_terms( $template_part_id, array( 'navigation-overlay' ), 'wp_template_part_area' );

		return $template_part_id;
	}

	/**
	 * The default overlay expands every submenu it contains through the styles
	 * scoped to `:not(.disable-default-overlay)`, so the context must not claim
	 * a custom overlay when none is rendered.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 */
	public function test_default_overlay_does_not_flag_the_context_as_a_custom_overlay() {
		$output = do_blocks( '<!-- wp:navigation {"overlayMenu":"always"} /-->' );

		$this->assertStringNotContainsString( 'disable-default-overlay', $output, 'The default overlay should not disable the default overlay styles.' );
		$this->assertStringNotContainsString( '"hasCustomOverlay":true', $output, 'The default overlay should not flag the context as a custom overlay.' );
	}

	/**
	 * A custom overlay opts out of the styles that expand every submenu, so the
	 * context must tell submenus they are not inside the default overlay.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 */
	public function test_custom_overlay_flags_the_context_as_a_custom_overlay() {
		$slug = 'test-overlay-with-content';
		$this->create_navigation_overlay_template_part( $slug, '<!-- wp:paragraph --><p>Overlay content</p><!-- /wp:paragraph -->' );

		$output = do_blocks( '<!-- wp:navigation {"overlay":"' . $slug . '","overlayMenu":"always"} /-->' );

		$this->assertStringContainsString( 'disable-default-overlay', $output, 'A custom overlay should disable the default overlay styles.' );
		$this->assertStringContainsString( '"hasCustomOverlay":true', $output, 'A custom overlay should flag the context as a custom overlay.' );
	}

	/**
	 * An overlay template part that renders nothing - it was deleted, or it
	 * belongs to a theme that is no longer active - falls back to the default
	 * overlay, so the context has to fall back with it.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 */
	public function test_overlay_template_part_that_renders_nothing_falls_back_to_the_default_overlay() {
		$output = do_blocks( '<!-- wp:navigation {"overlay":"test-overlay-that-does-not-exist","overlayMenu":"always"} /-->' );

		$this->assertStringNotContainsString( 'disable-default-overlay', $output, 'An overlay that renders nothing should keep the default overlay styles.' );
		$this->assertStringNotContainsString( '"hasCustomOverlay":true', $output, 'An overlay that renders nothing should not flag the context as a custom overlay.' );
	}

	/**
	 * Renders a Navigation block that always shows its overlay.
	 *
	 * @param array  $attributes   Extra block attributes.
	 * @param string $inner_blocks Inner blocks markup.
	 * @return string The rendered block.
	 */
	private function render_navigation_with_overlay( $attributes, $inner_blocks = '<!-- wp:navigation-link {"label":"Home","url":"https://example.org"} /-->' ) {
		$attributes = array_merge( array( 'overlayMenu' => 'always' ), $attributes );

		return do_blocks( '<!-- wp:navigation ' . wp_json_encode( $attributes ) . ' -->' . $inner_blocks . '<!-- /wp:navigation -->' );
	}

	/**
	 * Returns the opening tag attributes of the overlay container.
	 *
	 * @param string $html The rendered block.
	 * @return array{class: string, style: ?string} The class and style attributes.
	 */
	private function get_overlay_container( $html ) {
		$tags = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $tags->next_tag( array( 'class_name' => 'wp-block-navigation__responsive-container' ) ), 'The overlay container should be rendered.' );

		return array(
			'class' => (string) $tags->get_attribute( 'class' ),
			'style' => $tags->get_attribute( 'style' ),
		);
	}

	/**
	 * An overlay that is not set to be a drawer keeps covering the full screen,
	 * so blocks saved before the drawer layout render as before.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 */
	public function test_overlay_without_a_layout_is_not_a_drawer() {
		$container = $this->get_overlay_container( $this->render_navigation_with_overlay( array( 'overlayDrawerWidth' => '320px' ) ) );

		$this->assertStringNotContainsString( 'is-overlay-drawer', $container['class'], 'An overlay without a layout should not be a drawer.' );
		$this->assertStringNotContainsString( '--wp--navigation-overlay-drawer-width', (string) $container['style'], 'A drawer width should be ignored when the overlay is not a drawer.' );
	}

	/**
	 * A drawer opens on the end side unless the start side is chosen.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 *
	 * @dataProvider data_drawer_side
	 *
	 * @param array  $attributes     Block attributes.
	 * @param string $expected_class The side class the container should have.
	 * @param string $other_class    The side class the container should not have.
	 */
	public function test_drawer_overlay_opens_on_the_chosen_side( $attributes, $expected_class, $other_class ) {
		$container = $this->get_overlay_container( $this->render_navigation_with_overlay( array_merge( array( 'overlayLayout' => 'drawer' ), $attributes ) ) );
		$classes   = explode( ' ', $container['class'] );

		$this->assertContains( 'is-overlay-drawer', $classes );
		$this->assertContains( $expected_class, $classes );
		$this->assertNotContains( $other_class, $classes );
	}

	/**
	 * Data provider.
	 *
	 * @return array
	 */
	public function data_drawer_side() {
		return array(
			'no side set' => array( array(), 'is-overlay-drawer-end', 'is-overlay-drawer-start' ),
			'end side'    => array( array( 'overlayDrawerSide' => 'end' ), 'is-overlay-drawer-end', 'is-overlay-drawer-start' ),
			'start side'  => array( array( 'overlayDrawerSide' => 'start' ), 'is-overlay-drawer-start', 'is-overlay-drawer-end' ),
		);
	}

	/**
	 * Only a number with a unit the editor offers is output as the drawer width,
	 * so that the attribute cannot carry any other CSS.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 *
	 * @dataProvider data_drawer_width
	 *
	 * @param mixed       $width    The saved drawer width.
	 * @param string|null $expected The width that should be output, or null for none.
	 */
	public function test_drawer_overlay_outputs_only_a_valid_width( $width, $expected ) {
		$container = $this->get_overlay_container(
			$this->render_navigation_with_overlay(
				array(
					'overlayLayout'      => 'drawer',
					'overlayDrawerWidth' => $width,
				)
			)
		);
		$style     = (string) $container['style'];

		if ( null === $expected ) {
			$this->assertStringNotContainsString( '--wp--navigation-overlay-drawer-width', $style );
		} else {
			$this->assertStringContainsString( '--wp--navigation-overlay-drawer-width: ' . $expected, $style );
		}
	}

	/**
	 * Data provider.
	 *
	 * @return array
	 */
	public function data_drawer_width() {
		return array(
			'pixels'            => array( '320px', '320px' ),
			'rem with decimals' => array( '22.5rem', '22.5rem' ),
			'percent'           => array( '40%', '40%' ),
			'viewport width'    => array( '35vw', '35vw' ),
			'surrounding space' => array( ' 320px ', '320px' ),
			'no unit'           => array( '320', null ),
			'negative'          => array( '-320px', null ),
			'other unit'        => array( '10cm', null ),
			'function'          => array( 'calc(100% - 2rem)', null ),
			'extra declaration' => array( '320px; color: red', null ),
			'not a string'      => array( 320, null ),
		);
	}

	/**
	 * The drawer width sizes the overlay container, so it applies to a custom
	 * overlay too, whose colors are left to the template part.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 */
	public function test_drawer_overlay_applies_to_a_custom_overlay() {
		$slug = 'test-drawer-overlay';
		$this->create_navigation_overlay_template_part( $slug, '<!-- wp:paragraph --><p>Overlay content</p><!-- /wp:paragraph -->' );

		$container = $this->get_overlay_container(
			$this->render_navigation_with_overlay(
				array(
					'overlay'                => $slug,
					'overlayLayout'          => 'drawer',
					'overlayDrawerWidth'     => '320px',
					'overlayBackgroundColor' => 'vivid-red',
				)
			)
		);
		$classes   = explode( ' ', $container['class'] );

		$this->assertContains( 'disable-default-overlay', $classes );
		$this->assertContains( 'is-overlay-drawer', $classes );
		$this->assertSame( '--wp--navigation-overlay-drawer-width: 320px', $container['style'], 'Only the drawer width should be set on a custom overlay.' );
	}

	/**
	 * The drawer width is added to the default overlay's own colors.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::get_responsive_container_markup
	 */
	public function test_drawer_overlay_keeps_the_overlay_colors() {
		$container = $this->get_overlay_container(
			$this->render_navigation_with_overlay(
				array(
					'overlayLayout'                => 'drawer',
					'overlayDrawerWidth'           => '320px',
					'customOverlayBackgroundColor' => '#ff0000',
				)
			)
		);

		$this->assertSame( 'background-color: #ff0000; --wp--navigation-overlay-drawer-width: 320px', $container['style'] );
	}

	/**
	 * Test that the submenu detection of one navigation block is not reused for the
	 * next navigation block rendered in the same request.
	 *
	 * @group navigation-renderer
	 *
	 * @covers WP_Navigation_Block_Renderer::render
	 *
	 * @link https://github.com/WordPress/gutenberg/issues/82288
	 */
	public function test_submenu_detection_is_not_shared_between_navigation_blocks() {
		$view_module = '@wordpress/block-library/navigation/view';
		wp_dequeue_script_module( $view_module );

		// A navigation with a submenu that is not interactive by itself.
		do_blocks(
			'<!-- wp:navigation {"showSubmenuIcon":false,"openSubmenusOnClick":false,"overlayMenu":"never"} -->' .
			'<!-- wp:navigation-submenu {"label":"More","url":"/more"} --><!-- wp:navigation-link {"label":"Deep","url":"/deep"} /--><!-- /wp:navigation-submenu -->' .
			'<!-- /wp:navigation -->'
		);
		$this->assertNotContains( $view_module, wp_script_modules()->get_queue(), 'A non-interactive navigation with a submenu should not enqueue the view module.' );

		// A navigation without submenus rendered afterwards in the same request.
		do_blocks(
			'<!-- wp:navigation {"showSubmenuIcon":true,"overlayMenu":"never"} -->' .
			'<!-- wp:navigation-link {"label":"Home","url":"/"} /-->' .
			'<!-- /wp:navigation -->'
		);
		$this->assertNotContains( $view_module, wp_script_modules()->get_queue(), 'A navigation without submenus should not enqueue the view module because a previous navigation had a submenu.' );
	}
}
