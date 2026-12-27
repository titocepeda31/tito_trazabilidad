"""Regression candidates from versioned QA metadata and static database impact."""
import json
import re
from collections import defaultdict
from pathlib import Path

CATALOG = Path("docs/qa-impact-cases.json")
LIMITATION = ("Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. "
              "Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. "
              "P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.")

def load_catalog(path=CATALOG):
    catalog = json.loads(path.read_text(encoding="utf-8"))
    ids = set()
    for case in catalog["cases"]:
        if case["id"] in ids or not re.fullmatch(r"[A-Z0-9-]+", case["id"]):
            raise ValueError("Identificador QA inválido o duplicado")
        ids.add(case["id"])
        if case["priority"] not in {"P0", "P1", "UI", "sandbox"} or not any(
            case.get(k) for k in ("routes", "tables", "files", "module_files")
        ):
            raise ValueError("Caso QA sin clasificación o referencias")
    if not ids:
        raise ValueError("Catálogo QA vacío")
    return catalog

def route_key(route):
    # Do not conflate /sales with /sales/other. Parameter names are immaterial.
    return re.sub(r"\{[^{}]+\}", "{}", route.rstrip("/") or "/")

def route_matches(reference, method, route):
    parts = reference.split(maxsplit=1)
    if len(parts) == 2 and parts[0] in {"GET", "POST", "PUT", "PATCH", "DELETE"}:
        return parts[0] == method and route_key(parts[1]) == route_key(route)
    return route_key(reference) == route_key(route)

def route_slug(path, method, route, line):
    return Path(path).stem + "-" + method.lower() + "-" + re.sub(
        r"[^a-zA-Z0-9]+", "-", route).strip("-") + "-" + str(line)

def build_qa(catalog, data, schema_map, tracked_paths=None):
    tables, _, _, entries, routes = data
    tables = set(tables) | set(schema_map)
    cases = {c["id"]: c for c in catalog["cases"]}
    direct_table = defaultdict(set)
    direct_file = defaultdict(dict)
    for cid, c in cases.items():
        for table in c["tables"]:
            direct_table[table].add(cid)
        for p in c["files"]:
            direct_file[p].setdefault(cid, set()).add("archivo matriz QA")
        for p in c.get("module_files", []):
            direct_file[p].setdefault(cid, set()).add("módulo PROJECT_MAP (orientativo)")
    by_table = defaultdict(lambda: defaultdict(set))
    by_file = defaultdict(lambda: defaultdict(set))
    file_tables = defaultdict(set)
    for table, _, path, _ in entries:
        file_tables[path].add(table)
    for table, declarations in schema_map.items():
        for decl in declarations:
            file_tables[decl[4]].add(table)
    for table in sorted(tables):
        by_table[table]
        for cid in direct_table[table]:
            by_table[table][cid].add("tabla matriz QA")
    for path, ids in direct_file.items():
        if tracked_paths is not None and path not in tracked_paths:
            continue
        for cid, reasons in ids.items():
            by_file[path][cid].update(reasons)
    for path, ts in file_tables.items():
        by_file[path]
        for table in ts:
            for cid in direct_table[table]:
                by_file[path][cid].add("tabla candidata: " + table)
    by_route = {}
    for path, method, route, line, direct, indirect in routes:
        slug = route_slug(path, method, route, line)
        related = {row[0] for row in direct + indirect}
        files = {path} | {row[2] for row in direct + indirect}
        found = defaultdict(set)
        for cid, c in cases.items():
            if any(route_matches(ref, method, route) for ref in c["routes"]):
                found[cid].add("ruta matriz QA")
            for t in related.intersection(c["tables"]):
                found[cid].add("tabla candidata: " + t)
            for f in files.intersection(c["files"]):
                found[cid].add("archivo matriz QA: " + f)
        by_route[slug] = {"method": method, "route": route, "file": path,
                          "line": line, "cases": found}
        # Only propagate explicit route references, not inferred matches recursively.
        for cid, reasons in found.items():
            if "ruta matriz QA" not in reasons:
                continue
            for f in files:
                by_file[f][cid].add("ruta candidata: " + method + " " + route)
            for t in related:
                by_table[t][cid].add("ruta candidata: " + method + " " + route)
    # Include tracked app files without recognized relations as explicit gaps.
    if tracked_paths is not None:
        for path in tracked_paths:
            if re.fullmatch(r"src/.+\.(?:jsx?|tsx?|css)", path) or re.fullmatch(
                r"backend/(?:private|public)/[A-Za-z0-9_-]+\.php", path
            ):
                if not re.search(r"config|secret|credential|password|\.env", path, re.I):
                    by_file[path]
    return cases, by_table, by_file, by_route

