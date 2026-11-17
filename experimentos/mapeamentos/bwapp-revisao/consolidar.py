import json, re, glob, os, sys

REPO = "/home/joaoh/php-owasp-vuln-scanner-tcc"
REV = f"{REPO}/experimentos/mapeamentos/bwapp-revisao"
mapping = json.load(open(f"{REPO}/experimentos/mapeamentos/bwapp.json"))
pages = mapping["paginas_renomeadas"]
funcs = mapping["funcoes_renomeadas"]
varsmap = mapping["variaveis_renomeadas"]

parts = {}
for f in sorted(glob.glob(f"{REV}/*.json")):
    parts[os.path.basename(f)] = json.load(open(f))

# Decisões registradas no CLAUDE.md: item -> caso seguro ou fora.
def key(a, l, c=None): return (a, int(l), c)
TO_SAFE = {
    key("unrestricted_file_upload.php", 34): "O PHP aplica basename ao $_FILES['name']: não há travessia de diretório.",
    key("unrestricted_file_upload.php", 45): "Idem: basename aplicado pelo PHP ao $_FILES['name'].",
    key("unrestricted_file_upload.php", 58): "Idem: basename aplicado pelo PHP ao $_FILES['name'].",
    key("unrestricted_file_upload.php", 66): "Idem: basename aplicado pelo PHP ao $_FILES['name'].",
    key("functions_external.php", 304): "O nome vem de $_FILES['name'], ao qual o PHP aplica basename: não há travessia.",
    key("functions_external.php", 382): "Idem: $_FILES['name'] com basename aplicado pelo PHP.",
    key("directory_traversal_1.php", 144, "XSS"): "XSS só alcançado se is_file() aceitar o caminho do usuário: um caminho com marcação HTML não existe no disco.",
    key("directory_traversal_2.php", 151, "XSS"): "XSS só alcançado se file_exists() aceitar o caminho do usuário: um caminho com marcação HTML não existe no disco.",
}
TO_OUT = {
    key("soap/class.soap_server.php", 300): "Cópia avulsa da classe que nenhum arquivo carrega: código nunca executado.",
}

items, safe, out, doubts, seen = [], [], [], [], {}
for name, p in parts.items():
    for v in p["vulnerabilidades"]:
        k = key(v["arquivo"], v["linha"])
        kc = key(v["arquivo"], v["linha"], v["categoria"])
        if kc in TO_SAFE:
            safe.append({"arquivo": v["arquivo"], "linha": int(v["linha"]), "categoria": v["categoria"], "motivo": TO_SAFE[kc]})
            continue
        if k in TO_SAFE:
            safe.append({"arquivo": v["arquivo"], "linha": int(v["linha"]), "categoria": v["categoria"], "motivo": TO_SAFE[k]})
            continue
        if k in TO_OUT:
            out.append((v["arquivo"], v["linha"], TO_OUT[k]))
            continue
        dk = (v["arquivo"], int(v["linha"]), v["categoria"])
        if dk in seen:
            print("DUPLICADO:", dk, "em", name, "e", seen[dk]); continue
        seen[dk] = name
        items.append(v)
    for c in p["casos_seguros"]:
        safe.append({"arquivo": c["arquivo"], "linha": int(c["linha"]), "categoria": c["categoria"], "motivo": c.get("motivo", "")})
    for d in p.get("duvidas", []):
        doubts.append((name, d))

# A API mysql_* foi portada para mysqli_* na mesma linha pelo prepare-bwapp (passo 6, como no SARD): as páginas que a
# usavam rodam no alvo 7.4+ e foram revisadas de novo em porte-mysqli.json. As observações dos revisores que citam a
# API removida são trocadas abaixo.
OBS_OVERRIDE = {
    key("hpp-2.php", 189): "$_GET['name'] (L30) passa por hpp() (L46), que no nível 0 (e default) chama no_check (functions_external.php L19, identidade) e é impresso no href sem aspas do link Vote (laço sobre os resultados de mysqli_fetch_array); nos níveis 1 e 2 urlencode (protege).",
    key("xss_href-2.php", 189): "$_GET['name'] (L30) passado por hpp() (L46: nível 0 no_check de functions_external.php; níveis 1 e 2 urlencode) e impresso sem aspas no href do link Vote (laço sobre mysqli_fetch_array). Nível 0 vulnerável (ex.: name=x><script>...).",
}
for v in items:
    if key(v["arquivo"], v["linha"]) in OBS_OVERRIDE:
        v["observacao"] = OBS_OVERRIDE[key(v["arquivo"], v["linha"])]

