# fusionpbx-voxphone-provisioning

App customizado do FusionPBX que permite ao suporte gerar, pela própria interface administrativa do FusionPBX, um **código de pareamento de uso único** para um ramal — para repassar ao cliente que vai instalar o [VoxPhone](https://github.com/VoxAPI/voxphone) (softphone desktop).

O app não guarda nenhum estado próprio: ele apenas chama o endpoint `POST /v1/provisioning/pairing-token` do [fusion-api](https://github.com/VoxAPI/fusion-api) (contrato documentado em `docs/reports/prov-s1-desktop-softphone-pairing-directory-contract.md` naquele repositório) e mostra o código retornado. Todo o estado do pareamento (código, TTL, uso único, device token) vive no fusion-api/Redis/Postgres.

## Fluxo

1. Suporte abre **Provisionar VoxPhone** no menu do FusionPBX, busca o ramal do cliente, escolhe a **validade do código** (1h, 6h, 12h ou 24h) no seletor ao lado do ramal e clica em **Gerar código**.
2. O app chama o fusion-api com a `X-API-Key` do domínio (tenant) e recebe um código curto (`XX-YY-ZZ-AA`), válido pelo tempo escolhido, uso único.
3. Suporte repassa o código ao cliente (telefone, chat, e-mail).
4. Cliente abre o VoxPhone, digita o código uma única vez em "Parear com código" — o app busca a conta SIP automaticamente, sem digitar domínio/servidor/senha.

> **Pré-requisito do lado VoxPhone:** o cliente desktop ainda não tem essa tela de "parear com código" implementada (só login usuário+senha por enquanto). Este app do FusionPBX gera o código corretamente, mas ele só é utilizável de ponta a ponta depois que o VoxPhone (repositório `voxphone`) implementar o consumo de `POST /v1/provisioning/claim`.

## Instalação

### Com o script (recomendado)

No servidor FusionPBX, com este repositório clonado/copiado para lá:

```bash
sudo ./install.sh                        # assume /var/www/fusionpbx
sudo ./install.sh /caminho/para/fusionpbx  # caminho customizado
```

O script copia os arquivos para `app/voxphone_provisioning/`, detecta o usuário do servidor web (`www-data`/`apache`/`nginx`/`daemon`) e ajusta dono/permissões. Ele **não** registra o app no FusionPBX nem configura nada — isso continua manual (passos 2 e 3 abaixo), porque a tela de Upgrade exige uma sessão de admin autenticada no navegador.

### Manual

1. Copie esta pasta para `app/voxphone_provisioning/` na instalação do FusionPBX.
2. No FusionPBX, vá em **Advanced -> Upgrade** para que o app seja registrado — isso cria o menu, as permissões `voxphone_provisioning_pairing_token_add`/`voxphone_provisioning_key_generate` e os dois Default Settings da categoria `voxphone_provisioning`.
3. Atribua `voxphone_provisioning_pairing_token_add` aos grupos que devem poder gerar códigos de pareamento (por padrão: `admin`, `superadmin`). `voxphone_provisioning_key_generate` (botão "Gerar API key") já vem restrito a `superadmin` — não amplie sem necessidade (ver [Segurança](#segurança)).

## Configuração (por domínio)

Este app reaproveita o mecanismo nativo de Default/Domain Settings do FusionPBX. O `fusion_api_base_url` já vem com um valor padrão (`https://api.voxapi.com.br`, definido em `app_config.php`) — não precisa configurar isso por domínio. Falta só a `fusion_api_key`, que é obrigatoriamente uma por domínio (nunca compartilhada — ver [Segurança](#segurança)).

### Opção A — pelo botão "Gerar API key para este domínio" (recomendado)

Requer o passo único de servidor abaixo ("Master key da plataforma"). Depois disso, qualquer `superadmin` pode, dentro do próprio app, com o domínio certo selecionado, clicar em **Gerar API key para este domínio** — a key é criada no fusion-api já com `role: supervisor` e `domain_uuid` desse domínio, e salva automaticamente na Domain Setting correta. Nenhuma cópia/cola manual.

### Opção B — manual

1. Crie no fusion-api uma API key com `domain_uuid` desse domínio e role `supervisor` (`POST /internal/api-keys`, requer platform master key).
2. No FusionPBX, em **Advanced -> Domain Settings** (para o domínio específico, não no Default global): categoria `voxphone_provisioning`, subcategoria `fusion_api_key` — cole a key gerada.

Sem a key configurada (por qualquer uma das duas opções), a tela mostra um aviso e não tenta gerar código.

### Master key da plataforma (passo único de servidor, só necessário para a Opção A)

O botão "Gerar API key" precisa da **platform master key** do fusion-api — a credencial mais poderosa do sistema (consegue mintar chaves para qualquer domínio). Ela **não** fica em nenhuma Setting do FusionPBX (Domain ou Default são visíveis/editáveis por admins de domínio — expor a master key ali daria a qualquer tenant o poder de gerar chaves para todos os outros). Em vez disso, fica só num arquivo local no servidor:

```bash
cp app/voxphone_provisioning/resources/config.example.php app/voxphone_provisioning/resources/config.php
# edite resources/config.php e defina AMBOS:
#   $voxphone_provisioning_master_key       = a platform master key do fusion-api
#   $voxphone_provisioning_master_base_url  = a base URL do fusion-api para a chamada da master key
chmod 600 app/voxphone_provisioning/resources/config.php
chown www-data:www-data app/voxphone_provisioning/resources/config.php   # ajuste o usuário do seu servidor web
```

Esse arquivo é `.gitignore`d — nunca vai parar num commit. Sem ele (ou faltando qualquer uma das duas variáveis), o botão mostra um aviso claro em vez de tentar chamar o fusion-api.

**`$voxphone_provisioning_master_base_url` é obrigatória e proposital:** a chamada que usa a master key (`POST /internal/api-keys`) vai **exclusivamente** para essa URL local, **nunca** para o `fusion_api_base_url` da Domain Setting (que um admin de domínio pode editar e apontar para o próprio host para roubar a master key). Comportamento *fail-closed*: se ela estiver em branco, a geração de key é recusada em vez de cair no setting editável. Defina-a com um endpoint confiável, controlado por quem administra o servidor:

- **Produção:** a URL pública confiável do fusion-api, ex.: `$voxphone_provisioning_master_base_url = 'https://api.voxapi.com.br';`
- **Dev / API no mesmo host:** o endereço local, ex.: `$voxphone_provisioning_master_base_url = 'http://127.0.0.1:8000';`

Sem barra no final. (O `fusion_api_base_url` da Domain Setting continua valendo só para as chamadas com a *tenant key*, como a emissão de códigos de pareamento.)

## Por que nenhum estado é guardado localmente

O código de pareamento, o TTL, a marca de uso único e o device token de longa duração já são geridos inteiramente pelo fusion-api (Redis para o código efêmero, Postgres para `v_provisioning_devices`). Manter esse app 100% sem estado próprio evita duplicar lógica de expiração/uso-único entre dois sistemas e simplifica reinstalar/atualizar o app em qualquer servidor FusionPBX de terceiro sem precisar de migration de banco.

## Segurança

- A `fusion_api_key` armazenada em Domain Settings dá acesso apenas a **emitir códigos de pareamento** para ramais do domínio — não é a mesma coisa que uma credencial capaz de ler senhas SIP diretamente (isso só acontece no resgate do código pelo próprio VoxPhone, via `/claim`). Uma key por domínio, nunca compartilhada — se uma vazar, o estrago fica restrito àquele domínio.
- O código de pareamento nunca é reexibido depois de gerado — se o suporte perder o código antes de repassar, deve gerar um novo.
- Restrinja a permissão `voxphone_provisioning_pairing_token_add` a grupos de suporte/admin confiáveis — qualquer usuário com essa permissão pode gerar um código para qualquer ramal do domínio em que estiver logado.
- A permissão `voxphone_provisioning_key_generate` (o botão "Gerar API key") é **restrita a `superadmin`** por padrão, separada de `pairing_token_add` de propósito — não estenda essa permissão a `admin`/suporte comum. Quem tem essa permissão consegue, indiretamente, mintar uma key `supervisor` para qualquer domínio em que estiver logado (mas não para outros domínios, nem ver/usar a master key diretamente).
- A platform master key nunca deve ser colocada em nenhuma Setting do FusionPBX (Domain ou Default) — só no arquivo local `resources/config.php`, fora do banco de dados, nunca renderizado em nenhuma tela.
- O **destino** da master key também é blindado: a chamada `POST /internal/api-keys` usa apenas `$voxphone_provisioning_master_base_url` (do `config.php` local), nunca o `fusion_api_base_url` da Domain Setting. Como esse setting é editável por admin de domínio, usá-lo permitiria redirecionar — e exfiltrar — a master key. É *fail-closed*: sem a base URL local configurada, a geração de key é recusada em vez de cair no setting.
