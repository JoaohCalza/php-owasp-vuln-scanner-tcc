# Proposta original do TCC (disciplina anterior) — referência histórica

> **ATENÇÃO:** este documento é a proposta entregue no semestre anterior e está **parcialmente desatualizado**.
> Mudanças de escopo em relação a ele:
> - **Não** será usado Laravel. O frontend ainda não foi definido (React/MUI não estão mais confirmados).
> - **Não** haverá módulo de IA dentro da ferramenta (a IA não filtra falsos positivos nem classifica severidade
>   nem gera sugestões). As recomendações de correção são **pré-definidas por categoria**.
> - A validação passa a ser **ALGORITMO x IA independente**, sem abordagem híbrida.
> - A **análise de degradação da IA continua no trabalho**: medir se a IA perde precisão e recall conforme o
>   tamanho e a complexidade do projeto crescem, e se perde contexto no fluxo entre múltiplos arquivos. A diferença
>   é que isso deixa de ser premissa (usada para justificar o híbrido) e vira **hipótese a ser testada**. O resultado
>   pode mostrar a IA degradando ou a IA já no nível do algoritmo, ou acima dele.
> - As seções 2.7 (abordagens híbridas), 2.9 e 3.2 (Etapa 5) precisam ser reescritas no artigo final.
>
> O que continua válido: motivação geral, fundamentação teórica, OWASP Top 10 2025, seções 2.5 e 2.6 (LLMs e perda
> de contexto, agora como base da hipótese de degradação), uso de projetos pequenos e grandes na validação, métricas
> de avaliação e referências.
> - **As Tabelas 1 e 2 foram substituídas** por [escopo-vulnerabilidades.md](escopo-vulnerabilidades.md): Path
>   Traversal passou para A01, credenciais para A07, e entraram Code Injection e File Inclusion.

**Instituição:** Universidade de Passo Fundo (UPF), Instituto de Tecnologia, Bacharelado em Ciência da Computação
**Aluno:** João Henrique Calza · **Orientador:** Prof. Carlos A. L. Schaeffer · 2026

---

## 1. Motivação e objetivos

### 1.1 Motivação
Com o crescimento das aplicações web, crescem também os riscos de segurança, principalmente os descritos pelo
OWASP Top 10 (OWASP Foundation, 2025). Existem ferramentas automatizadas, mas muitas são complexas, pouco
acessíveis ou pouco transparentes. O uso exclusivo de IA tem limitações: com grandes volumes de código a precisão
pode cair, as respostas ficam inconsistentes e o consumo de recursos aumenta (Lin and Mohaisen, 2025; Kaniewski
et al., 2025). A proposta é um analisador estático baseado em regras e em heurísticas de fluxo de dados, para ter
uma detecção controlada, interpretável e eficiente. Por ser uma análise estática, só parte das categorias do OWASP
pode ser detectada.

### 1.2 Objetivo geral
Desenvolver um sistema web de análise estática de código capaz de identificar vulnerabilidades com base no OWASP,
usando regras heurísticas e análise de fluxo de dados.

### 1.3 Objetivos específicos (versão original)
- Estudar conceitos de segurança de software com foco no OWASP Top 10;
- Definir as vulnerabilidades tratadas pelo sistema;
- Projetar a arquitetura da aplicação web;
- Implementar o mecanismo de análise estática para PHP;
- Analisar projetos completos (múltiplos arquivos);
- ~~Integrar técnicas de IA para reduzir falsos positivos e classificar as vulnerabilidades;~~ **(removido)**
- Desenvolver identificação, explicação e sugestão de correções;
- Definir e implementar o score de segurança;
- Validar e comparar os resultados com abordagens baseadas em IA.

## 2. Revisão de literatura (resumo)

- **2.1 Fundamentação:** segurança de software (Pressman and Maxim, 2020); análise estática como inspeção sem
  execução (Chess and West, 2007); LLMs aplicados à detecção de vulnerabilidades (Sheng et al., 2025).
- **2.2 Segurança em aplicações web:** segurança desde o início do ciclo de vida (Pressman and Maxim, 2020);
  complexidade e superfície de ataque de aplicações modernas (Sommerville, 2019).
- **2.3 OWASP Top 10:** referência adotada para classificar as falhas. Destaque para Injection (SQLi, XSS) e
  Cryptographic Failures.
- **2.4 Análise estática:** detecção precoce por regras, análise sintática e fluxo de dados (Chess and West, 2007);
  linguagens dinâmicas aumentam FP/FN (Livshits and Lam, 2005); PHPStan usa AST e inferência de tipos (PHPStan, 2023).
- **2.5 LLMs na detecção:** capacidade semântica (Sheng et al., 2025); a precisão cai com o volume de código (Lin and
  Mohaisen, 2025); LLMs classificam mal código inseguro em autenticação, validação de entrada e sessão (Sajadi et al.,
  2025); dificuldade de rastrear fluxo entre arquivos, alucinações e fontes/sinks imprecisos (Sheng et al., 2025;
  Kaniewski et al., 2025).
- **2.6 Perda de contexto:** limite de tokens e perda de atenção em janelas longas. Projetos grandes exigem
  fragmentação, o que aumenta os falsos negativos (Lin and Mohaisen, 2025).
- **2.7 Abordagens híbridas:** *(a reescrever: o trabalho não é mais híbrido)*.
- **2.8 Trabalhos relacionados:** Sheng et al. (2025) survey; Lin and Mohaisen (2025) janela de contexto;
  Kaniewski et al. (2025) revisão sistemática. Lacuna: análise contextual de projetos PHP completos.

