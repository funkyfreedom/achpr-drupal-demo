#!/usr/bin/env python3
"""Checks the sample content: every reference points at something that exists, ids are unique, required fields are filled."""
import json, os, sys, collections, re
C = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'content')
J = lambda n: json.load(open(os.path.join(C, n), encoding='utf-8'))
ids = {}
bad = []
for f in sorted(os.listdir(C)):
    if f == 'gaps.json' or not f.endswith('.json'): continue
    for r in J(f):
        if r['id'] in ids: bad.append('duplicate id ' + r['id'])
        ids[r['id']] = f
def ref(owner, field, vals, prefix):
    for v in vals or []:
        if v is None: continue
        if v not in ids: bad.append('%s: %s points at missing %s' % (owner, field, v))
        elif not v.startswith(prefix): bad.append('%s: %s has wrong kind %s' % (owner, field, v))
docs, recs, decs = J('documents.json'), J('recommendations.json'), J('decisions.json')
for d in docs:
    ref(d['id'], 'type', [d['type']], 'type-'); ref(d['id'], 'countries', d['countries'], 'country-')
    ref(d['id'], 'themes', d['themes'], 'theme-'); ref(d['id'], 'topics', d['topics'], 'topic-')
    ref(d['id'], 'sessions', d['sessions'], 'session-'); ref(d['id'], 'mechanisms', d['mechanisms'], 'mechanism-')
    if not d['title'] or not re.match(r'\d{4}(-\d\d-\d\d)?$', d['date'] or ''): bad.append(d['id'] + ': title or date missing')
    for lang, t in d['translations'].items():
        if lang not in d['body']: bad.append(d['id'] + ': translation without text ' + lang)
        if not t.get('title') or '{' in t['title']: bad.append(d['id'] + ': bad translated title')
    for lang, b in d['body'].items():
        if re.search(r'<[^>]*\sdata-', b) or '<script' in b: bad.append(d['id'] + ': working marks left in ' + lang)
for r in recs:
    ref(r['id'], 'document', [r['document']], 'doc-'); ref(r['id'], 'addressees', r['addressees'], 'addressee-')
    ref(r['id'], 'countries', r['countries'], 'country-'); ref(r['id'], 'standards', r['standards'], 'standard-')
    ref(r['id'], 'themes', r['themes'], 'theme-'); ref(r['id'], 'topics', r['topics'], 'topic-')
for d in decs:
    ref(d['id'], 'countries', d['countries'], 'country-')
    pids = {p['id'] for p in d['paragraphs']}
    for c in d['citations']:
        if c['from_paragraph'] not in pids: bad.append(d['id'] + ': citation from unknown paragraph ' + str(c['from_paragraph']))
        ref(d['id'], 'citation', [c['to_decision']], 'decision-')
    for p in d['provisions']:
        ref(d['id'], 'provision', [p['instrument']], 'instrument-')
        if p['from_paragraph'] not in pids: bad.append(d['id'] + ': provision from unknown paragraph')
print('records', len(ids), '| documents', len(docs), '| recommendations', len(recs), '| decisions', len(decs))
print('citations', sum(len(d['citations']) for d in decs), 'of which inside the sample', sum(c['target_in_sample'] for d in decs for c in d['citations']))
if bad:
    print('FAILED:', len(bad)); [print(' ', b) for b in bad[:25]]; sys.exit(1)
print('All checks passed.')
