<?php
/*
	VoxPhone Provisioning app for FusionPBX.
	Lets support staff issue a one-time VoxPhone pairing code for an extension,
	via the VoxAPI fusion-api provisioning contract (POST /v1/provisioning/pairing-token).
*/

//includes files
	require_once dirname(__DIR__, 2) . "/resources/require.php";
	require_once "resources/check_auth.php";
	require_once "resources/classes/voxphone_provisioning.php";

//check permissions
	if (!permission_exists('voxphone_provisioning_pairing_token_add')) {
		echo "access denied";
		exit;
	}

//get the database connection (re-uses the existing singleton if require.php already connected one)
	$database = database::new();

//get the domain and user UUIDs
	$domain_uuid = $_SESSION['domain_uuid'] ?? '';
	$user_uuid = $_SESSION['user_uuid'] ?? '';

//add multi-lingual support
	$language = new text;
	$text = $language->get();

//initialize the settings object
	$settings = new settings(['database' => $database, 'domain_uuid' => $domain_uuid, 'user_uuid' => $user_uuid]);
	$fusion_api_base_url = $settings->get('voxphone_provisioning', 'fusion_api_base_url', '');
	$fusion_api_key = $settings->get('voxphone_provisioning', 'fusion_api_key', '');
	$is_configured = !empty($fusion_api_base_url) && !empty($fusion_api_key);

//pairing code expiration options (seconds => label), shared by the POST handler
//(allowlist validation) and the dropdown rendered next to each extension. Must
//match ALLOWED_PAIRING_TTL_SECONDS in the fusion-api.
	$voxphone_ttl_options = [
		3600  => $text['option-ttl_1h'],
		21600 => $text['option-ttl_6h'],
		43200 => $text['option-ttl_12h'],
		86400 => $text['option-ttl_24h'],
	];
	$voxphone_ttl_allowed = array_keys($voxphone_ttl_options);
	$voxphone_ttl_default = 3600;

//validate the token and handle the "generate code" action
	$pairing_result = null;
	$pairing_error = null;
	if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['extension_uuid'])) {
		$token = new token;
		if (!$token->validate($_SERVER['PHP_SELF'])) {
			message::add($text['message-invalid_token'] ?? 'Invalid token', 'negative');
		}
		elseif (!$is_configured) {
			$pairing_error = $text['message-not_configured'];
		}
		else {
			$extension_uuid = $_POST['extension_uuid'];

			//make sure the extension belongs to this domain before calling out
			$sql = "select extension, effective_caller_id_name from v_extensions ";
			$sql .= "where extension_uuid = :extension_uuid and domain_uuid = :domain_uuid ";
			$parameters['extension_uuid'] = $extension_uuid;
			$parameters['domain_uuid'] = $domain_uuid;
			$row = $database->select($sql, $parameters, 'row');
			unset($parameters);

			if (empty($row)) {
				$pairing_error = $text['message-generic_error'];
			}
			else {
				//validate the chosen expiration against the allowlist; fall back to 1h
				$ttl_seconds = in_array((int)($_POST['ttl_seconds'] ?? 0), $voxphone_ttl_allowed, true)
					? (int)$_POST['ttl_seconds'] : 3600;
				$client = new voxphone_provisioning(['fusion_api_base_url' => $fusion_api_base_url, 'fusion_api_key' => $fusion_api_key]);
				$result = $client->issue_pairing_token($extension_uuid, $ttl_seconds);
				if ($result['success']) {
					$pairing_result = $result['data'];
					$pairing_result['extension'] = $row['extension'];
				}
				else {
					$pairing_error = $text['message-generic_error'];
				}
			}
		}
	}

