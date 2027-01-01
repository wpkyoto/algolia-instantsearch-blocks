<?php
/**
 * Algolia credentials: REST API, Settings > Reading and uninstall.
 *
 * @package aib
 */
class Test_AIB_Settings extends WP_UnitTestCase {

	public function tear_down() {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tear_down();
	}

	private function request_settings( $method, $params = array() ) {
		$request = new WP_REST_Request( $method, '/wp/v2/settings' );
		$request->set_body_params( $params );
		return rest_do_request( $request );
	}

	/**
	 * The block editor reads both options through the site entity (/wp/v2/settings).
	 */
	public function test_administrator_can_update_and_read_credentials_over_rest() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$update = $this->request_settings(
			'POST',
			array(
				'aib_algolia_app_id'             => 'APP123',
				'aib_algolia_searchonly_api_key' => 'key"><script>',
			)
		);
		$this->assertSame( 200, $update->get_status() );
		$this->assertSame( 'APP123', get_option( 'aib_algolia_app_id' ) );

		$data = $this->request_settings( 'GET' )->get_data();
		$this->assertSame( 'APP123', $data['aib_algolia_app_id'] );
		$this->assertSame( 'key&quot;&gt;&lt;script&gt;', $data['aib_algolia_searchonly_api_key'] );
	}

	public function test_visitor_cannot_read_credentials_over_rest() {
		wp_set_current_user( 0 );

		$this->assertSame( 401, $this->request_settings( 'GET' )->get_status() );
	}

	public function test_reading_settings_screen_shows_both_fields() {
		require_once ABSPATH . 'wp-admin/includes/template.php';
		update_option( 'aib_algolia_app_id', 'APP123' );
		update_option( 'aib_algolia_searchonly_api_key', 'KEY456' );

		$settings = new AIB_Settings();
		$this->assertSame( 10, has_action( 'admin_init', array( $settings, 'init_settings' ) ) );
		$this->assertSame( 10, has_action( 'admin_init', array( $settings, 'init_options' ) ) );
		$settings->init_settings();
		$settings->init_options();

		ob_start();
		do_settings_sections( 'reading' );
		$html = ob_get_clean();

		$this->assertMatchesRegularExpression( '/name="aib_algolia_app_id"\s+type="text"\s+value="APP123"/', $html );
		$this->assertMatchesRegularExpression( '/name="aib_algolia_searchonly_api_key"\s+type="text"\s+value="KEY456"/', $html );

		// options.php only saves the options on this list.
		$allowed = apply_filters( 'allowed_options', array( 'reading' => array() ) );
		$this->assertContains( 'aib_algolia_app_id', $allowed['reading'] );
		$this->assertContains( 'aib_algolia_searchonly_api_key', $allowed['reading'] );
	}

	public function test_uninstall_deletes_credentials() {
		update_option( 'aib_algolia_app_id', 'APP123' );
		update_option( 'aib_algolia_searchonly_api_key', 'KEY456' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'search-with-algolia-instantsearch-blocks/algolia-instantsearch-blocks.php' );
		}
		require dirname( __DIR__ ) . '/uninstall.php';

		$this->assertFalse( get_option( 'aib_algolia_app_id' ) );
		$this->assertFalse( get_option( 'aib_algolia_searchonly_api_key' ) );
	}
}
