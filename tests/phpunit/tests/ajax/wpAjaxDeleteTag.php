<?php

/**
 * Admin ajax functions to be tested.
 */
require_once ABSPATH . 'wp-admin/includes/ajax-actions.php';

/**
 * Class for testing ajax delete tag functionality.
 *
 * @group ajax
 *
 * @covers ::wp_ajax_delete_tag
 */
class Tests_Ajax_wpAjaxDeleteTag extends WP_Ajax_UnitTestCase {

	/**
	 * Tests that deleting a parent term with `include_updated_rows` returns updated HTML for promoted children.
	 *
	 * @ticket 67060
	 */
	public function test_delete_parent_term_returns_updated_child_rows() {
		$this->_setRole( 'administrator' );

		$parent = self::factory()->category->create_and_get(
			array(
				'name' => 'Parent Cat',
				'slug' => 'parent-cat',
			)
		);

		$child = self::factory()->category->create_and_get(
			array(
				'name'   => 'Child Cat',
				'slug'   => 'child-cat',
				'parent' => $parent->term_id,
			)
		);

		$_POST = array(
			'action'               => 'delete-tag',
			'taxonomy'             => 'category',
			'tag_ID'               => $parent->term_id,
			'_wpnonce'             => wp_create_nonce( 'delete-tag_' . $parent->term_id ),
			'include_updated_rows' => '1',
		);

		try {
			$this->_handleAjax( 'delete-tag' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}

		$response = json_decode( $this->_last_response, true );

		$this->assertTrue( $response['success'] );
		$this->assertArrayHasKey( $child->term_id, $response['data']['updated_rows'] );

		$row_html = $response['data']['updated_rows'][ $child->term_id ];
		$this->assertStringContainsString( 'class="level-0"', $row_html );
		$this->assertStringNotContainsString( '&#8212;', $row_html );
		$this->assertStringContainsString( '<div class="parent">0</div>', $row_html );
		$this->assertStringContainsString( esc_url( get_term_link( $child->term_id, 'category' ) ), $row_html );
	}

	/**
	 * Tests that deleting a term without `include_updated_rows` preserves the legacy `'1'` response.
	 *
	 * @ticket 67060
	 */
	public function test_delete_term_preserves_legacy_response() {
		$this->_setRole( 'administrator' );

		$term_id = self::factory()->category->create( array( 'name' => 'Standalone Cat' ) );

		$_POST = array(
			'action'   => 'delete-tag',
			'taxonomy' => 'category',
			'tag_ID'   => $term_id,
			'_wpnonce' => wp_create_nonce( 'delete-tag_' . $term_id ),
		);

		try {
			$this->_handleAjax( 'delete-tag' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}

		$this->assertSame( '1', $this->_last_response );
	}
}

