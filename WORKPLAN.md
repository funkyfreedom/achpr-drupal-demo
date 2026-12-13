# ACHPR Drupal feasibility demo: work plan

Written 13 December 2026 for Daniel D'Esposito (Nonprofit Builder Sàrl). It is meant to be picked up by any Claude session, so it repeats the context a newcomer needs.

## 1. Why we are doing this

Daniel is bidding on the African Commission on Human and Peoples' Rights (ACHPR) request for proposals to redesign its website (ACHPR/RFP/04/2026, due 20 December 2026, 17:00 GMT). The RFP asks for a current open-source CMS such as Drupal, six languages, a document library, full-text search and content migration.

Daniel already runs africanstandards.org, a static site that indexes 4,209 ACHPR documents, with a case law analyser, recommendations, charts and a map. The demo answers one question before the bid goes in: **can the same functions run on Drupal without nasty surprises?**

It is a feasibility test. It is not the final site and not a design proposal.

**Done means:** a Drupal site on our own server, holding the sample content in at least English and French, where each function in section 5 either works or has a written note saying what blocked it and what it would take.

## 2. What exists today

| Thing | Where | State |
|---|---|---|
| African Standards site and data | GitHub `funkyfreedom/africanstandards`, branch `main` (live), branch `french-test` (French test) | Live |
| Source texts | GitHub `funkyfreedom/achpr-sources` | Live |
| Session documents app (reads the Commission's SharePoint) | GitHub `funkyfreedom/sessiondemo`, live at sessions.africanstandards.org | Live demo |
| Sample content for Drupal | `content/` in this folder | Built and checked, see README.md |
| Server | Hostinger VPS, plan KVM 2 (2 processors, 8 GB, 100 GB), id 2270473 | **Paid, not yet set up** (state `initial`: no operating system or location chosen) |
| Repository for this demo | not created yet | Daniel to create `funkyfreedom/achpr-drupal-demo` |

Sample content: 116 documents (33 of 36 types), 50 with a French machine translation and 6 published in French, 14 decisions with 295 citations (109 inside the sample), 138 recommendations, 7 instruments, and the vocabularies (countries, themes, topics, sessions, mechanisms, addressees, standards). `python3 tools/check_sample.py` must print "All checks passed."

## 3. Constraints found so far

1. **No shell on the server.** The Hostinger connector can set up the server, manage firewall and SSH keys, and deploy **Docker Compose projects from prebuilt images**. It cannot run commands. A Claude cloud session cannot open SSH either. So every install step must run inside containers started by the compose file.
2. **Compose services cannot use `build:`.** Only published images. The compose text is limited to 8,192 characters, or it can be a GitHub repository address.
3. **The Claude workspace can reach** packagist.org, drupal.org, getcomposer.org, npm and PyPI. It has PHP 8.3 with the extensions Drupal needs, Composer and SQLite. So Drupal can be built and tested there first.
4. **The Claude workspace cannot download GitHub release files** (Meilisearch's binary). Meilisearch is therefore tested on the server, from its Docker image.
5. **Programs in the Claude workspace stop a few minutes after each reply.** It is a workbench, not a host.
6. **The demo must not look like an official ACHPR site.** Every page carries "Demonstration. Not an official page of the African Commission", the site is not indexed by search engines, and it sits behind a simple password.

## 4. How it fits together

```
GitHub repo achpr-drupal-demo
  ├─ composer.json, config/sync/        Drupal and its settings, as files
  ├─ web/modules/custom/achpr_*         our small modules
  ├─ content/*.json                     sample content
  ├─ docker-compose.yml                 what the server runs
  └─ scripts/install.sh                 builds the site inside a container

Hostinger server (Docker)
  ├─ init      clones the repo, runs composer, installs Drupal, imports content, indexes search
  ├─ web       Apache + PHP serving Drupal
  ├─ db        MariaDB
  └─ search    Meilisearch

Cloudflare (Daniel's account)  →  address such as drupal-demo.africanstandards.org, HTTPS, password
```

Everything that defines the site lives in the repository. The server can be wiped and rebuilt from it with one deploy. That is also the form a developer would take over if the bid is won.

**Versions:** Drupal 11 (current stable; the Commission runs Drupal 9, which is past end of life), PHP 8.3, MariaDB 11, Meilisearch current stable.

**Contributed modules:** search_api, a Meilisearch backend (compare `search_api_meilisearch` and the official `meilisearch` module, keep the one that supports facets and multilingual indexes best), facets, migrate_plus, migrate_tools, pathauto, metatag, admin_toolbar. From core: language, content_translation, interface translation, content_moderation, workflows, jsonapi, views, media.

**Custom modules, kept small:**

- `achpr_core`: content types, vocabularies, fields, views, as configuration.
- `achpr_migrate`: the imports from `content/*.json`.
- `achpr_caselaw`: paragraph anchors, the citation data as JSON, the bubble chart, "click to see the cited paragraph".
- `achpr_charts`: the performance graph (recommendations and standards over time), the map, year in numbers.

## 5. Functions to prove, with the test for each

| # | Function | Passes when |
|---|---|---|
| F1 | Content model | Document, Decision, Recommendation, Instrument and the 8 vocabularies exist as exported configuration |
| F2 | Import | All sample records import from JSON, a second run changes nothing, counts match `check_sample.py` |
| F3 | Two languages | English and French interface; a document shows its French text under `/fr/`; untranslated documents fall back to English with a visible note; machine translations are labelled |
| F4 | Right-to-left readiness | Arabic enabled, one page renders right-to-left without broken layout (a handful of Arabic titles is enough) |
| F5 | Search | Meilisearch index per language; typing "tortur" finds torture documents; a French query finds French text; results in under 100 ms on the server |
| F6 | Facets | Filter by type, country, theme, session, year, language; counts update |
| F7 | Reading page | Document page with side navigation for long texts, link to the original on achpr.au.int, link to the PDF |
| F8 | Recommendations browser | List filtered by addressee, country, theme, year; each links to its document |
| F9 | Case law analyser | Decision page with numbered paragraphs; a citation opens the cited paragraph; articles of the Charter link to their text |
| F10 | Bubble chart | Citation chart drawn from Drupal data, not from a static file; adding a decision changes it |
| F11 | Performance graph | Home page chart of recommendations per year with the cumulative line, counted live from Drupal |
| F12 | Roles and approval | Editor creates a draft, Approver publishes; a robot role can create drafts through the API and cannot delete |
| F13 | API write | A script creates a draft document with a French translation through JSON:API. This is the proof for the SharePoint robot |
| F14 | Page caching | Pages for visitors who are not logged in come from Cloudflare's cache; publishing clears them |
| F15 | Basics every site needs | Mobile layout with one-line header, accessibility statement in the footer, share image and tags, favicon |

Not in phase 1: the SharePoint robot itself, the digital assistant, Portuguese content, the full archive. Design work, a full calendar year and every page type of African Standards come in phase 2 (steps 11 to 17). Section 8 says how the rest connects later.

## 6. Steps

Two phases. **Phase 1** proves feasibility on a 116-document sample and feeds the bid. **Phase 2** turns the demo into a full working year with every page type of African Standards and its own design, to show the Commission. Each step ends with something that can be checked. Do them in order.

### Phase 1: feasibility (for the bid)

- **Step 0. Repository and server.** Done.
- **Step 1. Drupal skeleton.** Done.
- **Step 2. Content model as configuration (F1).** Done.
- **Step 3. Import (F2, F3 content side).** Done. 26 checks pass; a second run creates nothing.
- **Step 4. Pages and lists (F7, F8, F9, F12).** Done. Document and decision pages, citation preview, library, news, decisions, recommendations, front page, workflow and roles.
- **Step 5. Charts (F10, F11).** Done. Analysis page: citation map and activity by year, from live data.

**Step 6. Server deploy**
- Repository made public for the demo period. Compose project `achpr-demo` on the Hostinger server: code, database (MariaDB), search (Meilisearch), setup, web (Drupal), Caddy (HTTPS and password).
- Address `drupal-demo.africanstandards.org` (DNS record added, not proxied).
- Check: the address asks for the password, then loads the site; setup log ends with "All import checks passed".

**Step 7. Search and facets (F5, F6)**
- search_api with Meilisearch, one index per language, facets on the library (type, country, theme, session, year, language).
- Check: the test queries in F5 and F6, timed; a French search finds French text.

**Step 8. API write and caching (F13, F14)**
- Script that creates a draft with a translation through JSON:API with the robot account.
- Page caching for visitors, cleared on publish.
- Check: the draft appears for the Approver and is invisible to visitors; the second visit shows a cache hit.

**Step 9. Site basics and Arabic (F4, F15)**
- Accessibility statement in the footer, share image and tags, favicon, phone layout checks, Arabic pages checked by eye.

**Step 10. Feasibility report (by 16 December)**
- One page: F1 to F15 as works, works with limits, or blocked, with the reason and the effort to finish. Goes into the bid's methodology section.

### Phase 2: the full demo (after the bid is in)

**Step 11. One full calendar year of documents**
- Year: **2026** (decided 13 December, replacing 2025): 279 documents to 11 December, 175 with French, 22 decisions on communications, 262 recommendations, 22 press releases; 37 documents and 3 decisions are already in the demo. The year is still running: it stays "2026 to date" and the daily update keeps adding to it, which also lets the demo show new documents arriving. To keep the citation map full despite fewer decisions, the older decisions that the 2026 ones cite come in too.
- Every document type of that year: resolutions, concluding observations, decisions, mission and activity reports, mechanism reports, soft law, press releases, statements, session documents.
- Text preparation for the year (requirement A): grade each file, clean text with paragraph numbers, fix scan debris (found in step 5, e.g. 452/13 paragraph 166), official French where it exists, machine French, Portuguese and Arabic for the rest, labelled as such.
- Recommendations extracted, decisions with their citations and Charter references, the sessions of the year.
- Same migrations as phase 1, fed by a new export from `../africanstandards` filtered on the year.
- Check: counts match African Standards for the year; gap report for missing files, missing languages, poor scans.

**Step 12. Design options (Daniel approves before any build)**
- A design of its own, different from African Standards, built on the **Commission's gold and yellow**. The exact colours are read from achpr.au.int and the Commission's logo, not guessed.
- Two or three options shown as previews (front page, a list, a document page, phone view). Nothing is built until Daniel picks one.
- House rules: header on one line on phones, hamburger menu at the top plus a sticky bottom menu, no coloured bars on top of cards, readable contrast (gold on white needs care for text), right-to-left for Arabic.
- Check: Daniel's choice recorded in this file.

**Step 13. The theme**
- A Drupal theme of its own (from core's theme starter kit, replacing Olivero), carrying the approved design, with the charts restyled in the new colours.
- Check: every existing page in the new theme, desktop and phone, English, French and Arabic; no sideways scroll; contrast checked.

**Step 14. Every page type of African Standards, rebuilt in Drupal**
In the order a visitor meets them:
1. Front page: the year in figures, latest news, the standards timeline, recommendations per year.
2. Library and the 35 document-type pages.
3. Document page (exists; restyled).
4. News: every press release, communiqué and statement, newest first, with the "new" marker in the menu.
5. The year in numbers, with year-over-year comparison (documents, decisions, recommendations, state reports, missions per year).
6. Member states: a map and one page per state (its reports, concluding observations, decisions, recommendations, missions).
7. Sessions: one page per session of the year, with its documents (and a link to the Sessions app).
8. Special mechanisms: one page per mechanism (rapporteurs, working groups), with its reports and resolutions.
9. Standard setting: the soft-law instruments, timeline and one page per standard, with where each is cited.
10. Topics and themes: one page per theme and topic.
11. Case law: decisions list, decision page (exists), Charter article pages (which decisions apply each article), instruments, the citation map (exists).
12. Recommendations browser (exists) with the timeline per year.
13. Super search (comes with step 7's facets).
14. Documentation gaps: what is missing, by type and year.
15. About, contact form, accessibility statement.
- Check: each page type next to its African Standards counterpart, same figures for the year.

**Step 15. Search tuned on the full year**
- Re-index the year, check speed and facet counts against Drupal's own counts, synonyms for the six languages' common terms.

**Step 16. Final checks**
- Accessibility (keyboard, screen reader labels, contrast), phone layout, page speed, links, Arabic by eye, every chart against a database count.

**Step 17. Close the demo period**
- Daniel makes the repository private again. The server keeps running on the code it has (the compose file no longer needs the repository to start).
- For later updates while private, either make it public for the time of a deploy, or Daniel creates a read-only access token for this one repository and it goes in the server's environment (repository deploy keys are switched off by the funkyfreedom organisation).
- Short report v2 for the Commission: what the full demo shows, with screenshots.

**Realistic pace:** phase 1, steps 6 to 10, by 16 December. Phase 2 is about a week of work: step 11 (two days, mostly text preparation), steps 12 and 13 (two days including Daniel's choice), step 14 (two to three days), steps 15 to 17 (one day).

## 7. Requirements, improved

Daniel's list, reordered and completed.

**A. Preparing the content (outside Drupal)**
1. Fetch files and pages from achpr.au.int and from SharePoint.
2. Grade each file: clean text, poor text, scanned.
3. Extract text; text recognition for scans; clean HTML with paragraph numbers.
4. Index: type, date, country, session, mechanism, theme, topic, language.
5. Abstracts and keywords, labelled as machine-written until a person approves them.
6. Translation into French, Portuguese and Arabic from English, paragraph by paragraph, with figures protected and a glossary.
7. Compare official translations with the English and report missing paragraphs.
8. Gap report: missing documents, missing languages, poor scans.
9. *Added:* one stable id per document, so re-runs never duplicate.
10. *Added:* redirects from every old achpr.au.int address to the new one.

**B. The website**
1. Content types, vocabularies, templates, views.
2. Languages: the RFP names six (English, French, Arabic, Spanish, Kiswahili, Portuguese). Daniel's list has four. The bid must say which are full and which are interface-only.
3. Faceted search with Meilisearch, with OpenSearch offered as the alternative the RFP names.
4. Case law analyser with bubble chart and cited paragraph.
5. Performance graph and year in numbers.
6. *Added:* recommendations browser, which also feeds the tracking system (ARTDS).
7. *Added:* roles with decentralised entry and central approval (RFP requirement).
8. *Added:* subscriptions and email alerts, media list, social feeds (RFP requirements).
9. *Added:* news section with all press releases.
10. *Added:* accessibility, mobile, page caching, security updates, backups.
11. *Added:* training and manuals, twelve months of support (RFP requirements).

**C. The updating system**
1. A separate program (Node.js, on Cloudflare or the server) watches SharePoint folders.
2. For each new file: text, tags, abstract, translations, through the Claude API on an account the Commission owns.
3. Creates drafts in Drupal through its API; publishing rules per document type.
4. Daily email to the documentalists: published, waiting, failed.
5. *Added:* never deletes; every change can be undone through Drupal's revisions.
6. *Added:* only public material goes in the watched folders.

**D. Around the site**
1. Archive for older years; current years from SharePoint.
2. Sessions app, already built, linked from Drupal.
3. Digital assistant that answers from the Commission's documents with links to sources.

## 8. How the left-out parts connect later

- **SharePoint robot:** F13 proves the Drupal side. The reading side exists in `sessiondemo/src/sharepoint.js`.
- **Digital assistant:** reads the same Meilisearch index as the site search.
- **Tracking system (ARTDS):** reads recommendations from Drupal's API.
- **Portuguese and other languages:** same translation files as French; only content is missing.

## 9. Decisions needed from Daniel

Done: repository public for the demo period (to be locked again in step 17); Ubuntu 24.04 with Docker in Paris; address `drupal-demo.africanstandards.org`.

Open:
1. ~~Which year for phase 2~~ Decided 13 December: **2026** (to date), plus the older decisions it cites.
2. **Design:** pick one of the options in step 12.
3. **Updates after locking the repository:** public during each deploy, or a read-only access token on the server (step 17).

## 10. Risks

- **The install must run without a shell.** If the `init` container fails, the only view is the container status and logs the connector exposes. Mitigation: prove the full install script in the workspace first.
- **Meilisearch module maturity** for multilingual facets is unknown until step 7. Fallback: Search API with the database backend for the demo, noted in the report.
- **Time.** The bid documents are not drafted. Phase 1 must not eat the week; phase 2 starts after the bid is in.
- **Copying while public.** Anyone can copy the code during the demo period. It holds no passwords or prices; the work plan does describe the bid approach. Step 17 locks it again.
- **Gold and yellow are hard to read as text on white.** The design uses them for areas and accents, and keeps body text dark.
