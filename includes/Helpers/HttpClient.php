<?php
/**
 * HTTP request helper wrapping wp_remote_*.
 *
 * @package Grocoder\FraudCheckerBD\Helpers
 */

namespace Grocoder\FraudCheckerBD\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class HttpClient
 */
class HttpClient {

	/**
	 * Perform a GET request.
	 *
	 * @param string $url     Request URL.
	 * @param array  $args    wp_remote_get args.
	 * @return array{success:bool,status:int,body:string,json:mixed,cookies:array,headers:array,error:?string}
	 */
	public static function get( $url, $args = array() ) {
		$defaults = array(
			'timeout' => 45,
			'headers' => array(),
		);

		$response = wp_remote_get( $url, array_replace_recursive( $defaults, $args ) );
		return self::normalize( $response );
	}

	/**
	 * Perform a POST request.
	 *
	 * @param string $url     Request URL.
	 * @param array  $args    wp_remote_post args.
	 * @return array{success:bool,status:int,body:string,json:mixed,cookies:array,headers:array,error:?string}
	 */
	public static function post( $url, $args = array() ) {
		$defaults = array(
			'timeout' => 45,
			'headers' => array(),
		);

		$response = wp_remote_post( $url, array_replace_recursive( $defaults, $args ) );
		return self::normalize( $response );
	}

	/**
	 * Normalize a WP HTTP response.
	 *
	 * @param array|\WP_Error $response Response.
	 * @return array
	 */
	private static function normalize( $response ) {
		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'status'  => 0,
				'body'    => '',
				'json'    => null,
				'cookies' => array(),
				'headers' => array(),
				'error'   => $response->get_error_message(),
			);
		}

		$body    = wp_remote_retrieve_body( $response );
		$status  = (int) wp_remote_retrieve_response_code( $response );
		$headers = wp_remote_retrieve_headers( $response );
		$cookies = array();

		if ( ! empty( $response['cookies'] ) && is_array( $response['cookies'] ) ) {
			foreach ( $response['cookies'] as $cookie ) {
				if ( is_object( $cookie ) && isset( $cookie->name ) ) {
					$cookies[ $cookie->name ] = $cookie->value;
				}
			}
		}

		$json = json_decode( $body, true );

		return array(
			'success' => ( $status >= 200 && $status < 400 ),
			'status'  => $status,
			'body'    => $body,
			'json'    => $json,
			'cookies' => $cookies,
			'headers' => is_object( $headers ) ? $headers->getAll() : (array) $headers,
			'error'   => null,
		);
	}

	/**
	 * Build a Cookie header string from name=>value map.
	 *
	 * @param array $cookies Cookie map.
	 * @return string
	 */
	public static function cookie_header( array $cookies ) {
		$parts = array();
		foreach ( $cookies as $name => $value ) {
			$parts[] = $name . '=' . $value;
		}
		return implode( '; ', $parts );
	}

	/**
	 * Merge cookie maps (later wins).
	 *
	 * @param array ...$maps Cookie maps.
	 * @return array
	 */
	public static function merge_cookies( ...$maps ) {
		$result = array();
		foreach ( $maps as $map ) {
			if ( is_array( $map ) ) {
				$result = array_merge( $result, $map );
			}
		}
		return $result;
	}
}
