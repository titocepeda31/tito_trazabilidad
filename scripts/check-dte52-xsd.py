"""SII structural regression. No OpenFactura requests, signatures or fiscal emission.

Validates Encabezado/Detalle projections using unchanged SII element declarations.
Folio=1 is a test-only stand-in for the future provider-assigned folio (API sends 0).
--xml optionally validates an actual returned full DTE against the ORIGINAL XSD.
Projection checks do not certify TED/signature, SII reception or provider behavior.
"""
import argparse
import copy
import hashlib
import io
import json
from pathlib import Path
import tempfile
import urllib.request
import zipfile
from lxml import etree as E

SOURCE = 'https://www.sii.cl/factura_electronica/factura_mercado/schema_dte.zip'
ZIP_SHA = '59429e27879824e9eecb0942cee733f7cf93cb61f8b80d5f5a34bcd22b6c5bee'
NS = {'x': 'http://www.w3.org/2001/XMLSchema'}
SII = 'http://www.sii.cl/SiiDte'


def run(payload_path, xml_path=None):
    with urllib.request.urlopen(SOURCE, timeout=30) as response:
        raw = response.read(1000001)
    if len(raw) > 1000000 or hashlib.sha256(raw).hexdigest() != ZIP_SHA:
        raise ValueError('SII archive changed: review before updating the pinned digest')
    with tempfile.TemporaryDirectory() as tmp:
        target = Path(tmp)
        archive = zipfile.ZipFile(io.BytesIO(raw))
        for name in ['DTE_v10.xsd', 'SiiTypes_v10.xsd', 'xmldsignature_v10.xsd', 'EnvioDTE_v10.xsd']:
            member = next(n for n in archive.namelist() if Path(n).name == name)
            content = archive.read(member)
            if len(content) > 500000:
                raise ValueError('Oversized SII schema')
            (target / name).write_bytes(content)
        parser = E.XMLParser(no_network=True, resolve_entities=False)
        original = E.parse(str(target / 'DTE_v10.xsd'), parser)
        declarations = {}
        projected = copy.deepcopy(original)
        for name in ['Encabezado', 'Detalle']:
            declaration = original.xpath('//x:element[@name=$name]', namespaces=NS, name=name)[0]
            declarations[name] = declaration
            node = copy.deepcopy(declaration)
            for key in ['minOccurs', 'maxOccurs']:
                node.attrib.pop(key, None)
            projected.getroot().append(node)
        # Preserve original source and all imported local types; only add global test entry points.
        projection_path = target / 'projection.xsd'
        projected.write(str(projection_path))
        schema = E.XMLSchema(E.parse(str(projection_path), parser))

        def node(name, value, definition):
            result = E.Element(E.QName(SII, name))
            if not isinstance(value, dict):
                result.text = str(value)
                return result
            children = definition.findall('x:complexType/x:sequence/x:element', NS)
            by_name = {e.get('name'): e for e in children}
            # API JSON is unordered. Encode an XML projection in the official XSD sequence.
            order = list(by_name) + [k for k in value if k not in by_name]
            for key in order:
                if key not in value:
                    continue
                values = value[key] if isinstance(value[key], list) else [value[key]]
                for item in values:
                    result.append(node(key, item, by_name.get(key, E.Element('unknown'))))
            return result

        payloads = json.loads(Path(payload_path).read_text())
        checks = []
        for label, payload in payloads.items():
            document = payload['dte']
            header = copy.deepcopy(document['Encabezado'])
            assert header['IdDoc']['TipoDTE'] == 52 and header['IdDoc']['Folio'] == 0
            header['IdDoc']['Folio'] = 1
            assert len(document['Detalle']) <= int(declarations['Detalle'].get('maxOccurs')) == 60
            for name, content in [('Encabezado', header)] + [('Detalle', item) for item in document['Detalle']]:
                xml = node(name, content, declarations[name])
                schema.assertValid(xml)
            for field, length in [('Patente', 9), ('PatenteCarro', 9)]:
                invalid = copy.deepcopy(header)
                invalid['Transporte'][field] = 'A' * length
                assert not schema.validate(node('Encabezado', invalid, declarations['Encabezado']))
            invalid = copy.deepcopy(header)
            invalid['IdDoc']['FchSalida'] = invalid['Transporte'].pop('FchSalida')
            assert not schema.validate(node('Encabezado', invalid, declarations['Encabezado']))
            checks.append({'case': label, 'header_and_detail': 'passed', 'negative_controls': 'passed'})
        report = {'source': SOURCE, 'zip_sha256': ZIP_SHA, 'scope': 'unchanged SII header/detail declarations; test folio=1', 'checks': checks, 'full_provider_xml': 'not_supplied', 'external_emissions': 0}
        if xml_path:
            full = E.parse(xml_path, parser)
            if full.docinfo.doctype:
                raise ValueError('DOCTYPE rejected')
            roots = {f'{{{SII}}}DTE': 'DTE_v10.xsd', f'{{{SII}}}EnvioDTE': 'EnvioDTE_v10.xsd'}
            entry = roots.get(full.getroot().tag)
            if entry is None:
                raise ValueError('Expected SII DTE or EnvioDTE root')
            E.XMLSchema(E.parse(str(target / entry), parser)).assertValid(full)
            report['full_provider_xml_schema'] = entry
            report['full_provider_xml'] = 'xsd_passed_signature_and_sii_status_not_certified'
        print(json.dumps(report, indent=2))


if __name__ == '__main__':
    args = argparse.ArgumentParser()
    args.add_argument('payloads')
    args.add_argument('--xml')
    options = args.parse_args()
    run(options.payloads, options.xml)
