#!/usr/bin/env bash
#
# Installs/upgrades the voxphone_provisioning app into an existing FusionPBX instance.
# Usage: sudo ./install.sh [/path/to/fusionpbx]
#
# What this script does NOT do (must be finished manually, see README.md):
#   - Register the app in FusionPBX itself (Advanced -> Upgrade, in the browser)
#   - Assign the voxphone_provisioning_pairing_token_add permission to any group
#   - Configure fusion_api_base_url / fusion_api_key per domain (Advanced -> Domain Settings)

set -euo pipefail

FUSIONPBX_ROOT="${1:-/var/www/fusionpbx}"
APP_DIR="$FUSIONPBX_ROOT/app/voxphone_provisioning"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [[ $EUID -ne 0 ]]; then
	echo "Rode como root (sudo ./install.sh [/path/to/fusionpbx])." >&2
	exit 1
fi

if [[ ! -d "$FUSIONPBX_ROOT/app" ]]; then
	echo "Não encontrei uma instalação do FusionPBX em '$FUSIONPBX_ROOT' (esperava '$FUSIONPBX_ROOT/app')." >&2
	echo "Informe o caminho correto: sudo ./install.sh /caminho/para/fusionpbx" >&2
	exit 1
fi

WEB_USER=""
for candidate in www-data apache nginx daemon; do
	if id "$candidate" &>/dev/null; then
		WEB_USER="$candidate"
		break
	fi
done
if [[ -z "$WEB_USER" ]]; then
	echo "Não consegui detectar o usuário do servidor web (tentei: www-data, apache, nginx, daemon)." >&2
	echo "Ajuste a variável WEB_USER manualmente no topo deste script e rode de novo." >&2
	exit 1
fi

echo "Instalando em: $APP_DIR"
echo "Usuário do servidor web detectado: $WEB_USER"

mkdir -p "$APP_DIR"
cp -a "$SCRIPT_DIR"/. "$APP_DIR"/
rm -f "$APP_DIR/install.sh"
rm -rf "$APP_DIR/.git"

chown -R "$WEB_USER":"$WEB_USER" "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} \;
find "$APP_DIR" -type f -exec chmod 644 {} \;

echo
echo "Arquivos copiados e permissões ajustadas."
echo
echo "Próximos passos manuais (não automatizados por este script):"
echo "  1. No navegador, logado como admin do FusionPBX: Advanced -> Upgrade"
echo "     (registra o menu, a permissão voxphone_provisioning_pairing_token_add e os Default Settings)"
echo "  2. Atribua a permissão voxphone_provisioning_pairing_token_add aos grupos de suporte/admin"
echo "  3. Para cada domínio que for usar: Advanced -> Domain Settings -> categoria voxphone_provisioning"
echo "     defina fusion_api_base_url e fusion_api_key (ver README.md)"
