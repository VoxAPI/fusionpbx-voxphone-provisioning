# fusionpbx-voxphone-provisioning

App customizado do FusionPBX que permite ao suporte gerar, pela própria interface administrativa do FusionPBX, um **código de pareamento de uso único** para um ramal — para repassar ao cliente que vai instalar o [VoxPhone](https://github.com/VoxAPI/voxphone) (softphone desktop).

O app não guarda nenhum estado próprio: ele apenas chama o endpoint `POST /v1/provisioning/pairing-token` do [fusion-api](https://github.com/VoxAPI/fusion-api) (contrato documentado em `docs/reports/prov-s1-desktop-softphone-pairing-directory-contract.md` naquele repositório) e mostra o código retornado. Todo o estado do pareamento (código, TTL, uso único, device token) vive no fusion-api/Redis/Postgres.

## Fluxo

1. Suporte abre **Provisionar VoxPhone** no menu do FusionPBX, busca o ramal do cliente e clica em **Gerar código**.
2. O app chama o fusion-api com a `X-API-Key` do domínio (tenant) e recebe um código curto (`XX-YY-ZZ-AA`), válido por 15 minutos, uso único.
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
2. No FusionPBX, vá em **Advanced -> Upgrade** para que o app seja registrado — isso cria o menu, a permissão `voxphone_provisioning_pairing_token_add` e os dois Default Settings da categoria `voxphone_provisioning`.
3. Atribua a permissão `voxphone_provisioning_pairing_token_add` aos grupos que devem poder gerar códigos (por padrão: `admin`, `superadmin`).

## Configuração (por domínio)

Este app **não tem tela própria de configuração** — ele reaproveita o mecanismo nativo de Default/Domain Settings do FusionPBX. Para cada domínio (tenant) que deve usar o VoxPhone:

1. Crie no fusion-api uma API key com `domain_uuid` desse domínio e role `supervisor` (ou `master` com domínio) — plataforma master key sem domínio recebe `403` do endpoint de pareamento.
2. No FusionPBX, em **Advanced -> Domain Settings** (para o domínio específico, não no Default global), defina:
   - Categoria `voxphone_provisioning`, subcategoria `fusion_api_base_url` — ex.: `https://api.voxapi.com.br`.
   - Categoria `voxphone_provisioning`, subcategoria `fusion_api_key` — a API key gerada no passo 1, **escopada a este domínio**.

Sem essas duas configurações, a tela mostra um aviso e não tenta gerar código (nenhuma chamada é feita para o fusion-api).

## Por que nenhum estado é guardado localmente

O código de pareamento, o TTL, a marca de uso único e o device token de longa duração já são geridos inteiramente pelo fusion-api (Redis para o código efêmero, Postgres para `v_provisioning_devices`). Manter esse app 100% sem estado próprio evita duplicar lógica de expiração/uso-único entre dois sistemas e simplifica reinstalar/atualizar o app em qualquer servidor FusionPBX de terceiro sem precisar de migration de banco.

## Segurança

- A `fusion_api_key` armazenada em Domain Settings dá acesso apenas a **emitir códigos de pareamento** para ramais do domínio — não é a mesma coisa que uma credencial capaz de ler senhas SIP diretamente (isso só acontece no resgate do código pelo próprio VoxPhone, via `/claim`).
- O código de pareamento nunca é reexibido depois de gerado — se o suporte perder o código antes de repassar, deve gerar um novo.
- Restrinja a permissão `voxphone_provisioning_pairing_token_add` a grupos de suporte/admin confiáveis — qualquer usuário com essa permissão pode gerar um código para qualquer ramal do domínio em que estiver logado.