//validate the token and handle the "generate domain API key" action (superadmin only)
	$key_error = null;
	$key_generated = false;
	if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['generate_domain_key'])) {
		if (!permission_exists('voxphone_provisioning_key_generate')) {
			echo "access denied";
			exit;
		}
		$token = new token;
		if (!$token->validate($_SERVER['PHP_SELF'])) {
			message::add($text['message-invalid_token'] ?? 'Invalid token', 'negative');
		}
		else {
			$client = new voxphone_provisioning(['fusion_api_base_url' => $fusion_api_base_url]);
			$result = $client->issue_domain_api_key($domain_uuid, "voxphone_provisioning:" . $domain_uuid);
			if ($result['success']) {
				//find the existing domain setting row, if any, so we update it instead of duplicating it
				$sql = "select domain_setting_uuid from v_domain_settings ";
				$sql .= "where domain_uuid = :domain_uuid and domain_setting_category = 'voxphone_provisioning' ";
				$sql .= "and domain_setting_subcategory = 'fusion_api_key' ";
				$parameters['domain_uuid'] = $domain_uuid;
				$existing = $database->select($sql, $parameters, 'column');
				unset($parameters);

				//Persist the domain-scoped key with a DOMAIN-ONLY settings object. The page's
				//$settings carries user_uuid (needed for user-scoped reads like theme), but
				//settings::set() copies user_uuid into the record it writes -- and the
				//domain_settings table has no user_uuid column, so database::save() silently
				//no-ops and the key is never stored. Build a settings instance scoped to the
				//domain only for this write.
				//
				//settings::set signature is (table_prefix, uuid, category, subcategory, $type, $value, $enabled).
				//$type is the setting name (e.g. 'text'); $value holds the actual key. Keep this order --
				//swapping them stores the key under domain_setting_name and 'text' under domain_setting_value,
				//so settings::get() later returns 'text' as the API key and every pairing call fails with 403.
				$domain_settings = new settings(['database' => $database, 'domain_uuid' => $domain_uuid]);
				$domain_settings->set('domain', $existing ?: '', 'voxphone_provisioning', 'fusion_api_key', 'text', $result['data']['api_key'], true);
				$fusion_api_key = $result['data']['api_key'];
				$is_configured = !empty($fusion_api_base_url) && !empty($fusion_api_key);
				$key_generated = true;
			}
			elseif ($result['error'] === 'master_key_not_configured') {
				$key_error = $text['message-master_key_not_configured'];
			}
			elseif ($result['error'] === 'master_base_url_not_configured') {
				$key_error = $text['message-master_base_url_not_configured'];
			}
			else {
				$key_error = $text['message-generic_error'];
			}
		}
	}

//get the search term
	$search = trim($_GET['search'] ?? '');

//get the extensions in this domain
	$sql = "select extension_uuid, extension, effective_caller_id_name from v_extensions ";
	$sql .= "where domain_uuid = :domain_uuid ";
	$parameters['domain_uuid'] = $domain_uuid;
	if ($search !== '') {
		$sql .= "and (extension like :search or effective_caller_id_name like :search) ";
		$parameters['search'] = '%' . $search . '%';
	}
	//extension is a text column and may be non-numeric; casting it straight to int
	//(order by extension::int) throws and breaks the whole list. Sort numeric
	//extensions numerically, then any non-numeric ones alphabetically after.
	$sql .= "order by (case when extension ~ '^[0-9]+\$' then extension::int else null end) asc nulls last, extension asc ";
	$extensions = $database->select($sql, $parameters, 'all');
	unset($parameters);

//create the token used by the "generate code" forms below
	$object = new token;
	$list_token = $object->create($_SERVER['PHP_SELF']);

