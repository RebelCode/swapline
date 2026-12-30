<?php

namespace Swapline\Tests\Unit;

use Swapline\Admin\Page;
use Swapline\Run\Config;
use Swapline\Run\History;
use Swapline\Run\Runner;
use Swapline\Tests\Support\DbTestCase;

final class HistoryViewTest extends DbTestCase {

	public function test_an_empty_replacement_is_labelled(): void {
		$GLOBALS['swapline_test']['caps'] = array( 'manage_options' );
		$config                           = Config::from_input(
			array(
				'search'  => 'old',
				'replace' => '',
				'tables'  => array( 'wp_posts' ),
				'dry_run' => true,
			)
		);
		History::add( Runner::finish( Runner::start( $config, 'admin' ) ) );

		ob_start();
		Page::render_history();

		$this->assertStringContainsString( '(empty)', (string) ob_get_clean() );
	}
}
