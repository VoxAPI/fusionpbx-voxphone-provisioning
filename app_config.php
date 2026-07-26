<?php

	//application details
		$apps[$x]['name'] = "VoxPhone Provisioning";
		$apps[$x]['uuid'] = "af9c7b63-d888-4abb-b332-36910f769308";
		$apps[$x]['category'] = "Accounts";
		$apps[$x]['subcategory'] = "";
		$apps[$x]['version'] = "1.0";
		$apps[$x]['license'] = "Mozilla Public License 1.1";
		$apps[$x]['url'] = "https://github.com/VoxAPI/fusionpbx-voxphone-provisioning";
		$apps[$x]['description']['en-us'] = "Issues one-time VoxPhone (desktop softphone) pairing codes for an extension, via the VoxAPI fusion-api provisioning contract.";
		$apps[$x]['description']['pt-br'] = "Emite códigos de pareamento de uso único do VoxPhone (softphone desktop) para um ramal, via o contrato de provisionamento do fusion-api (VoxAPI).";

	//default settings
		$y = 0;
		$apps[$x]['default_settings'][$y]['default_setting_uuid'] = "f7c836a0-3df7-41c7-9876-f39f55f9a78e";
		$apps[$x]['default_settings'][$y]['default_setting_category'] = "voxphone_provisioning";
		$apps[$x]['default_settings'][$y]['default_setting_subcategory'] = "fusion_api_base_url";
		$apps[$x]['default_settings'][$y]['default_setting_name'] = "text";
		$apps[$x]['default_settings'][$y]['default_setting_value'] = "https://api.voxapi.com.br";
		$apps[$x]['default_settings'][$y]['default_setting_enabled'] = "true";
		$apps[$x]['default_settings'][$y]['default_setting_description'] = "Base URL of the VoxAPI fusion-api backend used to issue VoxPhone pairing codes.";
		$y++;
		$apps[$x]['default_settings'][$y]['default_setting_uuid'] = "5d9721e7-7b91-4890-909f-7212f153daca";
		$apps[$x]['default_settings'][$y]['default_setting_category'] = "voxphone_provisioning";
		$apps[$x]['default_settings'][$y]['default_setting_subcategory'] = "fusion_api_key";
		$apps[$x]['default_settings'][$y]['default_setting_name'] = "text";
		$apps[$x]['default_settings'][$y]['default_setting_value'] = "";
		$apps[$x]['default_settings'][$y]['default_setting_enabled'] = "true";
		$apps[$x]['default_settings'][$y]['default_setting_description'] = "fusion-api X-API-Key scoped to this domain (role supervisor or master with domain_uuid). Required to issue pairing codes. Set per domain under Advanced -> Domain Settings, never at the global/default level.";

	//permissions
		$y = 0;
		$apps[$x]['permissions'][$y]['name'] = "voxphone_provisioning_pairing_token_add";
		$apps[$x]['permissions'][$y]['menu']['uuid'] = "47f78761-9784-41f9-81b4-2369d83feddb";
		$apps[$x]['permissions'][$y]['groups'][] = "superadmin";
		$apps[$x]['permissions'][$y]['groups'][] = "admin";
		$y++;
		// Separate from pairing_token_add on purpose: this permission lets a user mint a new
		// fusion-api domain key using the platform master key (resources/config.php).
		// Keep it restricted to superadmin only -- regular support staff should never see this button.
		$apps[$x]['permissions'][$y]['name'] = "voxphone_provisioning_key_generate";
		$apps[$x]['permissions'][$y]['groups'][] = "superadmin";

?>
