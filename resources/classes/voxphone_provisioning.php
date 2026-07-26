<?php

/*
	Thin client for the VoxAPI fusion-api provisioning contract
	(POST /v1/provisioning/pairing-token, POST /internal/api-keys). See:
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
		return $this->post("/v1/provisioning/pairing-token", ['extension_uuid' => $extension_uuid], $this->api_key, 'code');
	}

	//creates a fusion-api API key scoped to a single domain (role=supervisor), using the
	//platform master key. Requires resources/config.php (gitignored) to define
	//$voxphone_provisioning_master_key -- see resources/config.example.php.
	//returns ['success' => bool, 'http_code' => int, 'data' => array|null, 'error' => string|null]
	public function issue_domain_api_key($domain_uuid, $label) {
		if (empty($this->base_url)) {
			return ['success' => false, 'http_code' => 0, 'data' => null, 'error' => 'not_configured'];
		}

		$master_key = $this->load_master_key();
		if (empty($master_key)) {
			return ['success' => false, 'http_code' => 0, 'data' => null, 'error' => 'master_key_not_configured'];
		}

		$body = ['label' => $label, 'role' => 'supervisor', 'domain_uuid' => $domain_uuid, 'enabled' => true];
		return $this->post("/internal/api-keys", $body, $master_key, 'api_key');
	}

	private function load_master_key() {
		//config.php lives in resources/, not resources/classes/. __DIR__ is the classes dir,
		//so use dirname(__DIR__) to reach resources/config.php (the gitignored master key file).
		$config_file = dirname(__DIR__) . "/config.php";
		if (!file_exists($config_file)) {
			return '';
		}
		require $config_file;
		return $voxphone_provisioning_master_key ?? '';
	}

	//returns ['success' => bool, 'http_code' => int, 'data' => array|null, 'error' => string|null]
	private function post($path, $body, $api_key, $expected_field) {
		$url = $this->base_url . $path;
		$payload = json_encode($body);

		$headers = [
			"X-API-Key: " . $api_key,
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

		if (($http_code === 200 || $http_code === 201) && is_array($decoded) && isset($decoded[$expected_field])) {
			return ['success' => true, 'http_code' => $http_code, 'data' => $decoded, 'error' => null];
		}

		$detail = is_array($decoded) && isset($decoded['detail']) ? $decoded['detail'] : null;
		return ['success' => false, 'http_code' => $http_code, 'data' => null, 'error' => $detail ?? ('http_' . $http_code)];
	}

}

?>
