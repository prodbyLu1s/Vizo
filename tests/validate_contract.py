"""Validate the OAS document and HTTP response transcripts received on stdin.
Transcripts are not persisted: they may contain short-lived CSRF values.
"""
import json
from pathlib import Path
import re
import sys
from jsonschema import Draft202012Validator, FormatChecker
from openapi_spec_validator import validate_spec

SPEC = json.loads((Path(__file__).resolve().parents[1] / 'contracts/openapi.json').read_text())


def validate(transcripts):
    validate_spec(SPEC)
    total = 0
    for record in transcripts:
        path = record['path'].split('?')[0]
        match = None
        for template, methods in SPEC['paths'].items():
            pattern = re.escape(template).replace(r'\{id\}', r'[1-9][0-9]*')
            if re.fullmatch(pattern, path) and record['method'].lower() in methods:
                match = (template, methods[record['method'].lower()])
                break
        if match is None:
            raise AssertionError('Unspecified endpoint: ' + path)
        template, operation = match
        response = operation['responses'].get(str(record['status']), operation['responses']['default'])
        schema = response['content']['application/json']['schema']
        rooted = {'components': SPEC['components'], **schema}
        errors = list(Draft202012Validator(rooted, format_checker=FormatChecker()).iter_errors(record['response']))
        if errors:
            # Never echo response values or credentials into CI logs.
            raise AssertionError(operation['operationId'] + ' response invalid at ' + errors[0].json_path + ' (' + errors[0].validator + ')')
        total += 1
    return total


if __name__ == '__main__':
    raw = sys.stdin.read() if not sys.stdin.isatty() else ''
    records = json.loads(raw) if raw.strip() else []
    print(f'OpenAPI valid; {validate(records)} HTTP responses matched the contract.')
