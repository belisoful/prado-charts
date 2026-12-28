# Changelog

## 0.1.0 (unreleased)

Initial release.

- `TChart`, a data-bound web control drawing every chart type of php-charts as inline SVG,
  or as a PNG, JPEG, WebP or GIF image in a data URI.
- `TChartSeries`, declared inside a chart, naming the fields a series reads or giving its
  values inline; wide rows, long ("pivot") rows and x/y, bubble, OHLC and box points.
- The accuracy corrections of php-charts as boolean properties, on by default.
- `OnChartCreated`, raised with the php-charts `Chart` before it is drawn.
- Bound data kept in view state as plain values; row limits enforced while binding.
- Supports PHP 8.3, 8.4, 8.5 and 8.6.
