"""Static, approximate impact index. No database connection or source snippets."""
import json
import re
import subprocess
from collections import defaultdict
from pathlib import Path
from schema_map import parse_migrations, render_schema
from qa_impact import load_catalog, route_slug, write_qa

IDENT = r"[A-Za-z_][A-Za-z_0-9]*"
# Optional database qualifier; capture the actual table, never the schema name.
PART = r"`?(" + IDENT + r")`?"
QUALIFIED = r"(?:" + PART + r"\s*\.\s*)?" + PART
SYSTEM_SCHEMAS = {"information_schema", "performance_schema", "mysql", "sys"}
TOKEN = re.compile(r"//[^\n]*|/\*.*?\*/|\#[^\n]*|'(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\"", re.S)
SQL = re.compile(r"\b(DELETE\s+FROM|INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE|FROM|JOIN)\s+"+QUALIFIED, re.I)
START = re.compile(r"^\s*(SELECT|INSERT|UPDATE|DELETE|REPLACE|WITH)\b", re.I)
FUNC = re.compile(r"\bfunction\s+("+IDENT+r")\s*\(")
ROUTE = re.compile(r"->(get|post|put|patch|delete)\(\s*(['\"])(/[A-Za-z0-9_/{}/.:-]*)\2\s*,\s*(?:static\s+)?function\s*\(", re.I)
CALL = re.compile(r"(?<![\w$>:])("+IDENT+r")\s*\(")
DDL = re.compile(r"\b(?:CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?|ALTER\s+TABLE\s+)"+QUALIFIED, re.I)
REF = re.compile(r"\bREFERENCES\s+"+QUALIFIED, re.I)
TRIGGER = re.compile(r"\bCREATE\s+(?:OR\s+REPLACE\s+)?TRIGGER\s+(?:IF\s+NOT\s+EXISTS\s+)?`?("+IDENT+r")`?\s+(BEFORE|AFTER)\s+(INSERT|UPDATE|DELETE)\s+ON\s+"+QUALIFIED, re.I)

def line(source, offset):
    return source.count("\n", 0, offset) + 1

def mask(source):
    return TOKEN.sub(lambda m: re.sub(r"[^\n]", " ", m.group()), source)

def block_end(masked, start):
    opening = masked.find("{", start)
    if opening < 0:
        return None
    depth = 0
    for m in re.finditer(r"[{}]", masked[opening:]):
        depth += 1 if m.group() == "{" else -1
        if depth == 0:
            return opening + m.start() + 1
    return None

def scan(source, tables=None):
    for token in TOKEN.finditer(source):
        value = token.group()
        if value[0] not in "'\"":
            continue
        value = value[1:-1]
        if not START.match(value):
            continue
        # Ignore literals inside SQL; only identifier candidates are exported.
        value = re.sub(r"'(?:''|\\.|[^'\\])*'", lambda m: re.sub(r"[^\n]", " ", m.group()), value)
        for m in SQL.finditer(value):
            op = " ".join(m.group(1).upper().split())
            qualifier, table = (m.group(2) or "").lower(), m.group(3).lower()
            if qualifier in SYSTEM_SCHEMAS or table in {"dual", "select", "set", "values"}:
                continue
            if op == "UPDATE" and (re.search(r"\b(?:FOR|KEY)\s*$", value[:m.start()], re.I) or
                                    re.search(r"\bON\s+DUPLICATE\s+KEY\s+UPDATE\b", value[:m.end()], re.I)):
                continue
            if tables is not None and table not in tables:
                continue
            kind = "R" if op in ("FROM", "JOIN") else "D" if op.startswith("DELETE") else "U" if op == "UPDATE" else "C/U" if op.startswith("REPLACE") or (op.startswith("INSERT") and re.search(r"\bON\s+DUPLICATE\s+KEY\s+UPDATE\b", value, re.I)) else "C"
            yield table, kind, line(source, token.start()+1+m.start()), token.start()

