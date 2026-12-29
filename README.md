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

Every picture on this page was drawn by the page shown beside it: the examples are real
pages in [examples/pages](examples/pages), run through PRADO's own template parser, and
the test suite fails if a picture or a listing here is out of date.

## A chart on a page

A chart is a control in the template, and a data source bound in the page class, as with
a `TDataGrid` or a `TRepeater`.

<!-- examples:binding -->

### One series for each field

Each `TChartSeries` names the field it reads from a row; `CategoryField` names the field that labels the rows. These are "wide" rows.

```html
<com:TChart ID="Sales" ChartType="Bar" Title="Sales by month" CategoryField="month" ShowValues="true">
	<com:TChartSeries Name="Units" ValueField="units" />
	<com:TChartSeries Name="Returns" ValueField="returns" />
</com:TChart>
```

```php
use Prado\Web\UI\TPage;

class Sales extends TPage
{
	public function onLoad($param)
	{
		parent::onLoad($param);
		if (!$this->getIsPostBack()) {
			// What SalesRecord::finder()->findAll() or a TDbDataReader would give.
			$this->Sales->DataSource = [
				['month' => 'Jan', 'units' => 120, 'returns' => 8],
				['month' => 'Feb', 'units' => 150, 'returns' => 11],
				['month' => 'Mar', 'units' => 90, 'returns' => 14],
				['month' => 'Apr', 'units' => 220, 'returns' => 9],
			];
			$this->Sales->dataBind();
		}
	}
}
```

![One series for each field](docs/examples/Sales.svg)

### One series for every name found

With "long" rows, one for each measurement, declare no series: name the fields on the chart and it makes a series for every name it finds in `SeriesField`.

```html
<com:TChart ID="Regions" ChartType="Bar" Stacking="Stacked" Title="Units by region"
	CategoryField="month" SeriesField="region" ValueField="units" />
```

```php
use Prado\Web\UI\TPage;

class Regions extends TPage
{
	public function onLoad($param)
	{
		parent::onLoad($param);
		if (!$this->getIsPostBack()) {
			// One row for each measurement, as a GROUP BY month, region gives them.
			$this->Regions->DataSource = [
				['month' => 'Jan', 'region' => 'North', 'units' => 40],
				['month' => 'Jan', 'region' => 'South', 'units' => 55],
				['month' => 'Jan', 'region' => 'West', 'units' => 21],
				['month' => 'Feb', 'region' => 'North', 'units' => 62],
				['month' => 'Feb', 'region' => 'South', 'units' => 48],
				['month' => 'Feb', 'region' => 'West', 'units' => 30],
				['month' => 'Mar', 'region' => 'North', 'units' => 71],
				['month' => 'Mar', 'region' => 'South', 'units' => 66],
				['month' => 'Mar', 'region' => 'West', 'units' => 44],
			];
			$this->Regions->dataBind();
		}
	}
}
```

![One series for every name found](docs/examples/Regions.svg)

### Points placed by date

Add `XField` and a line is placed by its x value. On a time axis the days nobody measured show as distance, not as two points side by side.

```html
<com:TChart ID="Temperature" ChartType="Line" Title="Temperature" XAxisScale="Time" YAxisTitle="°C" Smooth="true">
	<com:TChartSeries Name="Outside" XField="measured_at" ValueField="celsius" />
	<com:TChartSeries Name="Inside" XField="measured_at" ValueField="indoors" Dash="6, 4" />
</com:TChart>
```

```php
use Prado\Web\UI\TPage;

class Temperature extends TPage
{
	public function onLoad($param)
	{
		parent::onLoad($param);
		if (!$this->getIsPostBack()) {
			// Dates may be DateTime objects or ISO 8601 text. Nobody measured from the 6th to the 15th.
			$this->Temperature->DataSource = [
				['measured_at' => new DateTimeImmutable('2026-01-01'), 'celsius' => 4.5, 'indoors' => 19.5],
				['measured_at' => new DateTimeImmutable('2026-01-02'), 'celsius' => 6.1, 'indoors' => 20.0],
				['measured_at' => new DateTimeImmutable('2026-01-03'), 'celsius' => 5.2, 'indoors' => 20.5],
				['measured_at' => new DateTimeImmutable('2026-01-05'), 'celsius' => 2.0, 'indoors' => 19.0],
				['measured_at' => '2026-01-16', 'celsius' => -3.5, 'indoors' => 17.5],
				['measured_at' => '2026-01-17', 'celsius' => -1.0, 'indoors' => 18.0],
				['measured_at' => '2026-01-19', 'celsius' => 3.4, 'indoors' => 19.5],
				['measured_at' => '2026-01-23', 'celsius' => 7.8, 'indoors' => 21.0],
			];
			$this->Temperature->dataBind();
		}
	}
}
```

![Points placed by date](docs/examples/Temperature.svg)

### A field for each part of a point

A series reads as many fields as its chart type takes.

