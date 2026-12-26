"""Infrastructure regression tests; synthetic repositories, no application execution."""
import hashlib
import json
from pathlib import Path
import socket
import subprocess
import tempfile
import unittest
from graphify_source import source_paths, stage, seal
from graphsnip_context import safe_path, validate_inputs, coverage, offline, scoped_symbol, choose_context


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

    def test_reviewed_financial_dependency_is_tracked_and_literal_only(self):
        self.write('backend/public/index.php', "<?php require __DIR__.'/../private/credit_operations.php';")
        self.write('backend/private/credit_operations.php', "<?php require_once __DIR__.'/financial_movements.php'; require_once __DIR__.'/config.php';")
        self.write('backend/private/financial_movements.php', '<?php function titoFinancialWindow() {}')
        self.assertNotIn('backend/private/financial_movements.php', {str(p) for p in source_paths(self.root)})
        subprocess.run(['git', '-C', str(self.root), 'add', '.'], check=True)
        paths = {str(p) for p in source_paths(self.root)}
        self.assertIn('backend/private/financial_movements.php', paths)
        self.assertNotIn('backend/private/config.php', paths)
        self.write('backend/private/credit_operations.php', '<?php /* no financial include */')
        self.assertNotIn('backend/private/financial_movements.php', {str(p) for p in source_paths(self.root)})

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
        native = good.replace('### example()', '## example() (function)')
        self.assertTrue(coverage(native, task)['complete'])
        self.assertFalse(coverage(native.replace(':1-1', ':1-1 [showing 1 of 20 lines]'), task)['complete'])

    def test_directed_lookup_uses_literal_query_and_file_scope(self):
        nodes = [{'id': 'right', 'label': 'save()', 'source_file': 'src/QuotesPanel.jsx', 'source_location': 'L3'},
                 {'id': 'other', 'label': 'save()', 'source_file': 'src/Other.jsx', 'source_location': 'L8'}]
        self.assertEqual(scoped_symbol(nodes, 'src/QuotesPanel.jsx', 'QuotesPanel save')['id'], 'right')
        self.assertIsNone(scoped_symbol(nodes, 'src/QuotesPanel.jsx', 'explain conversion'))

    def test_directed_lookup_refuses_ambiguous_inner_symbols(self):
        nodes = [{'id': str(i), 'label': 'save()', 'source_file': 'src/QuotesPanel.jsx', 'source_location': 'L' + str(i)} for i in (3, 8)]
        self.assertIsNone(scoped_symbol(nodes, 'src/QuotesPanel.jsx', 'QuotesPanel save'))

    def test_directed_lookup_ignores_name_only_nodes(self):
        node = {'id': 'name-only', 'label': 'save()', 'source_file': 'src/QuotesPanel.jsx'}
        self.assertIsNone(scoped_symbol([node], 'src/QuotesPanel.jsx', 'save'))

    def test_cost_selection_keeps_small_original_and_does_not_count_only_link(self):
        candidates = [{'route': 'original', 'tokens': 179, 'found': True, 'complete': True},
                      {'route': 'symbol', 'tokens': 440, 'found': True, 'complete': True}]
        selected = choose_context(candidates, 2500)
        self.assertEqual(selected['route'], 'original')
        self.assertEqual(selected['tokens'], 179)

    def test_cost_selection_prioritizes_completeness_over_cheaper_partial(self):
        candidates = [{'route': 'pack', 'tokens': 10, 'found': True, 'complete': False},
                      {'route': 'symbol', 'tokens': 1100, 'found': True, 'complete': True},
                      {'route': 'original', 'tokens': 7500, 'found': True, 'complete': True}]
        self.assertEqual(choose_context(candidates, 2500)['route'], 'symbol')

    def test_cost_selection_rejects_over_budget_cards_and_prefers_original_on_tie(self):
        candidates = [{'route': 'pack', 'tokens': 2501, 'found': True, 'complete': True},
                      {'route': 'original', 'tokens': 8000, 'found': True, 'complete': True}]
        self.assertEqual(choose_context(candidates, 2500)['route'], 'original')
        candidates[0]['tokens'] = 8000
        self.assertEqual(choose_context(candidates, 9000)['route'], 'original')

    def test_cost_selection_refuses_unverified_results(self):
        with self.assertRaises(ValueError):
            choose_context([{'route': 'symbol', 'tokens': 10, 'found': False, 'complete': False}], 2500)

    def test_retrieval_cannot_open_network_or_launch_commands(self):
        with offline():
            with self.assertRaises(RuntimeError):
                socket.create_connection(('127.0.0.1', 9))
            with self.assertRaises(RuntimeError):
                subprocess.run(['echo', 'not executed'])


if __name__ == '__main__':
    unittest.main()
