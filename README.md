<div align="center">

# Analisador de Segurança para Projetos PHP

**Análise estática versus inteligência artificial na detecção de vulnerabilidades em projetos PHP com múltiplos arquivos.**

Ferramenta web que recebe um projeto PHP e aponta as vulnerabilidades do OWASP Top 10:2025 detectáveis por análise
estática, com arquivo, linha, severidade, confiança, recomendação e uma nota de segurança. O trabalho também compara o
algoritmo com um agente de IA usado de forma independente, nos mesmos 43 projetos.

Trabalho de Conclusão de Curso · Ciência da Computação · Universidade de Passo Fundo (UPF) · 2026

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![Psalm](https://img.shields.io/badge/Psalm-6.20.1-2A6DB0)
![PHPStan](https://img.shields.io/badge/PHPStan-2.3.2-4E8EF7)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![OWASP](https://img.shields.io/badge/OWASP-Top%2010%3A2025-000000?logo=owasp&logoColor=white)
![Testes](https://img.shields.io/badge/testes-640%20aprovados-2E7D32)

</div>

---

## Sumário

- [Visão geral](#visão-geral)
- [Artigo](#artigo)
- [Resultados](#resultados)
- [Funcionalidades](#funcionalidades)
- [Vulnerabilidades detectadas](#vulnerabilidades-detectadas)
- [Arquitetura e tecnologias](#arquitetura-e-tecnologias)
- [Como executar](#como-executar)
- [Experimentos: algoritmo x IA](#experimentos-algoritmo-x-ia)
- [Testes](#testes)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Documentação](#documentação)
- [Autores](#autores)

---

## Visão geral

O projeto tem duas partes:

| Parte | O que é |
| --- | --- |
| **Ferramenta** | Aplicação web e linha de comando que analisa um projeto PHP (.zip ou .rar) **sem executar o código** e gera um relatório das vulnerabilidades encontradas |
| **Estudo** | Comparação entre o algoritmo da ferramenta e um agente de IA (Claude Opus 5.5) que recebe as mesmas regras, nos mesmos projetos, sem ver o resultado um do outro |

**Pergunta de pesquisa:** a inteligência artificial atual, usada de forma independente, já alcança ou supera um
algoritmo de análise estática na detecção de vulnerabilidades em projetos PHP? O estudo também testa se a IA perde
desempenho conforme os projetos crescem e o fluxo de dados passa por vários arquivos.

## Artigo

**[Ler o artigo em PDF](docs/artigo/Artigo_TCC_Joao_Henrique_Calza.pdf)**: *Análise estática versus inteligência
artificial na detecção de vulnerabilidades em projetos PHP com múltiplos arquivos* (UPF, dezembro de 2026).

O código LaTeX, no modelo da UPF, e as referências estão em [`docs/artigo/latex/`](docs/artigo/latex/).

## Resultados

Experimento com **43 projetos**, **314 vulnerabilidades conhecidas** (110 com fluxo entre arquivos) e **200 casos
seguros** usados como iscas. Resultado final pela regra definida antes do experimento:

| Abordagem | Acertos | Falsos positivos | Falsos negativos | Precisão | Revocação | **F1** |
| --- | :---: | :---: | :---: | :---: | :---: | :---: |
| Algoritmo | 246 | 57 | 68 | 0,812 | 0,783 | **0,797** |
| IA (agente Claude Opus 5.5) | 302 | 25 | 12 | 0,924 | 0,962 | **0,942** |

| Recorte | Algoritmo | IA |
| --- | :---: | :---: |
| F1 nos projetos pequenos (< 500 linhas) | 1,000 | 1,000 |
| F1 nos projetos grandes (> 5.000 linhas) | 0,749 | 0,959 |
| Revocação no mesmo arquivo | 0,838 | 0,961 |
| Revocação no fluxo entre arquivos | 0,682 | 0,964 |

- A IA igualou ou superou o algoritmo em quase todos os recortes, e a vantagem foi maior nos projetos grandes e no
  fluxo entre arquivos. A revocação dela no fluxo entre arquivos foi a mesma do mesmo arquivo; a do algoritmo caiu.
- Só 10 dos 37 erros da IA foram falhas não encontradas. 17 foram de **localização**: ela encontrou as falhas, mas
  apontou a linha em que o HTML é montado, e não a do `echo` que o imprime.
- Escape de SQL com o valor entre aspas é caso seguro no gabarito, e o alerta de proteção parcial nesse ponto é neutro
  (não conta como acerto nem como erro; metodologia, seção 7.11).
- O algoritmo perde fluxos quando o **tipo do objeto é desconhecido** (por exemplo, objetos vindos de um contêiner de
  dependências), uma limitação da análise de fluxo baseada em tipos.
- Os números da IA podem ter sido favorecidos pela familiaridade do modelo com projetos públicos e com projetos gerados
  por ele. As ameaças à validade estão no artigo.

Métricas completas em [`experimentos/metricas/gabarito-v2-final/resumo.md`](experimentos/metricas/gabarito-v2-final/resumo.md) (coluna
"estrita") e [`experimentos/metricas/gabarito-v2/resumo.md`](experimentos/metricas/gabarito-v2/resumo.md).

## Funcionalidades

### Análise
- Detecta **8 tipos de vulnerabilidade** do OWASP Top 10:2025, inclusive com o dado passando por vários arquivos
  (includes, funções, classes)
- Informa **arquivo e linha**, a **origem do dado**, a **severidade** (Crítica, Alta, Média ou Baixa) e a **confiança**
  (Alta ou Média)
- Reconhece **proteções**: sanitizador correto ou lista de valores permitidos não gera alerta; proteção parcial
  (ex.: `mysqli_real_escape_string`) reduz a severidade em um nível
- **Recomendação de correção** pré-definida para cada categoria
- **Nota de segurança** de 0 a 100 por projeto: `nota = round(100 × e^(−P/25))`, em que P soma os pesos de severidade e
  confiança dos achados

### Interface web
- Envio do projeto em **.zip ou .rar**
- Relatório com a nota, o resumo por categoria e por severidade e a lista de achados
- Histórico das análises
- Tema claro e escuro, com todos os arquivos servidos localmente

### Segurança da própria ferramenta
- **O código enviado nunca é executado.** Psalm e PHPStan rodam a partir de pastas temporárias vazias, para que nenhum
  arquivo de configuração ou de carregamento do projeto analisado seja usado; testes com projetos-armadilha comprovam isso
- Extração segura contra **Zip Slip** (recusa `..` e caminhos absolutos, limita tamanho e quantidade de arquivos)

## Vulnerabilidades detectadas

| # | Vulnerabilidade | CWE | OWASP 2025 | Apoio | Severidade base |
| :---: | --- | --- | :---: | --- | --- |
| 1 | Injeção de SQL | 89 | A05 | Psalm + regras próprias | Crítica |
| 2 | XSS refletido | 79 | A05 | Psalm + regras próprias | Alta |
| 3 | Injeção de comando | 78 | A05 | Psalm + regras próprias | Crítica |
| 4 | Injeção de código | 94, 95 | A05 | Psalm + regras próprias | Crítica |
| 5 | Inclusão de arquivo (LFI/RFI) | 98 | A05 | Psalm + regras próprias | Crítica |
| 6 | Travessia de caminho | 22 | A01 | Psalm + regras próprias | Alta |
| 7 | Credencial no código | 798, 259, 260, 321 | A07, A02, A04 | PHPStan + regras próprias | Alta |
| 8 | Criptografia insegura | 327, 326, 916, 759, 329 | A04 | PHPStan + regras próprias | Média ou Alta |

Fontes consideradas: apenas entradas HTTP (`$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, campos de `$_FILES`, chaves de
`$_SERVER` controladas pelo cliente, corpo e cabeçalhos da requisição). Alvo: PHP puro 7.4+ e 8.x, sem suporte
específico a frameworks. Detalhes em [`docs/escopo-vulnerabilidades.md`](docs/escopo-vulnerabilidades.md).

## Arquitetura e tecnologias

```
┌──────────────┐   ┌──────────────────┐   ┌───────────────────────────────┐   ┌──────────────────────┐   ┌───────────────┐
│ Envio do     │   │ Extração segura  │   │ Psalm + regras próprias       │   │ Algoritmo próprio    │   │ JSON (CLI)    │
│ projeto      │──▶│ (o código nunca  │──▶│   fluxo de dados (1 a 6)      │──▶│ normaliza, CWE/OWASP,│──▶│ ou relatório  │
│ .zip / .rar  │   │  é executado)    │   │ PHPStan + regras próprias     │   │ severidade, confian- │   │ web + banco   │
└──────────────┘   └──────────────────┘   │   credenciais e cripto (7, 8) │   │ ça, recomendação,    │   └───────────────┘
                                          │ Regra própria: arquivos de    │   │ nota                 │
                                          │   configuração                │   └──────────────────────┘
                                          └───────────────────────────────┘
```

O **algoritmo é uma biblioteca** (`src/`) que não depende de web nem de banco: recebe uma pasta e devolve o JSON. A
interface web e a linha de comando usada nos experimentos chamam exatamente o mesmo código.

| Camada | Tecnologias |
| --- | --- |
| **Algoritmo** | PHP 8.3, Psalm 6.20.1 (análise de fluxo), PHPStan 2.3.2 (inferência de tipos), nikic/php-parser 5.9.0 |
| **Web** | PHP sem framework (Composer + PSR-4), templates renderizados no servidor, Bootstrap 5.3 |
| **Banco de dados** | PostgreSQL 16 |
| **Infraestrutura** | Docker e Docker Compose (`app` + `db`); `bsdtar` para converter .rar em .zip |
| **Testes** | PHPUnit 11 |

## Como executar

### Pré-requisitos

- [Docker](https://docs.docker.com/get-docker/) e Docker Compose v2 (no Windows, Docker Desktop com WSL2)
- Git

### 1. Clonar o repositório

```bash
git clone https://github.com/JoaohCalza/php-owasp-vuln-scanner-tcc.git
cd php-owasp-vuln-scanner-tcc
```

### 2. Configurar e subir os containers

```bash
cp .env.example .env
docker compose build
docker compose run --rm app composer install
docker compose up -d
```

| Serviço | URL |
| --- | --- |
| Interface web | http://localhost:8000 |
| PostgreSQL | `localhost:5432` |

### 3. Analisar pela linha de comando

```bash
docker compose exec -T app php bin/analyze <pasta-do-projeto> > resultado.json
docker compose exec -T app php bin/analyze --debug <pasta-do-projeto> > resultado.json   # log de depuração no stderr
```

A saída padrão recebe só o JSON ([formato de saída](docs/formato-saida.md)); avisos, como arquivo com erro de sintaxe,
vão para o stderr.

### Comandos úteis

```bash
docker compose logs -f app      # logs da aplicação
docker compose down             # parar os containers
docker compose down -v          # parar e apagar o banco
```

## Experimentos: algoritmo x IA

| Etapa | Comando |
| --- | --- |
| Métricas de cada projeto | `php bin/project-stats` |
| Validar o gabarito | `php bin/validate-ground-truth` |
| Rodar o algoritmo nos 43 projetos | `php bin/run-algorithm` |
| Rodar a IA (no computador, fora do container) | `bin/run-ai-agente --todos` |
| Calcular as métricas | `php bin/evaluate --rotulo gabarito-v2` |
| Resultado final (regra do escape entre aspas) e sensibilidade | `php bin/sensitivity --rotulo-base gabarito-v2 --mapa experimentos/sensibilidade/localizacao-tolerante-v2.json --neutros experimentos/sensibilidade/escape-entre-aspas.json --rotulo gabarito-v2-final` |
| Gerar a cópia do bWAPP (não versionada, licença CC BY-NC-ND) | `php bin/prepare-bwapp` |

- O gabarito foi **congelado** antes das execuções (tags `gabarito-v1` e `gabarito-v2`; os 42 gabaritos da
  `gabarito-v1` são idênticos na `gabarito-v2`, que é a base do resultado final).
- A IA roda como **agente Claude Code** (Claude Opus 5.5, esforço alto), só com ferramentas de leitura, numa cópia
  isolada de cada projeto. Ela nunca recebe o gabarito, a saída do algoritmo nem o nome do projeto.
- O prompt é versionado com SHA-256 em [`experimentos/ia/prompts/v2/`](experimentos/ia/prompts/v2/).
- Recalcular as saídas e as métricas gera arquivos idênticos aos registrados.

Estrutura e detalhes em [`experimentos/README.md`](experimentos/README.md) e na
[metodologia](docs/metodologia-avaliacao.md).

## Testes

```bash
docker compose exec -T app vendor/bin/phpunit                        # suíte inteira (640 testes)
docker compose exec -T app vendor/bin/phpunit --testsuite unit       # só os unitários (rápidos)
docker compose exec -T app vendor/bin/phpunit --testsuite avaliacao  # só a infraestrutura dos experimentos
```

Os testes de integração rodam o Psalm e o PHPStan de verdade sobre os projetos de `tests/Fixtures/`, cada um com o
resultado esperado em `expected.json`. `tests/Fixtures/trap` traz as armadilhas que provam que o código analisado nunca é
executado.

## Estrutura do projeto

```
php-owasp-vuln-scanner-tcc/
├── bin/                    # CLI: analyze (análise) e os comandos dos experimentos
├── config/                 # psalm.xml e phpstan.neon; psalm/stubs/ com as regras próprias do Psalm
├── src/                    # NÚCLEO (algoritmo), sem dependência de web ou banco
│   ├── Analyzer.php        # orquestra o pipeline
│   ├── Psalm/              # plugin próprio (fontes HTTP, proteção parcial)
│   ├── PhpStan/            # regras próprias de credenciais e criptografia
│   ├── Rule/               # regras próprias (arquivos de configuração, realpath, vocabulário de segredos)
│   ├── Tool/               # execução segura do Psalm e do PHPStan e mapeadores próprios
│   ├── SecurityScore.php   # nota de segurança
│   └── Evaluation/         # avaliação dos experimentos (não faz parte do algoritmo)
├── app/                    # código só da web: banco, extração segura do .zip/.rar
├── public/                 # interface web (index.php e assets)
├── views/                  # telas: envio, relatório, histórico
├── database/schema.sql     # tabelas do PostgreSQL
├── experimentos/           # projetos, gabaritos, saídas, registros e métricas
├── docs/                   # documentação do TCC e o artigo
└── tests/                  # PHPUnit: Unit/, Integration/ e Fixtures/
```

## Documentação

| Documento | Conteúdo |
| --- | --- |
| [Escopo das vulnerabilidades](docs/escopo-vulnerabilidades.md) | Fontes, sinks, proteções, severidade, confiança e nota de segurança |
| [Arquitetura](docs/arquitetura.md) | Stack, pipeline, o que é do Psalm/PHPStan e o que é regra própria, limitações medidas |
| [Formato de saída](docs/formato-saida.md) | JSON único usado pelo algoritmo e pela IA |
| [Metodologia de avaliação](docs/metodologia-avaliacao.md) | Gabarito, regras de contagem, protocolo da IA e análise de sensibilidade |
| [Artigo (PDF)](docs/artigo/Artigo_TCC_Joao_Henrique_Calza.pdf) | Versão final do artigo |
| [Artigo (LaTeX)](docs/artigo/latex/) | Código LaTeX do artigo no modelo da UPF |

---

## Autores

<table>
  <tr>
    <td align="center">
      <a href="https://github.com/JoaohCalza">
        <img src="https://github.com/JoaohCalza.png" width="90" alt="João Henrique Calza" /><br />
        <sub><b>João Henrique Calza</b></sub>
      </a><br />
      <sub>Autor</sub>
    </td>
    <td align="center">
      <sub><b>Prof. Carlos A. L. Schaeffer</b></sub><br />
      <sub>Orientador</sub>
    </td>
  </tr>
</table>
