<?php
/**
 * Fixed asset test
 *
 * @package Pronamic/WordPress/Twinfield
 */

namespace Pronamic\WordPress\Twinfield\FixedAssets;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fixed asset test class
 */
final class FixedAssetTest extends TestCase {
	/**
	 * Test that encoding a fixed asset results in the JSON of Twinfield.
	 *
	 * @dataProvider json_files_provider
	 * @param string $file File.
	 */
	#[DataProvider( 'json_files_provider' )]
	public function test_json( $file ) {
		$json = \file_get_contents( __DIR__ . '/../../json/fixed-assets/' . $file );

		$fixed_asset = FixedAsset::from_json( $json );

		$this->assertJsonStringEqualsJsonString( $json, \json_encode( $fixed_asset ) );
	}

	/**
	 * JSON files provider.
	 *
	 * @return array
	 */
	public static function json_files_provider() {
		return [
			'complete' => [ 'list-item.json' ],
			'empty'    => [ 'list-item-empty.json' ],
		];
	}
}
