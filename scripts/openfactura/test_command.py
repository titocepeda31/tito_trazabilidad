import copy
import unittest
from command import dispatch_args


class SandboxCommandTests(unittest.TestCase):
    def setUp(self):
        self.context = {'GITHUB_EVENT_NAME': 'issue_comment', 'GITHUB_REF': 'refs/heads/main',
                        'GITHUB_REPOSITORY': 'owner/repo', 'GITHUB_REPOSITORY_OWNER': 'owner',
                        'GITHUB_ACTOR': 'owner'}
        self.event = {'action': 'created', 'issue': {'number': 97},
                      'comment': {'body': '/openfactura-sandbox connection',
                                  'author_association': 'OWNER', 'user': {'login': 'owner'}}}

    def test_connection_is_fixed_workflow_and_main(self):
        args = dispatch_args(self.event, self.context)
        self.assertEqual(args, ['gh', 'workflow', 'run', 'openfactura-sandbox.yml',
                               '--repo', 'owner/repo', '--ref', 'main',
                               '-f', 'mode=connection', '-f', 'test_case=invoice'])

    def test_emission_confirmation_and_get_only_recovery_inputs(self):
        self.event['comment']['body'] = '/openfactura-sandbox emit-suite'
        args = dispatch_args(self.event, self.context)
        self.assertIn('mode=emit', args)
        self.assertIn('confirmation=EMITIR SOLO SANDBOX', args)
        self.event['comment']['body'] = '/openfactura-sandbox recover 123'
        args = dispatch_args(self.event, self.context)
        self.assertIn('mode=recover', args)
        self.assertIn('source_run_id=123', args)
        self.assertNotIn('confirmation=EMITIR SOLO SANDBOX', args)

    def test_public_profile_is_explicit_and_keeps_recovery_read_only(self):
        for command, mode in [('public-connection', 'connection'), ('public-suite', 'emit'), ('public-recover 123', 'recover')]:
            self.event['comment']['body'] = '/openfactura-sandbox ' + command
            args = dispatch_args(self.event, self.context)
            self.assertIn('credential_profile=public_demo', args)
            self.assertIn('mode=' + mode, args)
            if mode == 'recover':
                self.assertNotIn('confirmation=EMITIR SOLO SANDBOX', args)

    def test_continue_requires_numeric_source_and_confirms_new_cases(self):
        self.event['comment']['body'] = '/openfactura-sandbox public-continue 123'
        args = dispatch_args(self.event, self.context)
        for value in ['mode=continue', 'test_case=suite', 'credential_profile=public_demo', 'source_run_id=123', 'confirmation=EMITIR SOLO SANDBOX']:
            self.assertIn(value, args)
        self.event['comment']['body'] = '/openfactura-sandbox public-continue 0'
        with self.assertRaises(ValueError):
            dispatch_args(self.event, self.context)

    def test_independent_command_cannot_request_receipt_or_arbitrary_cases(self):
        self.event['comment']['body'] = '/openfactura-sandbox public-independent 123'
        args = dispatch_args(self.event, self.context)
        self.assertIn('mode=independent', args)
        self.assertIn('source_run_id=123', args)
        self.assertIn('confirmation=EMITIR SOLO SANDBOX', args)
        self.event['comment']['body'] += ' receipt'
        with self.assertRaises(ValueError):
            dispatch_args(self.event, self.context)

    def test_explicit_receipt_command_is_one_case_and_never_a_suite(self):
        self.event['comment']['body'] = '/openfactura-sandbox public-receipt'
        args = dispatch_args(self.event, self.context)
        self.assertIn('mode=emit', args)
        self.assertIn('test_case=receipt', args)
        self.assertNotIn('test_case=suite', args)

    def test_explicit_guide_command_never_emits_invoice_or_suite(self):
        self.event['comment']['body'] = '/openfactura-sandbox public-guide'
        args = dispatch_args(self.event, self.context)
        self.assertIn('mode=emit', args)
        self.assertIn('test_case=guide', args)
        self.assertIn('credential_profile=public_demo', args)
        self.assertNotIn('test_case=suite', args)

    def test_reject_context_and_author_changes(self):
        for key, value in [('GITHUB_ACTOR', 'attacker'), ('GITHUB_REF', 'refs/pull/1/merge'),
                           ('GITHUB_EVENT_NAME', 'pull_request'), ('GITHUB_REPOSITORY', 'other/repo')]:
            with self.subTest(key=key), self.assertRaises(ValueError):
                dispatch_args(self.event, {**self.context, key: value})
        for change in [lambda e: e.update(action='edited'),
                       lambda e: e['issue'].update(number=99),
                       lambda e: e['issue'].update(pull_request={}),
                       lambda e: e['comment']['user'].update(login='attacker'),
                       lambda e: e['comment'].update(author_association='MEMBER')]:
            event = copy.deepcopy(self.event)
            change(event)
            with self.assertRaises(ValueError):
                dispatch_args(event, self.context)

    def test_reject_arbitrary_commands_and_shell_injection(self):
        for command in ['/openfactura-sandbox emit-suite\nanything',
                        '/openfactura-sandbox recover 0', '/openfactura-sandbox recover 1; echo secret',
                        '/openfactura-sandbox recover 123\n', '/openfactura-sandbox production',
                        '/openfactura-sandbox recover $(env)', '/openfactura-sandbox connection --ref other',
                        '/openfactura-sandbox recover 99999999999999999']:
            self.event['comment']['body'] = command
            with self.subTest(command=command), self.assertRaises(ValueError):
                dispatch_args(self.event, self.context)


if __name__ == '__main__':
    unittest.main()
