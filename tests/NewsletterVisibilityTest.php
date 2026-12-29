<?php
/**
 * Newsletter visibility tests.
 *
 * @package wp-newsletter-builder
 */

namespace WP_Newsletter_Builder;

use WP_Newsletter_Builder\Tests\Test_Case;

/**
 * Tests for who can view newsletters on the front end.
 */
class NewsletterVisibilityTest extends Test_Case {
	protected function setUp(): void {
		parent::setUp();

		$this->set_permalink_structure( '' );
	}

	/**
	 * Creates a newsletter.
	 *
	 * @param string $status The post status.
	 * @return int The post ID.
	 */
	private function create_newsletter( string $status ): int {
		return static::factory()->post->create(
			[
				'post_type'    => 'nb_newsletter',
				'post_status'  => $status,
				'post_title'   => "A {$status} newsletter",
				'post_content' => "<p>The {$status} content</p>",
			]
		);
	}

	/**
	 * Gets the URL of a newsletter, as sent to email providers.
	 *
	 * @param int $post_id The post ID.
	 * @return string
	 */
	private function newsletter_url( int $post_id ): string {
		return home_url( "/?post_type=nb_newsletter&p={$post_id}" );
	}

	/**
	 * Gets the IDs of the newsletters in the archive.
	 *
	 * @return array<int>
	 */
	private function archive_ids(): array {
		$this->get( home_url( '/?post_type=nb_newsletter' ) );

		return wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' );
	}

	public function test_visitors_can_view_published_newsletters() {
		$post_id = $this->create_newsletter( 'publish' );

		$this->get( $this->newsletter_url( $post_id ) )->assertOk()->assertSee( 'The publish content' );
		$this->assertSame( [ $post_id ], $this->archive_ids() );
	}

	public function test_visitors_cannot_view_draft_newsletters() {
		$post_id = $this->create_newsletter( 'draft' );

		$this->get( $this->newsletter_url( $post_id ) )->assertNotFound()->assertDontSee( 'The draft content' );
		$this->assertSame( [], $this->archive_ids() );
	}

	public function test_users_who_cannot_edit_a_draft_cannot_view_it() {
		$post_id = $this->create_newsletter( 'draft' );
		$this->acting_as( 'contributor' );

		$this->get( $this->newsletter_url( $post_id ) )->assertNotFound()->assertDontSee( 'The draft content' );
		$this->assertSame( [], $this->archive_ids() );
	}

	public function test_editors_can_view_draft_newsletters() {
		$post_id = $this->create_newsletter( 'draft' );
		$this->acting_as( 'editor' );

		$this->get( $this->newsletter_url( $post_id ) )->assertOk()->assertSee( 'The draft content' );
		$this->assertSame( [ $post_id ], $this->archive_ids() );
	}
}
