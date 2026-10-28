# Analisador de Segurança para Projetos PHP — TCC

Ferramenta de análise estática de vulnerabilidades em projetos PHP (OWASP Top 10:2025), com comparação
contra uma abordagem baseada exclusivamente em IA.

Documentação do projeto em [`docs/`](docs/): escopo, metodologia de avaliação, formato de saída e arquitetura.

## Requisitos

- Docker Desktop (no Windows, com WSL2)

## Como rodar

```bash
cp .env.example .env
docker compose build
docker compose run --rm app composer install
docker compose up
```

Interface web: http://localhost:8000

## Analisar pela linha de comando (usada nos experimentos)

```bash
docker compose run --rm app php bin/analyze <pasta-do-projeto> > resultado.json
docker compose run --rm app php bin/analyze --debug <pasta-do-projeto> > resultado.json   # log de depuração no stderr
```

O stdout recebe só o JSON ([formato de saída](docs/formato-saida.md)); avisos (ex.: arquivo com erro de sintaxe) vão
para o stderr.

Experimentos (algoritmo x IA): `bin/project-stats`, `bin/validate-ground-truth`, `bin/run-algorithm`, `bin/run-ai` e
`bin/evaluate`. Estrutura e comandos em [`experimentos/README.md`](experimentos/README.md). A IA (Claude Opus 5.5) é
consultada **à mão, pelo chat do claude.ai**, uma vez por projeto: o `bin/run-ai --export` gera o texto para colar no chat
e o `bin/run-ai --import` importa a resposta colada. Não há chamada de API nem chave.

## Testes

```bash
docker compose exec -T app vendor/bin/phpunit                        # suíte inteira
docker compose exec -T app vendor/bin/phpunit --testsuite unit       # só os unitários (rápidos, sem o Psalm nem o PHPStan)
docker compose exec -T app vendor/bin/phpunit --exclude-group psalm --exclude-group phpstan  # idem, pelo grupo
docker compose exec -T app vendor/bin/phpunit --testsuite avaliacao  # só a infraestrutura dos experimentos
```

Os testes de integração (grupo `psalm`) rodam o Psalm de verdade sobre os projetos de `tests/Fixtures/<caso>`, cada um
com o resultado esperado em `expected.json`. Os da detecção estrutural (categorias 7 e 8, grupo `phpstan`) rodam o PHPStan
com as regras próprias sobre `tests/Fixtures/structural/<caso>`. `tests/Fixtures/smoke` é o arquivo de fumaça com uma
vulnerabilidade de cada categoria, e `tests/Fixtures/trap` tem as armadilhas que provam que o código analisado nunca é
executado (nem pelo Psalm, nem pelo PHPStan). `tests/Fixtures/whitelist/todas-categorias.php` confere que a whitelist
(`in_array` estrito, `switch`/`match`, mapa fixo) protege igualmente nas seis categorias de fluxo.

## Estrutura

```
bin/analyze            CLI: analisa uma pasta e imprime o JSON
bin/evaluate (e outros) CLI dos experimentos: gabarito, lote do algoritmo, export/import da IA, métricas
config/                psalm.xml e phpstan.neon (modelos da configuração gerada a cada análise)
  psalm/stubs/         regras próprias executadas pelo motor do Psalm
database/schema.sql    tabelas do PostgreSQL
docs/                  documentação do TCC
experimentos/          projetos de teste, gabaritos, respostas da IA, métricas
app/                   código só da web: banco, extração segura do .zip, helpers das views
public/index.php       entrada da interface web (roteador)
public/assets/         CSS/JS do tema e bibliotecas (Bootstrap, ícones, fontes)
src/                   núcleo (algoritmo)
  Analyzer.php         orquestra o pipeline
  Finding.php          um achado (vulnerabilidade encontrada)
  Location.php         arquivo + linha
  AnalysisResult.php   lista de achados e geração do JSON
  Recommendation.php   recomendações pré-definidas
  Enum/                Category, Severity, Confidence, Detector, CryptoSubgroup
  Tool/                runners das ferramentas de apoio e mapeadores próprios (PsalmIssueMapper, PhpStanIssueMapper)
  Psalm/               plugin próprio executado dentro do Psalm
  PhpStan/             regras próprias executadas dentro do PHPStan (credenciais e criptografia)
  Ast/                 leitura de PHP como árvore para as regras próprias
  Rule/                regras próprias do algoritmo (arquivos de configuração; vocabulário de segredos em Secret/)
  ProjectFiles.php     filtro de arquivos comum ao upload, ao algoritmo e à IA
  Evaluation/          avaliação dos experimentos (não faz parte do algoritmo)
    Ai/                consulta manual da IA (bin/run-ai): prompt versionado, exportação e importação
storage/uploads/       projetos enviados (temporários)
tests/                 PHPUnit: Unit/, Integration/, Support/ e Fixtures/ (projetos de teste com resultado esperado)
views/                 layout, upload, report, history, error
```
