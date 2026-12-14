<?php
/**
 * Fixed asset
 *
 * @package Pronamic/WordPress/Twinfield
 */

namespace Pronamic\WordPress\Twinfield\FixedAssets;

use JsonSerializable;
use Pronamic\WordPress\Twinfield\Utility\ObjectAccess;

/**
 * Fixed asset class
 */
final class FixedAsset implements JsonSerializable {
	/**
	 * ID.
	 *
	 * @var string|null
	 */
	public ?string $id = null;

	/**
	 * Status.
	 *
	 * @var string|null
	 */
	public ?string $status = null;

	/**
	 * Posting error message.
	 *
	 * @var string|null
	 */
	public ?string $posting_error_message = null;

	/**
	 * Code.
	 *
	 * @var string|null
	 */
	public ?string $code = null;

	/**
	 * Description.
	 *
	 * @var string|null
	 */
	public ?string $description = null;

	/**
	 * Last depreciated period.
	 *
	 * @var TimePeriod|null
	 */
	public ?TimePeriod $last_depreciated_period = null;

	/**
	 * Investment date.
	 *
	 * @var \DateTimeInterface|null
	 */
	public ?\DateTimeInterface $investment_date = null;

	/**
	 * First use date.
	 *
	 * @var \DateTimeInterface|null
	 */
	public ?\DateTimeInterface $first_use_date = null;

	/**
	 * Dispose date.
	 *
	 * @var \DateTimeInterface|null
	 */
	public ?\DateTimeInterface $dispose_date = null;

	/**
	 * Youngest balances.
	 *
	 * @var YoungestBalances|null
	 */
	public ?YoungestBalances $youngest_balances = null;

	/**
	 * Dispose price.
	 *
	 * @var float|null
	 */
	public ?float $dispose_price = null;

	/**
	 * Version.
	 *
	 * @var int|null
	 */
	public ?int $version = null;

	/**
	 * Group ID.
	 *
	 * @var string|null
	 */
	public ?string $group_id = null;

	/**
	 * Convert from Twinfield object.
	 *
	 * @param object $value Object.
	 * @return self
	 */
	public static function from_twinfield_object( $value ) {
		$data = ObjectAccess::from_object( $value );

		$fixed_asset = new self();

		$fixed_asset->id                      = $data->get_optional( 'id' );
		$fixed_asset->code                    = $data->get_optional( 'code' );
		$fixed_asset->description             = $data->get_optional( 'description' );
		$fixed_asset->status                  = $data->get_optional( 'status' );
		$fixed_asset->posting_error_message   = $data->get_optional( 'postingErrorMessage' );
		$fixed_asset->last_depreciated_period = $data->get_optional( 'lastDepreciatedPeriod' );
		$fixed_asset->investment_date         = $data->get_optional( 'investmentDate' );
		$fixed_asset->first_use_date          = $data->get_optional( 'firstUseDate' );
		$fixed_asset->dispose_date            = $data->get_optional( 'disposeDate' );
		$fixed_asset->youngest_balances       = $data->get_optional( 'youngestBalances' );
		$fixed_asset->dispose_price           = $data->get_optional( 'disposePrice' );
		$fixed_asset->version                 = $data->get_optional( 'version' );
		$fixed_asset->group_id                = $data->get_optional( 'groupId' );

		return $fixed_asset;
	}

	/**
	 * From object.
	 *
	 * @param object $value Object.
	 * @return self
	 */
	public static function from_object( $value ) {
		$data = ObjectAccess::from_object( $value );

		$fixed_asset = new self();

		$fixed_asset->id                      = $data->get_optional( 'id' );
		$fixed_asset->code                    = $data->get_optional( 'code' );
		$fixed_asset->description             = $data->get_optional( 'description' );
		$fixed_asset->status                  = $data->get_optional( 'status' );
		$fixed_asset->posting_error_message   = $data->get_optional( 'postingErrorMessage' );
		$fixed_asset->last_depreciated_period = TimePeriod::from_object( $data->get_optional( 'lastDepreciatedPeriod' ) );
		$fixed_asset->youngest_balances       = YoungestBalances::from_object( $data->get_optional( 'youngestBalances' ) );
		$fixed_asset->dispose_price           = $data->get_optional( 'disposePrice' );
		$fixed_asset->version                 = $data->get_optional( 'version' );
		$fixed_asset->group_id                = $data->get_optional( 'groupId' );

		// Parse dates.
		$investment_date_string = $data->get_optional( 'investmentDate' );
		if ( null !== $investment_date_string ) {
			$fixed_asset->investment_date = new \DateTimeImmutable( $investment_date_string );
		}

		$first_use_date_string = $data->get_optional( 'firstUseDate' );
		if ( null !== $first_use_date_string ) {
			$fixed_asset->first_use_date = new \DateTimeImmutable( $first_use_date_string );
		}

		$dispose_date_string = $data->get_optional( 'disposeDate' );
		if ( null !== $dispose_date_string ) {
			$fixed_asset->dispose_date = new \DateTimeImmutable( $dispose_date_string );
		}

		return $fixed_asset;
	}

	/**
	 * From JSON.
	 *
	 * @param string $value JSON.
	 * @return self
	 */
	public static function from_json( string $value ) {
		$data = \json_decode( $value );

		return self::from_object( $data );
	}

	/**
	 * Serialize to JSON.
	 *
	 * @return mixed
	 */
	public function jsonSerialize(): mixed {
		return [
			'id'                    => $this->id,
			'status'                => $this->status,
			'postingErrorMessage'   => $this->posting_error_message,
			'code'                  => $this->code,
			'description'           => $this->description,
			'lastDepreciatedPeriod' => $this->last_depreciated_period,
			'investmentDate'        => $this->investment_date?->format( 'Y-m-d\TH:i:s' ),
			'firstUseDate'          => $this->first_use_date?->format( 'Y-m-d\TH:i:s' ),
			'disposeDate'           => $this->dispose_date?->format( 'Y-m-d\TH:i:s' ),
			'youngestBalances'      => $this->youngest_balances,
			'disposePrice'          => $this->dispose_price,
			'version'               => $this->version,
			'groupId'               => $this->group_id,
		];
	}
}
