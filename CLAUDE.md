# prado-charts

A PRADO 4 extension wrapping [php-charts](https://github.com/belisoful/php-charts): `TChart`,
a data-bound web control that draws charts as inline SVG (or a raster `<img>`), and
`TChartSeries`, declared inside it. PHP 8.3 is the floor; CI runs 8.3–8.6.

## Version

- **Current version: v0.1.0** (initial release, unreleased). Source docblocks carry **no
  `@since` tags**; do not add them.
- Pre-release: backward compatibility is not a constraint. Prefer the better design.

## Key facts

- Classes live under `Prado\Web\UI\WebControls\Charts\` (PSR-4 `Prado\` → `src/`). The
  extension does not edit the framework's `classes.php`; short names come from
  `config/classMap.json`, and both it and `config/errorMessages.txt` are registered by
  Composer from `composer.json` `extra.prado`.
- **All drawing is php-charts's.** This extension binds data, holds properties and writes
  the result. Do not build markup here; if a chart needs something new, add it to
  php-charts and expose it as a property.
- `TChart` extends `TDataBoundControl`. `performDataBinding()` reads the rows once into
  view state (`Categories`, `BoundData`, `BoundRows`); `createChart()` builds the
  `Belisoful\Charts\Chart` from properties and state and raises `OnChartCreated`;
  `renderContents()` writes it.
- `TChartSeries` is a `TComponent`, not a control: `TChart::addParsedObject()` collects
  the ones in the template body and ignores everything else there. Its properties are
  private fields (it is re-created from the template on every request); `TChart`'s are in
  view state.
- The enumerables (`TChartType`, `TChartStacking`, `TChartLegendPosition`,
  `TChartScaleType`, `TChartOutputFormat`) mirror php-charts's enums: each constant's value
  is the library's case value. `TChartRasterizer` holds `Auto` and the names of the
  rasterizers php-charts chooses from. `TChartEnumerablesTest` fails when any of them
  drifts from the library.
- `examples/pages/*.page` (and the page class of the same name, when the page has code) are
  the README's examples. `examples/Examples.php` runs each through PRADO's template parser,
  with the short names of `config/classMap.json`, writes the SVG it draws into
  `docs/examples/` and writes the marked parts of `README.md`. Run `php examples/build.php`
  after changing a page or anything that changes drawing; `ExamplesTest` fails when the
  pictures or the README are stale.
- Optional booleans and numbers are tri-state: `null` and `''` both mean "unset".
- php-charts is not on Packagist yet, so `composer.json` names its GitHub repository as a
  `vcs` repository and Composer installs the head of its `main` branch, which php-charts
  aliases as `0.1.x-dev`. A change to php-charts reaches this extension only once it is
  pushed. To try an unpushed change, replace `vendor/belisoful/php-charts` with a link to
  a local checkout; `composer reinstall belisoful/php-charts` puts the installed copy back.
  When the library is on Packagist, remove the `vcs` repository from `composer.json`.

## Invariants

1. **Nothing from a data source goes into view state as an object.** `TChart::plain()`
   reduces every bound value to int, float, string or null.
2. **`FontFile`, `Limits` and a custom rasterizer set in code are private fields, never view
   state.** Nothing a browser sends back may name a file, loosen a limit or choose code to
   run. The `Rasterizer` property is an enumerable name and nothing else.
3. **Binding stops at the row limit** rather than reading a data source to its end.
4. **What php-charts refuses surfaces as a PRADO exception** with a key from
   `config/errorMessages.txt` (`chart_invalid`, `chart_render_failed`, `chart_data_limit`,
   `chart_state_invalid`, `chart_series_field_invalid`). Every key used in `src/` must be
   defined there and every defined key used; a test checks both.
5. **Enumerated state is resolved through `TChart::value()`**, which accepts only the name
   of a real constant. Do not call `constant()` on state directly.
6. `THtmlWriter::addAttribute()` encodes `<`, `>` and `"` but not `&`. Encode `&` yourself
   in any attribute that carries text (see the `alt` of raster output).
7. **Field names are code.** `TDataFieldAccessor` calls `get<Field>()` on a row object, so a
   field property must never be filled from a request. `TChartSeries` keeps its fields out
   of view state for the same reason.

## Adding a property

1. Add the get/set pair to `TChart` over view state, coercing through `TPropertyValue`.
2. Apply it in `createChart()`.
3. Document it in the class docblock and the README table.
4. Test the default, the round trip, the coercion and that it reaches the built chart.

## Tests

```bash
composer unittest
```

`phpunit.xml` fails on warnings, notices and deprecations. `TChartTemplateTest` parses real
templates with a `TApplication` rooted at `tests/unit/Web/app`. CI enforces a line-coverage
floor, PHPStan (level 4 with PRADO's extensions) and php-cs-fixer on `src` and `tests`.

## Style

Tabs. `@PSR12` plus the extras in `.php-cs-fixer.dist.php`. Every file opens with the
header docblock; every public method has a docblock.
