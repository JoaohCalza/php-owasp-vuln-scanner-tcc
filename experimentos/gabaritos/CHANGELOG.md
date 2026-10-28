# Alterações no gabarito depois do congelamento

O gabarito é congelado pela tag `gabarito-v1`, criada pelo usuário antes de rodar o algoritmo ou a IA. Depois disso, só
se corrige **erro comprovado**, e a correção vale igualmente para as duas abordagens
([docs/metodologia-avaliacao.md](../../docs/metodologia-avaliacao.md), seção 6). Para cada correção:

1. altere o gabarito e suba o `versao_gabarito` do projeto;
2. se o código do projeto mudou, rode de novo `php bin/project-stats ... --gravar`;
3. rode `php bin/validate-ground-truth`;
4. registre a correção abaixo (a mais recente primeiro) e recalcule as métricas com um rótulo novo.

| Data | Projeto | Versão | Itens | Motivo |
|---|---|---|---|---|
