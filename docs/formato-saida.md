# Formato de saída — comum ao algoritmo e à IA

> Decidido em 01/10/2026. O **algoritmo** gera este formato, e a **IA** é instruída no prompt a responder
> **exatamente** neste formato. Assim o script de métricas compara os dois contra o ground truth sem
> nenhuma interpretação manual.

## Estrutura

```json
{
  "projeto": "dvwa-sqli-01",
  "abordagem": "ALGORITMO",
  "achados": [
    {
      "categoria": "SQL_INJECTION",
      "cwe": 89,
      "owasp": "A05",
      "arquivo": "vulnerabilities/sqli/source/low.php",
      "linha": 12,
      "severidade": "CRITICA",
      "confianca": "ALTA",
      "origem": { "arquivo": "vulnerabilities/sqli/source/low.php", "linha": 5 },
      "descricao": "$_REQUEST['id'] concatenado na query passada a mysqli_query",
      "recomendacao": "Use prepared statements (mysqli::prepare + bind_param ou PDO::prepare + execute)."
    }
  ]
}
```

- `abordagem`: `"ALGORITMO"` ou `"IA"`.
- Nos dados da IA, os metadados da execução (modelo, versão, data, prompt, tentativa) ficam num arquivo de registro
  à parte, **não** dentro da resposta.

## Campos de cada achado

| Campo | Tipo | Obrigatório | Usado no matching | Descrição |
|---|---|---|---|---|
| `categoria` | enum | ✅ | ✅ | Uma das 8 categorias abaixo |
| `cwe` | inteiro | ✅ | — | CWE específico (ver tabela de categorias) |
| `owasp` | enum | ✅ | — | `A01`, `A02`, `A04`, `A05`, `A07` (derivado do CWE) |
| `arquivo` | string | ✅ | ✅ | Caminho **relativo à raiz do projeto**, com `/` como separador |
| `linha` | inteiro | ✅ | ✅ | Linha do **sink** (começa em 1). Tolerância de ±3 no matching |
| `severidade` | enum | ✅ | — | `CRITICA`, `ALTA`, `MEDIA`, `BAIXA` |
| `confianca` | enum | ✅ | — | `ALTA`, `MEDIA` |
| `origem` | objeto | Só nas categorias 1 a 6 | — | `{arquivo, linha}` de onde vem o dado do usuário (source). Serve para medir o rastreamento **entre arquivos** |
| `descricao` | string | ✅ | — | Uma frase curta explicando o achado |
| `recomendacao` | string | ✅ | — | Como corrigir |

Só `categoria`, `arquivo` e `linha` decidem VP/FP/FN. Os demais campos servem para o relatório, o score e as
análises secundárias (ex.: concordância de severidade entre algoritmo e IA; taxa de acerto da `origem` em fluxos entre arquivos).

## Categorias (lista fechada)

| `categoria` | CWEs aceitos | `owasp` |
|---|---|---|
| `SQL_INJECTION` | 89 | A05 |
| `XSS` | 79, 80 | A05 |
| `COMMAND_INJECTION` | 77, 78 | A05 |
| `CODE_INJECTION` | 94, 95 | A05 |
| `FILE_INCLUSION` | 98 | A05 |
| `PATH_TRAVERSAL` | 22, 23, 36 | A01 |
| `CREDENCIAL_HARDCODED` | 798, 259 → A07 · 260 → A02 · 321 → A04 | A07 / A02 / A04 |
| `CRIPTO_INSEGURA` | 327, 326, 916, 759, 329, 321 | A04 |

## Regras de saída

1. **Só as 8 categorias acima.** Nada fora do escopo é impresso: o algoritmo não detecta outras categorias, e a IA
   é instruída a não reportar outras.
2. Se mesmo assim a IA reportar algo fora da lista (categoria desconhecida), o script **descarta** o achado das
   métricas e o registra na tabela "fora do escopo".
3. Um achado por sink. Repetições são removidas antes da contagem (regra de duplicatas).
4. Projeto sem achados → `"achados": []`.
5. **Resposta da IA fora do formato** (JSON inválido ou campos obrigatórios faltando): até **2 novas tentativas**
   com o mesmo prompt. Se ainda falhar, a execução conta como `"achados": []` (todos os itens do gabarito viram FN),
   e a **taxa de falha de formato** é registrada como métrica secundária. *(Regra padrão, ajustável.)*

A validação deste formato (o que deixa uma resposta fora do formato, o tratamento de `origem: null`, de campos extras e
do JSON em bloco Markdown) está implementada em `Tcc\Evaluation\Output\OutputValidator`, com as regras detalhadas em
[metodologia-avaliacao.md](metodologia-avaliacao.md), seção 7.2. O mesmo validador vale para o algoritmo e para a IA.

## Fora do formato

- **Score de segurança** e **detector** (Psalm / PHPStan / regra própria) não entram neste JSON, porque a IA não os
  produz. O algoritmo os calcula e eles aparecem no relatório da interface e no banco.

## Recomendações

- **Algoritmo:** texto **pré-definido por categoria** (um texto fixo para cada uma das 8; na `CRIPTO_INSEGURA`, um
  por subgrupo, decidido em 26/10/2026). Textos em [escopo-vulnerabilidades.md](escopo-vulnerabilidades.md),
  "Recomendações pré-definidas" (código: `src/Recommendation.php`).
- **IA:** texto livre gerado por ela. Não entra nas métricas.
