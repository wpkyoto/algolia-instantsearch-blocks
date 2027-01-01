<?php
/**
 * Blocks, their scripts and the block category, checked against a real WordPress.
 *
 * @package aib
 */
class Test_AIB_Blocks extends WP_UnitTestCase {

	const EDITOR_SCRIPT   = 'aib-algolia-instantsearch-blocks-block-editor';
	const FRONTEND_SCRIPT = 'aib-algolia-instantsearch-blocks-frontend';

	// Same markup as src/blocks/Instantsearch/Save.tsx.
	const INSTANTSEARCH_HTML = '<div class="aib-instantsearch" data-app-id="APP" data-searchonly-api-key="KEY" data-list-layout="grid" data-grid-columns="3" data-index-name="wp_posts_post"></div>';

	public function tear_down() {
		wp_dequeue_script( self::EDITOR_SCRIPT );
		wp_dequeue_script( self::FRONTEND_SCRIPT );
		parent::tear_down();
	}

	private function instantsearch_block() {
		return "<!-- wp:aib/instantsearch -->\n" . self::INSTANTSEARCH_HTML . "\n<!-- /wp:aib/instantsearch -->";
	}

	private function data_attributes( $html ) {
		$tags = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $tags->next_tag( array( 'class_name' => 'aib-instantsearch' ) ) );

		$attributes = array();
		foreach ( $tags->get_attribute_names_with_prefix( 'data-' ) as $name ) {
			$attributes[ $name ] = $tags->get_attribute( $name );
		}
		ksort( $attributes );
		return $attributes;
	}

	public function test_blocks_are_registered_with_their_scripts() {
		$registry = WP_Block_Type_Registry::get_instance();

		$related = $registry->get_registered( 'aib/static-related-items' );
		$this->assertNotNull( $related );
		$this->assertSame( array( self::EDITOR_SCRIPT ), $related->editor_script_handles );
		$this->assertSame( array(), $related->script_handles );

		$search = $registry->get_registered( 'aib/instantsearch' );
		$this->assertNotNull( $search );
		$this->assertSame( array( self::EDITOR_SCRIPT ), $search->editor_script_handles );
		$this->assertSame( array( self::FRONTEND_SCRIPT ), $search->script_handles );
	}

	/**
	 * WordPress silently drops a script when one of its dependencies is gone,
	 * so a handle that core removes would make the blocks disappear.
	 *
	 * @dataProvider data_scripts
	 */
	public function test_script_dependencies_exist_in_core( $handle, $file ) {
		$script = wp_scripts()->query( $handle, 'registered' );
		$this->assertNotFalse( $script );
		$this->assertStringEndsWith( "/build/$file", $script->src );
		$this->assertNotEmpty( $script->deps );

		$queue = $script->deps;
		$seen  = array();
		while ( $queue ) {
			$dep = array_shift( $queue );
			if ( isset( $seen[ $dep ] ) ) {
				continue;
			}
			$seen[ $dep ] = true;
			$registered   = wp_scripts()->query( $dep, 'registered' );
			$this->assertNotFalse( $registered, "$handle needs the script \"$dep\", which this WordPress does not register." );
			$queue = array_merge( $queue, $registered->deps );
		}
	}

	public function data_scripts() {
		return array(
			'editor'   => array( self::EDITOR_SCRIPT, 'index.js' ),
			'frontend' => array( self::FRONTEND_SCRIPT, 'front.js' ),
		);
	}

	public function test_block_editor_loads_the_editor_script() {
		set_current_screen( 'post' );
		get_current_screen()->is_block_editor( true );

		wp_enqueue_registered_block_scripts_and_styles();

		$this->assertTrue( wp_script_is( self::EDITOR_SCRIPT, 'enqueued' ) );
	}

	public function test_instantsearch_block_prints_its_markup_and_frontend_script() {
		$this->assertFalse( wp_script_is( self::FRONTEND_SCRIPT, 'enqueued' ) );

		$html = do_blocks( $this->instantsearch_block() );

		$this->assertStringContainsString( self::INSTANTSEARCH_HTML, $html );
		$this->assertTrue( wp_script_is( self::FRONTEND_SCRIPT, 'enqueued' ) );

		$footer = get_echo( 'wp_print_footer_scripts' );
		$this->assertStringContainsString( '/build/front.js', $footer );
	}

	public function test_related_items_block_does_not_load_the_frontend_script() {
		$html = do_blocks( '<!-- wp:aib/static-related-items --><ul><li>Related</li></ul><!-- /wp:aib/static-related-items -->' );

		$this->assertStringContainsString( '<li>Related</li>', $html );
		$this->assertFalse( wp_script_is( self::FRONTEND_SCRIPT, 'enqueued' ) );
	}

	/**
	 * front.js reads its settings from data attributes, so they have to survive
	 * the filtering WordPress applies to users without unfiltered_html.
	 */
	public function test_author_can_save_the_instantsearch_block() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		kses_init();

		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Search',
					'post_content' => $this->instantsearch_block(),
				)
			)
		);
		kses_remove_filters();

		// KSES may reorder attributes, so compare them by name.
		$this->assertSame(
			$this->data_attributes( self::INSTANTSEARCH_HTML ),
			$this->data_attributes( get_post( $post_id )->post_content )
		);
	}

	public function test_block_category_is_added_after_the_core_categories() {
		$post       = self::factory()->post->create_and_get();
		$categories = get_block_categories( new WP_Block_Editor_Context( array( 'post' => $post ) ) );
		$slugs      = wp_list_pluck( $categories, 'slug' );

		$this->assertContains( 'text', $slugs );
		$this->assertSame( 'aib', end( $slugs ) );
	}
}
