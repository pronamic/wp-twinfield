<?php
/**
 * Save fixed asset controller
 *
 * @package Pronamic/WordPress/Twinfield
 */

namespace Pronamic\WordPress\Twinfield\Plugin;

use Pronamic\WordPress\Twinfield\FixedAssets\FixedAssetsService;
use WP_CLI;
use WP_REST_Request;

/**
 * Save fixed asset controller class
 */
class SaveFixedAssetController {
	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	protected $plugin;

	/**
	 * Construct REST controller.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup() {
		\add_action( 'cli_init', $this->cli_init( ... ) );

		\add_action( 'pronamic_twinfield_save_fixed_assets', $this->save_fixed_assets( ... ) );
		\add_action( 'pronamic_twinfield_save_office_fixed_assets', $this->save_office_fixed_assets( ... ), 10, 3 );
	}

	/**
	 * CLI intialize.
	 *
	 * @return void
	 */
	public function cli_init() {
		/**
		 * Save fixed assets.
		 *
		 * Example:
		 * wp pronamic-twinfield save-fixed-assets --authorization=5337
		 */
		WP_CLI::add_command(
			'pronamic-twinfield save-fixed-assets',
			function ( $args, $assoc_args ): void {
				if ( ! \array_key_exists( 'authorization', $assoc_args ) ) {
					WP_CLI::error( 'Authorization argument missing.' );
				}

				$this->save_fixed_assets( $assoc_args['authorization'] );
			}
		);

		/**
		 * Save office fixed assets.
		 *
		 * Example:
		 * wp pronamic-twinfield save-office-fixed-assets --authorization=5337 --office_code=1000 --company_id=ffe2c8b3-e7f0-4793-a059-ffbfe3c154a9
		 *
		 * Details are only fetched for new and changed fixed assets, use `--force` to fetch all details.
		 */
		WP_CLI::add_command(
			'pronamic-twinfield save-office-fixed-assets',
			function ( $args, $assoc_args ): void {
				if ( ! \array_key_exists( 'authorization', $assoc_args ) ) {
					WP_CLI::error( 'Authorization argument missing.' );
				}

				if ( ! \array_key_exists( 'office_code', $assoc_args ) ) {
					WP_CLI::error( 'Office code argument missing.' );
				}

				if ( ! \array_key_exists( 'company_id', $assoc_args ) ) {
					WP_CLI::error( 'Company ID argument missing.' );
				}

				$this->save_office_fixed_assets(
					$assoc_args['authorization'],
					$assoc_args['office_code'],
					$assoc_args['company_id'],
					(bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false )
				);
			}
		);
	}

	/**
	 * Save fixed assets.
	 *
	 * @param string|int $authorization Authorization.
	 * @return void
	 */
	private function save_fixed_assets( $authorization ) {
		$client = $this->plugin->get_client( \get_post( $authorization ) );

		$finder = $client->get_finder();

		$offices = $finder->offices()
			->include_id()
			->limit( 500 )
			->get_offices();

		foreach ( $offices as $office ) {
			$office_code = $office->get_code();

			$action_id = \as_enqueue_async_action(
				'pronamic_twinfield_save_office_fixed_assets',
				[
					'authorization' => $authorization,
					'office_code'   => $office_code,
					'company_id'    => $office->id,
				],
				'pronamic-twinfield'
			);

			$this->log(
				\sprintf(
					'Saving administration fixed assets is scheduled, authorization post ID: %s, office code: %s, action ID: %s.',
					$authorization,
					$office_code,
					$action_id
				)
			);
		}
	}