```html
<com:TChart ID="Prices" ChartType="Candlestick" Title="ACME, daily" CategoryField="day" ValuePrefix="$">
	<com:TChartSeries Name="ACME" OpenField="open" HighField="high" LowField="low" CloseField="close" />
</com:TChart>
```

```php
use Prado\Web\UI\TPage;

class Prices extends TPage
{
	public function onLoad($param)
	{
		parent::onLoad($param);
		if (!$this->getIsPostBack()) {
			$this->Prices->DataSource = [
				['day' => 'Mon', 'open' => 10, 'high' => 14, 'low' => 9, 'close' => 13],
				['day' => 'Tue', 'open' => 13, 'high' => 15, 'low' => 11, 'close' => 12],
				['day' => 'Wed', 'open' => 12, 'high' => 13, 'low' => 8, 'close' => 9],
				['day' => 'Thu', 'open' => 9, 'high' => 12, 'low' => 9, 'close' => 11.5],
				['day' => 'Fri', 'open' => 11.5, 'high' => 16, 'low' => 11, 'close' => 15],
			];
			$this->Prices->dataBind();
		}
	}
}
```

![A field for each part of a point](docs/examples/Prices.svg)

<!-- /examples:binding -->

`DataSource` takes what every PRADO data-bound control takes: an array, a `TList` or
`TMap`, a `TDbDataReader`, Active Record results, any `Traversable`. Rows may be arrays or
objects; fields are read with `TDataFieldAccessor`, as in a `TDataGrid`, so a dotted path
such as `customer.name` reaches into nested arrays or nested objects.

The bound numbers are kept in view state, so the chart is drawn again on a postback
without another query. Set `EnableViewState="false"` on the chart to keep them out of the
page, and bind on every request instead.

The fields a series reads, by chart type:

| Chart type | Fields on `TChartSeries` |
| --- | --- |
| Line, Area, Bar, Pie, Donut, Radar, PolarArea, Histogram, Waterfall, Heatmap, Gauge, Funnel, Treemap | `ValueField` (add `XField` to place a line or area by x, such as a date) |
| Scatter | `XField`, `ValueField` |
| Bubble | `XField`, `ValueField`, `SizeField` |
| Candlestick, Ohlc | `OpenField`, `HighField`, `LowField`, `CloseField` |
| BoxPlot | `MinField`, `Q1Field`, `MedianField`, `Q3Field`, `MaxField` |

## Without a data source

<!-- examples:inline -->

### Values written in the template

No data source at all: the categories and the values are attributes.

```html
<com:TChart ChartType="Donut" Title="Budget" Categories="Rent, Food, Transport, Savings, Fun" LegendPosition="Right">
	<com:TChartSeries Name="Spending" Values="1200, 600, 300, 500, 250" />
</com:TChart>
```

![Values written in the template](docs/examples/Budget.svg)

### A series of another type, on a second axis

A series can be drawn as a line, area, bar or points of its own, in its own colour, against the second value axis.

```html
<com:TChart ChartType="Bar" Title="Units sold and margin" Categories="Jan, Feb, Mar, Apr, May, Jun"
	YAxisTitle="Units" Y2AxisTitle="Margin %" Theme="dark" Animated="true">
	<com:TChartSeries Name="Units" Values="120, 150, 90, 220, 180, 250" />
	<com:TChartSeries Name="Margin" Values="12, 15, 9, 22, 18, 25" SeriesType="Line" SecondaryAxis="true" Color="#F0E442" />
</com:TChart>
```

![A series of another type, on a second axis](docs/examples/Margin.svg)

<!-- /examples:inline -->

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
| `OutputFormat` | `Svg` (default), or `Png`, `Jpeg`, `Webp`, `Gif`, `Avif` as an `<img>` with a data URI |
| `Rasterizer` | what draws a raster format: `Auto` (default; whatever the PHP process has), `Gd` or `Imagick` |
| `ImageScale`, `ImageQuality` | 1 to 4 pixels for each unit of the chart's size (2 suits dense screens); 1 to 100 for JPEG, WebP and AVIF |
| `StrictLimits` | hold the chart to php-charts's limits for untrusted input |

On `TChartSeries`: `Name`, the field properties above, `Values`, `SeriesType` (draw this
series as `Line`, `Area`, `Bar` or `Scatter` in a chart of another of those types),
`Color`, `SecondaryAxis`, `Smooth`, `Step`, `Markers`, `LineWidth`, `Dash`.

## Accuracy

