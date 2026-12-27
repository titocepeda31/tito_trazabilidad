"""Historical DDL declarations, never an executed or reconstructed live schema."""
import re
from collections import defaultdict

TOKEN = re.compile(r"--(?=\s|$)[^\n]*|\#[^\n]*|/\*.*?\*/|"
                   r"'(?:''|\\.|[^'\\])*'|\"(?:\"\"|\\.|[^\"\\])*\"|"
                   r"`(?:``|[^`])*`|[A-Za-z_][A-Za-z0-9_]*|\d+|[^\s]", re.S)
IDENT = re.compile(r"[A-Za-z_][A-Za-z0-9_]*\Z")
TYPES = set("BIGINT INT INTEGER TINYINT SMALLINT MEDIUMINT DECIMAL NUMERIC FLOAT DOUBLE REAL BIT BOOL BOOLEAN CHAR VARCHAR BINARY VARBINARY TINYTEXT TEXT MEDIUMTEXT LONGTEXT TINYBLOB BLOB MEDIUMBLOB LONGBLOB DATE DATETIME TIMESTAMP TIME YEAR ENUM SET JSON GEOMETRY POINT".split())


def tokens(source):
    return [(m.group(), m.start()) for m in TOKEN.finditer(source)
            if not m.group().startswith(("--", "#", "/*"))]


def ident(word):
    word = word.strip("`")
    return word.lower() if IDENT.fullmatch(word) else None


def qualified(words, i):
    if i >= len(words) or not ident(words[i]):
        return None, i
    name = ident(words[i])
    if i + 2 < len(words) and words[i + 1] == "." and ident(words[i + 2]):
        return ident(words[i + 2]), i + 3
    return name, i + 1


def split_parts(items, delimiter):
    """Split only at depth zero; literals are indivisible tokens."""
    depth, part = 0, []
    for item in items:
        t = item[0]
        if t == delimiter and depth == 0:
            if part:
                yield part
            part = []
            continue
        depth += (t == "(") - (t == ")")
        part.append(item)
    if part:
        yield part


def enclosed(words, i):
    if i >= len(words) or words[i] != "(":
        return [], i
    depth = 0
    for j in range(i, len(words)):
        depth += (words[j] == "(") - (words[j] == ")")
        if depth == 0:
            return words[i + 1:j], j + 1
    return [], i


def columns(words, i):
    inside, end = enclosed(words, i)
    names = []
    for part in split_parts([(t, 0) for t in inside], ","):
        name = ident(part[0][0])
        if not name:
            return [], end
        names.append(name)
    return names, end


def declaration(part, action):
    words = [t for t, _ in part]
    up = [t.upper() for t in words]
    if not words:
        return []
    if up[0] in ("COLUMN",):
        words, up = words[1:], up[1:]
    if up[:3] == ["IF", "NOT", "EXISTS"]:
        words, up = words[3:], up[3:]
    elif up[:2] == ["IF", "EXISTS"]:
        words, up = words[2:], up[2:]
    if not words:
        return []
    name = None
    if up[0] == "CONSTRAINT" and len(words) > 2:
        name = ident(words[1])
        words, up = words[2:], up[2:]
    kind = up[0]
    if kind in ("PRIMARY", "UNIQUE", "KEY", "INDEX", "FOREIGN", "CHECK", "FULLTEXT", "SPATIAL"):
        i = 1
        if kind in ("PRIMARY", "FOREIGN", "UNIQUE", "FULLTEXT", "SPATIAL") and i < len(up) and up[i] in ("KEY", "INDEX"):
            i += 1
        if i < len(words) and words[i] != "(" and ident(words[i]):
            name = name or ident(words[i])
            i += 1
        cols, end = columns(words, i) if kind != "CHECK" else ([], i)
        detail = ("(" + ", ".join(cols) + ")") if cols else ""
        if kind == "FOREIGN" and "REFERENCES" in up:
            ref_index = up.index("REFERENCES") + 1
            target, k = qualified(words, ref_index)
            refs, _ = columns(words, k)
            if target:
                detail += " → " + target + "(" + ", ".join(refs) + ")"
        if kind == "CHECK":
            detail = "expresión omitida; consultar migración"
        return [(action, kind, name or ("primary" if kind == "PRIMARY" else "sin nombre"), detail)]
    if action == "DROP":
        name = ident(words[0])
        return [(action, "COLUMN", name, "")] if name and len(words) == 1 else []
    if action == "RENAME" and len(words) >= 3 and up[1] == "TO":
        a, b = ident(words[0]), ident(words[2])
        return [(action, "COLUMN", a, "→ " + b)] if a and b else []
    old = None
    if action == "CHANGE" and len(words) > 2:
        old = ident(words[0])
        words, up = words[1:], up[1:]
    name = ident(words[0])
    if not name or len(words) < 2 or up[1] not in TYPES:
        return []
    typ = up[1]
    i = 2
    if up[1] == "DOUBLE" and up[2:3] == ["PRECISION"]:
        typ += " PRECISION"
        i += 1
    if i < len(words) and words[i] == "(":
        args, i = enclosed(words, i)
        if args and all(re.fullmatch(r"\d+|,", t) for t in args):
            typ += "(" + "".join(args) + ")"
        elif args:
            typ += "(valores omitidos)"
    if up[i:i+1] == ["UNSIGNED"]:
        typ += " UNSIGNED"
        i += 1
    # Only top-level attributes, no literal defaults or CHECK expressions.
    attrs = []
    depth = 0
    for t in up[i:]:
        depth += (t == "(") - (t == ")")
        if depth == 0:
            attrs.append(t)
    text = " ".join(attrs)
    flags = ["NOT NULL" if "NOT NULL" in text else "NULL" if "NULL" in attrs and "DEFAULT NULL" not in text else "nulabilidad no explícita"]
    for marker, label in [("DEFAULT", "DEFAULT declarado"), ("AUTO_INCREMENT", "AUTO_INCREMENT"), ("GENERATED", "GENERATED"), ("CHECK", "CHECK declarado")]:
        if marker in attrs:
            flags.append(label)
    result = [(action, "COLUMN", name, typ + "; " + "; ".join(flags) + (f"; antes: {old}" if old else ""))]
    if "PRIMARY KEY" in text:
        result.append((action, "PRIMARY", "primary", f"({name})"))
    if "UNIQUE" in attrs:
        result.append((action, "UNIQUE", name, f"({name})"))
    if "REFERENCES" in up[i:]:
        target, k = qualified(words, up.index("REFERENCES", i) + 1)
        refs, _ = columns(words, k)
        if target:
            result.append((action, "FOREIGN", "sin nombre", f"({name}) → {target}({', '.join(refs)})"))
    return result


