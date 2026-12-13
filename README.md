# ACHPR Drupal feasibility demo: sample content

Sample content for testing a Drupal build of the African Commission's website. Everything is copied from the African Standards data (africanstandards.org). Nothing is invented.

Rebuild with `python3 tools/export_sample.py`, then check with `python3 tools/check_sample.py`. Both expect the `africanstandards` repository next to this folder, with its `french-test` branch fetched.

## What is in `content/`

| File | Records | Becomes in Drupal |
|---|---|---|
| `documents.json` | 116 | Content type **Document** |
| `decisions.json` | 14 | Content type **Decision**, with paragraphs and citations |
| `recommendations.json` | 138 | Content type **Recommendation**, each linked to its document |
| `instruments.json` | 7 | Content type **Instrument**, with its articles |
| `vocab_document_types.json` | 36 | Vocabulary Document type |
| `vocab_countries.json` | 55 | Vocabulary Country (ISO code kept) |
| `vocab_themes.json` | 23 | Vocabulary Theme |
| `vocab_topics.json` | 71 | Vocabulary Topic |
| `vocab_sessions.json` | 130 | Vocabulary Session |
| `vocab_mechanisms.json` | 16 | Vocabulary Special mechanism |
| `vocab_addressees.json` | 11 | Vocabulary Addressee (for recommendations) |
| `vocab_standards.json` | 54 | Vocabulary Standard cited |
| `gaps.json` | 41 | Not imported: the list of what is missing |

Every record has a stable `id` (for example `doc-3548`, `country-ke`). References between files use those ids, so the import can run in any order after the vocabularies.

## The sample

- **Documents:** the 50 documents that have a French machine translation, plus the three most recent documents with readable text for each type (2025 first). 33 of the 36 types are covered; three types have no document with readable text.
- **Languages:** 110 documents are in English, 6 were published in French. 50 carry a French translation, marked `kind: machine` with the date and the model.
- **Decisions:** one recent decision that cites many others, the decisions it cites most, the most cited decisions overall, and three recent ones. 295 citations, 109 of them between decisions inside the sample, so the citation graph and "click to see the cited paragraph" can be tested.
- **Recommendations:** all 138 recommendations extracted from the sample documents.

## Fields worth knowing

- `body` holds clean HTML per language (`en`, `fr`). Paragraphs keep their `id` (`p1`, `p2`...), which is what paragraph links and citations point at.
- `translations.fr` says how the French was made. Official French from achpr.au.int is not in this sample yet (see gaps).
- `date_precision` is `day` or `year`: four documents only have a year.
- `files` lists the PDFs on achpr.au.int. The demo links to them; it does not copy them.

## Known gaps (also in `gaps.json`)

- 38 documents have an official French version on achpr.au.int that has not been fetched or compared with the English.
- 3 decisions on communications have no readable text.
- Portuguese and Arabic are not in the sample yet.
