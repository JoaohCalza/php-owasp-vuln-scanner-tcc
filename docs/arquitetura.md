# Arquitetura e stack

> Decidido em 01/10/2026.

## Stack

| Item | Decisão |
|---|---|
| Linguagem | **PHP 8.3** em tudo (núcleo, CLI, web) |
| Framework backend | **Nenhum.** Composer (autoload PSR-4) + `public/index.php` como roteador simples |
| Frontend | **Páginas PHP renderizadas no servidor** (templates PHP puro) com **Bootstrap 5.3.3** + Bootstrap Icons 1.11.3 e tema próprio "security console" (`public/assets/css/app.css`, escuro/claro). Fontes Inter e JetBrains Mono. Tudo servido de `public/assets/vendor/`, sem CDN (funciona sem internet na apresentação). Decidido em 26/10/2026 |
| Banco | **PostgreSQL** (via PDO `pgsql`) |
| Envio do projeto | **Upload de .zip ou .rar.** O PHP não lê RAR (a extensão PECL `rar` não compila no PHP 8.3), então o .rar é convertido em .zip pelo `bsdtar` (libarchive) e passa pela mesma extração segura. RAR com senha é recusado. Decidido em 26/10/2026 |
| Execução da análise | **Síncrona** (na própria requisição, com `set_time_limit` maior) |
| Ambiente | **Docker** (`docker-compose`: serviço `app` PHP 8.3 + serviço `db` PostgreSQL) |
| Ferramentas de apoio | **Psalm** (`--taint-analysis`) e **PHPStan**, instalados via Composer e executados como processo, com saída JSON |
| Parser para regras próprias | **nikic/php-parser** (AST) |

## Princípio central: núcleo separado da interface

O **algoritmo é uma biblioteca** (`src/`) que não sabe nada de web nem de banco. Ele recebe uma pasta e devolve o
resultado no [formato de saída](formato-saida.md). Quem o chama:

- **CLI** (`bin/analyze`): usada nos **experimentos**. Roda em lote, é reproduzível e não depende do banco.
- **Web** (`public/`): upload, histórico e relatório. Salva o resultado no PostgreSQL.

Assim os experimentos medem exatamente o mesmo código que a interface usa.

## Estrutura de pastas

Código em inglês (padrão de mercado e PSR). Comentários e documentação em português.
Estrutura mínima: pastas novas só são criadas quando houver arquivo para elas.

```
TCC/
├── Dockerfile, docker-compose.yml, composer.json, .env
├── bin/analyze              CLI: php bin/analyze <pasta> > resultado.json
├── config/                  psalm.xml (modelo para o projeto analisado), phpstan.neon
├── database/schema.sql      tabelas do PostgreSQL
├── docs/
├── experimentos/            projetos de teste, gabaritos, respostas da IA, métricas
├── app/                     WEB (namespace App\): banco, repositório, extração segura do .zip, helpers das views
├── public/index.php         WEB: entrada/roteador
├── public/assets/          CSS/JS próprios e bibliotecas (Bootstrap, ícones, fontes)
├── src/                     NÚCLEO (algoritmo)
│   ├── Analyzer.php         orquestra o pipeline
│   ├── Finding.php          um achado
│   ├── Location.php         arquivo + linha
│   ├── AnalysisResult.php   lista de achados + JSON de saída
│   ├── Enum/                Category, Severity, Confidence
│   ├── Tool/                ToolInterface, PsalmRunner, PhpStanRunner, ProcessRunner (apoio)
│   └── Rule/                RuleInterface + regras PRÓPRIAS (credenciais, cripto, whitelist…)
├── storage/uploads/         projetos enviados (temporários)
├── tests/
└── views/                   layout, upload, report, history, error
```

## Pipeline de análise

1. **Entrada:** o .zip (ou o .rar, depois de convertido em .zip) é extraído de forma segura para `storage/uploads/` (proteção contra Zip Slip: rejeitar entradas com `..`
   ou caminho absoluto, limitar tamanho e número de arquivos, aceitar só o que é necessário).
   **O código enviado nunca é executado.**
2. **Psalm `--taint-analysis`** → fluxos source→sink (categorias 1 a 6), inclusive entre arquivos.
3. **PHPStan** + **regras próprias (php-parser)** → padrões estruturais (categorias 7 e 8) e arquivos de config.
4. **Algoritmo próprio** → normaliza tudo para o formato comum, aplica whitelist e proteção parcial, mapeia
   CWE/OWASP, atribui severidade e confiança, remove duplicatas, anexa recomendações e calcula o score.
5. **Saída:** JSON no [formato de saída](formato-saida.md). A web grava no banco; a CLI imprime.

## Banco

Decidido em 02/10/2026: **só 2 tabelas** (`database/schema.sql`).
- **Sem usuários/login** (uso aberto).
- **Dados dos experimentos** (gabaritos, respostas da IA, VP/FP/FN, métricas) ficam em **arquivos JSON/CSV** em
  `experimentos/`, versionados no git, e não no banco.

| Tabela | Conteúdo |
|---|---|
| `analises` | Uma por projeto enviado: status/erro, duração, score, **métricas do projeto** (total de arquivos, total de linhas, fluxos entre arquivos), versões das ferramentas, **saída bruta do Psalm e do PHPStan** (`jsonb`, para auditoria) e resultado final (`jsonb`) |
| `achados` | Uma por vulnerabilidade: categoria, CWE, OWASP, arquivo, linha, severidade, confiança, **detector** (`PSALM` / `PHPSTAN` / `REGRA_PROPRIA`), origem, descrição, recomendação |

Para mudar o schema durante o desenvolvimento: `docker compose down -v && docker compose up` (recria o banco).

## Telas (mínimo)

1. Upload do .zip
2. Histórico de análises
3. Relatório: score, resumo por categoria e severidade, lista de achados (arquivo:linha, descrição, recomendação, origem)

## Pendências

- [x] Escolher o CSS framework (Bootstrap 5.3)
- [ ] Verificar como o Psalm trata as proteções parciais (ex.: `mysqli_real_escape_string`) e criar stubs se precisar
- [x] Fixar as versões de Psalm/PHPStan no `composer.lock` (reprodutibilidade): Psalm 6.20.1, PHPStan 2.3.2
