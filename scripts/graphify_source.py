"""Shared, tracked-source-only staging for Graphify and GraphSnip. Never runs app code."""
import argparse
import hashlib
import json
import re
import shutil
import subprocess
from pathlib import Path

DENY = re.compile(r'(^|[._-])(env|config|secret|credentials?|passwords?|tokens?|keys?|bootstrap|settings)([._-]|$)', re.I)


def source_paths(root):
    root = Path(root).resolve()
    entry = Path('backend/public/index.php')
    tracked = subprocess.check_output(['git', '-C', str(root), 'ls-files', '-z', '--', 'src', str(entry), 'backend/private'], text=True).split('\0')
    entry_path = root / entry
    if str(entry) not in tracked or entry_path.is_symlink():
        raise ValueError('Missing tracked application entry')
    modules = set(re.findall(r"['\"]\/\.\.\/private\/([A-Za-z0-9_]+\.php)['\"]", entry_path.read_text()))
    # One reviewed indirect dependency needed by the financial context cases.
    # Do not recursively follow arbitrary includes or weaken the denylist.
    parent = Path('backend/private/credit_operations.php')
    if parent.name in modules and str(parent) in tracked:
        actual_parent = root / parent
        if (actual_parent.is_file() and not actual_parent.is_symlink()
                and actual_parent.resolve().is_relative_to(root)
                and re.search(r"require_once\s+__DIR__\s*\.\s*['\"]/financial_movements\.php['\"]\s*;", actual_parent.read_text())):
            modules.add('financial_movements.php')
    selected = []
    for raw in filter(None, tracked):
        p = Path(raw)
        if any(part.startswith('.') or part in {'node_modules', 'vendor'} for part in p.parts):
            continue
        actual = root / p
        if DENY.search(p.name) or actual.is_symlink() or not actual.is_file() or not actual.resolve().is_relative_to(root):
            continue
        if p.parts[0] == 'src' and p.suffix in {'.js', '.jsx', '.ts', '.tsx'}:
            selected.append(p)
        elif p == entry or (p.parent == Path('backend/private') and p.name in modules):
            selected.append(p)
    if not any(p.parts[0] == 'src' for p in selected) or not any(p.parts[0] == 'backend' for p in selected):
        raise ValueError('Source scope must include frontend and backend')
    return sorted(selected)


def stage(root, destination, revision):
    root, destination = Path(root).resolve(), Path(destination).resolve()
    head = subprocess.check_output(['git', '-C', str(root), 'rev-parse', 'HEAD'], text=True).strip()
    if not re.fullmatch(r'[0-9a-f]{40}', revision) or head != revision:
        raise ValueError('SOURCE_COMMIT must equal checked-out HEAD')
    if destination.exists() or destination.is_relative_to(root) or root.is_relative_to(destination):
        raise ValueError('Use a fresh temporary directory outside the repository')
    paths = source_paths(root)
    destination.mkdir(parents=True)
    manifest = {'source_commit': revision, 'files': {}}
    for p in paths:
        target = destination / p
        target.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(root / p, target)
        manifest['files'][p.as_posix()] = hashlib.sha256(target.read_bytes()).hexdigest()
    return manifest


def seal(manifest_path, graph_path):
    manifest_path, graph_path = Path(manifest_path), Path(graph_path)
    manifest = json.loads(manifest_path.read_text())
    manifest['graph_sha256'] = hashlib.sha256(graph_path.read_bytes()).hexdigest()
    manifest_path.write_text(json.dumps(manifest, indent=2) + '\n')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    commands = parser.add_subparsers(dest='command', required=True)
    prepare = commands.add_parser('stage')
    prepare.add_argument('destination', type=Path)
    prepare.add_argument('manifest', type=Path)
    prepare.add_argument('source_commit')
    attest = commands.add_parser('seal')
    attest.add_argument('manifest', type=Path)
    attest.add_argument('graph', type=Path)
    args = parser.parse_args()
    if args.command == 'seal':
        seal(args.manifest, args.graph)
    else:
        manifest = stage(Path.cwd(), args.destination, args.source_commit)
        args.manifest.write_text(json.dumps(manifest, indent=2) + '\n')
        print('Staged tracked source files:', len(manifest['files']))
