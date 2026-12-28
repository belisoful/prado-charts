# prado-charts

Charts for the [PRADO](https://github.com/pradosoft/prado) framework. `TChart` is a
data-bound web control that draws with [php-charts](https://github.com/belisoful/php-charts):
give it a `DataSource`, say which fields to read, and it writes a chart into the page as
inline SVG. No JavaScript, nothing loaded from elsewhere, and safe to feed data that came
from users.

Requires PHP 8.3 or later and PRADO 4.4. Tested on PHP 8.3, 8.4, 8.5 and 8.6.

```bash
composer require belisoful/prado-charts
```

Composer registers the short class names (`TChart`, `TChartSeries`, …) and the
extension's error messages through `extra.prado`; there is no module to configure.

## A chart on a page

```html
<com:TChart ID="Sales" ChartType="Bar" Title="Sales by month" CategoryField="month" Animated="true">
	<com:TChartSeries Name="Units" ValueField="units" />
	<com:TChartSeries Name="Returns" ValueField="returns" />
</com:TChart>
```

```php
public function onLoad($param)
{
	parent::onLoad($param);
	if (!$this->getIsPostBack()) {
		$this->Sales->DataSource = SalesRecord::finder()->findAll();
		$this->Sales->dataBind();
	}
}
```

`DataSource` takes what every PRADO data-bound control takes: an array, a `TList` or
`TMap`, a `TDbDataReader`, Active Record results, any `Traversable`. Rows may be arrays or
objects; fields are read with `TDataFieldAccessor`, as in a `TDataGrid`, so a dotted path
such as `customer.name` reaches into nested arrays or nested objects.

The bound numbers are kept in view state, so the chart is drawn again on a postback
without another query. Set `EnableViewState="false"` on the chart to keep them out of the
page, and bind on every request instead.

## Where the data comes from

**One series per field** ("wide" rows). Each `TChartSeries` names the field it reads:

```html
<com:TChart CategoryField="month">
	<com:TChartSeries Name="Units" ValueField="units" />
</com:TChart>
```

**One series per name found** ("long" rows, one observation each). Declare no series; name
the fields on the chart:

```html
<com:TChart ChartType="Bar" Stacking="Stacked" CategoryField="month" SeriesField="region" ValueField="units" />
```

**Points.** A series reads as many fields as its chart type takes:

| Chart type | Fields on `TChartSeries` |
| --- | --- |
| Line, Area, Bar, Pie, Donut, Radar, PolarArea, Histogram, Waterfall, Heatmap, Gauge, Funnel, Treemap | `ValueField` (add `XField` to place a line or area by x, such as a date) |
| Scatter | `XField`, `ValueField` |
| Bubble | `XField`, `ValueField`, `SizeField` |
| Candlestick, Ohlc | `OpenField`, `HighField`, `LowField`, `CloseField` |
| BoxPlot | `MinField`, `Q1Field`, `MedianField`, `Q3Field`, `MaxField` |

```html
<com:TChart ChartType="Line" XAxisScale="Time">
	<com:TChartSeries Name="Temperature" XField="measured_at" ValueField="celsius" />
</com:TChart>
```

**No data source at all.** Give the values inline:

```html
<com:TChart ChartType="Pie" Categories="Red, Green, Blue">
	<com:TChartSeries Name="Share" Values="50, 30, 20" />
</com:TChart>
```

## Properties

On `TChart`, besides those of every web control:

| Property | |
| --- | --- |
| `ChartType` | `Line` (default), `Area`, `Bar`, `Scatter`, `Bubble`, `Pie`, `Donut`, `Radar`, `PolarArea`, `Candlestick`, `Ohlc`, `BoxPlot`, `Histogram`, `Waterfall`, `Heatmap`, `Gauge`, `Funnel`, `Treemap` |
| `ChartWidth`, `ChartHeight` | size of the drawing; 640 × 400 |
| `Title`, `Subtitle`, `Description` | the description is the SVG's `<desc>` and an image's `alt` |
| `Theme`, `Palette`, `FontFamily` | `light`, `dark` or `print`; a palette name (`okabe-ito`, `tableau`, `pastel`, `vivid`, `grayscale`) or comma-separated colours |
| `CategoryField`, `SeriesField`, `ValueField`, `Categories` | where the data comes from |
| `Stacking` | `None`, `Stacked`, `Percent` |
| `Horizontal`, `Smooth`, `Step`, `ShowValues`, `Sparkline` | booleans |
| `Markers` | boolean, or empty to mark points when there are few |
| `LegendPosition` | `Bottom` (default), `Top`, `Left`, `Right`, `None` |
| `XAxisTitle`, `YAxisTitle`, `Y2AxisTitle` | |
| `XAxisScale`, `YAxisScale` | `Auto`, `Linear`, `Log`, `Time` |
| `YAxisMin`, `YAxisMax` | empty fits the data |
| `ValueDecimals`, `ValuePrefix`, `ValueSuffix` | how values are written |
| `Animated` | an entrance animation, CSS only, for readers who have not asked for reduced motion |
| `Responsive` | the SVG scales to its container |
| `OutputFormat` | `Svg` (default), or `Png`, `Jpeg`, `Webp`, `Gif` as an `<img>` with a data URI |
| `StrictLimits` | hold the chart to php-charts's limits for untrusted input |

On `TChartSeries`: `Name`, the field properties above, `Values`, `SeriesType` (draw this
series as `Line`, `Area`, `Bar` or `Scatter` in a chart of another of those types),
`Color`, `SecondaryAxis`, `Smooth`, `Step`, `Markers`, `LineWidth`, `Dash`.

### Accuracy

php-charts corrects the usual ways a chart misleads, and so does `TChart`. Each correction
is a boolean property, on unless you turn it off: `ZeroBaseline`, `ProportionalArea`,
`BreakAtGaps`, `MonotoneCurves`, `ExactPercentages`, `GroupSmallSlices`, `DistinctMarkers`,
`TranslucentOverlap`. The php-charts README says what each one prevents. After rendering,
`$chart->getWarnings()` lists anything the chart left out or overrode to stay honest.

## Everything else php-charts can do

`OnChartCreated` is raised with the `Belisoful\Charts\Chart` just before it is drawn.
Annotations, axis formats, colour ramps, a custom palette object: anything the library
offers is available there.

```html
<com:TChart ID="Load" ChartType="Line" OnChartCreated="decorate" … />
```

```php
use Belisoful\Charts\Annotation;

public function decorate($sender, $param)
{
	$param->getChart()
		->addAnnotation(Annotation::line('y', 80, 'Alert threshold', '#d55e00'))
		->getYAxis()->setFormatter(fn (float $v): string => $v . ' %');
}
```

`$chart->createChart()` returns the same object without rendering the control, for a page
or service that serves the image itself:

```php
$chart = $this->Sales->createChart();
foreach (ImageFormat::Svg->headers() as $name => $value) {
	$this->getResponse()->appendHeader("$name: $value");
}
$this->getResponse()->write($chart->toSvg(true));
```

## Security

The chart is drawn by php-charts, which treats every label and number as hostile: text is
cleaned and escaped, colours and fonts are parsed, and the SVG is built from a fixed set of
elements with no script, handlers, links or external references. See its README for the
details. On top of that, this control:

- **validates every property.** Enumerated properties accept only their names; a property
  the library refuses comes back as a `TInvalidDataValueException` whose message does not
  repeat the value.
- **keeps objects out of view state.** Values read from a data source are reduced to
  numbers, text and nulls before they are stored. Dates become ISO 8601 text.
- **stops reading at the limit.** A data source with more rows than the limits allow is
  refused while it is being read, not after.
- **never takes a file path from the browser.** `FontFile` (for raster output) is settable
  only in code and is not part of view state.
- **treats field names as code.** `CategoryField`, `ValueField` and the rest are read
  through PRADO's `TDataFieldAccessor`, which will call a getter of that name on a row
  object. Write them in the template or in code; do not fill them from a request.
- **refuses forged state.** PRADO signs view state; if a page turns that off, state that
  could not have come from the setters still ends in an exception, not a drawing.

Set `StrictLimits="true"` when the data, or any property, is filled from a request. To set
your own, call `setLimits()` with a `Belisoful\Charts\Limits` in code.

If your site sends a content security policy, an animated chart needs
`style-src 'unsafe-inline'` (or a hash) for the one fixed stylesheet inside the SVG. A
chart that is not animated carries no stylesheet. Raster output needs `img-src data:`.

To report a vulnerability, see [SECURITY.md](.github/SECURITY.md).

## Development

php-charts is not yet on Packagist, so `composer.json` reads it from a checkout beside
this one (`../php-charts`). Clone both into the same folder, then:

```bash
composer install
```

```bash
composer unittest
```

```bash
vendor/bin/phpstan analyse
```

```bash
vendor/bin/php-cs-fixer fix
```

## Licence

BSD 3-Clause. See [LICENSE](LICENSE).
