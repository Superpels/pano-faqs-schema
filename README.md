# Pano FAQ Schema

A WordPress plugin that prints an accessible FAQ accordion and one `FAQPage` JSON-LD block per page. Editors can write the questions in a block or on a category, and a theme can pass its own.

- Requires WordPress 6.5 and PHP 8.0.
- No jQuery and no front-end framework.
- CSS and JavaScript load only on pages that contain a FAQ.

## Ways to add a FAQ

| Where | How |
|---|---|
| Editor | The **FAQ** block |
| Content | `[pano_faq term="climbing" section_title="FAQs"]` |
| Theme template | `<?php pano_faq( $items, array( 'heading_level' => 2 ) ); ?>` |
| Category archive | Write the questions on the category screen and tick **Show automatically after the category description** |

All of them end in the same method, `Core::output()`, so the markup, the escaping and the schema are written once.

`$items` is a list of arrays with `question` (plain text), `answer` (HTML allowed) and an optional `anchor`. The options are documented in [`includes/template-tags.php`](includes/template-tags.php).

## Decisions

**Native `<details>` and `<summary>`.** The browser handles the keyboard, the state and the announcement to screen readers. The exclusive accordion uses `<details name>`; browsers without support simply let several answers stay open.

**JavaScript only for deep links.** `view.js` opens the question that the URL points to. Everything else works without it.

**One schema per page.** Every FAQ on the page adds its questions to a list, repeated questions are dropped, and a single `FAQPage` is printed in the footer. If the SEO plugin already prints one, turn it off:

```php
add_filter( 'pano_faq_emit_schema', '__return_false' );
```

**Anchors are unique across the page**, even with several FAQs that share a question.

**Restyling with custom properties.** Colours, spacing and borders are `--pano-faq-*` properties on `.pano-faq`, so a theme does not need to override selectors.

**The theme chooses where category FAQs go.** They follow `get_the_archive_description` by default. For themes that print `term_description`:

```php
add_filter( 'pano_faq_auto_display_hook', fn() => 'term_description' );
```

## Known limits

- Questions are `h3` by default. If the page has no `h2` above them, set the section title or choose another level.
- Do not combine the automatic category option with a manual call for the same category: the accordion would appear twice.
- Interface texts are in English and ready for translation, but no translations are included.
- There are no automated tests yet. The workflow checks coding standards and the build.

## Development

`build/` is not in the repository, so the plugin needs a build before you activate it.

```sh
npm ci
npm run build      # or: npm start
npm run lint       # JavaScript and CSS

composer install
composer lint      # WordPress Coding Standards
```

```
pano-faqs-schema.php   Bootstrap: hooks, block, shortcode and assets
includes/
  class-core.php                    Markup, anchors and schema
  class-category-auto-display.php   FAQs after the category description
  class-term-meta-box.php           Questions on the category screen
  template-tags.php                 pano_faq(), pano_faq_enqueue() and the shortcode
src/                   Block, styles and deep-link script
admin/                 Styles and script for the category screen
```

The `panoramicas/` block namespace comes from the site the plugin was first built for.

## Licence

GPL-2.0-or-later.