def schema(sources):
    tables, relations, triggers = set(), set(), set()
    for path, source in sources.items():
        source = re.sub(r"--[^\n]*|/\*.*?\*/", lambda m: re.sub(r"[^\n]", " ", m.group()), source, flags=re.S)
        for stmt in re.finditer(r"[^;]+", source):
            ddl = DDL.search(stmt.group())
            if ddl:
                table = ddl.group(2).lower()
                tables.add(table)
                for ref in REF.finditer(stmt.group()):
                    target = ref.group(2).lower()
                    tables.add(target)
                    relations.add((table, target, path, line(source, stmt.start()+ref.start())))
        for m in TRIGGER.finditer(source):
            tables.add(m.group(5).lower())
            triggers.add((m.group(5).lower(), m.group(1), m.group(2).upper(), m.group(3).upper(), path, line(source,m.start())))
    return tables, sorted(relations), sorted(triggers)

def build(php, migrations):
    tables, relations, triggers = schema(migrations)
    if not tables:
        raise ValueError("No versioned migration table candidates")
    funcs, routes, entries = defaultdict(list), [], []
    for path, source in sorted(php.items()):
        masked = mask(source)
        found = list(scan(source))
        tables.update(t for t, *_ in found)
        for table, op, ln, offset in found:
            entries.append((table,op,path,ln))
        def scope(start, end):
            return ([(t,o,path,n) for t,o,n,p in found if start <= p < end],
                    set(CALL.findall(masked[start:end])))
        for m in FUNC.finditer(masked):
            end = block_end(masked,m.end())
            if end is not None:
                funcs[m.group(1).lower()].append(scope(m.end(),end))
        for m in ROUTE.finditer(source):
            # Reject matches in comments or strings: the actual method call is code.
            if masked[m.start():m.start()+2] != "->":
                continue
            end = block_end(masked,m.end())
            if end is not None:
                routes.append((path,m.group(1).upper(),m.group(3),line(source,m.start()),scope(m.end(),end)))
    result = []
    for path, method, route, ln, (direct,calls) in routes:
        seen, indirect = set(), set()
        todo = list(calls)
        while todo:
            name = todo.pop().lower()
            if name in seen:
                continue
            seen.add(name)
            for hits, nested in funcs.get(name, []):
                indirect.update(hits)
                todo.extend(nested)
        result.append((path, method, route, ln, sorted(set(direct)), sorted(indirect-set(direct))))
    return tables, relations, triggers, sorted(set(entries)), result