### Tabela 1 — Escopo em relação ao OWASP Top 10 (2025)

| Vulnerabilidade analisada | Categoria OWASP | Detectável estaticamente |
|---|---|---|
| Broken Access Control | A01 – Broken Access Control | Não |
| Falhas de configuração | A02 – Security Misconfiguration | Não |
| Componentes vulneráveis | A03 – Software Supply Chain Failures | Não |
| **Exposição de credenciais** | A04 – Cryptographic Failures | **Sim** |
| **Uso inseguro de criptografia** | A04 – Cryptographic Failures | **Sim** |
| **SQL Injection** | A05 – Injection | **Sim** |
| **Cross-Site Scripting (XSS)** | A05 – Injection | **Sim** |
| **Command Injection** | A05 – Injection | **Sim** |
| **Path Traversal** | A05 – Injection | **Sim** |
| Falhas de design seguro | A06 – Insecure Design | Não |
| Falhas de autenticação | A07 – Authentication Failures | Não |
| Integridade de software/dados | A08 – Software or Data Integrity Failures | Não |
| Registro e alertas | A09 – Security Logging and Alerting Failures | Não |
| Condições excepcionais | A10 – Mishandling of Exceptional Conditions | Não |

## 3. Materiais e métodos

### 3.1 Ferramentas (versão original)
- PHP 8.x: linguagem-alvo da análise ~~e do back-end~~ *(backend a definir)*
- ~~Laravel~~ **(removido)**
- PHPStan: AST, inferência de tipos, regras customizadas (criptografia, credenciais)
- Psalm `--taint-analysis`: grafo de fluxo, de sources (`$_GET`, `$_POST`, `$_COOKIE`) até sinks (SQL, HTML, comandos)
- ~~React + Material UI~~ *(frontend a definir)*
- ~~API de LLM dentro da ferramenta~~ **(removido; a IA entra só na comparação)**
- PostgreSQL *(a confirmar)*, GitHub, Postman

### Tabela 2 — Cobertura das ferramentas

| Vulnerabilidade | PHPStan | Psalm (taint) |
|---|---|---|
| SQL Injection | – | ✓ |
| XSS | – | ✓ |
| Command Injection | – | ✓ |
| Path Traversal | – | ✓ |
| Exposição de credenciais | ✓ | ✓ (se o valor chega a sinks de saída) |
| Uso inseguro de criptografia | ✓ | – |

### 3.2 Metodologia (etapas originais)
1. Definição das vulnerabilidades e dos padrões PHP de cada uma
2. Projeto da arquitetura (diagramas de componentes e de sequência)
3. Módulo de análise estática (PHPStan + Psalm taint)
4. Funcionalidade multi-arquivo (grafo de fluxo entre arquivos)
5. ~~Integração do módulo de IA~~ **(removida)**
6. Score de segurança (quantidade, tipo e gravidade)
7. Testes e validação

### 3.3 Validação (versão original, a atualizar)
Comparação entre a ferramenta proposta e uma IA usada diretamente (na proposta: IA integrada à IDE, como Copilot ou
Claude Code, com prompts padronizados). Projetos sintéticos pequenos e projetos PHP maiores.
Métricas: precision, recall, F1-Score, correspondência entre abordagens (ambas / só algoritmo / só IA) e
~~qualidade das sugestões geradas pela IA~~.

## Referências

- Chess, B. and West, J. (2007). *Secure Programming with Static Analysis*, Addison-Wesley. https://www.informit.com/store/secure-programming-with-static-analysis-9780321424778. Acessado em 01 maio 2026.
- Kaniewski, S., Schmidt, F., Enzweiler, M., Menth, M. and Heer, T. (2025). A systematic literature review on detecting software vulnerabilities with large language models, *arXiv:2507.22659*. https://arxiv.org/abs/2507.22659. Acessado em 02 maio 2026.
- Lin, J. and Mohaisen, D. (2025). Evaluating large language models in vulnerability detection under variable context windows, *ICMLA*. https://arxiv.org/abs/2502.00064. Acessado em 30 abr. 2026.
- Livshits, B. and Lam, M. (2005). Finding security vulnerabilities in Java applications with static analysis, *USENIX Security Symposium*. https://suif.stanford.edu/papers/usenixsec05.pdf. Acessado em 01 maio 2026.
- OWASP Foundation (2025). OWASP Top 10:2025 – The ten most critical web application security risks. https://owasp.org/Top10/2025/. Acessado em 12 abr. 2026.
- PHPStan (2023). PHPStan – PHP static analysis tool. https://phpstan.org/. Acessado em 05 maio 2026.
- Pressman, R. and Maxim, B. (2020). *Software Engineering: A Practitioner's Approach*, McGraw-Hill. Acessado em 01 maio 2026.
- Sajadi, S., Kumar, R. and Patel, A. (2025). Do LLMs consider security? Evaluating large language models in secure code generation, *arXiv:2501.11489*. https://arxiv.org/abs/2501.11489. Acessado em 03 maio 2026.
- Sheng, Z., Chen, Z., Gu, S., Huang, H., Gu, G. and Huang, J. (2025). LLMs in software security: A survey of vulnerability detection techniques and insights, *ACM Computing Surveys*. https://arxiv.org/abs/2502.07049. Acessado em 29 abr. 2026.
- Sommerville, I. (2019). *Software Engineering*, Pearson. Acessado em 01 maio 2026.
