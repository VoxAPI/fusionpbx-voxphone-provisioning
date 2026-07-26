<?php
// Copy this file to resources/config.php (same directory) and set the fusion-api
// PLATFORM MASTER KEY. resources/config.php is gitignored -- never commit real
// credentials here.
//
// This key can mint a fusion-api API key for ANY domain. Treat it like root:
//   - chmod 600 resources/config.php, owned by the web server user only.
//   - Never expose it through any FusionPBX Setting (Default or Domain) -- those
//     are readable by domain admins, which would let one tenant mint keys for
//     every other tenant. It must only ever live in this local file.

$voxphone_provisioning_master_key = '';

// Base URL of the fusion-api used for the MASTER-KEY call (POST /internal/api-keys).
// Required to generate domain keys. This is deliberately separate from the
// fusion_api_base_url domain setting: the master key must only ever be sent to an
// endpoint chosen here, on the server filesystem -- never to a domain-editable
// setting, which a tenant could point at their own host to steal the master key.
// Use the internal/local address when the API runs on the same host, e.g.:
//   $voxphone_provisioning_master_base_url = 'http://127.0.0.1:8000';
// or the trusted public URL, e.g. 'https://api.voxapi.com.br'. No trailing slash needed.
$voxphone_provisioning_master_base_url = '';
