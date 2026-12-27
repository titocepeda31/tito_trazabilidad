"""Dispatch the fixed sandbox workflow from an owner command on tracking issue #97."""
import json
import os
import re
import subprocess
from pathlib import Path


def dispatch_args(event, context):
    owner = context.get('GITHUB_REPOSITORY_OWNER', '')
    repo = context.get('GITHUB_REPOSITORY', '')
    if not re.fullmatch(r'[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+', repo):
        raise ValueError('Invalid repository')
    comment = event.get('comment', {})
    issue = event.get('issue', {})
    if not (context.get('GITHUB_EVENT_NAME') == 'issue_comment'
            and context.get('GITHUB_REF') == 'refs/heads/main'
            and event.get('action') == 'created'
            and issue.get('number') == 97 and 'pull_request' not in issue
            and owner and repo.split('/')[0].casefold() == owner.casefold()
            and context.get('GITHUB_ACTOR', '').casefold() == owner.casefold()
            and comment.get('user', {}).get('login', '').casefold() == owner.casefold()
            and comment.get('author_association') == 'OWNER'):
        raise ValueError('Owner command on issue 97 required')
    body = comment.get('body', '')
    if body == '/openfactura-sandbox connection':
        inputs = {'mode': 'connection', 'test_case': 'invoice'}
    elif body == '/openfactura-sandbox emit-suite':
        inputs = {'mode': 'emit', 'test_case': 'suite', 'confirmation': 'EMITIR SOLO SANDBOX'}
    elif body == '/openfactura-sandbox public-connection':
        inputs = {'mode': 'connection', 'test_case': 'invoice', 'credential_profile': 'public_demo'}
    elif body == '/openfactura-sandbox public-guide':
        inputs = {'mode': 'emit', 'test_case': 'guide', 'credential_profile': 'public_demo', 'confirmation': 'EMITIR SOLO SANDBOX'}
    elif body == '/openfactura-sandbox public-receipt':
        inputs = {'mode': 'emit', 'test_case': 'receipt', 'credential_profile': 'public_demo', 'confirmation': 'EMITIR SOLO SANDBOX'}
    elif body == '/openfactura-sandbox public-suite':
        inputs = {'mode': 'emit', 'test_case': 'suite', 'credential_profile': 'public_demo', 'confirmation': 'EMITIR SOLO SANDBOX'}
    elif re.fullmatch(r'/openfactura-sandbox public-independent ([1-9][0-9]{0,15})', body):
        inputs = {'mode': 'independent', 'test_case': 'suite', 'credential_profile': 'public_demo', 'source_run_id': body.rsplit(' ', 1)[1], 'confirmation': 'EMITIR SOLO SANDBOX'}
    elif re.fullmatch(r'/openfactura-sandbox public-continue ([1-9][0-9]{0,15})', body):
        inputs = {'mode': 'continue', 'test_case': 'suite', 'credential_profile': 'public_demo', 'source_run_id': body.rsplit(' ', 1)[1], 'confirmation': 'EMITIR SOLO SANDBOX'}
    elif re.fullmatch(r'/openfactura-sandbox public-recover ([1-9][0-9]{0,15})', body):
        inputs = {'mode': 'recover', 'test_case': 'invoice', 'credential_profile': 'public_demo', 'source_run_id': body.rsplit(' ', 1)[1]}
    else:
        match = re.fullmatch(r'/openfactura-sandbox recover ([1-9][0-9]{0,15})', body)
        if not match:
            raise ValueError('Invalid sandbox command')
        inputs = {'mode': 'recover', 'test_case': 'invoice', 'source_run_id': match[1]}
    args = ['gh', 'workflow', 'run', 'openfactura-sandbox.yml', '--repo', repo, '--ref', 'main']
    for key, value in inputs.items():
        args.extend(['-f', f'{key}={value}'])
    return args


def main():
    try:
        path = Path(os.environ['GITHUB_EVENT_PATH'])
        if path.stat().st_size > 1048576:
            raise ValueError('Event too large')
        event = json.loads(path.read_text())
        args = dispatch_args(event, os.environ)
    except (KeyError, ValueError, OSError, TypeError, AttributeError):
        print('Sandbox command rejected; no workflow dispatched.')
        return 1
    try:
        result = subprocess.run(args, capture_output=True, text=True, timeout=45, check=False)
    except (OSError, subprocess.TimeoutExpired):
        print('GitHub dispatch unavailable; inspect existing runs before retrying.')
        return 1
    if result.returncode:
        print('GitHub did not accept the sandbox dispatch.')
        return 1
    print('Manual OpenFactura sandbox workflow dispatched. Check its run for actual results.')
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