def write_qa(out, catalog, data, schema_map, tracked_paths=None):
    cases, tables, files, routes = build_qa(catalog, data, schema_map, tracked_paths)
    root = out / "qa"
    root.mkdir(parents=True, exist_ok=False)
    def write(name, body):
        target = root / name
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_text(body, encoding="utf-8")
    def esc(s):
        return str(s).replace("|", "\\|").replace("\n", " ")
    def render(title, matches):
        rows = ["# " + title, "", LIMITATION, "",
                "| Caso | Prioridad | Grupo | Motivo |", "|---|---|---|---|"]
        for cid, reasons in sorted(matches.items(), key=lambda item: (
            {"P0": 0, "sandbox": 1, "P1": 2, "UI": 3}[cases[item[0]]["priority"]], item[0])):
            c = cases[cid]
            rows.append("| " + " | ".join(map(esc, (cid, c["priority"], c["group"],
                                                      "; ".join(sorted(reasons))))) + " |")
        if not matches:
            rows += ["", "Sin casos asociados: revisión manual obligatoria."]
        return "\n".join(rows) + "\n"
    groups = {"tablas": tables, "archivos": files,
              "procesos": {k: v["cases"] for k, v in routes.items()}}
    catalog_rows = ["# Catálogo QA (referencia, sin estados de ejecución)", "", LIMITATION, "",
                    "Fuente: " + catalog["source"]["ref"] + "/" + catalog["source"]["path"],
                    "Blob: " + catalog["source"]["blob_sha"], ""]
    for cid, c in sorted(cases.items()):
        catalog_rows += ["## " + cid + " — " + c["group"], "", c["priority"] + ": " + c["expected"], ""]
    write("casos.md", "\n".join(catalog_rows))
    overview = ["# QA Impact", "", LIMITATION, "", "[Catálogo](casos.md)", ""]
    stats = {"catalog_cases": len(cases)}
    linked = set()
    for group, values in groups.items():
        overview += ["## " + group, ""]
        for key, matches in sorted(values.items()):
            linked.update(matches)
            path = group + "/" + key + ".md"
            title = (routes[key]["method"] + " " + routes[key]["route"]
                     if group == "procesos" else key)
            write(path, render(title, matches))
            overview.append(f"- [{title}]({path}) — {len(matches)} candidatos"
                            + ("; sin cobertura detectada" if not matches else ""))
        stats[group] = len(values)
        stats[group + "_without_candidates"] = sum(not v for v in values.values())
        overview.append("")
    unlinked = sorted(set(cases) - linked)
    stats["unlinked_cases"] = len(unlinked)
    overview += ["## Casos sin asociación", ""] + ["- " + cid for cid in unlinked]
    if not unlinked:
        overview += ["Ninguno."]
    if tracked_paths is not None:
        missing = sorted({p for c in cases.values() for p in c["files"] + c.get("module_files", [])
                          if p not in tracked_paths})
        stats["catalog_missing_files"] = len(missing)
        overview += ["", "## Referencias a archivos no encontrados", ""] + ["- " + p for p in missing]
    write("README.md", "\n".join(overview) + "\n")
    write("summary.json", json.dumps(stats, indent=2) + "\n")
    return stats
