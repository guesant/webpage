<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# ADR 0001: Internationalization as an architectural requirement

- Status: accepted
- Date: 2026-12-22

## Context

The application contains a public portal, blog, authentication entry points and
an administrative panel. They must support `en-US` and `pt-BR` now and allow
additional locales without duplicating feature implementations. Interface
messages and editorial content have different ownership and lifecycle rules.

## Decision

Use Yii3's translator abstractions with `yiisoft/translator-message-php`,
`yiisoft/i18n`, PHP Intl and ICU MessageFormat. PHP arrays under
`src/config/common/messages/{locale}/app.php` are the versioned source for
software messages. Semantic identifiers are stable and independent of their
language. The translator uses `en-US` as both default and fallback locale.

`LocaleRegistry` is the only registry of supported locales and maps BCP 47
identifiers to public URL segments. `LocaleMiddleware` resolves the interface
locale once per request, in this order: explicit URL/query, authenticated
administrative session preference, persisted cookie, `Accept-Language`, then
the default. It synchronizes the Yii locale provider, translator and WebView.
Public URLs use canonical registry keys such as `/en-US` and `/pt-BR`.
Yii I18n supplies BCP 47 casing. Exact tags take precedence over explicit
case-insensitive aliases (`en` and `pt`). No regional truncation applies.
Middleware returns a root-relative 308 before dispatch, preserving
the suffix and query. Listing and article routes accept both slash forms and the
legacy first-page path serves the listing directly. The canonical link uses
the configured domain and the preferred named route, keeping aliases out of
metadata and avoiding a second redirect.

Identity data is provided by the central `SiteIdentity` configuration. Technical
identifiers and stored dates remain language-neutral. Interface locale,
editorial content locale and original locale are separate values.

Editorial fields are stored in relational translation tables. Posts keep global
identity and shared properties in `post`; translated title, summary, body, slug,
status and publication dates are stored in `post_translation`. Each locale has
its own publication lifecycle. The same pattern is used only for entities that
exist in the application; no generic EAV translation table is introduced.

Blog categories use `category` and `category_translation`; each post translation
references a category identity and resolves its label using the exact content
locale. The legacy model stored a free-form label per post translation and
provided no reliable mapping between translated labels. Migration creates one
category identity for each distinct locale/name pair and preserves every label;
it does not guess that labels in different languages refer to the same term.
Administrators can attach a translation to an existing category identity from
the category page.

The legacy migration derives each post's original locale from its stored
`language` value. It copies the legacy entity slug to every existing translation
row because the old schema had only one shared slug. Existing rows for other
locales remain drafts until an administrator publishes them. Future-dated
legacy publications move to `scheduled_at`; past or current dates move to
`published_at`. The migration test seeds both an alternate translation and a
future post in a disposable PostgreSQL database before applying the new schema.

Fixed institutional copy that belongs to the site's editorial identity is
stored in content_block and content_block_translation. The initial blocks are
stable application-owned keys for the home introduction, profile introduction,
blog/feed descriptions and institutional footer description. They are read as
complete translations by ContentBlockRepository; no field or locale mixing and
no catalog fallback is allowed for these blocks. This is not a generic CMS or
page-builder model.

Operator-authored maintenance and lockdown notices are runtime operational
content, separate from interface messages. The runtime mode file stores a
message per registered content locale; the public response selects only the
exact interface locale and otherwise uses the localized catalog default. A
legacy single-message value has no reliable language metadata, so it remains
visible in the administrative form for manual classification and is never
presented publicly as though it belonged to a known locale. Environment-based
message overrides are assigned to `en-US`, the documented default locale.

Public repositories select one exact published translation for the requested
content locale. They never mix fields from different translations. Missing
editorial translations are not represented as published content. Message
fallback is allowed for resilience, but catalog consistency is checked in CI.

Named Yii Router routes generate public URLs. Locale-aware helpers only select
the registered locale route prefix and pass route arguments and query parameters
to `UrlGeneratorInterface`; they do not concatenate untrusted locale values into
filesystem paths or redirect targets.

