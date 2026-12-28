# Changelog

## 0.1.0 (unreleased)

Initial release.

- `TChart`, a data-bound web control drawing every chart type of php-charts as inline SVG,
  or as a PNG, JPEG, WebP, GIF or AVIF image in a data URI, drawn by the GD extension or
  ImageMagick (`Rasterizer`), at one to four times the chart's size (`ImageScale`), or by
  a php-charts rasterizer set in code.
- `TChartSeries`, declared inside a chart, naming the fields a series reads or giving its
  values inline; wide rows, long ("pivot") rows and x/y, bubble, OHLC and box points.
- The accuracy corrections of php-charts as boolean properties, on by default.
- `OnChartCreated`, raised with the php-charts `Chart` before it is drawn.
- Bound data kept in view state as plain values; row limits enforced while binding.
- Example pages in `examples/pages`, with the charts they draw in `docs/examples`; the
  README is written from them and the tests keep the three in step.
- Supports PHP 8.3, 8.4, 8.5 and 8.6.
