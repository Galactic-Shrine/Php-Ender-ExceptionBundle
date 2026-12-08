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

The `ExceptionCatalog` uses the `exceptions` translation domain. `LocalizedException`
contains a public translation key and substitution parameters. Never display
raw internal exception messages to end users without an explicit, safe mapping.
When a translation key is missing, the catalog tries `Error.Generic` in the
requested locale, with English as fallback. If that is not configured, the
`Text not found` sentinel is returned.

Translation catalogs are in `resources/TranslateException/`. The JSON and XML
versions contain the same sample data; XML needs the optional PHP `ext-dom`.
