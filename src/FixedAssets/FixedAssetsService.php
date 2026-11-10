<?php
/**
 * Fixed assets service
 *
 * @package Pronamic/WordPress/Twinfield
 */

namespace Pronamic\WordPress\Twinfield\FixedAssets;

use Pronamic\WordPress\Twinfield\Client;

/**
 * Fixed assets service class
 */
final class FixedAssetsService {
	/**
	 * Twinfield client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Construct fixed assets service.
	 *
	 * @param Client $client Twinfield client object.
	 */
	public function __construct( Client $client ) {
		$this->client = $client;
	}

	/**
	 * Create request client for assets.
	 *
	 * @param string $organisation_id Organisation ID.
	 * @param string $company_id      Company ID.
	 * @return GetFixedAssetsRequestClient
	 */
	public function assets( string $organisation_id, string $company_id ): GetFixedAssetsRequestClient {
		return new GetFixedAssetsRequestClient( $this, $organisation_id, $company_id );
	}

	/**
	 * Get assets.
	 *
	 * @internal Used by GetFixedAssetsRequestClient.
	 * @link https://api.accounting.twinfield.com/Api/swagger/ui/index#/
	 * @param GetFixedAssetsRequest $request Request.
	 * @return GetFixedAssetsResponse
	 */
	public function get_assets( GetFixedAssetsRequest $request ): GetFixedAssetsResponse {
		$path = '/organisations/{organisationId}/companies/{companyId}/fixedassets/assets';

		$path = \strtr(
			$path,
			[
				'{organisationId}' => $request->organisation_id,
				'{companyId}'      => $request->company_id,
			]
		);

		$path .= $request->build();

		$body = $this->request( $path );

		return GetFixedAssetsResponse::from_json( $body );
	}

	/**
	 * Get asset details.
	 *
	 * @link https://api.accounting.twinfield.com/Api/swagger/ui/index#/
	 * @param string $organisation_id Organisation ID.
	 * @param string $company_id      Company ID.
	 * @param string $id              Fixed asset ID.
	 * @return object
	 * @throws \Exception When the request fails or the response is invalid.
	 */
	public function get_asset_details( string $organisation_id, string $company_id, string $id ): object {
		$path = \strtr(
			'/organisations/{organisationId}/companies/{companyId}/fixedassets/assets/{id}',
			[
				'{organisationId}' => $organisation_id,
				'{companyId}'      => $company_id,
				'{id}'             => \rawurlencode( $id ),
			]
		);

		$path .= '?' . \http_build_query( [ 'fields' => '*' ] );

		$body = $this->request( $path );

		$data = \json_decode( $body );

		if ( ! \is_object( $data ) ) {
			throw new \Exception( 'Twinfield API returned an invalid fixed asset details response.' );
		}

		return $data;
	}

	/**
	 * Perform a GET request on the Twinfield REST API.
	 *
	 * @param string $path Path relative to the API base URL, including query string.
	 * @return string
	 * @throws \Exception When the request fails.
	 */
	private function request( string $path ): string {
		$authentication = $this->client->authenticate();

		$cluster_url = $authentication->get_validation()->cluster_url;

		$url = $cluster_url . '/Api' . $path;

		$response = \wp_remote_get(
			$url,
			[
				'headers' => [
					'Accept'        => 'application/json',
					'Authorization' => 'Bearer ' . $authentication->get_tokens()->get_access_token(),
				],
			]
		);

		if ( \is_wp_error( $response ) ) {
			throw new \Exception( $response->get_error_message() );
		}

		$status_code = \wp_remote_retrieve_response_code( $response );

		if ( 200 !== $status_code ) {
			$body = \wp_remote_retrieve_body( $response );
			$data = \json_decode( $body );

			$message = 'Twinfield API request failed';

			if ( \is_object( $data ) && isset( $data->message ) ) {
				$message .= ': ' . $data->message;
			}

			$message .= ' (HTTP ' . $status_code . ')';

			throw new \Exception( $message );
		}

		return \wp_remote_retrieve_body( $response );
	}
}
