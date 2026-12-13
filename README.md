# Ender ExceptionBundle

Composer name: `ender/exception-bundle`. Requires PHP 8.4+ and
`ender/text-manager:^0.1`, but does not require Symfony or Twig.

```php
$catalog = new \GalacticShrine\Ender\ExceptionBundle\ExceptionCatalog();
$catalog->loadDirectory(__DIR__ . '/TranslateException', 'json');
$exception = new \GalacticShrine\Ender\ExceptionBundle\Exception\LocalizedException(
    'Error.InvalidArgument', ['name' => 'page']
);
echo $catalog->render($exception, 'en');
```

The framework adds the bundled English and French messages to TextManager in
the `exceptions` domain. JSON is the canonical representation. Set
`ENDER_EXCEPTION_CATALOG_FORMAT` to `yaml`, `xml` or `xlf` to select the
equivalent representation. YAML requires the optional PHP `ext-yaml` extension.
XML and XLIFF use DOM.

An exception implementing `TranslatableExceptionInterface` supplies the public
key, the fallback and the allowed substitution parameters. Its PHP message,
exception code and previous exception remain available to diagnostics.
`ExceptionMessageResolver` uses the active request or console locale and
provides a safe fallback when TextManager is unavailable. The standalone
`ExceptionCatalog::render()` first tries its historical `Error.Generic` key
when the requested key is absent.

Ender components that throw a standard PHP exception can attach a public message
with `GalacticShrine\Translation\Contracts\ExceptionMessages::Attach()`. It returns
the same exception instance. Error boundaries resolve the public descriptor
without translating the diagnostic, accessing a nested cause or matching the
raw error string. Pass only parameters that are safe to publish.

Components that run by themselves can attach the descriptor when the contracts
are available via the autoloader. The exception keeps its PHP type, code and
cause in either case. The Web error boundary retains the generic server message
for an unclassified error. See the [audit and intentional fallbacks](../Php-Ender-Documentation/I18N-EXCEPTIONS-ENDER-2026-12-12.md).

Translation catalogs ship as `Translate/exception.<locale>.<format>`. The JSON,
YAML, XML and XLIFF files contain equivalent values for a given locale. XML and
XLIFF need optional PHP `ext-dom`. YAML needs optional `ext-yaml`.
`ExceptionCatalog::loadDirectory()` also accepts legacy names and keeps the
runtime domain `exceptions`. New calls to `ExceptionMessages::Attach()` pass a
key and optional named `parameters:`, while legacy calls can still pass a
public fallback. Missing packaged translations use the configured language
fallback, then a shared generic message.
