"""Generate bounded file-level adjacency from Graphify node-link JSON."""
import json
import re
import sys
from collections import defaultdict, Counter
from pathlib import Path

graph = json.loads(Path(sys.argv[1]).read_text())
out = Path(sys.argv[2])
revision = sys.argv[3]
assert re.fullmatch(r"[0-9a-f]{40}", revision)
def safe_path(value):
    return isinstance(value, str) and re.fullmatch(r"(?:src|backend)/[A-Za-z0-9_./-]+", value) and all(p not in ("", ".", "..") for p in value.split("/"))
nodes = {n["id"]: n["source_file"] for n in graph["nodes"] if safe_path(n.get("source_file"))}
edges = graph.get("links", graph.get("edges"))
if not isinstance(edges, list):
    raise ValueError("Missing graph edges")
adj = defaultdict(Counter)
for e in edges:
    a, b = nodes.get(e["source"]), nodes.get(e["target"])
    if a and b and a != b:
        adj[a][b] += 1
        adj[b][a] += 1
if not adj:
    raise ValueError("No cross-file edges")
out.mkdir(parents=True, exist_ok=True)
(out / "SOURCE_COMMIT.txt").write_text(revision + "\n")
for path in sorted(set(nodes.values())):
    target = out / (path + ".md")
    target.parent.mkdir(parents=True, exist_ok=True)
    related = sorted(adj[path].items(), key=lambda x: (-x[1], x[0]))
    lines = ["# " + path, "", "Source commit: " + revision, "", "Undirected Graphify cross-file relationships; not verified runtime dependencies.", "", f"Related files: {len(related)} (up to 40 shown)", ""]
    lines += [f"- {p}: {n} graph edges" for p, n in related[:40]]
    target.write_text("\n".join(lines) + "\n")
print(f"Indexed {len(set(nodes.values()))} files; {len(adj)} with cross-file edges")
