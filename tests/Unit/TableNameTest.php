<?php

namespace Swapline\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Swapline\Admin\Page;

final class TableNameTest extends TestCase {

	public function test_long_names_can_wrap_after_each_underscore(): void {
		$this->assertSame( 'wp_<wbr>post_<wbr>meta', Page::table_name( 'wp_post_meta' ) );
	}
}
