#!/usr/bin/env python3
"""Turns the neutral sample files in content/ into flat files that Drupal's Migrate reads: content/drupal/*.json.

One record per row, every value already in the shape the Drupal field wants:
dates as YYYY-MM-DD, paragraphs and articles as HTML with anchors, one row per translation.
Nothing is added that is not in content/.
"""
import json, os, html

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, 'content')
OUT = os.path.join(SRC, 'drupal')
os.makedirs(OUT, exist_ok=True)
J = lambda n: json.load(open(os.path.join(SRC, n), encoding='utf-8'))
E = html.escape


def dump(name, rows):
    json.dump(rows, open(os.path.join(OUT, name), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    print('%-28s %5d' % (name, len(rows)))


# vocabularies: same rows, renamed only where Drupal needs it
for v in ['document_types', 'countries', 'themes', 'topics', 'sessions', 'mechanisms', 'addressees', 'standards']:
    rows = J('vocab_%s.json' % v)
    for r in rows:
        r['name'] = (r.get('name') or r['id'])[:255]
    dump('term_%s.json' % v, rows)

# documents: the original language version, then one row per translation
docs = J('documents.json')
base, tr = [], []
for d in docs:
    orig = d['original_language']
    date = d['date'] if len(d['date']) == 10 else d['date'] + '-01-01'
    base.append({
        'id': d['id'], 'langcode': orig, 'title': d['title'][:255], 'body': d['body'].get(orig),
        'date': date, 'date_precision': d['date_precision'], 'type': d['type'],
        'countries': d['countries'], 'themes': d['themes'], 'topics': d['topics'], 'sessions': d['sessions'],
        'mechanisms': d['mechanisms'], 'achpr_url': d['achpr_url'], 'achpr_node': d['achpr_node'],
        'files': [{'uri': f['url'], 'title': (f['language'] or 'PDF').upper()} for f in d['files']],
        'langs_on_achpr': d['languages_on_achpr'], 'excerpt': d['excerpt'], 'kind': 'original',
    })
    for lang, t in d['translations'].items():
        if lang == orig:
            continue
        tr.append({
            'id': d['id'] + ':' + lang, 'document': d['id'], 'langcode': lang, 'title': (t.get('title') or d['title'])[:255],
            'body': d['body'][lang], 'kind': t['kind'],
            'note': 'Translated from %s by %s on %s, not reviewed' % ({'en': 'English', 'fr': 'French'}.get(t['from'], t['from']), t['by'], t['date']),
        })
dump('documents.json', base)
dump('document_translations.json', tr)

# instruments: articles as anchored HTML
ins = []
for i in J('instruments.json'):
    body = ''.join('<section id="art-%s"><h3>Article %s</h3><p>%s</p></section>' % (E(str(a['number'])), E(str(a['number'])), E(a['text']).replace('\n', '<br>'))
                   for a in i['articles'])
    ins.append({'id': i['id'], 'title': i['name'], 'short_name': i.get('short_name'), 'url': i.get('source_url'), 'body': body,
                'article_count': len(i['articles'])})
dump('instruments.json', ins)

# decisions: paragraphs as anchored HTML; citations and provisions as their own rows
decs, cites, provs = [], [], []
for d in J('decisions.json'):
    body = ''.join('<p id="%s"><span class="pnum">%s</span> %s</p>' % (E(p['id']), E(str(p['number'] or '')), E(p['text'])) for p in d['paragraphs'])
    decs.append({'id': d['id'], 'title': d['title'][:255], 'numbers': d['communication_numbers'],
                 'date': d['date'] if d['date'] and len(d['date']) == 10 else ((d['year'] or '1900') + '-01-01'),
                 'countries': d['countries'], 'outcome': d['outcome'], 'sessions_text': d['sessions_as_written'],
                 'body': body, 'achpr_url': d['achpr_url'], 'pdf_url': d['pdf_url'], 'from_scan': d['text_from_scan'],
                 'paragraph_count': len(d['paragraphs'])})
    for k, c in enumerate(d['citations']):
        cites.append({'id': '%s:c%d' % (d['id'], k), 'title': 'Citation of %s in %s' % (c['to_communication'] or 'a decision', d['title'][:120]),
                      'from_decision': d['id'], 'from_paragraph': c['from_paragraph'], 'to_decision': c['to_decision'],
                      'to_communication': c['to_communication'], 'to_paragraph': c['to_paragraph'], 'quote': c['quote']})
    for k, p in enumerate(d['provisions']):
        provs.append({'id': '%s:r%d' % (d['id'], k), 'title': 'Article %s in %s' % (p['article'], d['title'][:120]),
                      'from_decision': d['id'], 'from_paragraph': p['from_paragraph'], 'instrument': p['instrument'],
                      'article': p['article'], 'sub': p['sub'], 'quote': p['quote']})
dump('decisions.json', decs)
dump('citations.json', cites)
dump('provisions.json', provs)

# recommendations: title is the start of the text
recs = []
for r in J('recommendations.json'):
    t = r['text']
    title = t if len(t) <= 120 else t[:117].rsplit(' ', 1)[0] + '...'
    recs.append(dict(r, title=title))
dump('recommendations.json', recs)
