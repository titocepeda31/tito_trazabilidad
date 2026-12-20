"""Conservative SQL candidate index. Never executes SQL or emits source snippets."""
import re
import json
import subprocess
from pathlib import Path
from collections import defaultdict

SQL = re.compile(r'\b(FROM|JOIN|INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE|DELETE\s+FROM)\s+`?([a-zA-Z_][a-zA-Z_0-9]*)`?\b', re.I)

def scan(source, tables):
    for m in SQL.finditer(source):
        op, table = m.group(1).upper(), m.group(2).lower()
        if table not in tables:
            continue
        kind = 'R' if op in ('FROM', 'JOIN') else 'D' if op.startswith('DELETE') else 'U' if op == 'UPDATE' else 'C/U' if op.startswith('REPLACE') else 'C'
        yield table, kind, source.count('\n', 0, m.start()) + 1

def main():
    paths = subprocess.check_output(['git','ls-files','database/*.sql','backend/private/*.php','backend/public/*.php'], text=True).splitlines()
    tables = set()
    for name in paths:
        if name.startswith('database/'):
            tables.update(t.lower() for t in re.findall(r'\bCREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)', Path(name).read_text(), re.I))
    if not tables:
        raise RuntimeError('No tables found in versioned migrations')
    out = Path('database-impact-output')
    out.mkdir(exist_ok=True)
    by_table = defaultdict(list)
    by_file = defaultdict(list)
    for name in paths:
        if not name.endswith('.php') or not name.startswith(('backend/private/','backend/public/')):
            continue
        for table, kind, line in scan(Path(name).read_text(), tables):
            entry = dict(table=table, operation=kind, file=name, line=line)
            by_table[table].append(entry)
            by_file[name].append(entry)
    for label, groups in [('tables', by_table), ('files', by_file)]:
        for key, entries in sorted(groups.items()):
            target = out / label / (key + '.md')
            target.parent.mkdir(parents=True, exist_ok=True)
            target.write_text('# '+key+'\n\nStatic candidates, not runtime proof.\n\n| Table | CRUD | File | Line |\n|---|---|---|---|\n' + ''.join('| {table} | {operation} | {file} | {line} |\n'.format(**e) for e in entries))
    (out/'SOURCE_COMMIT.txt').write_text(subprocess.check_output(['git','rev-parse','HEAD'],text=True))
    (out/'summary.json').write_text(json.dumps({'schema_tables':len(tables),'indexed_tables':len(by_table),'indexed_files':len(by_file)},indent=2)+'\n')

if __name__ == '__main__':
    main()