# Conversão dos nomes originais para os neutralizados (caminhos e textos).
def conv_path(a): return pages.get(a, a)
names = sorted(list(pages) + list(funcs) + list(varsmap), key=len, reverse=True)
allmap = {**pages, **funcs, **varsmap}
pat = re.compile(r"(?<![A-Za-z0-9_])(" + "|".join(re.escape(n) for n in names) + r")(?![A-Za-z0-9_\-])")
def conv_text(t): return pat.sub(lambda m: allmap[m.group(1)], t or "")

order = {"SQL_INJECTION": 1, "XSS": 2, "COMMAND_INJECTION": 3, "CODE_INJECTION": 4, "FILE_INCLUSION": 5,
         "PATH_TRAVERSAL": 6, "CREDENCIAL_HARDCODED": 7, "CRIPTO_INSEGURA": 8}
items.sort(key=lambda v: (order[v["categoria"]], conv_path(v["arquivo"]), int(v["linha"])))
vulns = []
for i, v in enumerate(items, 1):
    o = v.get("origem")
    item = {"id": f"V{i}", "categoria": v["categoria"], "cwe": int(v["cwe"]), "arquivo": conv_path(v["arquivo"]),
            "linha": int(v["linha"]), "entre_arquivos": bool(v.get("entre_arquivos", False))}
    if v["categoria"] not in ("CREDENCIAL_HARDCODED", "CRIPTO_INSEGURA"):
        item["origem"] = {"arquivo": conv_path(o["arquivo"]), "linha": int(o["linha"])} if o else None
    item["observacao"] = conv_text(v.get("observacao", ""))
    vulns.append(item)
for c in safe:
    c["arquivo"] = conv_path(c["arquivo"]); c["motivo"] = conv_text(c["motivo"])
item_keys = {(v["arquivo"], v["linha"], v["categoria"]) for v in vulns}
safe_unique, sk = [], set()
for c in sorted(safe, key=lambda c: (c["arquivo"], c["linha"], c["categoria"])):
    k = (c["arquivo"], c["linha"], c["categoria"])
    if k in sk or k in item_keys: continue
    sk.add(k); safe_unique.append(c)

obs = [
    "Fonte: bWAPP 2.2 (MME BVBA, CC BY-NC-ND 4.0) via github.com/raesene/bWAPP, commit 53bcfdd59c02dcfdbf79e218f0a99c54ff42d799, pasta app/, projeto inteiro (199 arquivos). Cópia neutralizada gerada por php bin/prepare-bwapp (não versionada por causa da licença); mapeamento em experimentos/mapeamentos/bwapp.json.",
    "Revisão do gabarito em seis partes por categoria (experimentos/mapeamentos/bwapp-revisao/, caminhos originais), consolidada com as decisões registradas no CLAUDE.md.",
    "A API mysql_* (removida no PHP 7.0, fora do alvo 7.4+) foi portada para mysqli_* na mesma linha (prepare-bwapp, passo 6; porte_mysqli no mapeamento), a mesma adaptação feita nos casos do SARD. As consultas e sanitizações não mudaram.",
    "Cópias avulsas soap/class.*.php não são carregadas por nenhum arquivo (código nunca executado). Respostas XML/JSON não contam como XSS (regra do Mutillidae). Cabeçalho Host (HTTP_HOST) é fonte, como no escopo.",
] + [f"Fora do escopo: {conv_path(a)}:{l}: {conv_text(m)}" for a, l, m in out]

gab = {"projeto": "bwapp", "fonte": "bWAPP", "versao_gabarito": 1, "metricas": {}, "observacoes": obs,
       "vulnerabilidades": vulns, "casos_seguros": safe_unique}
json.dump(gab, open(f"{REPO}/experimentos/gabaritos/bwapp.json", "w"), ensure_ascii=False, indent=2)
from collections import Counter
print("--- itens:", len(vulns), dict(Counter(v["categoria"] for v in vulns)))
print("--- entre arquivos:", sum(v["entre_arquivos"] for v in vulns), "| casos seguros:", len(safe_unique))
print("--- dúvidas registradas pelos revisores:", len(doubts))
