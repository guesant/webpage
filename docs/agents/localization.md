<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# Localization

For changes to locale resolution, translation storage or fallback, first read
[ADR 0001](../adr/0001-internationalization.md), including migration risks.

Messages belonging to the software must be stored in the versioned PHP catalogs
under `src/config/common/messages/{locale}/`. Use stable semantic identifiers,
the `TranslatorInterface` through dependency injection, and ICU MessageFormat
parameters for interpolation and pluralization. Do not add user-facing literal
messages to PHP views, handlers, services, HTML attributes, or JavaScript.

Editorial content belongs to translated relational entities in the database; it
must not be copied into message catalogs. Identity values are provided by the
central `SiteIdentity` configuration. Technical identifiers and persisted data
remain language-neutral.
Keep category identity stable across posts. Resolve labels in the content
locale so renaming a category cannot leave stale labels on post translations.

Read institutional copy as a complete translation through ContentBlockRepository
using stable application-owned keys. Never mix fields from different locales.
Operator-authored public maintenance or lockdown notices are operational
content and must be stored per registered content locale. Do not display a
notice in another locale when the requested version is absent; use the
localized catalog default instead.

Use `yiisoft/validator` for structured form validation when a form requires
rules. Rules must emit semantic message identifiers and use the request-scoped
translator category; do not place translated validation sentences in actions,
models, or services.

Keep interface, editorial and original locales distinct. Resolve the interface
locale once in LocaleMiddleware. Inspect LocaleRegistry for supported locales
and its resolution order. Use canonical BCP 47 keys for routes and links.
Configure language preferences explicitly in the registry alias map.
Test explicit URL/query choices against authenticated admin preferences, cookies, `Accept-Language` and the default, in that order.
Preserve the English default and fallback defined by the ADR. Keep translated
values out of route names, database keys and control flow.

## Catalog changes

Update each registered catalog for changed messages. Before extraction or
adding a message category, follow the [catalog workflow](../adr/0001-internationalization.md#catalog-workflow).
Check dynamic keys manually because the extractor may miss them.

Run the catalog check for localized changes.

```bash
./tatu tasks i18n-check
```

For visual expansion checks, generate a temporary English-based catalog and
keep it out of commits.

```bash
./tatu tasks i18n-pseudo
```

## Public paths

Register only the matching language column. A mismatched path returns 404.
Generate links through PortalRoute and use the published translation slug.

| en-US          | pt-BR                  |
| -------------- | ---------------------- |
| /me            | /sobre                 |
| /resume        | /curriculo             |
| /design-guide  | /guia-de-design        |
| /follow/       | /acompanhe/            |
| /posts/        | /publicacoes/          |
| /posts/{slug}/ | /publicacoes/{slug}/   |
| /posts/page/1/ | /publicacoes/pagina/1/ |

Keep feed filenames stable under the localized directory.
