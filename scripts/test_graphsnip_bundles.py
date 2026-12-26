import unittest
from graphsnip_bundles import make_bundle


class BundleTest(unittest.TestCase):
    def setUp(self):
        self.commit = '1' * 40
        self.a = {'file': 'src/a.js', 'start': 1, 'end': 2, 'code_sha256': 'a', 'body': 'function alpha(){return 1;}', 'complete': True,
                  'source_commit': self.commit, 'data_file': 'backend/private/a.php'}
        self.b = {**self.a, 'file': 'src/b.js', 'code_sha256': 'b', 'body': 'function beta(){return 2;}'}
        self.parts = {'a': self.a, 'b': self.b}
        self.rows = {'a': {'selected_tokens': 10000}, 'b': {'selected_tokens': 10000}}
        self.spec = {'id': 'test-task', 'title': 'QA task', 'cases': ['a', 'b']}

    def build(self, budget=10000):
        return make_bundle(self.spec, self.parts, self.rows, self.commit, len, budget)

    def test_complete_symbols_and_shared_metadata_once(self):
        result, text = self.build()
        self.assertTrue(result['recommended'])
        self.assertEqual(text.count('SOURCE_COMMIT:'), 1)
        self.assertEqual(text.count('[Graphify]'), 1)
        self.assertEqual(text.count('function alpha()'), 1)
        self.assertIn('function beta()', text)

    def test_repeated_request_does_not_inflate_code_or_baseline(self):
        self.spec['cases'] = ['a', 'a']
        result, text = self.build()
        self.assertEqual(result['unique_symbols'], 1)
        self.assertEqual(result['baseline_tokens'], 10000)
        self.assertEqual(text.count('function alpha()'), 1)

    def test_aliases_reuse_same_symbol_and_cheapest_baseline(self):
        self.parts['b'] = self.a
        self.rows['b']['selected_tokens'] = 5000
        result, text = self.build()
        self.assertEqual(result['baseline_tokens'], 5000)
        self.assertEqual(text.count('function alpha()'), 1)

    def test_identical_code_in_different_files_is_not_merged(self):
        self.parts['b'] = {**self.a, 'file': 'src/b.js'}
        result, text = self.build()
        self.assertEqual(result['unique_symbols'], 2)
        self.assertEqual(text.count('function alpha()'), 2)

    def test_mixed_commit_rejected(self):
        self.parts['b'] = {**self.b, 'source_commit': '2' * 40}
        with self.assertRaisesRegex(ValueError, 'Mixed'):
            self.build()

    def test_overlapping_different_functions_are_not_silently_trimmed(self):
        self.parts['b'] = {**self.b, 'file': 'src/a.js', 'start': 2, 'end': 4}
        result, text = self.build()
        self.assertIsNone(text)
        self.assertEqual(result['reason'], 'overlap_read_individually')

    def test_missing_symbol_falls_back_without_savings_claim(self):
        del self.parts['b']
        result, text = self.build()
        self.assertIsNone(text)
        self.assertEqual(result['selected_tokens'], result['baseline_tokens'])

    def test_budget_and_cost_guard(self):
        result, text = self.build(budget=10)
        self.assertIsNone(text)
        self.assertEqual(result['reason'], 'over_budget')
        self.rows['a']['selected_tokens'] = 1
        self.rows['b']['selected_tokens'] = 1
        result, text = self.build()
        self.assertIsNone(text)
        self.assertEqual(result['reason'], 'no_saving')

    def test_unknown_cases_rejected(self):
        self.spec['cases'].append('unknown')
        with self.assertRaises(ValueError):
            self.build()

    def test_conflicting_identity_is_rejected(self):
        self.parts['b'] = {**self.a, 'body': 'different source'}
        with self.assertRaisesRegex(ValueError, 'Conflicting'):
            self.build()


if __name__ == '__main__':
    unittest.main()
