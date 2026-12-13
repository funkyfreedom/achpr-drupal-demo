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

Not in this demo: the SharePoint robot itself, the digital assistant, Portuguese content, design work, the full archive. Section 8 says how each connects later.

## 6. Steps

Each step ends with something that can be checked. Do them in order; steps marked (parallel) can overlap.

**Step 0. Repository and server (Daniel, 10 minutes)**
- Create `funkyfreedom/achpr-drupal-demo` on GitHub and attach it to the session. Decide public or private (see section 9).
- Approve setting up the server: Ubuntu 24.04 with Docker, a European data centre.

**Step 1. Drupal skeleton in the workspace**
- `composer create-project drupal/recommended-project`, add the modules, install with SQLite, enable English, French, Arabic.
- Check: `drush status` reports a working site; home page returns 200 from PHP's built-in server.

**Step 2. Content model as configuration (F1)**
- Build types, fields and vocabularies, export to `config/sync`.
- Decisions: paragraphs stay inside the body HTML with their ids (`p1`, `p2`...). Citations and Charter references are their own small content type, so Views and the charts can count them.
- Check: a fresh install plus `drush config:import` recreates the model with no errors.

**Step 3. Import (F2, F3 content side)**
- Migrations for vocabularies, instruments, documents with translations, recommendations, decisions, citations.
- Check: counts equal the sample (116, 138, 14, 295, 7); second run reports 0 changes; 56 documents have French.

**Step 4. Pages and lists (F7, F8, F9, F12)**
- Views for the library, recommendations, decisions, news; templates for document and decision pages; workflow with Draft and Published; roles.
- Check: screenshots of each page type in English and French, desktop and phone.

**Step 5. Charts (F10, F11) (parallel with 4)**
- Move the chart code from `africanstandards/app.js` into the two modules, fed by JSON that Drupal produces.
- Check: charts render; numbers on the chart equal a database count.

**Step 6. Server deploy**
- Set up the server through the Hostinger connector, deploy the compose project, point a Cloudflare address at it with HTTPS, password and "noindex".
- Check: the address loads the site; `init` finished without error; the four containers are healthy.

**Step 7. Search and facets on the server (F5, F6)**
- Connect search_api to Meilisearch, one index per language, facets on the library.
- Check: the queries in F5 and F6, timed.

**Step 8. API write and caching (F13, F14)**
- Script that creates a draft with a translation through JSON:API with the robot account.
- Cloudflare cache rule for visitors, purge on publish.
- Check: the draft appears for the Approver; response headers show a cache hit on the second visit.

**Step 9. Basics and Arabic (F4, F15)**

**Step 10. Feasibility report**
- One page: each function F1 to F15 as works, works with limits, or blocked, with the reason and the effort to finish. This page goes into the bid's methodology section.

**Realistic pace:** steps 1 to 3 today. Steps 4 to 7 tomorrow. Steps 8 to 10 on the third day. The bid deadline is 20 December, so the demo should stop by 16 December whatever its state, and the report is written from what exists.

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

1. **Repository public or private?** Public is simplest: the server fetches it with no key, and the content is public Commission material. Private works too, with a read-only key stored on the server.
2. **Server setup:** approve Ubuntu 24.04 with Docker in a European data centre.
3. **Address:** suggest `drupal-demo.africanstandards.org`.
4. **Who implements:** this plan works for any Claude session. A new session needs the repository attached, the Hostinger and Cloudflare connectors, and the same allowed sites.

## 10. Risks

- **The install must run without a shell.** If the `init` container fails, the only view is the container status and logs the connector exposes. Mitigation: prove the full install script in the workspace first.
- **Meilisearch module maturity** for multilingual facets is unknown until step 7. Fallback: Search API with the database backend for the demo, noted in the report.
- **Time.** The bid documents are not drafted. The demo must not eat the week.