php-charts corrects the usual ways a chart misleads, and so does `TChart`. Each correction
is a boolean property, on unless you turn it off: `ZeroBaseline`, `ProportionalArea`,
`BreakAtGaps`, `MonotoneCurves`, `ExactPercentages`, `GroupSmallSlices`, `DistinctMarkers`,
`TranslucentOverlap`. The [php-charts README](https://github.com/belisoful/php-charts#accuracy)
shows each one with and without. After rendering, `$chart->getWarnings()` lists anything
the chart left out or overrode to stay honest.

<!-- examples:accuracy -->

### Corrections are on unless turned off

Both charts ask for an axis from 95 to 105. The first measures its bars from zero all the same, because bars that do not start at zero exaggerate every difference; the second sets `ZeroBaseline="false"`.

```html
<com:TChart ChartType="Bar" ChartWidth="380" ChartHeight="266" Title="Output per shift"
	Categories="Early, Day, Late, Night" YAxisMin="95" YAxisMax="105">
	<com:TChartSeries Name="Units" Values="98, 101, 97, 103" />
</com:TChart>
```

```html
<com:TChart ChartType="Bar" ChartWidth="380" ChartHeight="266" Title="Output per shift"
	Categories="Early, Day, Late, Night" YAxisMin="95" YAxisMax="105" ZeroBaseline="false">
	<com:TChartSeries Name="Units" Values="98, 101, 97, 103" />
</com:TChart>
```

| The first | The second |
| --- | --- |
| ![Corrections are on unless turned off](docs/examples/Shifts.svg) | ![The same chart with the setting changed](docs/examples/ShiftsUncorrected.svg) |

<!-- /examples:accuracy -->

## Everything else php-charts can do

<!-- examples:event -->

### The chart behind the control

`OnChartCreated` is raised with the `Belisoful\Charts\Chart` just before it is drawn. Annotations, axis formats, colour ramps, a palette object: anything php-charts offers is available there.

```html
<com:TChart ID="Load" ChartType="Area" Title="Processor load" Categories="09:00, 10:00, 11:00, 12:00, 13:00, 14:00"
	YAxisMin="0" YAxisMax="100" OnChartCreated="decorate">
	<com:TChartSeries Name="web-1" Values="35, 48, 91, 77, 52, 40" />
</com:TChart>
```

```php
use Belisoful\Charts\Annotation;
use Belisoful\Charts\Text\NumberFormat;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\Charts\TChart;
use Prado\Web\UI\WebControls\Charts\TChartEventParameter;

class Load extends TPage
{
	/**
	 * Handles OnChartCreated: the chart is built, and not yet drawn.
	 * @param TChart $sender the chart control
	 * @param TChartEventParameter $param carries the php-charts chart
	 */
	public function decorate($sender, $param)
	{
		$chart = $param->getChart();
		$chart->addAnnotation(Annotation::line('y', 80, 'Alert', '#d55e00'));
		$chart->addAnnotation(Annotation::band('y', 0, 50, 'Normal'));
		$chart->getYAxis()->setFormat(new NumberFormat(suffix: '%'));
	}
}
```

![The chart behind the control](docs/examples/Load.svg)

<!-- /examples:event -->

`$chart->createChart()` returns the same object without rendering the control, for a page
or service that serves the image itself:

```php
$chart = $this->Sales->createChart();
foreach (ImageFormat::Svg->headers() as $name => $value) {
	$this->getResponse()->appendHeader("$name: $value");
}
$this->getResponse()->write($chart->toSvg(true));
```

## Raster images

Set `OutputFormat` to `Png`, `Jpeg`, `Webp`, `Gif` or `Avif` and the chart is written as an
`<img>` whose source is a data URI. php-charts draws it with what the PHP process has
loaded, the GD extension first and ImageMagick (the Imagick extension) otherwise;
`Rasterizer` names one in particular.

```html
<com:TChart ID="Sales" OutputFormat="Png" ImageScale="2" Rasterizer="Imagick" … />
```

Two things are settable only in code, and are not kept in view state, because the first
is a path on the server and the second is code that may start a program:

```php
use Belisoful\Charts\Raster\CommandRasterizer;

$this->Sales->setFontFile('/srv/fonts/Inter.ttf');                           // the font text is drawn in
$this->Sales->setCustomRasterizer(CommandRasterizer::rsvgConvert());         // any php-charts Rasterizer
```

Without a font file, text is drawn in a sans-serif font the operating system installed.
The php-charts README shows the rasterizers side by side and how to write one.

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
- **never takes a file path or a program from the browser.** `FontFile` and a custom
  rasterizer (for raster output) are settable only in code and are not part of view
  state; the `Rasterizer` property accepts only the names `Auto`, `Gd` and `Imagick`.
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

php-charts is not yet on Packagist, so `composer.json` names its GitHub repository and
Composer installs the head of its `main` branch:

```bash
composer install
```

To work on both at once, put a link to your php-charts checkout in place of the installed
copy (here, a checkout beside this one):

```bash
rm -rf vendor/belisoful/php-charts && ln -s ../../../php-charts vendor/belisoful/php-charts
```

This puts the installed copy back:

```bash
composer reinstall belisoful/php-charts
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

After changing a page in [examples/pages](examples/pages), or anything that changes how a
chart is drawn, redraw the pictures and the listings on this page:

```bash
php examples/build.php
```

## Licence

BSD 3-Clause. See [LICENSE](LICENSE).
