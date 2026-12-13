#!/usr/bin/env python3
"""Builds the sample content for the Drupal feasibility demo from the African Standards data.

Reads   ../africanstandards (library.json, standards.json, pipeline/out/caselaw_data.json, docs/, and the
        French test on branch french-test)
Writes  content/*.json : one file per Drupal content type or vocabulary, with stable string ids,
        ready for Drupal's Migrate (JSON source) or a JSON:API loader.
Nothing here is invented: every field is copied from the African Standards data.
"""
import json, os, re, subprocess, collections, sys
from bs4 import BeautifulSoup

HERE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
AS = os.environ.get('AFRICANSTANDARDS', os.path.join(HERE, '..', 'africanstandards'))
OUT = os.path.join(HERE, 'content')
os.makedirs(OUT, exist_ok=True)
ACHPR = 'https://achpr.au.int'
PER_TYPE = 3

L = json.load(open(os.path.join(AS, 'library.json')))
S = json.load(open(os.path.join(AS, 'standards.json')))
CL = json.load(open(os.path.join(AS, 'pipeline', 'out', 'caselaw_data.json')))
DOCS = L['docs']


def slug(s):
    return re.sub(r'[^a-z0-9]+', '-', s.lower()).strip('-')[:60]


def git_show(path):
    r = subprocess.run(['git', '-C', AS, 'show', 'french-test:' + path], capture_output=True)
    return r.stdout.decode('utf-8') if r.returncode == 0 else None


def article(html_text):
    """The readable text of a View online page, without the site's own note."""
    if not html_text:
        return None, None
    soup = BeautifulSoup(html_text, 'html.parser')
    art = soup.select_one('article.doc-text')
    if not art:
        return None, None
    for n in art.select('.doc-note, .i18n-note, script, style'):
        n.decompose()
    for n in art.find_all(True):  # drop the translation layer's working marks
        for k in [k for k in n.attrs if k.startswith('data-')]:
            del n[k]
    for a in art.select('a[href^="/"]'):  # links to African Standards pages: keep the words, drop the link
        a.unwrap()
    h1 = soup.select_one('h1')
    body = ''.join(str(c) for c in art.contents).strip()
    return body, (h1.get_text(' ', strip=True) if h1 else None)


# ---------------------------------------------------------------- vocabularies
types = [{'id': 'type-' + slug(t['n']), 'name': t['n']} for t in L['types']]
countries = [{'id': 'country-' + k.lower(), 'iso2': k, 'name': v['n']} for k, v in L['countries'].items()]
themes = [{'id': 'theme-' + slug(t['n']), 'name': t['n']} for t in L['themes']]
topics = [{'id': 'topic-' + slug(t['n']), 'name': t['n']} for t in L['topics']]
sessions = [{'id': 'session-%d' % s['i'], 'name': s['n'], 'number': s.get('num'), 'kind': s.get('kind'),
             'dates': s.get('date'), 'place': s.get('place'), 'format': s.get('fmt'),
             'achpr_url': ACHPR + s['u'] if s.get('u') else None} for s in L['sessions']]
mechs = [{'id': 'mechanism-' + slug(m.get('short') or m['n']), 'name': m['n'], 'short_name': m.get('short'),
          'about': m.get('about')} for m in L['mechs']]
addressees = [{'id': 'addressee-' + slug(a), 'name': a} for a in S['addr']]
standards = [{'id': 'standard-' + slug(s), 'name': s} for s in S['std']]
instruments = [{'id': 'instrument-' + i['key'], 'name': i['name'], 'short_name': i.get('short'), 'source_url': i.get('source'),
                'articles': [{'number': k, 'text': v} for k, v in (i.get('articles') or {}).items()]} for i in CL['instruments']]

# ---------------------------------------------------------------- which documents
fr_files = subprocess.run(['git', '-C', AS, 'ls-tree', '--name-only', 'french-test', 'i18n/fr/docs/'],
                          capture_output=True, text=True).stdout.split()
FR = {int(os.path.basename(f).split('-')[0]): f for f in fr_files}
chosen = set(FR)
by_type = collections.defaultdict(list)
for i, d in enumerate(DOCS):
    if d.get('h') and d.get('d'):
        by_type[d['ty']].append(i)
for ty, ids in by_type.items():
    have = sum(1 for i in chosen if DOCS[i]['ty'] == ty)
    ids.sort(key=lambda i: (not DOCS[i]['d'].startswith('2025'), -int(DOCS[i]['d'][:4]), DOCS[i]['d']), reverse=False)
    # 2025 first, then the most recent other years
    for i in ids:
        if have >= PER_TYPE:
            break
        if i not in chosen:
            chosen.add(i); have += 1

