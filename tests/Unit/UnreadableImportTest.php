<?php
// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors -- scratch files in a temp folder.

namespace Swapline\Tests\Unit;

use Swapline\Import\Importer;
use Swapline\Import\Statement;
use Swapline\Tests\Support\DbTestCase;

final class UnreadableImportTest extends DbTestCase {

	private string $file;

	protected function tearDown(): void {
		@unlink( $this->file );
		parent::tearDown();
	}

	/**
	 * @return array<string, mixed>
	 */
	private function scan( string $sql ): array {
		$this->file = (string) tempnam( sys_get_temp_dir(), 'swapline-scan' );
		file_put_contents( $this->file, $sql );
		return Importer::step(
			array(
				'id'       => 'aaaaaaaa',
				'file'     => $this->file,
				'owned'    => false,
				'work'     => $this->file,
				'phase'    => 'scan',
				'offset'   => 0,
				'size'     => strlen( $sql ),
				'tables'   => array(),
				'counts'   => array(
					'statements' => 0,
					'rejected'   => 0,
				),
				'rejected' => array(),
				'done'     => false,
				'error'    => null,
			),
			microtime( true ) + 5
		);
	}

	public function test_text_that_is_not_sql_is_reported_as_unreadable(): void {
		$statement = Statement::parse( 'This is a newsletter draft', 'wp_' );
		$this->assertSame( 'This text is not SQL.', $statement->reason );

		$job = $this->scan( 'This is a newsletter draft' );
		$this->assertStringContainsString( "can't be read as SQL", $job['error'] );
	}

	public function test_a_dump_cut_off_mid_statement_is_reported_as_unreadable(): void {
		$job = $this->scan( "CREATE TABLE `wp_links` (`id` int);\nINSERT INTO `wp_links` VAL" );

		$this->assertStringContainsString( "can't be read as SQL", $job['error'] );
		$this->assertSame( 'The file ends partway through this statement.', $job['rejected'][0]['reason'] );
	}

	public function test_a_disallowed_statement_is_still_named(): void {
		$job = $this->scan( "GRANT ALL ON db.* TO 'a'@'b';\n" );

		$this->assertSame( 'Nothing was imported: 1 statement is not allowed.', $job['error'] );
		$this->assertSame( 'GRANT statements are not allowed.', $job['rejected'][0]['reason'] );
	}
}
