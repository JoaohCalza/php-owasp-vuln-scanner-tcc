-- Cria as tabelas do banco: "analises" (uma por projeto enviado, com score, métricas e JSON completo)
-- e "achados" (uma linha por vulnerabilidade, para filtros e relatórios na interface).
-- Executado automaticamente pelo container do PostgreSQL na primeira inicialização.
-- Sem usuários (uso aberto). Dados dos experimentos ficam em arquivos (experimentos/), não aqui.

CREATE TABLE analises (
    id                   SERIAL PRIMARY KEY,
    nome_projeto         VARCHAR(255) NOT NULL,
    criado_em            TIMESTAMP    NOT NULL DEFAULT NOW(),
    status               VARCHAR(10)  NOT NULL DEFAULT 'SUCESSO', -- SUCESSO | ERRO
    mensagem_erro        TEXT,                                    -- preenchida quando status = ERRO
    duracao_ms           INTEGER,
    score                NUMERIC(5, 2),

    -- Métricas do projeto (relatório e análise de degradação por tamanho/complexidade)
    total_arquivos       INTEGER,
    total_linhas         INTEGER,
    fluxos_entre_arquivos INTEGER,

    versoes_ferramentas  JSONB,                                   -- ex.: {"psalm": "6.x", "phpstan": "2.x"}
    saida_psalm          JSONB,                                   -- saída bruta, para auditoria/depuração
    saida_phpstan        JSONB,
    resultado            JSON                                     -- saída final do algoritmo (docs/formato-saida.md); JSON e não JSONB para manter a ordem das chaves
);

CREATE TABLE achados (
    id             SERIAL PRIMARY KEY,
    analise_id     INTEGER      NOT NULL REFERENCES analises (id) ON DELETE CASCADE,
    categoria      VARCHAR(30)  NOT NULL,
    cwe            INTEGER      NOT NULL,
    owasp          CHAR(3)      NOT NULL,
    arquivo        TEXT         NOT NULL,
    linha          INTEGER      NOT NULL,
    severidade     VARCHAR(10)  NOT NULL,
    confianca      VARCHAR(10)  NOT NULL,
    detector       VARCHAR(20)  NOT NULL,                         -- PSALM | PHPSTAN | REGRA_PROPRIA
    origem_arquivo TEXT,
    origem_linha   INTEGER,
    descricao      TEXT         NOT NULL,
    recomendacao   TEXT         NOT NULL
);

CREATE INDEX idx_achados_analise ON achados (analise_id);
