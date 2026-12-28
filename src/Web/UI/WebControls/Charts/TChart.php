<?php

/**
 * TChart class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

use Belisoful\Charts\Accuracy;
use Belisoful\Charts\Animation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\ChartException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\LegendPosition;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Raster\Rasterizer;
use Belisoful\Charts\Raster\Rasterizers;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;
use Belisoful\Charts\Style\Palette;
use Belisoful\Charts\Text\NumberFormat;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\TPropertyValue;
use Prado\Util\TDataFieldAccessor;
use Prado\Web\UI\WebControls\TDataBoundControl;

/**
 * TChart class
 *
 * TChart draws a chart with the php-charts library. It is a data-bound
 * control: give it a <b>DataSource</b>, name the field of the category labels
 * in <b>CategoryField</b>, declare a {@see TChartSeries} for each series, and
 * call {@see dataBind()}, as with a TRepeater or a TDataGrid.
 *
 * ```
 * <com:TChart ID="Sales" ChartType="Bar" Title="Sales by month" CategoryField="month">
 *     <com:TChartSeries Name="Units" ValueField="units" />
 *     <com:TChartSeries Name="Returns" ValueField="returns" />
 * </com:TChart>
 * ```
 * ```php
 * $this->Sales->DataSource = $rows;   // an array, a TList, a data reader, any Traversable
 * $this->Sales->dataBind();
 * ```
 *
 * Rows that hold one observation each ("long" data) need no series: name the
 * field of the series in <b>SeriesField</b> and the field of the value in
 * <b>ValueField</b>, and the chart makes a series for each name it meets. A
 * chart that is not bound takes <b>Categories</b> and each series's
 * <b>Values</b> directly.
 *
 * The chart is written into the page as inline SVG inside the control's
 * `<div>`, or, when <b>OutputFormat</b> names a raster format, as an `<img>`
 * with the image in a data URI. The SVG holds no script and nothing that loads
 * from elsewhere, and every label and value is escaped by php-charts, so data
 * that came from users is safe to chart.
 *
 * The bound data is kept in view state, so the chart is drawn again on a
 * postback without binding again. Everything php-charts offers beyond the
 * properties here is reached through the <b>OnChartCreated</b> event, whose
 * parameter carries the {@see Chart} just before it is drawn.
 *
 * Properties, besides those of the base control:
 * - <b>ChartType</b>, {@see TChartType}: the kind of chart. Defaults to Line.
 * - <b>ChartWidth</b>, <b>ChartHeight</b>, integers: the size of the drawing.
 *   Default to 640 and 400.
 * - <b>Title</b>, <b>Subtitle</b>, <b>Description</b>: the text above the
 *   chart, and what it shows for a reader who cannot see it.
 * - <b>Theme</b> (light, dark or print), <b>Palette</b> (a palette name, or
 *   comma-separated colours), <b>FontFamily</b>.
 * - <b>CategoryField</b>, <b>SeriesField</b>, <b>ValueField</b>,
 *   <b>Categories</b>: where the data comes from.
 * - <b>Stacking</b>, {@see TChartStacking}; <b>Horizontal</b>, <b>Smooth</b>,
 *   <b>Step</b>, <b>ShowValues</b>, <b>Sparkline</b>, booleans;
 *   <b>Markers</b>, a boolean or empty to let the chart decide.
 * - <b>LegendPosition</b>, {@see TChartLegendPosition}. Defaults to Bottom.
 * - <b>XAxisTitle</b>, <b>YAxisTitle</b>, <b>Y2AxisTitle</b>;
 *   <b>XAxisScale</b>, <b>YAxisScale</b>, {@see TChartScaleType};
 *   <b>YAxisMin</b>, <b>YAxisMax</b>; <b>ValueDecimals</b>,
 *   <b>ValuePrefix</b>, <b>ValueSuffix</b>.
 * - <b>Animated</b>, boolean: whether the SVG plays an entrance animation.
 * - <b>Responsive</b>, boolean: whether the SVG scales to its container.
 * - <b>OutputFormat</b>, {@see TChartOutputFormat}. Defaults to Svg.
 * - <b>Rasterizer</b>, {@see TChartRasterizer}: what draws a raster format.
 *   Defaults to Auto, which uses what the PHP process has. <b>ImageScale</b>,
 *   1 to 4: how many pixels each unit of the chart's size becomes.
 *   <b>ImageQuality</b>, 1 to 100, for JPEG, WebP and AVIF.
 * - <b>StrictLimits</b>, boolean: holds the chart to php-charts's limits for
 *   untrusted input. Defaults to false.
 * - <b>ZeroBaseline</b>, <b>ProportionalArea</b>, <b>BreakAtGaps</b>,
 *   <b>MonotoneCurves</b>, <b>ExactPercentages</b>, <b>GroupSmallSlices</b>,
 *   <b>DistinctMarkers</b>, <b>TranslucentOverlap</b>, booleans: php-charts's
 *   corrections for the ways charts mislead. All default to true.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChart extends TDataBoundControl
{
	/** The accuracy corrections, each a boolean property that defaults to true. */
	private const ACCURACY = ['ZeroBaseline', 'ProportionalArea', 'BreakAtGaps', 'MonotoneCurves', 'ExactPercentages', 'GroupSmallSlices', 'DistinctMarkers', 'TranslucentOverlap'];

	/** @var list<TChartSeries> the series declared for this chart */
	private array $_series = [];

	/** @var null|Limits the limits set in code, which win over StrictLimits */
	private ?Limits $_limits = null;

	/** @var null|string the font file raster output draws text with */
	private ?string $_fontFile = null;

	/** @var null|Rasterizer the rasterizer set in code, which wins over the Rasterizer property */
	private ?Rasterizer $_customRasterizer = null;

	/** @var list<string> what the last rendering left out or overrode */
	private array $_warnings = [];

	/**
	 * @return string the tag the chart is wrapped in
	 */
	protected function getTagName()
	{
		return 'div';
	}

	/**
	 * Takes the {@see TChartSeries} written inside the chart in a template as
	 * its series; anything else in the body is not rendered and is ignored.
	 * @param mixed $object what the template parser found in the body
	 */
	public function addParsedObject($object)
	{
		if ($object instanceof TChartSeries) {
			$this->_series[] = $object;
		}
	}

	/**
	 * @return list<TChartSeries> the series declared for this chart
	 */
	public function getSeries(): array
	{
		return $this->_series;
	}

	/**
	 * @param TChartSeries $series a series to add, as one declared in the template would be
	 */
	public function addSeries(TChartSeries $series): void
	{
		$this->_series[] = $series;
	}

	/**
	 * @return string the kind of chart, a {@see TChartType} name. Defaults to Line.
	 */
	public function getChartType()
	{
		return $this->getViewState('ChartType', 'Line');
	}

	/**
	 * @param string $value the kind of chart, a {@see TChartType} name
	 * @throws TInvalidDataValueException if the value is not a chart type
	 */
	public function setChartType($value)
	{
		$this->setViewState('ChartType', TPropertyValue::ensureEnum($value, TChartType::class), 'Line');
	}

	/**
	 * @return int the width of the drawing. Defaults to 640.
	 */
	public function getChartWidth()
	{
		return $this->getViewState('ChartWidth', 640);
	}

	/**
	 * @param int|string $value the width of the drawing, in pixels
	 */
	public function setChartWidth($value)
	{
		$this->setViewState('ChartWidth', TPropertyValue::ensureInteger($value), 640);
	}

	/**
	 * @return int the height of the drawing. Defaults to 400.
	 */
	public function getChartHeight()
	{
		return $this->getViewState('ChartHeight', 400);
	}

	/**
	 * @param int|string $value the height of the drawing, in pixels
	 */
	public function setChartHeight($value)
	{
		$this->setViewState('ChartHeight', TPropertyValue::ensureInteger($value), 400);
	}

	/**
	 * Reads one of the text properties, which differ in nothing but their name.
	 * @param string $name the property name
	 * @return string its value. Defaults to ''.
	 */
	private function text(string $name): string
	{
		return $this->getViewState($name, '');
	}

	/**
	 * @return string the title drawn above the chart
	 */
	public function getTitle()
	{
		return $this->text('Title');
	}

	/**
	 * @param string $value the title drawn above the chart
	 */
	public function setTitle($value)
	{
		$this->setViewState('Title', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the smaller line under the title
	 */
	public function getSubtitle()
	{
		return $this->text('Subtitle');
	}

	/**
	 * @param string $value the smaller line under the title
	 */
	public function setSubtitle($value)
	{
		$this->setViewState('Subtitle', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string what the chart shows, for a reader who cannot see it
	 */
	public function getDescription()
	{
		return $this->text('Description');
	}

	/**
	 * @param string $value what the chart shows, for a reader who cannot see it; the SVG's description and an image's alternative text
	 */
	public function setDescription($value)
	{
		$this->setViewState('Description', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the theme. Defaults to 'light'.
	 */
	public function getTheme()
	{
		return $this->getViewState('Theme', 'light');
	}

	/**
	 * @param string $value the theme: light, dark or print
	 */
	public function setTheme($value)
	{
		$this->setViewState('Theme', TPropertyValue::ensureString($value), 'light');
	}

	/**
	 * @return string the palette: a name, comma-separated colours, or '' for the theme's
	 */
	public function getPalette()
	{
		return $this->text('Palette');
	}

	/**
	 * @param string $value a php-charts palette name (okabe-ito, tableau, pastel, vivid, grayscale), or comma-separated colours; '' for the theme's
	 */
	public function setPalette($value)
	{
		$this->setViewState('Palette', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the font stack, or '' for the theme's
	 */
	public function getFontFamily()
	{
		return $this->text('FontFamily');
	}

	/**
	 * @param string $value a font stack such as "Inter, Arial, sans-serif"; '' for the theme's
	 */
	public function setFontFamily($value)
	{
		$this->setViewState('FontFamily', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the field of the data source holding each row's category label
	 */
	public function getCategoryField()
	{
		return $this->text('CategoryField');
	}

	/**
	 * @param string $value the field of the data source holding each row's category label
	 */
	public function setCategoryField($value)
	{
		$this->setViewState('CategoryField', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the field naming each row's series, when rows hold one observation each
	 */
	public function getSeriesField()
	{
		return $this->text('SeriesField');
	}

	/**
	 * @param string $value the field naming each row's series. With it set, and no series declared, the chart makes a series for each name in the data.
	 */
	public function setSeriesField($value)
	{
		$this->setViewState('SeriesField', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the field holding each row's value, when rows hold one observation each
	 */
	public function getValueField()
	{
		return $this->text('ValueField');
	}

	/**
	 * @param string $value the field holding each row's value, used with SeriesField
	 */
	public function setValueField($value)
	{
		$this->setViewState('ValueField', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return array<mixed> the category labels
	 */
	public function getCategories()
	{
		return $this->getViewState('Categories', []);
	}

	/**
	 * Sets the category labels of a chart that is not bound. Binding replaces
	 * them when a CategoryField is set.
	 * @param null|array<mixed>|string $value the labels, or a comma-separated list of them; nothing for none
	 */
	public function setCategories($value)
	{
		$this->setViewState('Categories', is_array($value) ? array_values($value) : array_map(trim(...), $value === '' || $value === null ? [] : explode(',', TPropertyValue::ensureString($value))), []);
	}

	/**
	 * @return string how bar and area series share a category, a {@see TChartStacking} name. Defaults to None.
	 */
	public function getStacking()
	{
		return $this->getViewState('Stacking', 'None');
	}

	/**
	 * @param string $value how bar and area series share a category, a {@see TChartStacking} name
	 * @throws TInvalidDataValueException if the value is not one
	 */
	public function setStacking($value)
	{
		$this->setViewState('Stacking', TPropertyValue::ensureEnum($value, TChartStacking::class), 'None');
	}

	/**
	 * @return string where the legend is drawn, a {@see TChartLegendPosition} name. Defaults to Bottom.
	 */
	public function getLegendPosition()
	{
		return $this->getViewState('LegendPosition', 'Bottom');
	}

	/**
	 * @param string $value where the legend is drawn, a {@see TChartLegendPosition} name
	 * @throws TInvalidDataValueException if the value is not one
	 */
	public function setLegendPosition($value)
	{
		$this->setViewState('LegendPosition', TPropertyValue::ensureEnum($value, TChartLegendPosition::class), 'Bottom');
	}

	/**
	 * @return string what is rendered, a {@see TChartOutputFormat} name. Defaults to Svg.
	 */
	public function getOutputFormat()
	{
		return $this->getViewState('OutputFormat', 'Svg');
	}

	/**
	 * @param string $value what is rendered, a {@see TChartOutputFormat} name: inline SVG, or an image in a data URI
	 * @throws TInvalidDataValueException if the value is not one
	 */
	public function setOutputFormat($value)
	{
		$this->setViewState('OutputFormat', TPropertyValue::ensureEnum($value, TChartOutputFormat::class), 'Svg');
	}

	/**
	 * @return string what draws a raster format, a {@see TChartRasterizer} name. Defaults to Auto.
	 */
	public function getRasterizer()
	{
		return $this->getViewState('Rasterizer', 'Auto');
	}

	/**
	 * @param string $value what draws a raster format, a {@see TChartRasterizer} name: Auto for whatever the PHP process has, or Gd or Imagick for that one
	 * @throws TInvalidDataValueException if the value is not a rasterizer
	 */
	public function setRasterizer($value)
	{
		$this->setViewState('Rasterizer', TPropertyValue::ensureEnum($value, TChartRasterizer::class), 'Auto');
	}

	/**
	 * @return int how many pixels each unit of the chart's size becomes in a raster image. Defaults to 1.
	 */
	public function getImageScale()
	{
		return $this->getViewState('ImageScale', 1);
	}

	/**
	 * @param int|string $value how many pixels each unit of the chart's size becomes in a raster image, from 1 to 4; 2 suits high-density screens. The image is still laid out at the chart's size.
	 * @throws TInvalidDataValueException if the value is not from 1 to 4
	 */
	public function setImageScale($value)
	{
		$value = TPropertyValue::ensureInteger($value);
		if ($value < 1 || $value > 4) {
			throw new TInvalidDataValueException('chart_invalid', 'An image scale is from 1 to 4.');
		}
		$this->setViewState('ImageScale', $value, 1);
	}

	/**
	 * @return int the quality of a JPEG, WebP or AVIF image. Defaults to 90.
	 */
	public function getImageQuality()
	{
		return $this->getViewState('ImageQuality', 90);
	}

	/**
	 * @param int|string $value the quality of a JPEG, WebP or AVIF image, from 1 to 100
	 * @throws TInvalidDataValueException if the value is not from 1 to 100
	 */
	public function setImageQuality($value)
	{
		$value = TPropertyValue::ensureInteger($value);
		if ($value < 1 || $value > 100) {
			throw new TInvalidDataValueException('chart_invalid', 'An image quality is from 1 to 100.');
		}
		$this->setViewState('ImageQuality', $value, 90);
	}

	/**
	 * @return string how the x axis maps values to positions, a {@see TChartScaleType} name. Defaults to Auto.
	 */
	public function getXAxisScale()
	{
		return $this->getViewState('XAxisScale', 'Auto');
	}

	/**
	 * @param string $value how the x axis maps values to positions, a {@see TChartScaleType} name
	 * @throws TInvalidDataValueException if the value is not one
	 */
	public function setXAxisScale($value)
	{
		$this->setViewState('XAxisScale', TPropertyValue::ensureEnum($value, TChartScaleType::class), 'Auto');
	}

	/**
	 * @return string how the value axis maps values to positions, a {@see TChartScaleType} name. Defaults to Auto.
	 */
	public function getYAxisScale()
	{
		return $this->getViewState('YAxisScale', 'Auto');
	}

	/**
	 * @param string $value how the value axis maps values to positions, a {@see TChartScaleType} name
	 * @throws TInvalidDataValueException if the value is not one
	 */
	public function setYAxisScale($value)
	{
		$this->setViewState('YAxisScale', TPropertyValue::ensureEnum($value, TChartScaleType::class), 'Auto');
	}

	/**
	 * @return string the title along the x axis
	 */
	public function getXAxisTitle()
	{
		return $this->text('XAxisTitle');
	}

	/**
	 * @param string $value the title along the x axis
	 */
	public function setXAxisTitle($value)
	{
		$this->setViewState('XAxisTitle', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the title along the value axis
	 */
	public function getYAxisTitle()
	{
		return $this->text('YAxisTitle');
	}

	/**
	 * @param string $value the title along the value axis
	 */
	public function setYAxisTitle($value)
	{
		$this->setViewState('YAxisTitle', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the title along the secondary value axis
	 */
	public function getY2AxisTitle()
	{
		return $this->text('Y2AxisTitle');
	}

	/**
	 * @param string $value the title along the secondary value axis
	 */
	public function setY2AxisTitle($value)
	{
		$this->setViewState('Y2AxisTitle', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return null|float the value the value axis starts at. Defaults to null: fitted to the data.
	 */
	public function getYAxisMin()
	{
		return $this->getViewState('YAxisMin', null);
	}

	/**
	 * @param null|float|string $value the value the value axis starts at; '' or null fits the data
	 */
	public function setYAxisMin($value)
	{
		$this->setViewState('YAxisMin', ($value === null || $value === '') ? null : TPropertyValue::ensureFloat($value), null);
	}

	/**
	 * @return null|float the value the value axis ends at. Defaults to null: fitted to the data.
	 */
	public function getYAxisMax()
	{
		return $this->getViewState('YAxisMax', null);
	}

	/**
	 * @param null|float|string $value the value the value axis ends at; '' or null fits the data
	 */
	public function setYAxisMax($value)
	{
		$this->setViewState('YAxisMax', ($value === null || $value === '') ? null : TPropertyValue::ensureFloat($value), null);
	}

	/**
	 * @return null|int the decimals values are written with. Defaults to null: chosen for each value.
	 */
	public function getValueDecimals()
	{
		return $this->getViewState('ValueDecimals', null);
	}

	/**
	 * @param null|int|string $value the decimals values are written with, from 0 to 10; '' or null chooses for each value
	 */
	public function setValueDecimals($value)
	{
		$this->setViewState('ValueDecimals', ($value === null || $value === '') ? null : TPropertyValue::ensureInteger($value), null);
	}

	/**
	 * @return string the text written before each value, such as a currency sign
	 */
	public function getValuePrefix()
	{
		return $this->text('ValuePrefix');
	}

	/**
	 * @param string $value the text written before each value, such as a currency sign
	 */
	public function setValuePrefix($value)
	{
		$this->setViewState('ValuePrefix', TPropertyValue::ensureString($value), '');
	}

	/**
	 * @return string the text written after each value, such as a unit
	 */
	public function getValueSuffix()
	{
		return $this->text('ValueSuffix');
	}

	/**
	 * @param string $value the text written after each value, such as a unit
	 */
	public function setValueSuffix($value)
	{
		$this->setViewState('ValueSuffix', TPropertyValue::ensureString($value), '');
	}

	/**
	 * Reads one of the boolean properties, which differ in nothing but their
	 * name and default.
	 * @param string $name the property name
	 * @return bool its value
	 */
	private function flag(string $name): bool
	{
		return $this->getViewState($name, in_array($name, self::ACCURACY, true));
	}

	/**
	 * @param string $name the property name
	 * @param mixed $value its value
	 */
	private function setFlag(string $name, $value): void
	{
		$this->setViewState($name, TPropertyValue::ensureBoolean($value), in_array($name, self::ACCURACY, true));
	}

	/**
	 * @return bool whether categories run down the side and values across. Defaults to false.
	 */
	public function getHorizontal()
	{
		return $this->flag('Horizontal');
	}

	/**
	 * @param bool|string $value whether categories run down the side and values across
	 */
	public function setHorizontal($value)
	{
		$this->setFlag('Horizontal', $value);
	}

	/**
	 * @return bool whether lines are drawn as curves. Defaults to false.
	 */
	public function getSmooth()
	{
		return $this->flag('Smooth');
	}

	/**
	 * @param bool|string $value whether lines are drawn as curves through their points
	 */
	public function setSmooth($value)
	{
		$this->setFlag('Smooth', $value);
	}

	/**
	 * @return bool whether lines are stepped. Defaults to false.
	 */
	public function getStep()
	{
		return $this->flag('Step');
	}

	/**
	 * @param bool|string $value whether lines hold each value until the next point
	 */
	public function setStep($value)
	{
		$this->setFlag('Step', $value);
	}

	/**
	 * @return bool whether values are written beside their marks. Defaults to false.
	 */
	public function getShowValues()
	{
		return $this->flag('ShowValues');
	}

	/**
	 * @param bool|string $value whether values are written beside their marks
	 */
	public function setShowValues($value)
	{
		$this->setFlag('ShowValues', $value);
	}

	/**
	 * @return bool whether the chart is drawn bare, as a sparkline. Defaults to false.
	 */
	public function getSparkline()
	{
		return $this->flag('Sparkline');
	}

	/**
	 * @param bool|string $value whether the chart is drawn bare: no title, axes, grid or legend
	 */
	public function setSparkline($value)
	{
		$this->setFlag('Sparkline', $value);
	}

	/**
	 * @return bool whether the SVG plays an entrance animation. Defaults to false.
	 */
	public function getAnimated()
	{
		return $this->flag('Animated');
	}

	/**
	 * @param bool|string $value whether the SVG plays an entrance animation, for viewers who have not asked for reduced motion
	 */
	public function setAnimated($value)
	{
		$this->setFlag('Animated', $value);
	}

	/**
	 * @return bool whether the SVG scales to its container. Defaults to false.
	 */
	public function getResponsive()
	{
		return $this->flag('Responsive');
	}

	/**
	 * @param bool|string $value whether the SVG scales to the width of its container, keeping its proportions
	 */
	public function setResponsive($value)
	{
		$this->setFlag('Responsive', $value);
	}

	/**
	 * @return bool whether the chart is held to the limits for untrusted input. Defaults to false.
	 */
	public function getStrictLimits()
	{
		return $this->flag('StrictLimits');
	}

	/**
	 * @param bool|string $value whether the chart is held to php-charts's strict limits, for data or settings that come from a request
	 */
	public function setStrictLimits($value)
	{
		$this->setFlag('StrictLimits', $value);
	}

	/**
	 * @return null|bool whether points on lines are marked. Defaults to null: marked when there are few.
	 */
	public function getMarkers()
	{
		return $this->getViewState('Markers', null);
	}

	/**
	 * @param null|bool|string $value whether points on lines are marked; '' or null marks them when there are few
	 */
	public function setMarkers($value)
	{
		$this->setViewState('Markers', ($value === null || $value === '') ? null : TPropertyValue::ensureBoolean($value), null);
	}

	/**
	 * @return bool whether bars and areas always measure from zero. Defaults to true.
	 */
	public function getZeroBaseline()
	{
		return $this->flag('ZeroBaseline');
	}

	/**
	 * @param bool|string $value whether bars and areas always measure from zero
	 */
	public function setZeroBaseline($value)
	{
		$this->setFlag('ZeroBaseline', $value);
	}

	/**
	 * @return bool whether bubbles and polar wedges are sized by area. Defaults to true.
	 */
	public function getProportionalArea()
	{
		return $this->flag('ProportionalArea');
	}

	/**
	 * @param bool|string $value whether bubbles and polar wedges are sized so their area, not their radius, is the value
	 */
	public function setProportionalArea($value)
	{
		$this->setFlag('ProportionalArea', $value);
	}

	/**
	 * @return bool whether lines stop at missing values. Defaults to true.
	 */
	public function getBreakAtGaps()
	{
		return $this->flag('BreakAtGaps');
	}

	/**
	 * @param bool|string $value whether lines stop at missing values instead of being drawn across them
	 */
	public function setBreakAtGaps($value)
	{
		$this->setFlag('BreakAtGaps', $value);
	}

	/**
	 * @return bool whether smoothed lines are kept from overshooting. Defaults to true.
	 */
	public function getMonotoneCurves()
	{
		return $this->flag('MonotoneCurves');
	}

	/**
	 * @param bool|string $value whether smoothed lines are kept from rising above or dipping below the data
	 */
	public function setMonotoneCurves($value)
	{
		$this->setFlag('MonotoneCurves', $value);
	}

	/**
	 * @return bool whether percentages are made to add up to 100. Defaults to true.
	 */
	public function getExactPercentages()
	{
		return $this->flag('ExactPercentages');
	}

	/**
	 * @param bool|string $value whether the rounded percentages of a whole are adjusted to add up to exactly 100
	 */
	public function setExactPercentages($value)
	{
		$this->setFlag('ExactPercentages', $value);
	}

	/**
	 * @return bool whether a pie's smallest slices are grouped. Defaults to true.
	 */
	public function getGroupSmallSlices()
	{
		return $this->flag('GroupSmallSlices');
	}

	/**
	 * @param bool|string $value whether a pie with too many slices folds the smallest into one
	 */
	public function setGroupSmallSlices($value)
	{
		$this->setFlag('GroupSmallSlices', $value);
	}

	/**
	 * @return bool whether each series of points takes its own marker shape. Defaults to true.
	 */
	public function getDistinctMarkers()
	{
		return $this->flag('DistinctMarkers');
	}

	/**
	 * @param bool|string $value whether each series of points takes its own marker shape as well as its own colour
	 */
	public function setDistinctMarkers($value)
	{
		$this->setFlag('DistinctMarkers', $value);
	}

	/**
	 * @return bool whether overlapping marks are translucent. Defaults to true.
	 */
	public function getTranslucentOverlap()
	{
		return $this->flag('TranslucentOverlap');
	}

	/**
	 * @param bool|string $value whether marks that can cover one another are drawn translucent
	 */
	public function setTranslucentOverlap($value)
	{
		$this->setFlag('TranslucentOverlap', $value);
	}

	/**
	 * @return Limits the limits the chart is held to
	 */
	public function getLimits(): Limits
	{
		return $this->_limits ?? ($this->getStrictLimits() ? Limits::strict() : new Limits());
	}

	/**
	 * Sets the limits the chart is held to, in place of those StrictLimits
	 * chooses. They are code, not state, and are not kept across a postback.
	 * @param null|Limits $limits the limits, or null to go back to StrictLimits
	 */
	public function setLimits(?Limits $limits): void
	{
		$this->_limits = $limits;
	}

	/**
	 * @return null|string the font file raster output draws text with
	 */
	public function getFontFile(): ?string
	{
		return $this->_fontFile;
	}

	/**
	 * Sets the TrueType or OpenType font raster output draws its text with;
	 * without one, a sans-serif font the operating system installed is used.
	 *
	 * This is a path on the server and belongs in code or configuration. It
	 * is deliberately not kept in view state, so nothing a browser sends back
	 * can ever name a file for the server to open.
	 *
	 * @param null|string $path the path of the font file, or null for a system font
	 */
	public function setFontFile(?string $path): void
	{
		$this->_fontFile = $path;
	}

	/**
	 * @return null|Rasterizer the rasterizer set in code, or null when the Rasterizer property chooses
	 */
	public function getCustomRasterizer(): ?Rasterizer
	{
		return $this->_customRasterizer;
	}

	/**
	 * Sets a rasterizer of the application's own to draw raster output with,
	 * in place of the one the <b>Rasterizer</b> property names: a
	 * {@see \Belisoful\Charts\Raster\CommandRasterizer}, say, or any other
	 * implementation of php-charts's Rasterizer interface.
	 *
	 * A rasterizer is code, and may start a program. It is deliberately not
	 * kept in view state, so it must be set on every request.
	 *
	 * @param null|Rasterizer $rasterizer the rasterizer, or null to go back to the Rasterizer property
	 */
	public function setCustomRasterizer(?Rasterizer $rasterizer): void
	{
		$this->_customRasterizer = $rasterizer;
	}

	/**
	 * @return list<string> what the last rendering left out or overrode to draw the data honestly
	 */
	public function getWarnings(): array
	{
		return $this->_warnings;
	}

	/**
	 * Reads the data source into the chart: the category labels, and the
	 * numbers each series takes from its fields. What is read is kept in view
	 * state.
	 * @param \Traversable<mixed> $data the rows of the data source
	 * @throws TInvalidDataValueException if there are more rows than the limits allow, or a field cannot be read
	 */
	protected function performDataBinding($data)
	{
		$limit = $this->getLimits()->maxPointsPerSeries;
		$categoryField = $this->getCategoryField();
		$fields = [];
		foreach ($this->_series as $series) {
			$kind = self::chartType($series->getSeriesType() ?: $this->getChartType())->dataKind();
			if ($kind === Series::Y && $series->getXField() !== '') {
				$kind = Series::XY;
			}
			$fields[] = array_filter($series->getFieldsFor($kind), static fn (string $field): bool => $field !== '') === [] ? null : $series->getFieldsFor($kind);
		}
		$pivot = $this->_series === [] && $categoryField !== '' && $this->getSeriesField() !== '' && $this->getValueField() !== '';
		$categories = $rows = [];
		$bound = array_fill(0, count($fields), []);
		$count = 0;
		foreach ($data as $row) {
			if (++$count > $limit) {
				throw new TInvalidDataValueException('chart_data_limit', $limit);
			}
			if ($pivot) {
				$rows[] = [
					'category' => self::plain(TDataFieldAccessor::getDataFieldValue($row, $categoryField)),
					'series' => self::plain(TDataFieldAccessor::getDataFieldValue($row, $this->getSeriesField())),
					'value' => self::plain(TDataFieldAccessor::getDataFieldValue($row, $this->getValueField())),
				];
				continue;
			}
			if ($categoryField !== '') {
				$categories[] = self::plain(TDataFieldAccessor::getDataFieldValue($row, $categoryField));
			}
			foreach ($fields as $index => $names) {
				if ($names === null) {
					continue;
				}
				$point = array_map(static fn (string $field): mixed => $field === '' ? null : self::plain(TDataFieldAccessor::getDataFieldValue($row, $field)), $names);
				$bound[$index][] = count($point) === 1 ? $point[0] : $point;
			}
		}
		if ($categoryField !== '' && !$pivot) {
			$this->setViewState('Categories', $categories, []);
		}
		$this->setViewState('BoundData', array_filter($bound, static fn (int $index): bool => $fields[$index] !== null, ARRAY_FILTER_USE_KEY), []);
		$this->setViewState('BoundRows', $rows, []);
	}

	/**
	 * Builds the php-charts chart from the control's properties and its data,
	 * and raises OnChartCreated with it.
	 * @throws TInvalidDataValueException if a property or the data is not valid, or over the limits
	 * @return Chart the chart
	 */
	public function createChart(): Chart
	{
		try {
			$chart = new Chart(self::chartType($this->getChartType()), $this->getLimits());
			$chart->setSize($this->getChartWidth(), $this->getChartHeight())
				->setTitle($this->getTitle())->setSubtitle($this->getSubtitle())->setDescription($this->getDescription())
				->setTheme($this->getTheme())
				->setStacking(Stacking::from(self::value(TChartStacking::class, $this->getStacking())))
				->setLegend(LegendPosition::from(self::value(TChartLegendPosition::class, $this->getLegendPosition())))
				->setHorizontal($this->getHorizontal())->setSmooth($this->getSmooth())->setStep($this->getStep())->setMarkers($this->getMarkers())
				->setShowValues($this->getShowValues())->setSparkline($this->getSparkline())->setResponsive($this->getResponsive())
				->setAnimation($this->getAnimated() ? new Animation() : null)
				->setIdPrefix(self::idPrefix($this->getClientID()));
			if ($this->getPalette() !== '') {
				$palette = trim($this->getPalette());
				$chart->setPalette(in_array($palette, Palette::NAMES, true) ? $palette : self::split($palette));
			}
			if ($this->getFontFamily() !== '') {
				$chart->setFontFamily($this->getFontFamily());
			}
			$accuracy = [];
			foreach (self::ACCURACY as $name) {
				$accuracy[lcfirst($name)] = $this->flag($name);
			}
			$chart->setAccuracy(new Accuracy(...$accuracy));
			$chart->getXAxis()->setTitle($this->getXAxisTitle())->setScale(ScaleType::from(self::value(TChartScaleType::class, $this->getXAxisScale())));
			$format = new NumberFormat($this->getValueDecimals(), ',', '.', $this->getValuePrefix(), $this->getValueSuffix());
			$chart->getYAxis()->setTitle($this->getYAxisTitle())->setScale(ScaleType::from(self::value(TChartScaleType::class, $this->getYAxisScale())))->setRange($this->getYAxisMin(), $this->getYAxisMax())->setFormat($format);
			$chart->getY2Axis()->setTitle($this->getY2AxisTitle());
			$chart->setCategories($this->getCategories());
			$rows = $this->getViewState('BoundRows', []);
			if (is_array($rows) && $rows !== []) {
				$chart->bindPivot($rows, 'category', 'series', 'value');
			}
			$bound = $this->getViewState('BoundData', []);
			foreach ($this->_series as $index => $declared) {
				$chart->addSeries($this->buildSeries($declared, is_array($bound) && isset($bound[$index]) ? $bound[$index] : $declared->getValues(), $chart));
			}
		} catch (ChartException $e) {
			throw new TInvalidDataValueException('chart_invalid', $e->getMessage());
		} catch (\TypeError) {
			// The setters keep every property in its type, so a wrong type here is
			// view state that did not come from them.
			throw new TInvalidDataValueException('chart_state_invalid');
		}
		$this->onChartCreated(new TChartEventParameter($chart));
		return $chart;
	}

	/**
	 * Raises the <b>OnChartCreated</b> event, after the chart has been built
	 * from the control's properties and data and before it is drawn. A handler
	 * may change the {@see Chart} in its parameter in any way php-charts
	 * allows: annotations, axis formats, colour ramps, limits.
	 * @param TChartEventParameter $param the parameter carrying the chart
	 */
	public function onChartCreated($param)
	{
		$this->raiseEvent('OnChartCreated', $this, $param);
	}

	/**
	 * Draws the chart into the control's body: inline SVG, or an image.
	 * @param \Prado\Web\UI\THtmlWriter $writer the writer used for the rendering purpose
	 * @throws TInvalidDataValueException if the chart's data does not fit its type, or is over the limits
	 * @throws TConfigurationException if the output format needs an extension that is not loaded
	 */
	public function renderContents($writer)
	{
		$chart = $this->createChart();
		$format = ImageFormat::from(self::value(TChartOutputFormat::class, $this->getOutputFormat()));
		try {
			if ($format === ImageFormat::Svg) {
				$writer->write($chart->toSvg());
			} else {
				$writer->addAttribute('src', $chart->toDataUri($format, $this->_fontFile, $this->getImageQuality(), $this->getImageScale(), $this->rasterizer()));
				// THtmlWriter encodes <, > and " in an attribute but leaves & alone, so a
				// description such as "R&copy" would be read as an entity. Encode it here.
				$writer->addAttribute('alt', str_replace('&', '&amp;', $chart->getDescription() !== '' ? $chart->getDescription() : $chart->getTitle()));
				$writer->addAttribute('width', (string) $chart->getWidth());
				$writer->addAttribute('height', (string) $chart->getHeight());
				$writer->renderBeginTag('img');
				$writer->renderEndTag();
			}
		} catch (RenderException $e) {
			throw new TConfigurationException('chart_render_failed', $e->getMessage());
		} catch (ChartException $e) {
			throw new TInvalidDataValueException('chart_invalid', $e->getMessage());
		} catch (\TypeError) {
			// ImageScale and ImageQuality are kept as integers by their setters, so a
			// wrong type here is view state that did not come from them.
			throw new TInvalidDataValueException('chart_state_invalid');
		}
		$this->_warnings = $chart->getWarnings();
	}

	/**
	 * @param TChartSeries $declared a declared series
	 * @param array<mixed> $data its data, bound or its own
	 * @param Chart $chart the chart it is for
	 * @return Series the php-charts series
	 */
	private function buildSeries(TChartSeries $declared, array $data, Chart $chart): Series
	{
		$type = $declared->getSeriesType() === '' ? null : self::chartType($declared->getSeriesType());
		$kind = ($type ?? $chart->getType())->dataKind();
		if ($kind === Series::Y && is_array($data[0] ?? null)) {
			$kind = Series::XY;
		}
		$limits = $chart->getLimits();
		$series = match ($kind) {
			Series::XY => Series::xy($declared->getName(), $data, $limits),
			Series::XYZ => Series::bubble($declared->getName(), $data, $limits),
			Series::OHLC => Series::ohlc($declared->getName(), $data, $limits),
			Series::BOX => Series::box($declared->getName(), $data, $limits),
			default => Series::of($declared->getName(), $data, $limits),
		};
		$series->setType($type)->setSecondaryAxis($declared->getSecondaryAxis())->setSmooth($declared->getSmooth())->setStep($declared->getStep())->setMarkers($declared->getMarkers())->setLineWidth($declared->getLineWidth());
		if ($declared->getColor() !== '') {
			$series->setColor($declared->getColor());
		}
		if ($declared->getDash() !== '') {
			$series->setDash(self::split($declared->getDash()));
		}
		return $series;
	}

	/**
	 * Reduces a value read from a data source to what view state should hold:
	 * a number, text or nothing. A moment becomes its ISO 8601 text, which
	 * php-charts reads back as the same moment; any other object becomes its
	 * text if it has one and nothing if it has not. No object from a data
	 * source is ever put into view state.
	 * @param mixed $value a value read from a field
	 * @return null|float|int|string the value to keep
	 */
	private static function plain(mixed $value): int|float|string|null
	{
		return match (true) {
			is_int($value), is_float($value), is_string($value) => $value,
			is_bool($value) => (int) $value,
			$value instanceof \DateTimeInterface => $value->format('Y-m-d\TH:i:sP'),
			$value instanceof \Stringable => (string) $value,
			default => null,
		};
	}

	/**
	 * Splits a comma-separated list, leaving alone the commas inside
	 * parentheses, as in `rgb(0, 114, 178), #e69f00`.
	 * @param string $list the list
	 * @return list<string> its trimmed, non-empty items
	 */
	private static function split(string $list): array
	{
		return array_values(array_filter(array_map(trim(...), preg_split('/,(?![^(]*\))/', $list) ?: []), static fn (string $item): bool => $item !== ''));
	}

	/**
	 * @throws TInvalidDataValueException if the Rasterizer property does not hold a {@see TChartRasterizer} name
	 * @return null|Rasterizer what draws raster output: the rasterizer set in code, else the one the Rasterizer property names, or null to leave the choice to php-charts
	 */
	private function rasterizer(): ?Rasterizer
	{
		if ($this->_customRasterizer !== null) {
			return $this->_customRasterizer;
		}
		$name = self::value(TChartRasterizer::class, $this->getRasterizer());
		return $name === TChartRasterizer::Auto ? null : Rasterizers::named($name);
	}

	/**
	 * Turns the name of an enumerable's constant into its value, which is the
	 * value of the php-charts case of that name. The setters only ever keep a
	 * real name; this refuses anything else, so that view state a page was
	 * configured not to protect cannot name a constant of its choosing.
	 * @param class-string $enumerable one of the chart enumerables
	 * @param mixed $name the name kept in view state
	 * @throws TInvalidDataValueException if it is not the name of a constant
	 * @return string the constant's value
	 */
	private static function value(string $enumerable, mixed $name): string
	{
		if (!is_string($name) || preg_match('/^[A-Za-z0-9]{1,32}$/D', $name) !== 1 || !defined($enumerable . '::' . $name)) {
			throw new TInvalidDataValueException('chart_state_invalid');
		}
		return constant($enumerable . '::' . $name);
	}

	/**
	 * @param mixed $name a {@see TChartType} name
	 * @throws TInvalidDataValueException if it is not one
	 * @return ChartType the php-charts type of that name
	 */
	private static function chartType(mixed $name): ChartType
	{
		return ChartType::from(self::value(TChartType::class, $name));
	}

	/**
	 * Makes the prefix of the identifiers inside the SVG from the control's
	 * client ID, so two charts on one page never share an identifier.
	 * @param string $clientId the control's client ID
	 * @return string a prefix php-charts accepts
	 */
	private static function idPrefix(string $clientId): string
	{
		$safe = (string) preg_replace('/[^A-Za-z0-9_-]/', '_', $clientId);
		return 'c' . ($safe === '' ? 'hart' : substr($safe, -38));
	}
}