Editorial HTML is sanitized before presentation. Markdown conversion strips raw
HTML and the presentation boundary removes disallowed elements, attributes and
unsafe URL schemes. This protects existing content as well as newly submitted
administrative content.

Editorial form validation uses the installed `yiisoft/validator` with the
request-scoped application translator and `app` category. Validation rules emit
semantic catalog identifiers; the action never embeds a localized sentence in
its domain or transport validation logic.

## Alternatives considered

- Translating user-interface strings in the database: rejected because software
  messages are versioned with the code and need deterministic deployments.
- JSON, gettext or an external translation service: rejected for this phase;
  PHP arrays integrate directly with the installed Yii3 message source and keep
  the operational model simple. The official translator abstraction leaves the
  storage format replaceable later.
- A generic entity/field/value table or JSON columns: rejected because they
  weaken relational constraints, indexes and independent publication state.
- Duplicated templates per language: rejected because feature code would drift
  and adding a locale would require structural changes.

## Validation and operations

`yiisoft/translator-extractor` is configured as a development dependency. The
`i18n-check` Moon task checks catalog parity, empty values, ICU parameter parity,
semantic identifiers, literal and dynamic translation calls, visible HTML text
nodes, localized attributes and common JavaScript user-message sinks. It allows
only explicitly documented technical route identifiers. Tests cover locale
normalization, precedence, URL canonicalization, formatting, catalog use and
editorial HTML sanitization. `i18n-pseudo` derives an expanded development
catalog while preserving ICU parameters and syntax; it is never registered at
runtime.

To add a message, add its semantic key to both catalogs, use the injected
translator or `Locale` helper, then run the extractor and checker. To add a
locale, register its BCP 47 identifier, optional aliases, native name and direction
in `LocaleRegistry`, create its PHP catalog, add it to extractor verification,
and add tests for routing and fallback. To add editorial translations, create a
row in the entity's translation table and query it by exact locale; do not place
editorial text in a message catalog.

### Catalog workflow

Run from the repository root after installing development dependencies in Lima.
Rebuild the Yii configuration after changing DI. Review the extractor output
before committing because the writer can modify the catalogs.

```bash
./tatu tasks exec 'source .config/container/php.sh; cd src; run_composer yii-config-rebuild'
./tatu tasks exec 'source .config/container/php.sh; cd src; run_php_container php yii translator/extract src --languages=en-US,pt-BR --category=app --except=vendor --except=tests'
./tatu tasks exec 'source .config/container/php.sh; cd src; run_php_container php tools/i18n-check.php'
./tatu tasks test
```

The extractor discovers literal calls it recognizes. View helpers and dynamic
keys can fall outside that set. Compare the returned PHP arrays by key and
value after extraction, as serialization can change ordering and whitespace.
Keep existing translations and the license header when reviewing the diff.

For a new category, register its source with the runtime translator and
extractor, create a matching PHP array for every locale and extend the parity
check to include that category. Use a literal category in translation calls.
For a form, translate labels in the view and pass semantic validation keys to
the validator. Keep the submitted content locale separate from the request
locale. Escape translated text once using the view helper.

## Consequences and limitations

The application now has one request-level locale context and a single catalog
format. ICU and PHP Intl provide pluralization and localized date formatting.
Public article language links resolve the same stable post when a published
translation exists and otherwise return to the localized blog listing.

The current scope does not add a generic CMS or automatic translation. The
authenticated preference is session-scoped because the current application has
no user-profile persistence model; the cookie remains the cross-session
preference. Content blocks are seeded and versioned by migration because the
application has no administrative editor for institutional copy. Static checks
cover PHP-rendered templates, localized JavaScript sinks and generated
catalogs; human review remains necessary for external integrations and
editorial taxonomy governance.

The legacy schema cannot represent per-translation publication dates or
statuses. Downgrading the localization migrations therefore cannot restore
those independent lifecycle values for alternate translations. Do not use a
downgrade as a production rollback after editors have changed translation
publication state; preserve a database backup and perform a forward repair.
