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
```

## Estrutura

```
bin/analyze            CLI: analisa uma pasta e imprime o JSON
config/                psalm.xml, phpstan.neon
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
  Enum/                Category, Severity, Confidence
  Tool/                PsalmRunner, PhpStanRunner (ferramentas de apoio)
  Rule/                regras próprias do algoritmo
storage/uploads/       projetos enviados (temporários)
tests/                 testes e códigos PHP vulneráveis de exemplo
views/                 layout, upload, report, history, error
```
