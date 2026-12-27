import unittest
from unittest.mock import patch
import contextlib
import io
import json
from pathlib import Path
import tempfile
import urllib.error
from qa_summary import collect, summarize, render, label, main

COMMIT = '1' * 40
REPO = 'qa/example'


def run(id=1, name='Technical checks', status='completed', conclusion='success', attempt=1, updated='2026-12-26T12:00:00Z'):
    return {'id': id, 'workflow_id': 10, 'head_sha': COMMIT, 'name': name, 'status': status, 'conclusion': conclusion, 'run_attempt': attempt, 'updated_at': updated}


def snapshot(runs, jobs=None, **extra):
    return {'repository': REPO, 'source_commit': COMMIT, 'runs': runs, 'jobs_by_run': jobs or {}, **extra}


class SummaryTest(unittest.TestCase):
    def test_pass_does_not_claim_functional_coverage(self):
        report = summarize(snapshot([run()]))
        self.assertIn('sin fallos registrados', report['outcome'])
        self.assertIn('no una lista de casos funcionales', render(report))

    def test_failed_step_even_on_successful_workflow_is_visible(self):
        job = {'id': 5, 'run_id': 1, 'name': 'qa', 'status': 'completed', 'conclusion': 'success', 'steps': [{'name': 'Optional check', 'conclusion': 'failure'}]}
        report = summarize(snapshot([run()], {'1': [job]}))
        self.assertEqual(report['failed_steps_total'], 1)
        self.assertIn('fallos registrados', report['outcome'])
        self.assertIn('Optional check', render(report))

    def test_job_failure_without_steps_is_not_hidden_by_running_workflow(self):
        job = {'id': 5, 'run_id': 1, 'name': 'startup', 'status': 'completed', 'conclusion': 'failure', 'steps': []}
        report = summarize(snapshot([run(status='in_progress', conclusion=None)], {'1': [job]}))
        self.assertIn('fallos registrados', report['outcome'])
        self.assertEqual(report['failed_steps_total'], 0)
        self.assertEqual(report['findings_total'], 1)
        self.assertIn('Job fallido', render(report))

    def test_pending_skipped_cancelled_never_count_as_passed(self):
        runs = [run(status='in_progress', conclusion=None), {**run(2, name='Skipped', conclusion='skipped'), 'workflow_id': 11}, {**run(3, name='Cancelled', conclusion='cancelled'), 'workflow_id': 12}]
        report = summarize(snapshot(runs))
        self.assertEqual(report['workflow_counts'].get('aprobada', 0), 0)
        self.assertIn('en curso', report['outcome'])

    def test_cancelled_job_is_visible_even_when_workflow_is_successful(self):
        job = {'id': 5, 'run_id': 1, 'name': 'optional', 'status': 'completed', 'conclusion': 'cancelled', 'steps': []}
        report = summarize(snapshot([run()], {'1': [job]}))
        self.assertIn('sin aprobación', report['outcome'])
        self.assertIn('1 cancelados', render(report))
        self.assertEqual(report['job_counts'].get('aprobada', 0), 0)

    def test_missing_expected_execution_is_not_approved(self):
        report = summarize(snapshot([]))
        self.assertEqual(report['missing_expected'], ['Technical checks'])
        self.assertIn('incompleta', report['outcome'])

    def test_other_sha_and_wrong_run_jobs_are_rejected(self):
        wrong = {**run(2), 'head_sha': '2' * 40}
        report = summarize(snapshot([run(), wrong], {'1': [{'id': 5, 'run_id': 99}]}))
        self.assertFalse(report['metadata_complete'])
        self.assertEqual(report['rejected_metadata'], 2)

    def test_latest_attempt_replaces_old_result(self):
        old = run(conclusion='failure')
        new = run(attempt=2, updated='2026-12-26T13:00:00Z')
        report = summarize(snapshot([old, new]))
        self.assertEqual(report['workflows_total'], 1)
        self.assertEqual(report['workflow_counts']['aprobada'], 1)

    def test_summary_excludes_itself(self):
        own = {**run(2, name='QA concise summary'), 'workflow_id': 12}
        report = summarize(snapshot([run(), own]))
        self.assertEqual(report['workflows_total'], 1)

    def test_labels_cannot_inject_markdown_or_control_sequences(self):
        text = label('name\n![secret](https://example.invalid)\x1b[31m|<tag>')
        for char in ['\n', '[', ']', '<', '|', '\x1b']:
            self.assertNotIn(char, text)

    def test_output_bounded_with_totals_and_omissions(self):
        runs, jobs = [], {}
        for i in range(40):
            r = {**run(i + 1, name='測試' * 100, conclusion='failure'), 'workflow_id': i + 100}
            runs.append(r)
            jobs[str(i + 1)] = [{'id': i + 1000, 'run_id': i + 1, 'name': 'a' * 500, 'status': 'completed', 'conclusion': 'failure', 'steps': [{'name': '測試' * 100, 'conclusion': 'failure'}]}]
        report = summarize(snapshot(runs, jobs))
        text = render(report)
        self.assertLessEqual(len(text.encode()), 7000)
        self.assertIn('40 fallidos', text)
        self.assertIn('Detalle omitido', text)

    def test_collection_only_fetches_metadata_not_logs_or_artifacts(self):
        class Fake:
            def __init__(self): self.paths = []
            def page(self, path):
                self.paths.append(path)
                if path.startswith('/actions/runs?'):
                    return {'total_count': 1, 'workflow_runs': [run()]}
                return {'total_count': 0, 'jobs': []}
        api = Fake()
        report = summarize(collect(REPO, COMMIT, 'FAKE_TOKEN', api))
        self.assertEqual(report['workflow_counts']['aprobada'], 1)
        self.assertEqual(len(api.paths), 2)
        self.assertTrue(all('logs' not in p and 'artifacts' not in p for p in api.paths))

    def test_api_error_writes_incomplete_summary_without_echoing_credentials(self):
        with tempfile.TemporaryDirectory() as folder:
            out = Path(folder) / 'summary'
            args = ['qa_summary', '--repository', REPO, '--source-commit', COMMIT, '--output', str(out)]
            stream = io.StringIO()
            with patch('sys.argv', args), patch.dict('os.environ', {'GH_TOKEN': 'SYNTHETIC_PRIVATE_TOKEN', 'GITHUB_STEP_SUMMARY': ''}), patch('qa_summary.collect', side_effect=urllib.error.URLError('SYNTHETIC_PRIVATE_TOKEN')), contextlib.redirect_stdout(stream):
                self.assertEqual(main(), 1)
            self.assertNotIn('SYNTHETIC_PRIVATE_TOKEN', stream.getvalue())
            report = json.loads((out / 'summary.json').read_text())
            self.assertFalse(report['metadata_complete'])
            self.assertIn('incompleta', report['outcome'])

    def test_snapshot_from_another_repository_is_not_reused(self):
        with tempfile.TemporaryDirectory() as folder:
            source = Path(folder) / 'snapshot.json'
            source.write_text(json.dumps({**snapshot([run()]), 'repository': 'other/repo'}))
            out = Path(folder) / 'summary'
            args = ['qa_summary', '--repository', REPO, '--source-commit', COMMIT, '--snapshot', str(source), '--output', str(out)]
            with patch('sys.argv', args), patch.dict('os.environ', {'GITHUB_STEP_SUMMARY': ''}), contextlib.redirect_stdout(io.StringIO()):
                self.assertEqual(main(), 1)
            self.assertIn('incompleta', json.loads((out / 'summary.json').read_text())['outcome'])

    def test_incomplete_pagination_cannot_be_approved(self):
        report = summarize(snapshot([run()], metadata_complete=False))
        self.assertIn('incompleta', report['outcome'])


if __name__ == '__main__':
    unittest.main()