def write_index(out, data, commit, schema_tables=None, schema_map=None):
    tables, relations, triggers, entries, routes = data
    schema_tables = tables if schema_tables is None else schema_tables
    schema_map = schema_map or {}
    tables = tables | set(schema_map)
    schema_tables = schema_tables | set(schema_map)
    by_table, by_file, reverse = defaultdict(list), defaultdict(list), defaultdict(set)
    def write(name, content):
        target = out / name
        target.parent.mkdir(parents=True,exist_ok=True)
        target.write_text(content,encoding="utf-8")
    header = "Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.\n\n"
    def md(rows):
        return "| Tabla | CRUD | Archivo | Línea |\n|---|---|---|---|\n"+"".join("| %s | %s | %s | %s |\n"%row for row in rows)
    for row in entries:
        by_table[row[0]].append(row)
        by_file[row[2]].append(row)
    links = []
    for path,method,route,ln,direct,indirect in routes:
        slug = route_slug(path, method, route, ln)
        filename = "procesos/"+slug+".md"
        links.append(f"- [{method} {route}]({filename}) — {path}:{ln}")
        for table,*_ in direct+indirect:
            reverse[table].add((method,route,filename))
        qa = "\nQA sugerido (no ejecutado): venta normal, pagos mixtos, inventario, series, caja, comisiones, reservas, garantías y rollback. Consultar documentación QA vigente.\n" if method=="POST" and route=="/sales" else ""
        write(filename,f"# {method} {route}\n\n{path}:{ln}\n\n"+header+"## Directo\n\n"+md(direct)+"\n## Funciones llamadas (aproximación transitiva)\n\n"+md(indirect)+qa)
        if method=="POST" and route=="/sales" and path=="backend/public/index.php":
            write("procesos/venta.md",f"# Venta POS\n\n[POST /sales]({slug}.md)\n\n"+header+"## Directo\n\n"+md(direct)+"\n## Indirecto\n\n"+md(indirect)+qa)
    for table in sorted(tables):
        rel = [r for r in relations if table in r[:2]]
        trg = [r for r in triggers if table==r[0]]
        write("tablas/"+table+".md","# "+table+"\n\n"+header+("Origen: migraciones versionadas (declaración o referencia).\n\n" if table in schema_tables else "Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.\n\n")+md(by_table[table])+"\n## Rutas candidatas\n\n"+"".join(f"- [{m} {r}](../{f})\n" for m,r,f in sorted(reverse[table]))+"\n## Relaciones históricas de migraciones\n\n"+"".join(f"- {a} → {b} ({p}:{n})\n" for a,b,p,n in rel)+"\n## Triggers declarados\n\n"+"".join(f"- {t} {when} {op} ({p}:{n})\n" for _,t,when,op,p,n in trg)+render_schema(schema_map.get(table, [])))
    for path, rows in by_file.items():
        write("archivos/"+path+".md","# "+path+"\n\n"+header+md(rows))
    write("README.md","# Índice de impacto\n\n"+header+"No es esquema vigente ni analizador SQL/PHP completo: omite SQL dinámico, SQL fragmentado, funciones dinámicas, cascadas y triggers ejecutados. Las tablas sin evidencia de migración son candidatos SQL (pueden ser alias/CTE). Las rutas pueden compartir nombres; comprobar archivo/línea y commit.\n\n## Procesos\n\n"+"\n".join(links)+"\n\n## Tablas\n\n"+"\n".join(f"- [{t}](tablas/{t}.md)" for t in sorted(tables))+"\n")
    write("matriz-crud.md",header+md(entries))
    write("SOURCE_COMMIT.txt",commit+"\n")
    write("summary.json",json.dumps(dict(schema_candidates=len(schema_tables),sql_only_candidates=len(tables-schema_tables),total_candidates=len(tables),indexed_tables=sum(bool(v) for v in by_table.values()),indexed_files=len(by_file),routes=len(routes),foreign_key_candidates=len(relations),trigger_candidates=len(triggers), schema_map_tables=len(schema_map), schema_map_declarations=sum(map(len, schema_map.values()))),indent=2)+"\n")

def main():
    paths = subprocess.check_output(["git","ls-files","-z"],text=True).split("\0")
    # Only tracked, numbered migrations and application PHP; never dumps, config or fixtures.
    migrations = {p:Path(p).read_text(encoding="utf-8") for p in paths if re.fullmatch(r"database/\d{3}[a-zA-Z]?_[A-Za-z0-9_-]+\.sql",p) and not re.search(r"dump|backup|fixture|sample|seed",p,re.I)}
    php = {p:Path(p).read_text(encoding="utf-8") for p in paths if re.fullmatch(r"backend/(?:private|public)/[A-Za-z0-9_-]+\.php",p) and not re.search(r"config|secret|credential|password|\.env",p,re.I)}
    out = Path("database-impact-output")
    if out.exists():
        raise RuntimeError("Use a fresh output directory")
    data = build(php, migrations)
    schema_map = parse_migrations(migrations)
    write_index(out, data, subprocess.check_output(["git","rev-parse","HEAD"],text=True).strip(), schema(migrations)[0], schema_map)
    stats = write_qa(out, load_catalog(), data, schema_map, set(paths))
    summary = json.loads((out/"summary.json").read_text())
    summary["qa_impact"] = stats
    (out/"summary.json").write_text(json.dumps(summary, indent=2)+"\n", encoding="utf-8")
    with (out/"README.md").open("a", encoding="utf-8") as f:
        f.write("\n## QA Impact\n\n[Consultar candidatos y brechas](qa/README.md). No implica pruebas ejecutadas.\n")
    print((out/"summary.json").read_text())

if __name__ == "__main__":
    main()