	/**
	 * Save office fixed assets.
	 *
	 * @param string|int $authorization Authorization.
	 * @param string     $office_code   Office code.
	 * @param string     $company_id    Company ID.
	 * @param bool       $force         Whether to fetch details of unchanged fixed assets too.
	 * @return void
	 */
	private function save_office_fixed_assets( $authorization, $office_code, $company_id, $force = false ) {
		$client = $this->plugin->get_client( \get_post( $authorization ) );

		$organisation = $client->get_organisation();

		$office = $organisation->office( $office_code );

		$orm = $this->plugin->get_orm();

		$organisation_id = $orm->first_or_create(
			$organisation,
			[
				'code' => $organisation->get_code(),
			],
			[],
		);

		$office_id = $orm->first_or_create(
			$office,
			[
				'organisation_id' => $organisation_id,
				'code'            => $office->get_code(),
			],
			[]
		);

		$fixed_assets_service = new FixedAssetsService( $client );

		$organisation_uuid = $organisation->get_uuid();

		$fixed_assets = [];

		$limit  = 100;
		$offset = 0;

		do {
			$response = $fixed_assets_service->assets( $organisation_uuid, $company_id )
				->offset( $offset )
				->limit( $limit )
				->fields( '*' )
				->get();

			$fixed_assets = \array_merge( $fixed_assets, $response->items );

			$offset += $limit;

			$page_count = \count( $response );
		} while ( $page_count === $limit && $offset < $response->filtered_total );

		$total = \count( $fixed_assets );

		$this->log( \sprintf( 'Saving %d fixed assets for office %s.', $total, $office_code ) );

		$detail_versions = $this->get_detail_versions( $office_id );

		$saved  = 0;
		$failed = 0;

		$details_fetched = 0;
		$details_skipped = 0;
		$details_failed  = 0;

		foreach ( $fixed_assets as $i => $fixed_asset ) {
			$values = [
				'code'        => $fixed_asset->code,
				'status'      => $fixed_asset->status,
				'description' => $fixed_asset->description,
				'list_json'   => \wp_json_encode( $fixed_asset ),
			];

			if ( null !== $fixed_asset->investment_date ) {
				$values['investment_date'] = $fixed_asset->investment_date->format( 'Y-m-d' );
			}

			if ( null !== $fixed_asset->first_use_date ) {
				$values['first_use_date'] = $fixed_asset->first_use_date->format( 'Y-m-d' );
			}

			if ( null !== $fixed_asset->dispose_date ) {
				$values['dispose_date'] = $fixed_asset->dispose_date->format( 'Y-m-d' );
			}

			if ( null !== $fixed_asset->youngest_balances?->net_book_value ) {
				$values['net_book_value'] = $fixed_asset->youngest_balances?->net_book_value;
			}

			if ( null !== $fixed_asset->youngest_balances?->purchase_value ) {
				$values['purchase_value'] = $fixed_asset->youngest_balances?->purchase_value;
			}

			$known_version = $detail_versions[ (string) $fixed_asset->id ] ?? null;

			if ( null === $fixed_asset->id ) {
				++$details_failed;

				$details_note = 'details failed: fixed asset has no ID';
			} elseif ( ! $force && null !== $fixed_asset->version && (string) $fixed_asset->version === $known_version ) {
				++$details_skipped;

				$details_note = \sprintf( 'details skipped (version %s unchanged)', $known_version );
			} else {
				try {
					$details = $fixed_assets_service->get_asset_details( $organisation_uuid, $company_id, $fixed_asset->id );

					$values['detail_json']     = \wp_json_encode( $details );
					$values['remainder_value'] = $this->get_remainder_value( $details );

					++$details_fetched;

					$details_note = 'details fetched, remainder value ' . ( $values['remainder_value'] ?? 'unknown' );
				} catch ( \Exception $e ) {
					++$details_failed;

					$details_note = 'details failed: ' . $e->getMessage();
				}
			}

			$prefix = \sprintf(
				'[%d/%d] Fixed asset %s (%s)',
				$i + 1,
				$total,
				$fixed_asset->code,
				$fixed_asset->description
			);

			try {
				$orm->update_or_create(
					$fixed_asset,
					[
						'office_id'    => $office_id,
						'twinfield_id' => $fixed_asset->id,
					],
					$values
				);

				++$saved;

				$this->log( \sprintf( '%s: saved, net book value %s, %s.', $prefix, $values['net_book_value'] ?? 'unknown', $details_note ) );
			} catch ( \Exception $e ) {
				++$failed;

				$this->log( \sprintf( '%s: failed, %s', $prefix, $e->getMessage() ) );
			}
		}

		$summary = \sprintf(
			'Saved %d of %d fixed assets for office %s, %d failed. Details: %d fetched, %d skipped, %d failed.',
			$saved,
			$total,
			$office_code,
			$failed,
			$details_fetched,
			$details_skipped,
			$details_failed
		);

		if ( \method_exists( WP_CLI::class, 'success' ) ) {
			WP_CLI::success( $summary );
		}
	}

	/**
	 * Get the versions of the saved fixed asset details.
	 *
	 * The version is read from the details instead of the list, so details that
	 * could not be fetched are tried again during the next sync.
	 *
	 * @param int|string $office_id Office ID.
	 * @return array<string, string|null> Versions by Twinfield ID.
	 */
	private function get_detail_versions( $office_id ): array {
		global $wpdb;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				<<<SQL
				SELECT
					twinfield_id,
					JSON_UNQUOTE( JSON_EXTRACT( detail_json, '$.version' ) ) AS version
				FROM
					{$wpdb->prefix}twinfield_fixed_assets
				WHERE
					office_id = %d
						AND
					detail_json IS NOT NULL
				;
				SQL,
				$office_id
			)
		);

		return \array_column( $results, 'version', 'twinfield_id' );
	}

	/**
	 * Get remainder value from fixed asset details.
	 *
	 * Twinfield returns depreciation settings per regime, the generic regime is
	 * preferred, then commercial, otherwise the first one.
	 *
	 * @param object $details Fixed asset details.
	 * @return string|null
	 */
	private function get_remainder_value( object $details ): ?string {
		if ( ! isset( $details->depreciationSettings ) || ! \is_array( $details->depreciationSettings ) ) {
			return null;
		}

		$settings_by_regime = [];

		foreach ( $details->depreciationSettings as $settings ) {
			if ( ! \is_object( $settings ) ) {
				continue;
			}

			$regime = $settings->regime ?? '';

			if ( ! \array_key_exists( $regime, $settings_by_regime ) ) {
				$settings_by_regime[ $regime ] = $settings;
			}
		}

		$settings = $settings_by_regime['generic'] ?? $settings_by_regime['commercial'] ?? \reset( $settings_by_regime );

		if ( false === $settings || ! isset( $settings->remainderValue ) ) {
			return null;
		}

		return (string) $settings->remainderValue;
	}

	/**
	 * Log.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private function log( $message ) {
		if ( \method_exists( WP_CLI::class, 'log' ) ) {
			WP_CLI::log( $message );
		}
	}
}
