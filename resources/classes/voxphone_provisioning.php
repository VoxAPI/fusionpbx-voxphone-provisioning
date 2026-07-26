<?php

/*
	Thin client for the VoxAPI fusion-api provisioning contract
	(POST /v1/provisioning/pairing-token). See:
	https://github.com/VoxAPI/fusion-api - docs/reports/prov-s1-desktop-softphone-pairing-directory-contract.md
*/

class voxphone_provisioning {

	private $base_url;
	private $api_key;

	public function __construct($settings) {
		$this->base_url = rtrim($settings['fusion_api_base_url'] ?? '', '/');
		$this->api_key = $settings['fusion_api_key'] ?? '';
	}

	public function is_configured() {
		return !empty($this->base_url) && !empty($this->api_key);
	}

	//returns ['success' => bool, 'http_code' => int, 'data' => array|null, 'error' => string|null]
	public function issue_pairing_token($extension_uuid) {
		if (!$this->is_configured()) {
			return ['success' => false, 'http_code' => 0, 'data' => null, 'error' => 'not_configured'];
		}

		$url = $this->base_url . "/v1/provisioning/pairing-token";
		$payload = json_encode(['extension_uuid' => $extension_uuid]);

		$headers = [
			"X-API-Key: " . $this->api_key,
			"Content-Type: application/json",
			"Accept: application/json",
		];

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($ch, CURLOPT_TIMEOUT, 15);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

		$response = curl_exec($ch);
		$curl_errno = curl_errno($ch);
		$curl_error = curl_error($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($curl_errno !== 0) {
			return ['success' => false, 'http_code' => 0, 'data' => null, 'error' => 'connection_error: ' . $curl_error];
		}

		$decoded = json_decode($response, true);

		if ($http_code === 200 && is_array($decoded) && isset($decoded['code'])) {
			return ['success' => true, 'http_code' => $http_code, 'data' => $decoded, 'error' => null];
		}

		$detail = is_array($decoded) && isset($decoded['detail']) ? $decoded['detail'] : null;
		return ['success' => false, 'http_code' => $http_code, 'data' => null, 'error' => $detail ?? ('http_' . $http_code)];
	}

}

?>