gaps = []
documents = []
for i in sorted(chosen):
    d = DOCS[i]
    rel = (d.get('h') or '').strip('/')
    body_en = title_page = None
    if rel:
        p = os.path.join(AS, rel, 'index.html')
        if os.path.exists(p):
            body_en, title_page = article(open(p, encoding='utf-8').read())
    lang_art = None
    if rel and os.path.exists(os.path.join(AS, rel, 'index.html')):
        m = re.search(r'<article class="doc-text" lang="([a-z-]+)"', open(os.path.join(AS, rel, 'index.html'), encoding='utf-8').read())
        lang_art = m.group(1) if m else None
    rec = {
        'id': 'doc-%d' % i,
        'achpr_node': d.get('n'),
        'title': d['t'],
        'date': d.get('d'),
        'date_precision': 'day' if re.match(r'\d{4}-\d\d-\d\d$', d.get('d') or '') else 'year',
        'type': types[d['ty']]['id'],
        'countries': ['country-' + c.lower() for c in d.get('c', [])],
        'themes': [themes[x]['id'] for x in d.get('th', [])],
        'topics': [topics[x]['id'] for x in d.get('tp', [])],
        'sessions': ['session-%d' % x for x in d.get('s', [])],
        'mechanisms': [mechs[x]['id'] for x in d.get('m', [])],
        'achpr_url': ACHPR + d['u'],
        'files': [{'url': ACHPR + p[0] if p[0].startswith('/') else p[0], 'language': p[1] or None} for p in d.get('p', [])],
        'languages_on_achpr': d.get('l', []),
        'original_language': lang_art or 'en',
        'excerpt': d.get('ex'),
        'body': {},
        'translations': {},
    }
    if body_en:
        rec['body'][rec['original_language']] = body_en
    else:
        gaps.append({'id': rec['id'], 'title': d['t'], 'gap': 'no readable text'})
    if i in FR:
        meta = json.loads(git_show(FR[i]))
        page = git_show('fr/' + rel + '/index.html') if rel else None
        body_fr, title_fr = article(page)
        seg_title = next((s['fr'] for s in meta['segments'] if s.get('title')), None)
        if body_fr:
            rec['body']['fr'] = body_fr
            rec['translations']['fr'] = {'title': title_fr or seg_title, 'kind': 'machine', 'by': meta.get('by'),
                                         'date': meta.get('translated'), 'from': meta.get('original_language'),
                                         'paragraphs': len(meta['segments'])}
        else:
            gaps.append({'id': rec['id'], 'title': d['t'], 'gap': 'French translation exists but its page was not found'})
    if 'fr' in rec['languages_on_achpr'] and 'fr' not in rec['body']:
        gaps.append({'id': rec['id'], 'title': d['t'], 'gap': 'official French exists on achpr.au.int, not yet fetched or compared'})
    documents.append(rec)

# ---------------------------------------------------------------- recommendations of those documents
recommendations = []
for k, r in enumerate(S['recs']):
    if r[0] in chosen:
        recommendations.append({
            'id': 'rec-%d' % k, 'document': 'doc-%d' % r[0], 'text': r[1], 'heading': r[2] or None,
            'source_kind': S['types'][r[3]], 'addressees': [addressees[a]['id'] for a in r[4]],
            'countries': ['country-' + c.lower() for c in r[5]], 'standards': [standards[s]['id'] for s in r[6]],
            'charter_articles': r[7], 'themes': [themes[x]['id'] for x in r[8]], 'topics': [topics[x]['id'] for x in r[9]],
            'year': r[10]})

# ---------------------------------------------------------------- decisions: a connected cluster plus recent ones
D = CL['decisions']
full = [i for i, d in enumerate(D) if d.get('status') == 'full' and d.get('paras')]
cited = collections.Counter(c['to'] for i in full for c in D[i].get('cites', []) if c.get('to') is not None)
hub = max(full, key=lambda i: len({c['to'] for c in D[i].get('cites', []) if c.get('to') in full}))
pick = [hub] + [t for t, _ in collections.Counter(c['to'] for c in D[hub]['cites'] if c.get('to') in full).most_common(7)]
pick += [t for t, _ in cited.most_common(12) if t in full and t not in pick][:3]
recent = sorted((i for i in full if i not in pick), key=lambda i: D[i].get('date') or '', reverse=True)[:3]
pick = list(dict.fromkeys(pick + recent))
PID = {i: 'decision-' + D[i]['slug'] for i in pick}
name2iso = {v['n']: k for k, v in L['countries'].items()}
decisions = []
for i in pick:
    d = D[i]
    decisions.append({
        'id': PID[i], 'title': d['title'], 'communication_numbers': d.get('nums', []), 'date': d.get('date'), 'year': d.get('year'),
        'countries': ['country-' + name2iso[s].lower() for s in d.get('states', []) if s in name2iso],
        'states_as_written': d.get('states', []), 'sessions_as_written': d.get('sessions', []),
        'outcome': d.get('outcome', []), 'violations': d.get('violations', []),
        'achpr_url': d.get('page'), 'pdf_url': d.get('pdf'), 'text_from_scan': bool(d.get('ocr')),
        'paragraphs': [{'id': p['id'], 'number': p.get('n'), 'text': p['t']} for p in d['paras']],
        'citations': [{'from_paragraph': c.get('para'), 'to_decision': PID.get(c.get('to')), 'to_communication': c.get('num'),
                       'to_paragraph': c.get('pin'), 'quote': c.get('q'), 'target_in_sample': c.get('to') in PID}
                      for c in d.get('cites', [])],
        'provisions': [{'instrument': 'instrument-' + r['ins'], 'article': r.get('art'), 'sub': r.get('sub') or None,
                        'from_paragraph': r.get('para'), 'quote': r.get('q')} for r in d.get('refs', [])],
    })

# ---------------------------------------------------------------- write
def dump(name, data):
    json.dump(data, open(os.path.join(OUT, name), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    print('%-28s %6d' % (name, len(data)))

used = lambda key: {x for d in documents for x in d[key]} | {x for r in recommendations for x in r.get(key, [])} | {x for d in decisions for x in d.get(key, [])}
dump('vocab_document_types.json', types)
dump('vocab_countries.json', countries)
dump('vocab_themes.json', themes)
dump('vocab_topics.json', topics)
dump('vocab_sessions.json', sessions)
dump('vocab_mechanisms.json', mechs)
dump('vocab_addressees.json', addressees)
dump('vocab_standards.json', standards)
dump('instruments.json', instruments)
dump('documents.json', documents)
dump('recommendations.json', recommendations)
dump('decisions.json', decisions)
dump('gaps.json', gaps)
