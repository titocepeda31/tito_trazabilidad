"""Infrastructure regression tests; synthetic repositories, no application execution."""
import hashlib
import json
from pathlib import Path
import socket
import subprocess
import tempfile
import unittest
from graphify_source import source_paths, stage, seal
from graphsnip_context import safe_path, validate_inputs, coverage, offline


class GraphSnipPilotTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root = Path(self.tmp.name) / 'repo'
        self.root.mkdir()
        subprocess.run(['git', 'init', '-q', str(self.root)], check=True)
        self.write('backend/public/index.php', "<?php require __DIR__.'/../private/quotes.php'; require __DIR__.'/../private/config.php';")
        self.write('backend/private/quotes.php', '<?php function quoteSaleActor() { return 1; }')
        self.write('backend/private/config.php', '<?php /* SYNTHETIC_SECRET_SENTINEL */')
        self.write('src/QuotesPanel.jsx', 'export function example() { return 1; }')
        self.write('src/config.js', 'SYNTHETIC_SECRET_SENTINEL')
        self.write('src/data.json', '{"SYNTHETIC_SECRET_SENTINEL":true}')
        subprocess.run(['git', '-C', str(self.root), 'add', '.'], check=True)
        subprocess.run(['git', '-C', str(self.root), '-c', 'user.name=QA', '-c', 'user.email=qa@example.invalid', 'commit', '-qm', 'synthetic fixture'], check=True)
        self.commit = subprocess.check_output(['git', '-C', str(self.root), 'rev-parse', 'HEAD'], text=True).strip()
        self.source = Path(self.tmp.name) / 'source'
        self.manifest = stage(self.root, self.source, self.commit)
        self.graph = Path(self.tmp.name) / 'graph.json'
        self.graph.write_text(json.dumps({'nodes': [{'id': 'test', 'source_file': 'src/QuotesPanel.jsx', 'source_location': 'L1'}], 'links': []}))
        self.manifest_path = Path(self.tmp.name) / 'manifest.json'
        self.manifest_path.write_text(json.dumps(self.manifest))
        seal(self.manifest_path, self.graph)
        self.manifest = json.loads(self.manifest_path.read_text())
        self.indices = [Path(self.tmp.name) / 'graphify', Path(self.tmp.name) / 'database']
        for p in self.indices:
            p.mkdir()
            (p / 'SOURCE_COMMIT.txt').write_text(self.commit)

    def write(self, name, text):
        p = self.root / name
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text(text)

    def validate(self):
        return validate_inputs(self.source, self.manifest, self.graph, *self.indices, self.commit)

    def test_staging_is_tracked_allowlisted_and_secret_free(self):
        self.write('src/untracked.jsx', 'SYNTHETIC_SECRET_SENTINEL')
        self.assertEqual({p.as_posix() for p in source_paths(self.root)}, {'src/QuotesPanel.jsx', 'backend/public/index.php', 'backend/private/quotes.php'})
        self.assertFalse(any('SYNTHETIC_SECRET_SENTINEL' in p.read_text() for p in self.source.rglob('*') if p.is_file()))

    def test_symlinks_are_excluded(self):
        (self.root / 'src/link.jsx').symlink_to(self.root / 'backend/private/config.php')
        subprocess.run(['git', '-C', str(self.root), 'add', 'src/link.jsx'], check=True)
        self.assertNotIn(Path('src/link.jsx'), source_paths(self.root))

    def test_staging_refuses_stale_commit_or_existing_destination(self):
        with self.assertRaises(ValueError):
            stage(self.root, Path(self.tmp.name) / 'stale', '0' * 40)
        with self.assertRaises(ValueError):
            stage(self.root, self.source, self.commit)
        with self.assertRaises(ValueError):
            stage(self.root, self.root / 'inside', self.commit)

    def test_valid_manifest_and_indices(self):
        self.assertEqual(self.validate()['nodes'][0]['id'], 'test')

    def test_both_indices_must_match_source_commit(self):
        for p in self.indices:
            (p / 'SOURCE_COMMIT.txt').write_text('0' * 40)
            with self.assertRaisesRegex(ValueError, 'SOURCE_COMMIT'):
                self.validate()
            (p / 'SOURCE_COMMIT.txt').write_text(self.commit)

    def test_changed_source_is_rejected(self):
        (self.source / 'src/QuotesPanel.jsx').write_text('changed')
        with self.assertRaisesRegex(ValueError, 'Source changed'):
            self.validate()

    def test_changed_graph_is_rejected(self):
        self.graph.write_text('{}')
        with self.assertRaisesRegex(ValueError, 'bound'):
            self.validate()

    def test_path_traversal_private_config_and_unknown_nodes_rejected(self):
        for bad in ['../secret.php', '/etc/passwd', 'src/../config.js', 'backend/private/config.php', 'src/untracked.jsx']:
            self.graph.write_text(json.dumps({'nodes': [{'id': 'bad', 'source_file': bad}], 'links': []}))
            self.manifest['graph_sha256'] = hashlib.sha256(self.graph.read_bytes()).hexdigest()
            with self.assertRaises(ValueError):
                self.validate()
        self.assertFalse(safe_path('src/.env'))
        self.assertFalse(safe_path('src/credentials.js'))

    def test_external_npm_reference_never_becomes_readable_source(self):
        self.graph.write_text(json.dumps({'nodes': [{'id': 'qrcode', 'type': 'module', 'source_file': 'qrcode'}], 'links': []}))
        self.manifest['graph_sha256'] = hashlib.sha256(self.graph.read_bytes()).hexdigest()
        self.assertEqual(self.validate()['nodes'][0]['source_file'], '')

    def test_coverage_requires_expected_file_and_code_not_only_names(self):
        task = {'file': 'src/QuotesPanel.jsx', 'symbol': 'example'}
        good = '### example() — src/QuotesPanel.jsx:1-1\n```jsx\nexport function example() { return 1; }\n```'
        self.assertTrue(coverage(good, task)['complete'])
        self.assertFalse(coverage(good.replace(':1-1', ':1-1 [truncated]'), task)['complete'])
        self.assertFalse(coverage(good.replace('QuotesPanel', 'Wrong'), task)['found'])
        self.assertFalse(coverage('- example — src/QuotesPanel.jsx:1', task)['found'])

    def test_retrieval_cannot_open_network_or_launch_commands(self):
        with offline():
            with self.assertRaises(RuntimeError):
                socket.create_connection(('127.0.0.1', 9))
            with self.assertRaises(RuntimeError):
                subprocess.run(['echo', 'not executed'])


if __name__ == '__main__':
    unittest.main()
