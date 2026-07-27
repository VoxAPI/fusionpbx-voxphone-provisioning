<?php

$text['title-voxphone_provisioning']['en-us'] = "Provision VoxPhone";
$text['title-voxphone_provisioning']['pt-br'] = "Provisionar VoxPhone";

$text['description-voxphone_provisioning']['en-us'] = "Generate a one-time pairing code for an extension. Give it to the customer to type once into VoxPhone — the app fetches the SIP account automatically.";
$text['description-voxphone_provisioning']['pt-br'] = "Gere um código de pareamento de uso único para um ramal. Repasse ao cliente para digitar uma única vez no VoxPhone — o app busca a conta SIP automaticamente.";

$text['label-extension']['en-us'] = "Extension";
$text['label-extension']['pt-br'] = "Ramal";

$text['label-name']['en-us'] = "Name";
$text['label-name']['pt-br'] = "Nome";

$text['label-action']['en-us'] = "Action";
$text['label-action']['pt-br'] = "Ação";

$text['button-generate_code']['en-us'] = "Generate code";
$text['button-generate_code']['pt-br'] = "Gerar código";

$text['button-search']['en-us'] = "Search";
$text['button-search']['pt-br'] = "Buscar";

$text['button-back']['en-us'] = "Back";
$text['button-back']['pt-br'] = "Voltar";

$text['label-pairing_code']['en-us'] = "Pairing code";
$text['label-pairing_code']['pt-br'] = "Código de pareamento";

$text['label-expires_in']['en-us'] = "Expires in";
$text['label-expires_in']['pt-br'] = "Expira em";

$text['label-minutes']['en-us'] = "minutes";
$text['label-minutes']['pt-br'] = "minutos";

$text['label-hours']['en-us'] = "hours";
$text['label-hours']['pt-br'] = "horas";

$text['label-expiration']['en-us'] = "Expiration";
$text['label-expiration']['pt-br'] = "Expiração";

$text['option-ttl_1h']['en-us'] = "1 hour";
$text['option-ttl_1h']['pt-br'] = "1 hora";
$text['option-ttl_6h']['en-us'] = "6 hours";
$text['option-ttl_6h']['pt-br'] = "6 horas";
$text['option-ttl_12h']['en-us'] = "12 hours";
$text['option-ttl_12h']['pt-br'] = "12 horas";
$text['option-ttl_24h']['en-us'] = "24 hours";
$text['option-ttl_24h']['pt-br'] = "24 horas";

$text['message-code_instructions']['en-us'] = "Give this code to the customer. In VoxPhone, they enter it under \"Pair with code\". The code can only be used once and expires soon — if it's not used in time, generate a new one.";
$text['message-code_instructions']['pt-br'] = "Repasse este código ao cliente. No VoxPhone, ele deve digitá-lo em \"Parear com código\". O código só pode ser usado uma vez e expira em breve — se não for usado a tempo, gere um novo.";

$text['message-not_configured']['en-us'] = "This domain is not configured for VoxPhone provisioning yet. Under Advanced -> Domain Settings, set the \"voxphone_provisioning\" category: fusion_api_base_url and fusion_api_key (a fusion-api API key scoped to this domain).";
$text['message-not_configured']['pt-br'] = "Este domínio ainda não está configurado para provisionamento do VoxPhone. Em Avançado -> Configurações do Domínio, defina a categoria \"voxphone_provisioning\": fusion_api_base_url e fusion_api_key (uma API key do fusion-api com escopo neste domínio).";

$text['message-generic_error']['en-us'] = "Could not generate a pairing code. Please try again in a moment.";
$text['message-generic_error']['pt-br'] = "Não foi possível gerar o código de pareamento. Tente novamente em instantes.";

$text['button-generate_key']['en-us'] = "Generate API key for this domain";
$text['button-generate_key']['pt-br'] = "Gerar API key para este domínio";

$text['message-generate_key_prompt']['en-us'] = "No fusion-api key is set for this domain yet. Generate one scoped to this domain only (role: supervisor) and save it automatically.";
$text['message-generate_key_prompt']['pt-br'] = "Ainda não há uma API key do fusion-api configurada para este domínio. Gere uma com escopo restrito a este domínio (role: supervisor) e salve automaticamente.";

$text['message-key_generated']['en-us'] = "API key generated and saved for this domain.";
$text['message-key_generated']['pt-br'] = "API key gerada e salva para este domínio.";

$text['message-master_key_not_configured']['en-us'] = "The platform master key is not set up on this server (resources/config.php). Ask whoever administers this FusionPBX server to configure it — see README.md.";
$text['message-master_key_not_configured']['pt-br'] = "A master key da plataforma não está configurada neste servidor (resources/config.php). Peça a quem administra este FusionPBX para configurá-la — ver README.md.";

$text['message-master_base_url_not_configured']['en-us'] = "The fusion-api base URL for the master-key call is not set on this server (resources/config.php: \$voxphone_provisioning_master_base_url). Ask whoever administers this FusionPBX server to configure it — see README.md.";
$text['message-master_base_url_not_configured']['pt-br'] = "A base URL do fusion-api para a chamada com a master key não está configurada neste servidor (resources/config.php: \$voxphone_provisioning_master_base_url). Peça a quem administra este FusionPBX para configurá-la — ver README.md.";

?>
