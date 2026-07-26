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
