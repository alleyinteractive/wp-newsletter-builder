<?php
/**
 * Subscribe endpoint tests.
 *
 * @package wp-newsletter-builder
 */

namespace WP_Newsletter_Builder;

use WP_Newsletter_Builder\Email_Providers\Beehiiv;
use WP_Newsletter_Builder\Email_Providers\Null_Provider;
use WP_Newsletter_Builder\Tests\Test_Case;

/**
 * Tests for the endpoint used by the signup form block.
 */
class SubscribeEndpointTest extends Test_Case {
	/**
	 * The provider that was selected before each test.
	 *
	 * @var mixed
	 */
	private mixed $original_provider;

	protected function setUp(): void {
		parent::setUp();

		// The built blocks may not exist when the tests run, so load the filter that allows inputs in the form.
		if ( ! function_exists( 'wp_newsletter_builder_modify_wpkses_post_allowed_tags' ) ) {
			require_once dirname( __DIR__ ) . '/blocks/signup-form/index.php';
		}
		add_filter( 'wp_kses_allowed_html', 'wp_newsletter_builder_modify_wpkses_post_allowed_tags' );

		global $newsletter_builder_email_provider;
		$this->original_provider = $newsletter_builder_email_provider;

		$newsletter_builder_email_provider = new class() extends Null_Provider {
			/**
			 * The lists that subscribers were added to.
			 *
			 * @var array<string>
			 */
			public array $lists = [];

			/**
			 * The HTTP status code to return.
			 *
			 * @var int
			 */
			public int $status = 200;

			public function add_subscriber( string $list_id, string $email, array $custom_fields = [] ): array|false {
				$this->lists[] = $list_id;

				return [
					'response'         => 'provider details',
					'http_status_code' => $this->status,
				];
			}
		};
	}

	protected function tearDown(): void {
		global $newsletter_builder_email_provider;
		$newsletter_builder_email_provider = $this->original_provider;

		parent::tearDown();
	}

	/**
	 * Submits the signup form.
	 *
	 * @param string $list_ids The comma-separated list values.
	 * @return \Mantle\Testing\Test_Response
	 */
	private function subscribe( string $list_ids ) {
		return $this->post(
			rest_url( 'wp-newsletter-builder/v1/subscribe' ),
			[
				'email'   => 'reader@example.org',
				'listIds' => $list_ids,
			]
		);
	}

	/**
	 * Renders a block's template and gets the value of its list input.
	 *
	 * @param string               $block      The block's directory name.
	 * @param array<string, mixed> $attributes The block's attributes.
	 * @param string               $content    The inner blocks' output.
	 * @return array{string, string} The input's value and the block's output.
	 */
	private function render( string $block, array $attributes, string $content = '' ): array {
		\WP_Block_Supports::$block_to_render = [
			'blockName' => "wp-newsletter-builder/{$block}",
			'attrs'     => $attributes,
		];

		ob_start();
		include dirname( __DIR__ ) . "/blocks/{$block}/render.php";
		$html = (string) ob_get_clean();

		\WP_Block_Supports::$block_to_render = null;

		$value = '';
		$tags  = new \WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag( 'input' ) ) {
			if ( in_array( $tags->get_attribute( 'type' ), [ 'hidden', 'checkbox' ], true ) ) {
				$value = (string) $tags->get_attribute( 'value' );
			}
		}

		return [ $value, $html ];
	}

	public function test_signup_form_with_one_list_can_subscribe() {
		global $newsletter_builder_email_provider;

		[ $value ] = $this->render( 'signup-form', [ 'listId' => 'list-a' ] );

		$this->subscribe( $value )->assertOk()
			->assertJsonPath( 'success', true )
			->assertJsonPath( 'results.list-a.success', true );
		$this->assertSame( [ 'list-a' ], $newsletter_builder_email_provider->lists );
	}

	public function test_signup_form_with_several_lists_can_subscribe() {
		global $newsletter_builder_email_provider;

		$values = [];
		foreach ( [ 'list-a', 'list-b' ] as $list_id ) {
			[ , $list ] = $this->render(
				'signup-form-list',
				[
					'title'  => 'A list',
					'listId' => $list_id,
				]
			);

			[ $values[] ] = $this->render( 'signup-form', [], $list );
		}

		$this->subscribe( implode( ',', $values ) )->assertOk()->assertJsonPath( 'success', true );
		$this->assertSame( [ 'list-a', 'list-b' ], $newsletter_builder_email_provider->lists );
	}

	public function test_lists_that_are_not_from_a_signup_form_are_rejected() {
		global $newsletter_builder_email_provider;

		[ $value ] = $this->render( 'signup-form', [ 'listId' => 'list-a' ] );

		foreach ( [ 'list-b', str_replace( 'list-a', 'list-b', $value ), "{$value},list-b" ] as $list_ids ) {
			$this->subscribe( $list_ids )->assertJsonPath( 'success', false );
		}

		$this->assertSame( [], $newsletter_builder_email_provider->lists );
	}

	public function test_provider_response_is_not_returned() {
		global $newsletter_builder_email_provider;
		$newsletter_builder_email_provider->status = 400;

		[ $value ] = $this->render( 'signup-form', [ 'listId' => 'list-a' ] );

		$response = $this->subscribe( $value );
		$this->assertSame( [ 'list-a' ], $newsletter_builder_email_provider->lists );
		$response->assertJsonPath( 'results.list-a.success', false );
		$response->assertDontSee( 'provider details' );
	}

	public function test_beehiiv_does_not_reactivate_subscribers() {
		update_option(
			Beehiiv::SETTINGS_KEY,
			[
				'api_key'        => 'key',
				'publication_id' => 'pub',
			]
		);
		$this->fake_request();

		( new Beehiiv() )->add_subscriber( 'list-a', 'reader@example.org' );

		$this->assertRequestSent(
			fn ( $request ) => false === ( json_decode( $request->body(), true )['reactivate_existing'] ?? null )
		);
	}
}
