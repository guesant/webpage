<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# Guesant Webpage

Aplicação web com portal de publicações bilíngue e painel administrativo,
desenvolvida com Yii 3, Bootstrap 5 e PostgreSQL. O ambiente de desenvolvimento
roda em uma VM Lima. O comando de entrada centraliza as tarefas do projeto.

## Comece por aqui

- [Executar o projeto pela primeira vez](#primeira-execução)
- [Acessar o portal e o painel administrativo](#acesso-local)
- [Executar tarefas de desenvolvimento](#desenvolvimento)
- [Trabalhar com publicações e traduções](#publicações-e-traduções)
- [Consultar o design system](#design-system)
- [Construir e publicar a imagem de produção](#imagem-de-produção)
- [Configurar a autenticação administrativa](#autenticação-oidc)
- [Gerenciar manutenção, lockdown e incidentes](#modos-de-operação-e-resposta-a-incidentes)
- [Entender a arquitetura e as ferramentas](#arquitetura-e-ferramentas)

## Primeira execução

### Pré-requisitos do host

Instale apenas **Git**, **Lima** e **QEMU** no host. O Git obtém e versiona este
repositório, o Lima cria e gerencia a VM de desenvolvimento e o QEMU fornece
o mecanismo que a executa. O comando de entrada inicia a VM e executa tarefas.

```bash
./tatu
```

<!-- markdownlint-disable MD013 -->

| Ferramenta | Versão esperada                | Finalidade e uso                           | Site              | GitHub            | Instalação                 | Licença                                                         | Créditos / Colaboradores                                                            |
| ---------- | ------------------------------ | ------------------------------------------ | ----------------- | ----------------- | -------------------------- | --------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| Git        | 2.x                            | Controle de versões e obtenção do projeto. | [Site][git-site]  | [GitHub][git-gh]  | [Instalação][git-install]  | [GPL-2.0-only](https://github.com/git/git/blob/HEAD/COPYING)    | [Linus Torvalds e colaboradores](https://github.com/git/git/graphs/contributors)    |
| Lima       | 2.x                            | Gerencia a VM de desenvolvimento.          | [Site][lima-site] | [GitHub][lima-gh] | [Instalação][lima-install] | [Apache-2.0](https://github.com/lima-vm/lima/blob/HEAD/LICENSE) | [Colaboradores de Lima](https://github.com/lima-vm/lima/graphs/contributors)        |
| QEMU       | 6.2+ no Linux, 8.2.1+ no macOS | Executa a VM gerenciada pelo Lima.         | [Site][qemu-site] | [GitHub][qemu-gh] | [Instalação][qemu-install] | [GPL-2.0-only](https://github.com/qemu/qemu/blob/HEAD/LICENSE)  | [Fabrice Bellard e colaboradores](https://github.com/qemu/qemu/graphs/contributors) |

<!-- markdownlint-enable MD013 -->

As versões do QEMU seguem as recomendações da [documentação da Lima][lima-qemu].
Não é necessário instalar PHP, Composer, Docker ou as demais ferramentas no
host. Saiba [por que o projeto usa uma VM](#por-que-usar-uma-vm).

### Instalar e iniciar

Clone o repositório e prepare a VM:

```bash
git clone https://github.com/guesant/webpage.git
cd webpage
./tatu vm setup
```

Inicie o Yii 3 e o PostgreSQL:

```bash
./tatu tasks run
```

Aplique as migrações do banco de dados:

```bash
./tatu tasks yii migrate:up --no-interaction
```

### Acesso local

<!-- markdownlint-disable MD013 -->

| Recurso               | Endereço                                            |
| --------------------- | --------------------------------------------------- |
| Aplicação             | [localhost:8080](http://localhost:8080)             |
| Portal em português   | [/pt-BR/](http://localhost:8080/pt-BR/)             |
| Portal em inglês      | [/en-US/](http://localhost:8080/en-US/)             |
| Painel administrativo | [/admin](http://localhost:8080/admin)               |
| Dex                   | [/dex](http://localhost:8080/dex)                   |
| Guia de estilo        | [/design-guide](http://localhost:8080/design-guide) |

<!-- markdownlint-enable MD013 -->

Em desenvolvimento, o perfil de desempenho vem ativo com `APP_DEBUG=true`.
A barra do [Yii Dev Panel](https://github.com/yiisoft/yii-dev-panel) usa o
[Yii Debug](https://github.com/yiisoft/yii-debug) e a
[API oficial](https://github.com/yiisoft/yii-debug-api). Abra uma página e
clique no tempo da barra. Em **DatabaseCollector → Queries**, cada consulta
mostra o SQL e a duração. Expanda a linha para ver os parâmetros e o SQL
com os valores aplicados. A aba **TimelineCollector** mostra a sequência de
eventos. Também é possível abrir [/debug](http://localhost:8080/debug).

O histórico é compartilhado pelas sessões do ambiente local. Os arquivos em
`src/runtime/debug` podem conter SQL, parâmetros, cookies e dados de requisição.
O acesso à API é restrito ao ambiente de desenvolvimento com debug ativo e
hosts locais. As rotas administrativas de inspeção ficam desativadas. A imagem
de desenvolvimento instala a interface e adapta os nomes dos coletores no
resumo da lista de requisições.

No navegador, abra **Rede**, selecione a requisição e veja **Tempos** ou o
cabeçalho `Server-Timing`. Os valores estão em milissegundos. `php` mede desde
o início da requisição no PHP e `app` mede a partir do middleware de perfil.
`db` soma os tempos das consultas e informa a quantidade. `views` mede a
renderização sem contar duas vezes as views aninhadas. Os 12 detalhes mais
demorados identificam as consultas pela ordem de execução e as views pelo
arquivo. Os tempos se sobrepõem. Para desativar, defina `APP_DEBUG=false` em
`src/container/dev/override.env` e recrie o serviço `app`.

Acesse o painel usando `localhost` para corresponder ao endereço de callback
cadastrado.

- Usuário de desenvolvimento: `admin@example.com`.
- Senha de desenvolvimento: `password`.

O Compose de desenvolvimento sobe o Dex junto com a aplicação. O cliente e a
conta de teste já vêm cadastrados. O Compose publica a aplicação apenas na
interface de loopback. Os dados do Dex de desenvolvimento ficam em memória.

Para outros ambientes, consulte [autenticação OIDC](#autenticação-oidc).

## Desenvolvimento

Todos os comandos abaixo podem ser executados na raiz do repositório.
Para conhecer a relação entre o host, a VM e os contêineres, consulte
[arquitetura e ferramentas](#arquitetura-e-ferramentas).

### Iniciar e parar o ambiente

<!-- markdownlint-disable MD013 -->

| Tarefa                                 | Comando   |
| -------------------------------------- | --------- |
| Iniciar o Yii 3 e o PostgreSQL         | `run`     |
| Parar os serviços e preservar os dados | `stop`    |
| Desligar a VM                          | `vm stop` |

```bash
./tatu tasks run
./tatu tasks stop
./tatu vm stop
```

### Testes e qualidade de código

| Tarefa                               | Comando           |
| ------------------------------------ | ----------------- |
| Executar os testes                   | `test`            |
| Executar a suíte HTTP local opcional | `test Web`        |
| Executar as verificações do projeto  | `check`           |
| Rodar os linters                     | `code lint check` |
| Corrigir a formatação                | `code format fix` |

```bash
./tatu tasks test
./tatu tasks test Web
./tatu tasks check
./tatu tasks code lint check
./tatu tasks code format fix
```

### Contêineres e ferramentas da aplicação

| Tarefa                                     | Comando                 |
| ------------------------------------------ | ----------------------- |
| Construir a imagem de desenvolvimento      | `compose build`         |
| Listar os serviços de desenvolvimento      | `compose ps`            |
| Abrir um shell no contêiner da aplicação   | `app-shell`             |
| Executar comandos Yii (exemplo: versão)    | `yii --version`         |
| Executar comandos Composer (exemplo: show) | `composer show`         |
| Executar ferramentas PHP (exemplo: Rector) | `php vendor/bin/rector` |

```bash
./tatu tasks compose build
./tatu tasks compose ps
./tatu tasks app-shell
./tatu tasks yii --version
./tatu tasks composer show
./tatu tasks php vendor/bin/rector
```

### Descobrir comandos

| Tarefa                   | Comando        |
| ------------------------ | -------------- |
| Listar as tarefas        | `tasks --help` |
| Listar os comandos da VM | `vm --help`    |

```bash
./tatu tasks --help
./tatu vm --help
```

<!-- markdownlint-enable MD013 -->

### Ativação opcional no shell

Na raiz do clone, execute a linha do seu shell uma vez por sessão.

```bash
# Bash
source <(./tatu tasks activate bash)

# Zsh
source <(./tatu tasks activate zsh)
```

```fish
./tatu tasks activate fish | source
```

Depois, use `tatu tasks run` ou `tatu vm shell` de qualquer diretório.
Pressione Tab para completar o grupo, o módulo e o nome da tarefa.

O comando `activate` imprime o código de ativação. O `source` aplica o
`PATH` e o autocomplete no shell atual. Para ativar em toda nova sessão,
coloque a linha correspondente na configuração do seu shell e use o caminho
absoluto para `tatu`.

### Design system

Consulte o [guia de manutenção](src/DESIGN-SYSTEM.md) e abra o
[guia de estilo local](http://localhost:8080/design-guide).

### Atualizações de dependências

O workflow do Renovate usa o arquivo [de configuração](.github/renovate.json).

### Versão do PHP

O estágio `base` de `src/container/Containerfile` define a imagem PHP
com versão completa e digest. Desenvolvimento, produção e a toolchain
de CI derivam dessa mesma imagem. O requisito exato em
`src/composer.json` é o espelho necessário para o Composer, e o Rector
infere a versão desse requisito.

O Renovate atualiza apenas a imagem para mudar a versão do PHP. Um comando
pós-atualização sincroniza o requisito exato do Composer e regenera o lockfile
com o PHP selecionado. Primeiro tenta manter todas as versões bloqueadas.
Se houver conflito de resolução, tenta novamente com mudanças mínimas e
restrições temporárias que impedem aumentos de major e downgrades de
pacotes já bloqueados, inclusive transitivos e de desenvolvimento.
O manifesto não tem suas restrições de bibliotecas ampliadas. Se não houver
uma solução compatível, o sincronizador restaura os arquivos e falha.
O CI valida as extensões reais da imagem e rejeita qualquer divergência.
As bibliotecas PHP continuam recebendo atualizações pelo gerenciador nativo
do Composer, com mudanças mínimas e resolução conjunta de dependências.
Renovate propõe séries intermediárias independentes, inclusive incompatíveis,
sem aguardar aprovação do CI para abrir o PR. As branches são reavaliadas
quando ficam atrás da branch base. Os limites de criação de PRs continuam
aplicáveis. Atualizações do PHP e majors explícitas exigem revisão manual.

O Composer 2.11 aplica o cooldown de sete dias. O Asset Packagist não é
obrigado a fornecer data de publicação, por isso o CI bloqueia versões novas
ou alteradas sem data verificável nos PRs do Renovate. Também bloqueia
downgrades e majors incidentais, inclusive na manutenção do lockfile.
Majors diretas com requisito alterado e sem mudança do PHP podem ser
revisadas manualmente. Migrações que exigem outras majors ou metadados
indisponíveis devem ser avaliadas em uma branch manual. O CI continua
validando todos os requisitos reais de plataforma, sem exceção para PHP.
A resolução auxiliar ignora apenas extensões e bibliotecas de sistema.

```bash
./tatu tasks php-version-check
```

Essa tarefa valida a versão declarada, o lockfile, o PHP CLI, o PHP
embarcado no FrankenPHP e os requisitos reais de plataforma. Não aceita
outra versão de patch, nem uma faixa de versões do PHP.

## Portal e painel administrativo

Para acessar o portal e o painel em desenvolvimento, consulte
[acesso local](#acesso-local).

### Publicações e traduções

As rotas públicas usam `/pt-BR/` para português e `/en-US/` para inglês.
A raiz `/` redireciona para `/en-US/`. Isso inclui listagens, busca, artigos
e RSS.

O portal fica em `/posts/` e o painel em `/admin`.

Para cadastrar uma tradução:

1. Abra um post em **Editar** no painel administrativo.
2. Escolha o idioma na seção de traduções.
3. Cadastre título, resumo, assunto e conteúdo Markdown.

Cada versão tem seu próprio slug, status e ciclo de publicação. O artigo
original e suas traduções compartilham a identidade editorial, mas podem ser
publicados e agendados de forma independente.

## Produção

### Imagem de produção

Para criar e publicar a imagem de produção, informe a mesma tag nas tarefas
`image-build` e `image-push`.

Construa a imagem:

```bash
./tatu tasks image-build registry.example.com/app:latest
```

Publique a imagem:

```bash
./tatu tasks image-push registry.example.com/app:latest
```

### Autenticação OIDC

Fora do desenvolvimento, configure as variáveis para o provedor OIDC real:

<!-- markdownlint-disable MD013 -->

| Variável de ambiente       | Descrição                                                   | Restrições                                                                                                                                                        | Exemplo                                   |
| -------------------------- | ----------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------- |
| `ADMIN_OIDC_ISSUER`        | URL do emissor do provedor OIDC.                            | Obrigatória; HTTPS fora de desenvolvimento, sem credenciais na URL. Em desenvolvimento, HTTP é aceito para loopback.                                              | `https://identity.example.com`            |
| `ADMIN_OIDC_CLIENT_ID`     | Identificador do cliente cadastrado no provedor.            | Obrigatória; não pode estar vazia.                                                                                                                                | `webpage-admin`                           |
| `ADMIN_OIDC_CLIENT_SECRET` | Segredo do cliente cadastrado no provedor.                  | Obrigatória; não pode estar vazia. Mantenha o valor em um armazenamento de segredos.                                                                              | `segredo-do-cliente`                      |
| `ADMIN_OIDC_REDIRECT_URI`  | URL de retorno do login administrativo.                     | Obrigatória; HTTPS fora de desenvolvimento, sem credenciais, query ou fragmento; caminho `/admin/auth/callback`. Em desenvolvimento, HTTP é aceito para loopback. | `https://example.com/admin/auth/callback` |
| `ADMIN_OIDC_SUBJECT`       | Identificador `sub` da conta autorizada a acessar o painel. | Obrigatória; não pode estar vazia e deve corresponder ao `sub` emitido pelo provedor.                                                                             | `usuario-123`                             |

<!-- markdownlint-enable MD013 -->

Ao usar múltiplas réplicas, compartilhe as sessões PHP ou configure afinidade
no proxy.

## Modos de operação e resposta a incidentes

A página **Modo de operação**, no painel administrativo em
`/admin/operational-mode`, controla manutenção e lockdown.

### Alterar o modo de operação

<!-- markdownlint-disable MD013 -->

| Tarefa                        | Comando            |
| ----------------------------- | ------------------ |
| Bloquear o portal público     | `mode maintenance` |
| Bloquear o portal e o painel  | `mode lockdown`    |
| Remover o bloqueio em arquivo | `mode normal`      |

```bash
./tatu tasks mode maintenance "Mensagem para visitantes"
./tatu tasks mode lockdown "Incidente de segurança"
./tatu tasks mode normal
```

<!-- markdownlint-enable MD013 -->

A manutenção bloqueia as rotas públicas com HTTP 503 e a mensagem
configurada, mantendo o painel e o login disponíveis. O lockdown bloqueia
também o painel e o login.

### Lockdown automático

O monitor disarm roda como serviço separado no Compose e verifica a cada
60 segundos os relatórios SARIF, CycloneDX e Trivy entregues em
`src/runtime/security/reports/`.

CVSS crítico (9 ou mais), findings críticos e indicadores de RCE ativam o
lockdown. O monitor grava a decisão no arquivo de runtime compartilhado e
pede ao Docker para parar os serviços `app`, `db` e `dex` do projeto.
O monitor permanece ativo.

### Lockdown manual e recuperação

O botão de lockdown no painel grava o pedido para o monitor. O painel fica
indisponível assim que o modo entra em vigor, e o monitor pode parar os
contêineres em até um intervalo de polling.

A volta dos serviços requer investigação e uma ação operacional para remover
o lockdown e reiniciar os contêineres. Remover o bloqueio em arquivo não
substitui essas ações.

### Limites e configuração do disjuntor

Esse disjuntor usa a API local do Docker e, portanto, só controla os
contêineres do runtime Compose ao qual foi configurado. O acesso ao socket
do Docker dá ao monitor autoridade para controlar contêineres do host.
Mantenha esse serviço isolado e não exponha o socket a outros contêineres.

Os relatórios precisam ser produzidos e entregues ao diretório monitorado por
um scanner do runtime. A CI continua validando seus próprios relatórios e não
controla uma aplicação já implantada. A configuração atual do disjuntor está
no Compose de desenvolvimento. Produção precisa de uma configuração
equivalente no ambiente onde os contêineres publicados rodam.

## Arquitetura e ferramentas

### Como o ambiente funciona

O Lima provisiona a VM e instala nela o Mise. O Mise instala as versões
declaradas pelo projeto dentro da VM, incluindo o Moon na primeira execução
de uma tarefa. O Docker da VM executa os contêineres da aplicação e dos
serviços. O contêiner PHP usa uma imagem fixada por digest.

No host, tatu inicia a VM quando necessário. Dentro da VM e no
GitHub Actions, o comando roda as tarefas diretamente. A CI usa o instalador
versionado em `.config/lima/provision/mise.sh`.

```bash
./tatu tasks
```

### Onde ficam as configurações

<!-- markdownlint-disable MD013 -->

| Caminho                          | Finalidade                                     |
| -------------------------------- | ---------------------------------------------- |
| `.config/lima/`                  | Configuração da VM.                            |
| `.config/lima/provision/mise.sh` | Instalador do Mise usado pela CI.              |
| `.config/lima/toolchain.env`     | Define o runtime das tarefas.                  |
| `.config/mise/config.toml`       | Declara versões de ferramentas.                |
| `.config/mise/mise.lock`         | Fixa versões de ferramentas.                   |
| `.config/moon/`                  | Configuração de tarefas do Moon.               |
| `.config/moon/tasks/`            | Definições das tarefas.                        |
| `src/container/`                 | Imagem e arquivos Compose.                     |
| `.github/renovate.json`          | Configuração das atualizações de dependências. |

<!-- markdownlint-enable MD013 -->

### Ferramentas dentro da VM, dos contêineres e da CI

Você não precisa instalar nenhuma das ferramentas das tabelas abaixo no host.
As colunas VM, Contêiner e CI indicam onde cada ferramenta é utilizada.

As licenças indicadas são as dos projetos citados. Imagens, componentes
embarcados e arquivos de terceiros podem ter condições próprias. Os créditos
remetem às comunidades de cada projeto.

#### Infraestrutura e automação

<!-- markdownlint-disable MD013 -->

| Ferramenta           | VM  | Contêiner | CI  | Papel no projeto                                                                                                                               | Site oficial                                   | Repositório                                            | Licença                                                                            | Créditos / Colaboradores                                                                  |
| -------------------- | --- | --------- | --- | ---------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------- | ------------------------------------------------------ | ---------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------- |
| Mise                 | ☑   | ☐         | ☑   | Instala as versões declaradas em `.config/mise/config.toml` e fixadas em `.config/mise/mise.lock`. Também instala o Moon na primeira execução. | [Site](https://mise.jdx.dev/)                  | [Repositório](https://github.com/jdx/mise)             | [MIT](https://github.com/jdx/mise/blob/HEAD/LICENSE)                               | [Jeff Dickey e colaboradores](https://github.com/jdx/mise/graphs/contributors)            |
| Moon                 | ☑   | ☐         | ☑   | Lê as tarefas em `.config/moon/tasks/`, controla dependências e executa verificações.                                                          | [Site](https://moonrepo.dev/)                  | [Repositório](https://github.com/moonrepo/moon)        | [MIT](https://github.com/moonrepo/moon/blob/v2.6.10/LICENSE)                       | [Colaboradores de Moon](https://github.com/moonrepo/moon/graphs/contributors)             |
| actions/cache        | ☐   | ☐         | ☑   | Armazena o instalador do Mise e os arquivos baixados pelo Composer na CI.                                                                      | [Site](https://github.com/actions/cache)       | [Repositório](https://github.com/actions/cache)        | [MIT](https://github.com/actions/cache/blob/v6/LICENSE)                            | [GitHub e colaboradores](https://github.com/actions/cache/graphs/contributors)            |
| Docker Engine (Moby) | ☑   | ☐         | ☑   | Executa os contêineres da aplicação e dos serviços, definidos em `src/container/` e nos arquivos Compose.                                      | [Site](https://www.docker.com/)                | [Repositório](https://github.com/moby/moby)            | [Apache-2.0](https://github.com/moby/moby/blob/HEAD/LICENSE)                       | [Colaboradores de Docker Engine (Moby)](https://github.com/moby/moby/graphs/contributors) |
| Packer               | ☑   | ☐         | ☑   | Verifica e formata arquivos HCL com `packer fmt`.                                                                                              | [Site](https://developer.hashicorp.com/packer) | [Repositório](https://github.com/hashicorp/packer)     | [BUSL-1.1](https://github.com/hashicorp/packer/blob/v1.16.3/LICENSE)               | [Colaboradores de Packer](https://github.com/hashicorp/packer/graphs/contributors)        |
| Renovate             | ☐   | ☐         | ☑   | Verifica atualizações e automatiza propostas de dependências conforme `.github/renovate.json`.                                                 | [Site](https://docs.renovatebot.com/)          | [Repositório](https://github.com/renovatebot/renovate) | [AGPL-3.0-only](https://github.com/renovatebot/renovate/blob/45.38.0/package.json) | [Colaboradores de Renovate](https://github.com/renovatebot/renovate/graphs/contributors)  |

#### Aplicação e dependências

| Ferramenta        | VM  | Contêiner | CI  | Papel no projeto                                                                                                                                                | Site oficial                                        | Repositório                                                | Licença                                                                                                               | Créditos / Colaboradores                                                                                        |
| ----------------- | --- | --------- | --- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------- | ---------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- |
| PHP               | ☐   | ☑         | ☑   | Executa a aplicação Yii 3, as migrações e as ferramentas PHP. O [Zend Engine](https://github.com/php/php-src/blob/php-8.5.13/Zend/LICENSE) tem licença própria. | [Site](https://www.php.net/)                        | [Repositório](https://github.com/php/php-src)              | [PHP-3.01](https://github.com/php/php-src/blob/php-8.5.13/LICENSE)                                                    | [The PHP Group e colaboradores](https://github.com/php/php-src/graphs/contributors)                             |
| FrankenPHP        | ☐   | ☑         | ☑   | Serve a aplicação PHP no contêiner.                                                                                                                             | [Site](https://github.com/php/frankenphp)           | [Repositório](https://github.com/php/frankenphp)           | [MIT](https://github.com/php/frankenphp/blob/HEAD/LICENSE)                                                            | [Kévin Dunglas e colaboradores](https://github.com/php/frankenphp/graphs/contributors)                          |
| Composer          | ☐   | ☑         | ☑   | Instala e gerencia dependências PHP a partir do lockfile.                                                                                                       | [Site](https://getcomposer.org/)                    | [Repositório](https://github.com/composer/composer)        | [MIT](https://github.com/composer/composer/blob/HEAD/LICENSE)                                                         | [Nils Adermann, Jordi Boggiano e colaboradores](https://github.com/composer/composer/graphs/contributors)       |
| PostgreSQL        | ☐   | ☑         | ☑   | Armazena os dados da aplicação local.                                                                                                                           | [Site](https://www.postgresql.org/)                 | [Repositório](https://github.com/postgres/postgres)        | [PostgreSQL](https://github.com/postgres/postgres/blob/HEAD/COPYRIGHT)                                                | [PostgreSQL Global Development Group e colaboradores](https://github.com/postgres/postgres/graphs/contributors) |
| Redis             | ☐   | ☑         | ☑   | Fornece o serviço de cache no Compose.                                                                                                                          | [Site](https://github.com/redis/redis)              | [Repositório](https://github.com/redis/redis)              | [Redis Source Available License v2 OR SSPL-1.0 OR AGPL-3.0-only](https://github.com/redis/redis/blob/8.4/LICENSE.txt) | [Colaboradores de Redis](https://github.com/redis/redis/graphs/contributors)                                    |
| Dex               | ☐   | ☑         | ☐   | Fornece autenticação OpenID Connect em desenvolvimento.                                                                                                         | [Site](https://github.com/dexidp/dex)               | [Repositório](https://github.com/dexidp/dex)               | [Apache-2.0](https://github.com/dexidp/dex/blob/HEAD/LICENSE)                                                         | [Colaboradores de Dex](https://github.com/dexidp/dex/graphs/contributors)                                       |
| Yii 3 (Yii HTTP)  | ☐   | ☑         | ☑   | Framework da aplicação web e da interface de linha de comando.                                                                                                  | [Site](https://www.yiiframework.com/)               | [Repositório](https://github.com/yiisoft/yii-http)         | [BSD-3-Clause](https://github.com/yiisoft/yii-http/blob/HEAD/LICENSE.md)                                              | [Comunidade do Yii (Yii HTTP)](https://github.com/yiisoft/yii-http/graphs/contributors)                         |
| Yii Dev Panel     | ☐   | ☑         | ☐   | Exibe a barra de desempenho e a linha do tempo em desenvolvimento.                                                                                              | [Site](https://yiisoft.github.io/yii-dev-panel/)    | [Repositório](https://github.com/yiisoft/yii-dev-panel)    | [BSD-3-Clause](https://github.com/yiisoft/yii-dev-panel/blob/4875e39/LICENSE.md)                                      | [Colaboradores do Yii Dev Panel](https://github.com/yiisoft/yii-dev-panel/graphs/contributors)                  |
| Bootstrap 5       | ☐   | ☑         | ☑   | Componentes e estilos da interface incluídos na aplicação.                                                                                                      | [Site](https://getbootstrap.com/)                   | [Repositório](https://github.com/twbs/bootstrap)           | [MIT](https://github.com/twbs/bootstrap/blob/HEAD/LICENSE)                                                            | [Mark Otto, Jacob Thornton e colaboradores](https://github.com/twbs/bootstrap/graphs/contributors)              |
| Font Awesome Free | ☐   | ☑         | ☑   | Fornece ícones SVG (CC BY), fontes (OFL) e código (MIT) para a interface.                                                                                       | [Site](https://github.com/FortAwesome/Font-Awesome) | [Repositório](https://github.com/FortAwesome/Font-Awesome) | [CC-BY-4.0 AND OFL-1.1 AND MIT](https://github.com/FortAwesome/Font-Awesome/blob/HEAD/LICENSE.txt)                    | [Fonticons e colaboradores](https://github.com/FortAwesome/Font-Awesome/graphs/contributors)                    |
| Node.js           | ☑   | ☐         | ☑   | Ambiente de execução para ferramentas JavaScript de qualidade e formatação.                                                                                     | [Site](https://nodejs.org/)                         | [Repositório](https://github.com/nodejs/node)              | [MIT](https://github.com/nodejs/node/blob/HEAD/LICENSE)                                                               | [Colaboradores de Node.js](https://github.com/nodejs/node/graphs/contributors)                                  |
| Python            | ☑   | ☐         | ☑   | Executa scripts de verificação e automação.                                                                                                                     | [Site](https://github.com/python/cpython)           | [Repositório](https://github.com/python/cpython)           | [Python-2.0](https://github.com/python/cpython/blob/HEAD/LICENSE)                                                     | [Comunidade do Python](https://github.com/python/cpython/graphs/contributors)                                   |
| uv                | ☑   | ☐         | ☑   | Instala ferramentas Python isoladas pelo Mise.                                                                                                                  | [Site](https://github.com/astral-sh/uv)             | [Repositório](https://github.com/astral-sh/uv)             | [MIT OR Apache-2.0](https://github.com/astral-sh/uv/blob/HEAD/Cargo.toml)                                             | [Colaboradores de uv](https://github.com/astral-sh/uv/graphs/contributors)                                      |

#### Qualidade de código e documentação

| Ferramenta        | VM  | Contêiner | CI  | Papel no projeto                                                           | Site oficial                                            | Repositório                                                    | Licença                                                                              | Créditos / Colaboradores                                                                                               |
| ----------------- | --- | --------- | --- | -------------------------------------------------------------------------- | ------------------------------------------------------- | -------------------------------------------------------------- | ------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------- |
| ShellCheck        | ☑   | ☐         | ☑   | Analisa scripts shell.                                                     | [Site](https://www.shellcheck.net/)                     | [Repositório](https://github.com/koalaman/shellcheck)          | [GPL-3.0-or-later](https://github.com/koalaman/shellcheck/blob/HEAD/shellcheck.hs)   | [Vidar Holen e colaboradores](https://github.com/koalaman/shellcheck/graphs/contributors)                              |
| shfmt             | ☑   | ☐         | ☑   | Formata scripts shell.                                                     | [Site](https://github.com/mvdan/sh)                     | [Repositório](https://github.com/mvdan/sh)                     | [BSD-3-Clause](https://github.com/mvdan/sh/blob/HEAD/LICENSE)                        | [Daniel Martí e colaboradores](https://github.com/mvdan/sh/graphs/contributors)                                        |
| actionlint        | ☑   | ☐         | ☑   | Analisa arquivos de workflow do GitHub Actions.                            | [Site](https://github.com/rhysd/actionlint)             | [Repositório](https://github.com/rhysd/actionlint)             | [MIT](https://github.com/rhysd/actionlint/blob/HEAD/LICENSE.txt)                     | [Colaboradores de actionlint](https://github.com/rhysd/actionlint/graphs/contributors)                                 |
| Prettier          | ☑   | ☐         | ☑   | Verifica e formata arquivos compatíveis.                                   | [Site](https://prettier.io/)                            | [Repositório](https://github.com/prettier/prettier)            | [MIT](https://github.com/prettier/prettier/blob/HEAD/LICENSE)                        | [James Long e colaboradores](https://github.com/prettier/prettier/graphs/contributors)                                 |
| markdownlint-cli2 | ☑   | ☐         | ☑   | Verifica estilo e estrutura de arquivos Markdown.                          | [Site](https://github.com/DavidAnson/markdownlint-cli2) | [Repositório](https://github.com/DavidAnson/markdownlint-cli2) | [MIT](https://github.com/DavidAnson/markdownlint-cli2/blob/HEAD/LICENSE)             | [Colaboradores de markdownlint-cli2](https://github.com/DavidAnson/markdownlint-cli2/graphs/contributors)              |
| Stylelint         | ☑   | ☐         | ☑   | Verifica arquivos CSS.                                                     | [Site](https://stylelint.io/)                           | [Repositório](https://github.com/stylelint/stylelint)          | [MIT](https://github.com/stylelint/stylelint/blob/HEAD/LICENSE)                      | [Colaboradores de Stylelint](https://github.com/stylelint/stylelint/graphs/contributors)                               |
| Codeception       | ☐   | ☑         | ☑   | Executa as suítes de testes da aplicação.                                  | [Site](https://codeception.com/)                        | [Repositório](https://github.com/Codeception/Codeception)      | [MIT](https://github.com/Codeception/Codeception/blob/5.4.0/LICENSE)                 | [Michael Bodnarchuk e colaboradores](https://github.com/Codeception/Codeception/graphs/contributors)                   |
| PHP CS Fixer      | ☐   | ☑         | ☑   | Verifica e corrige estilo de código PHP.                                   | [Site](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer)    | [Repositório](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer)    | [MIT](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer/blob/HEAD/LICENSE)                | [Fabien Potencier, Dariusz Rumiński e colaboradores](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer/graphs/contributors) |
| Rector            | ☐   | ☑         | ☐   | Automatiza refatorações com as regras de src/rector.php.                   | [Site](https://getrector.com/)                          | [Repositório](https://github.com/rectorphp/rector)             | [MIT](https://github.com/rectorphp/rector/blob/2.9.7/LICENSE)                        | [Tomáš Votruba e colaboradores](https://github.com/rectorphp/rector/graphs/contributors)                               |
| Psalm             | ☐   | ☑         | ☑   | Analisa tipos e possíveis erros no código PHP.                             | [Site](https://psalm.dev/)                              | [Repositório](https://github.com/vimeo/psalm)                  | [MIT](https://github.com/vimeo/psalm/blob/HEAD/LICENSE)                              | [Matthew Brown, Daniil Gentili e colaboradores](https://github.com/vimeo/psalm/graphs/contributors)                    |
| PHP-Parser        | ☐   | ☑         | ☑   | Constrói a árvore sintática usada pelo verificador de literais do projeto. | [Site](https://github.com/nikic/PHP-Parser)             | [Repositório](https://github.com/nikic/PHP-Parser)             | [BSD-3-Clause](https://github.com/nikic/PHP-Parser/blob/HEAD/LICENSE)                | [Nikita Popov e colaboradores](https://github.com/nikic/PHP-Parser/graphs/contributors)                                |
| Biome             | ☑   | ☐         | ☑   | Verifica código JavaScript.                                                | [Site](https://biomejs.dev/)                            | [Repositório](https://github.com/biomejs/biome)                | [MIT OR Apache-2.0](https://github.com/biomejs/biome/blob/HEAD/Cargo.toml)           | [Colaboradores de Biome](https://github.com/biomejs/biome/graphs/contributors)                                         |
| Knip              | ☑   | ☐         | ☑   | Detecta dependências e arquivos JavaScript não usados.                     | [Site](https://knip.dev/)                               | [Repositório](https://github.com/webpro-nl/knip)               | [ISC](https://github.com/webpro-nl/knip/blob/HEAD/LICENSE)                           | [Colaboradores de Knip](https://github.com/webpro-nl/knip/graphs/contributors)                                         |
| ast-grep          | ☑   | ☐         | ☑   | Verifica padrões estruturais no código.                                    | [Site](https://ast-grep.github.io/)                     | [Repositório](https://github.com/ast-grep/ast-grep)            | [MIT](https://github.com/ast-grep/ast-grep/blob/HEAD/LICENSE)                        | [Colaboradores de ast-grep](https://github.com/ast-grep/ast-grep/graphs/contributors)                                  |
| jscpd             | ☑   | ☐         | ☑   | Detecta trechos de código duplicados.                                      | [Site](https://github.com/kucherenko/jscpd)             | [Repositório](https://github.com/kucherenko/jscpd)             | [MIT](https://github.com/kucherenko/jscpd/blob/HEAD/LICENSE)                         | [Colaboradores de jscpd](https://github.com/kucherenko/jscpd/graphs/contributors)                                      |
| yamllint          | ☑   | ☐         | ☑   | Verifica arquivos YAML.                                                    | [Site](https://yamllint.readthedocs.io/)                | [Repositório](https://github.com/adrienverge/yamllint)         | [GPL-3.0-or-later](https://github.com/adrienverge/yamllint/blob/HEAD/pyproject.toml) | [Colaboradores de yamllint](https://github.com/adrienverge/yamllint/graphs/contributors)                               |
| Hadolint          | ☑   | ☐         | ☑   | Verifica arquivos Dockerfile.                                              | [Site](https://github.com/hadolint/hadolint)            | [Repositório](https://github.com/hadolint/hadolint)            | [GPL-3.0-only](https://github.com/hadolint/hadolint/blob/HEAD/LICENSE)               | [Colaboradores de Hadolint](https://github.com/hadolint/hadolint/graphs/contributors)                                  |
| Ruff              | ☑   | ☐         | ☑   | Verifica código Python.                                                    | [Site](https://docs.astral.sh/ruff/)                    | [Repositório](https://github.com/astral-sh/ruff)               | [MIT](https://github.com/astral-sh/ruff/blob/HEAD/LICENSE)                           | [Colaboradores de Ruff](https://github.com/astral-sh/ruff/graphs/contributors)                                         |
| Pyflakes          | ☑   | ☐         | ☑   | Verifica erros comuns em código Python.                                    | [Site](https://github.com/PyCQA/pyflakes)               | [Repositório](https://github.com/PyCQA/pyflakes)               | [MIT](https://github.com/PyCQA/pyflakes/blob/HEAD/LICENSE)                           | [Colaboradores de Pyflakes](https://github.com/PyCQA/pyflakes/graphs/contributors)                                     |
| Taplo             | ☑   | ☐         | ☑   | Verifica e formata arquivos TOML.                                          | [Site](https://taplo.tamasfe.dev/)                      | [Repositório](https://github.com/tamasfe/taplo)                | [MIT](https://github.com/tamasfe/taplo/blob/HEAD/LICENSE)                            | [Colaboradores de Taplo](https://github.com/tamasfe/taplo/graphs/contributors)                                         |

#### Segurança e licenciamento

| Ferramenta       | VM  | Contêiner | CI  | Papel no projeto                                                   | Site oficial                                     | Repositório                                             | Licença                                                                                                                     | Créditos / Colaboradores                                                                          |
| ---------------- | --- | --------- | --- | ------------------------------------------------------------------ | ------------------------------------------------ | ------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| zizmor           | ☑   | ☐         | ☑   | Verifica práticas de segurança nos workflows do GitHub Actions.    | [Site](https://zizmor.sh/)                       | [Repositório](https://github.com/zizmorcore/zizmor)     | [MIT](https://github.com/zizmorcore/zizmor/blob/HEAD/LICENSE)                                                               | [Colaboradores de zizmor](https://github.com/zizmorcore/zizmor/graphs/contributors)               |
| Scorecard Action | ☐   | ☐         | ☑   | Avalia práticas de segurança do repositório no GitHub Actions.     | [Site](https://github.com/ossf/scorecard-action) | [Repositório](https://github.com/ossf/scorecard-action) | [Apache-2.0](https://github.com/ossf/scorecard-action/blob/HEAD/LICENSE)                                                    | [Colaboradores de Scorecard Action](https://github.com/ossf/scorecard-action/graphs/contributors) |
| Semgrep CE       | ☑   | ☐         | ☑   | Analisa o código com as regras locais de segurança.                | [Site](https://semgrep.dev/)                     | [Repositório](https://github.com/semgrep/semgrep)       | [LGPL-2.1-or-later](https://github.com/semgrep/semgrep/blob/v1.190.0/cli/pyproject.toml)                                    | [Colaboradores do Semgrep](https://github.com/semgrep/semgrep/graphs/contributors)                |
| Trivy            | ☑   | ☐         | ☑   | Verifica vulnerabilidades em dependências e imagens.               | [Site](https://trivy.dev/)                       | [Repositório](https://github.com/aquasecurity/trivy)    | [Apache-2.0](https://github.com/aquasecurity/trivy/blob/HEAD/LICENSE)                                                       | [Colaboradores de Trivy](https://github.com/aquasecurity/trivy/graphs/contributors)               |
| OSV-Scanner      | ☑   | ☐         | ☑   | Consulta vulnerabilidades conhecidas de dependências no banco OSV. | [Site](https://google.github.io/osv-scanner/)    | [Repositório](https://github.com/google/osv-scanner)    | [Apache-2.0](https://github.com/google/osv-scanner/blob/HEAD/LICENSE)                                                       | [Colaboradores de OSV-Scanner](https://github.com/google/osv-scanner/graphs/contributors)         |
| Gitleaks         | ☑   | ☐         | ☑   | Procura segredos acidentalmente adicionados ao repositório.        | [Site](https://github.com/gitleaks/gitleaks)     | [Repositório](https://github.com/gitleaks/gitleaks)     | [MIT](https://github.com/gitleaks/gitleaks/blob/HEAD/LICENSE)                                                               | [Colaboradores de Gitleaks](https://github.com/gitleaks/gitleaks/graphs/contributors)             |
| REUSE Tool       | ☑   | ☐         | ☑   | Verifica informações de direitos autorais e licenças.              | [Site](https://reuse.software/)                  | [Repositório](https://github.com/fsfe/reuse-tool)       | [Apache-2.0 AND CC0-1.0 AND CC-BY-SA-4.0 AND GPL-3.0-or-later](https://github.com/fsfe/reuse-tool/blob/HEAD/pyproject.toml) | [FSFE e colaboradores](https://github.com/fsfe/reuse-tool/graphs/contributors)                    |

<!-- markdownlint-enable MD013 -->

### Por que usar uma VM

Código de terceiros executado durante instalação, build, testes ou análise
pode conter comportamento malicioso ou ser comprometido na cadeia de
fornecimento. Um pacote poderia tentar ler arquivos pessoais, roubar tokens,
instalar um keylogger ou backdoor, ou alcançar serviços disponíveis no host.
Executar as tarefas dentro da VM reduz a exposição desses recursos: a VM
monta somente este checkout, enquanto credenciais e arquivos sem relação com
o projeto ficam fora dela. O contêiner adiciona outra camada de isolamento
para a aplicação e suas dependências PHP.

Esse isolamento reduz o impacto possível, mas não é uma garantia absoluta
contra qualquer vulnerabilidade de VM, kernel ou configuração. Por isso,
credenciais e arquivos pessoais não devem ser copiados para o checkout nem
montados na VM.

O mesmo desenho também melhora a reprodutibilidade. Lima parte de uma
configuração versionada, Mise fixa as versões das ferramentas, Composer usa
o lockfile e uma imagem PHP identificada por digest, e Moon executa tarefas
declaradas pelo repositório. Isso reduz diferenças entre computadores e
facilita reproduzir localmente o ambiente usado na CI. A CI roda as tarefas
Moon diretamente em runners efêmeros, mantendo as mesmas definições e
dependências fixadas.

[git-site]: https://git-scm.com/
[git-gh]: https://github.com/git/git
[git-install]: https://git-scm.com/install
[lima-site]: https://lima-vm.io/
[lima-gh]: https://github.com/lima-vm/lima
[lima-install]: https://lima-vm.io/docs/installation/
[qemu-site]: https://www.qemu.org/
[qemu-gh]: https://github.com/qemu/qemu
[qemu-install]: https://www.qemu.org/download/
[lima-qemu]: https://lima-vm.io/docs/config/vmtype/qemu/
