#!/usr/bin/env python3
"""Read the owner-gated API diagnostic. No login, secret persistence or Git push."""
import argparse
import json
import os
import re
import sys
import urllib.error
import urllib.parse
import urllib.request


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    group = parser.add_mutually_exclusive_group()
    group.add_argument('--table', help='Consultar estructura de una tabla visible')
    group.add_argument('--list-tables', action='store_true', help='Listar tablas, sin registros')
    parser.add_argument('--after', default='', help='Cursor para listar tablas')
    args = parser.parse_args()
    base = os.environ.get('TITO_DIAGNOSTICS_API_URL', '')
    token = os.environ.get('TITO_DIAGNOSTICS_SESSION_TOKEN', '')
    u = urllib.parse.urlsplit(base)
    if u.scheme != 'https' or not u.hostname or u.username or u.password or u.query or u.fragment:
        raise ValueError('Configure una URL HTTPS de la API, sin usuario, contraseña ni parámetros.')
    if not re.fullmatch(r'[a-fA-F0-9]{64}', token):
        raise ValueError('Configure una sesión autorizada en TITO_DIAGNOSTICS_SESSION_TOKEN.')
    if args.list_tables:
        route = '/admin/diagnostics/tables?' + urllib.parse.urlencode({'limit': '100', **({'after': args.after} if args.after else {})})
    elif args.table:
        route = '/admin/diagnostics/schema?' + urllib.parse.urlencode({'profile': 'table', 'table': args.table})
    else:
        route = '/admin/diagnostics/schema?profile=cash88'
    request = urllib.request.Request(base.rstrip('/') + route,
                                     headers={'Authorization': 'Bearer ' + token, 'Accept': 'application/json'})
    try:
        with urllib.request.build_opener(NoRedirect).open(request, timeout=30) as response:
            raw = response.read(524289)
    except urllib.error.HTTPError as e:
        raise ValueError('Diagnóstico no disponible (HTTP %s); revisar sesión, autorización y despliegue.' % e.code) from None
    except (urllib.error.URLError, TimeoutError):
        raise ValueError('No fue posible conectar con la API mediante TLS verificado.') from None
    if len(raw) > 524288:
        raise ValueError('Respuesta excede el límite de metadatos.')
    data = json.loads(raw)
    if not isinstance(data, dict) or data.get('format_version') != 1 or (not args.list_tables and data.get('profile') != ('table' if args.table else 'cash88')) or data.get('evidence') != 'structure_only' or data.get('read_only') is not True:
        raise ValueError('Contrato de diagnóstico no reconocido.')
    json.dump(data, sys.stdout, ensure_ascii=False, indent=2)
    sys.stdout.write('\n')


if __name__ == '__main__':
    try:
        main()
    except (ValueError, OSError):
        # Never echo URLs, tokens, raw HTTP bodies or driver details.
        print('No se obtuvo el diagnóstico. Comprueba URL HTTPS, sesión y habilitación del administrador; no se confirma ninguna migración.', file=sys.stderr)
        sys.exit(1)