def parse_migrations(migrations):
    result = defaultdict(list)
    for path, source in sorted(migrations.items()):
        def record(statement, conditional=False, literal_offset=0):
            words = [t for t, _ in statement]
            up = [t.upper() for t in words]
            if len(words) < 3:
                return
            mode = up[0]
            # Standalone index declarations, including conditional DDL.
            index_pos = 2 if up[1] in ("UNIQUE", "FULLTEXT", "SPATIAL") else 1
            if mode in ("CREATE", "DROP") and up[index_pos:index_pos+1] == ["INDEX"]:
                j = index_pos + 1
                if up[j:j+3] == ["IF", "NOT", "EXISTS"]:
                    j += 3
                    conditional = True
                elif up[j:j+2] == ["IF", "EXISTS"]:
                    j += 2
                    conditional = True
                if j + 2 >= len(up) or up[j+1] != "ON":
                    return
                name = ident(words[j])
                table, end = qualified(words, j+2)
                cols, _ = columns(words, end)
                if name and table:
                    line = source.count("\n", 0, literal_offset + statement[0][1]) + 1
                    result[table].append((mode, up[1] if index_pos == 2 else "INDEX", name, "(" + ", ".join(cols) + ")" if cols else "", path, line, "condicional/candidato" if conditional else "declarado"))
                return
            if mode not in ("CREATE", "ALTER", "DROP") or up[1] != "TABLE":
                return
            i = 2
            if up[i:i+3] == ["IF", "NOT", "EXISTS"]:
                i += 3
                conditional = True
            elif up[i:i+2] == ["IF", "EXISTS"]:
                i += 2
                conditional = True
            table, i = qualified(words, i)
            if not table:
                return
            if mode == "DROP":
                parts = [statement[:1]]
            elif mode == "CREATE":
                _, end = enclosed(words, i)
                if end == i:
                    return
                parts = split_parts(statement[i+1:end-1], ",")
            else:
                parts = split_parts(statement[i:], ",")
            for part in parts:
                action = mode
                original_offset = part[0][1]
                if mode == "ALTER":
                    action = part[0][0].upper()
                    if action not in ("ADD", "MODIFY", "CHANGE", "DROP", "RENAME"):
                        continue
                    part = part[1:]
                part_words = [t.upper() for t, _ in part]
                part_conditional = conditional or part_words[:2] == ["IF", "EXISTS"] or "IF" in part_words[:4] and "EXISTS" in part_words[:4]
                events = [("DROP", "TABLE", table, "")] if mode == "DROP" else declaration(part, action)
                for operation, kind, name, detail in events:
                    line = source.count("\n", 0, literal_offset + original_offset) + 1
                    result[table].append((operation, kind, name, detail, path, line, "condicional/candidato" if part_conditional else "declarado"))
        for statement in split_parts(tokens(source), ";"):
            record(statement)
            # Treat complete DDL literals (e.g. conditional PREPARE) as candidates,
            # never execute them. Ignore strings containing other statements.
            for token, offset in statement:
                if token.startswith("'") and re.match(r"'\s*(?:(?:ALTER|CREATE|DROP)\s+TABLE|(?:CREATE|DROP)\s+(?:(?:UNIQUE|FULLTEXT|SPATIAL)\s+)?INDEX)\b", token, re.I):
                    record(tokens(token[1:-1].replace("''", "'")), True, offset + 1)
    return dict(result)


def render_schema(rows):
    head = "\n## Schema Map — historial de declaraciones\n\n"
    head += "No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.\n\n"
    if not rows:
        return head + "Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.\n"
    return head + "| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |\n|---|---|---|---|---|---|---|\n" + "".join("| %s | %s | %s | %s | %s | %s | %s |\n" % row for row in rows)
