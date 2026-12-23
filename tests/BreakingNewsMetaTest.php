<?php
/**
 * Breaking news meta tests.
 *
 * @package wp-newsletter-builder
 */

namespace WP_Newsletter_Builder;

use WP_Newsletter_Builder\Tests\Test_Case;

/**
 * Tests for who can set up a newsletter from a post, and what it can contain.
 */
class BreakingNewsMetaTest extends Test_Case {
	private const CONTENT = '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->';

	/**
	 * Creates a draft by a new user, and acts as that user.
	 *
	 * @param string $role The user's role.
	 * @return int The post ID.
	 */
	private function create_draft_as( string $role ): int {
		$user_id = static::factory()->user->create( [ 'role' => $role ] );
		wp_set_current_user( $user_id );

		return static::factory()->post->create(
			[
				'post_author' => $user_id,
				'post_status' => 'draft',
			]
		);
	}

	/**
	 * Updates a post through the REST API.
	 *
	 * @param int                  $post_id The post ID.
	 * @param array<string, mixed> $params  The parameters to update.
	 * @return \WP_REST_Response
	 */
	private function update_post( int $post_id, array $params ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'POST', "/wp/v2/posts/{$post_id}" );
		$request->set_body_params( $params );

		return rest_do_request( $request );
	}

	public function test_users_who_cannot_publish_cannot_set_breaking_meta() {
		$post_id = $this->create_draft_as( 'contributor' );

		$this->update_post(
			$post_id,
			[
				'meta' => [
					'nb_breaking_should_send' => true,
					'nb_breaking_content'     => self::CONTENT,
					'nb_breaking_list'        => [ 'list-a' ],
				],
			]
		);

		foreach ( [ 'nb_breaking_should_send', 'nb_breaking_content', 'nb_breaking_list' ] as $meta_key ) {
			$this->assertFalse( metadata_exists( 'post', $post_id, $meta_key ), $meta_key );
			$this->assertFalse( current_user_can( 'edit_post_meta', $post_id, $meta_key ), $meta_key );
		}
	}

	public function test_users_who_cannot_publish_can_still_save_posts_from_the_editor() {
		register_post_meta(
			'post',
			'another_field',
			[
				'type'         => 'string',
				'single'       => true,
				'show_in_rest' => true,
			]
		);
		$post_id = $this->create_draft_as( 'contributor' );
		update_post_meta( $post_id, 'nb_breaking_subject', 'Set by an editor' );

		// The editor sends every meta field when any of them changes.
		$meta     = $this->update_post( $post_id, [] )->get_data()['meta'];
		$response = $this->update_post(
			$post_id,
			[
				'title' => 'New title',
				'meta'  => array_merge( $meta, [ 'another_field' => 'changed' ] ),
			]
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'New title', get_the_title( $post_id ) );
		$this->assertSame( 'changed', get_post_meta( $post_id, 'another_field', true ) );
		$this->assertSame( 'Set by an editor', get_post_meta( $post_id, 'nb_breaking_subject', true ) );

		unregister_post_meta( 'post', 'another_field' );
	}

	public function test_users_who_can_publish_can_send_a_newsletter_from_a_post() {
		foreach ( [ 'author', 'editor' ] as $role ) {
			$post_id  = $this->create_draft_as( $role );
			$response = $this->update_post(
				$post_id,
				[
					'status' => 'publish',
					'meta'   => [
						'nb_breaking_should_send' => true,
						'nb_breaking_content'     => self::CONTENT,
						'nb_breaking_list'        => [ 'list-a' ],
					],
				]
			);
			$this->assertSame( 200, $response->get_status() );

			$sent = get_post_meta( $post_id, 'nb_newsletter_sent_breaking_post_id', true );
			$this->assertNotEmpty( $sent, $role );

			$newsletter = get_post( end( $sent ) );
			$this->assertSame( self::CONTENT, $newsletter->post_content );
			$this->assertSame( [ 'list-a' ], get_post_meta( $newsletter->ID, 'nb_newsletter_list', true ) );
		}
	}

	public function test_newsletter_content_is_filtered_like_post_content() {
		$content = self::CONTENT . '<video-player></video-player>';

		$post_id = $this->create_draft_as( 'author' );
		$this->update_post( $post_id, [ 'meta' => [ 'nb_breaking_content' => $content ] ] );
		$this->assertSame( self::CONTENT, get_post_meta( $post_id, 'nb_breaking_content', true ) );

		$post_id = $this->create_draft_as( 'administrator' );
		$this->update_post( $post_id, [ 'meta' => [ 'nb_breaking_content' => $content ] ] );
		$this->assertSame( $content, get_post_meta( $post_id, 'nb_breaking_content', true ) );
	}
}