//include the header
	$document['title'] = $text['title-voxphone_provisioning'];
	require_once "resources/header.php";

	echo "<div class='action_bar' id='action_bar'>\n";
	echo "	<div class='heading'><b>".$text['title-voxphone_provisioning']."</b></div>\n";
	echo "	<div class='actions'>\n";
	echo "		<form id='form_search' class='inline' method='get'>\n";
	echo "		<input type='text' class='txt list-search' name='search' id='search' value=\"".escape($search)."\" placeholder=\"".$text['label-extension']."\">";
	echo button::create(['label' => $text['button-search'], 'icon' => $settings->get('theme', 'button_icon_search'), 'type' => 'submit', 'id' => 'btn_search']);
	echo "		</form>\n";
	echo "	</div>\n";
	echo "	<div style='clear: both;'></div>\n";
	echo "</div>\n";

	echo "<p>" . $text['description-voxphone_provisioning'] . "</p>\n";

	if (!$is_configured) {
		echo "<div class='card' style='padding: 15px;'>" . $text['message-not_configured'] . "</div>\n";
	}

	if (permission_exists('voxphone_provisioning_key_generate')) {
		if ($key_generated) {
			echo "<div class='card' style='padding: 15px; border-left: 4px solid #27ae60;'>" . $text['message-key_generated'] . "</div>\n";
		}
		if ($key_error !== null) {
			echo "<div class='card' style='padding: 15px; border-left: 4px solid #c0392b;'>" . escape($key_error) . "</div>\n";
		}
		if (empty($fusion_api_key)) {
			echo "<div class='card' style='padding: 15px;'>\n";
			echo "	<form method='post' class='inline'>\n";
			echo "		<input type='hidden' name='generate_domain_key' value='1'>\n";
			echo "		<input type='hidden' name='" . $list_token['name'] . "' value='" . $list_token['hash'] . "'>\n";
			echo "		" . $text['message-generate_key_prompt'] . "<br><br>\n";
			echo button::create(['type' => 'submit', 'label' => $text['button-generate_key'], 'icon' => $settings->get('theme', 'button_icon_add')]);
			echo "	</form>\n";
			echo "</div>\n";
		}
	}

	if ($pairing_error !== null) {
		echo "<div class='card' style='padding: 15px; border-left: 4px solid #c0392b;'>" . escape($pairing_error) . "</div>\n";
	}

	if ($pairing_result !== null) {
		echo "<div class='card' style='padding: 15px; border-left: 4px solid #27ae60;'>\n";
		echo "	<div>" . $text['label-extension'] . ": <b>" . escape($pairing_result['extension']) . "</b></div>\n";
		echo "	<div style='font-size: 28px; letter-spacing: 2px; margin: 10px 0;'><b>" . escape($pairing_result['code']) . "</b></div>\n";
		$expires_secs = (int)$pairing_result['expires_in'];
		$expires_human = ($expires_secs % 3600 === 0)
			? intdiv($expires_secs, 3600) . " " . $text['label-hours']
			: intdiv($expires_secs, 60) . " " . $text['label-minutes'];
		echo "	<div>" . $text['label-expires_in'] . ": " . $expires_human . "</div>\n";
		echo "	<div style='margin-top: 10px;'>" . $text['message-code_instructions'] . "</div>\n";
		echo "</div>\n";
	}

	echo "<div class='card'>\n";
	echo "<table class='list'>\n";
	echo "<tr class='list-header'>\n";
	echo "	<th>" . $text['label-extension'] . "</th>\n";
	echo "	<th>" . $text['label-name'] . "</th>\n";
	echo "	<th class='center'>" . $text['label-action'] . "</th>\n";
	echo "</tr>\n";

	if (!empty($extensions)) {
		foreach ($extensions as $row) {
			echo "<tr class='list-row'>\n";
			echo "	<td>" . escape($row['extension']) . "</td>\n";
			echo "	<td>" . escape($row['effective_caller_id_name'] ?? '') . "</td>\n";
			echo "	<td class='center'>\n";
			echo "		<form method='post' class='inline'>\n";
			echo "			<input type='hidden' name='extension_uuid' value='" . escape($row['extension_uuid']) . "'>\n";
			echo "			<input type='hidden' name='" . $list_token['name'] . "' value='" . $list_token['hash'] . "'>\n";
			echo "			<span style='margin-right: 6px;'>" . $text['label-expiration'] . ":</span>\n";
			echo "			<select name='ttl_seconds' class='formfld' style='width: auto; margin-right: 6px;'>\n";
			foreach ($voxphone_ttl_options as $ttl_secs => $ttl_label) {
				$selected = ($ttl_secs === $voxphone_ttl_default) ? " selected" : "";
				echo "				<option value='" . $ttl_secs . "'" . $selected . ">" . escape($ttl_label) . "</option>\n";
			}
			echo "			</select>\n";
			echo button::create(['type' => 'submit', 'label' => $text['button-generate_code'], 'icon' => $settings->get('theme', 'button_icon_add')]);
			echo "		</form>\n";
			echo "	</td>\n";
			echo "</tr>\n";
		}
	}

	echo "</table>\n";
	echo "</div>\n";

//include the footer
	require_once "resources/footer.php";

?>
