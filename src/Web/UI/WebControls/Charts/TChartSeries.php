<?php

/**
 * TChartSeries class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\TPropertyValue;

/**
 * TChartSeries class
 *
 * TChartSeries declares one series of a {@see TChart}. It is written inside
 * the chart in a template and names the fields of the chart's data source the
 * series reads:
 *
 * ```
 * <com:TChart ID="Sales" ChartType="Bar" CategoryField="month">
 *     <com:TChartSeries Name="Units" ValueField="units" />
 *     <com:TChartSeries Name="Margin" ValueField="margin" SeriesType="Line" SecondaryAxis="true" />
 * </com:TChart>
 * ```
 *
 * Which fields a series needs follows from the type it is drawn as: a
 * <b>ValueField</b> for a value per category; an <b>XField</b> as well for
 * points, and a <b>SizeField</b> for bubbles; <b>OpenField</b>,
 * <b>HighField</b>, <b>LowField</b> and <b>CloseField</b> for candlesticks and
 * OHLC bars; <b>MinField</b>, <b>Q1Field</b>, <b>MedianField</b>,
 * <b>Q3Field</b> and <b>MaxField</b> for box plots. A series that is not bound
 * carries its own <b>Values</b>.
 *
 * A series holds its settings for the request; like any component declared in
 * a template it is made again on a postback. The data it was bound to is kept
 * by the chart, in view state.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartSeries extends \Prado\TComponent
{
	/** The field properties, in the order php-charts takes a point's numbers. */
	private const FIELDS = ['XField', 'ValueField', 'SizeField', 'OpenField', 'HighField', 'LowField', 'CloseField', 'MinField', 'Q1Field', 'MedianField', 'Q3Field', 'MaxField'];

	/** @var string the name shown in the legend and tooltips */
	private string $_name = '';

	/** @var array<string, string> the data fields, by property name */
	private array $_fields = [];

	/** @var array<mixed> the values of a series that is not bound */
	private array $_values = [];

	/** @var string the {@see TChartType} name this series is drawn as, or '' for the chart's */
	private string $_seriesType = '';

	/** @var string the colour, or '' for the palette's */
	private string $_color = '';

	/** @var bool whether the series is measured on the secondary value axis */
	private bool $_secondaryAxis = false;

	/** @var null|bool whether the line is smoothed, or null for the chart's setting */
	private ?bool $_smooth = null;

	/** @var null|bool whether the line is stepped, or null for the chart's setting */
	private ?bool $_step = null;

	/** @var null|bool whether points are marked, or null for the chart's setting */
	private ?bool $_markers = null;

	/** @var null|float the line width, or null for the chart's setting */
	private ?float $_lineWidth = null;

	/** @var string the dash pattern as a comma-separated list, or '' for a solid line */
	private string $_dash = '';

	/**
	 * @return string the name shown in the legend and tooltips
	 */
	public function getName()
	{
		return $this->_name;
	}

	/**
	 * @param string $value the name shown in the legend and tooltips
	 */
	public function setName($value)
	{
		$this->_name = TPropertyValue::ensureString($value);
	}

	/**
	 * Returns a data field by its property name, and sets one. These back the
	 * twelve field properties, which differ in nothing but their name.
	 * @param string $property one of the field property names
	 * @return string the field, or '' when it is not set
	 */
	public function getField(string $property): string
	{
		return $this->_fields[$property] ?? '';
	}

	/**
	 * @param string $property one of the field property names
	 * @param mixed $value the name of the field in the data source; '' clears it
	 * @throws TInvalidDataValueException if the property is not a field property
	 */
	public function setField(string $property, $value): void
	{
		if (!in_array($property, self::FIELDS, true)) {
			throw new TInvalidDataValueException('chart_series_field_invalid', $property);
		}
		$this->_fields[$property] = TPropertyValue::ensureString($value);
	}

	/**
	 * @return string the field holding each row's value (the y of a point)
	 */
	public function getValueField()
	{
		return $this->getField('ValueField');
	}

	/**
	 * @param string $value the field holding each row's value (the y of a point)
	 */
	public function setValueField($value)
	{
		$this->setField('ValueField', $value);
	}

	/**
	 * @return string the field holding the x of each point
	 */
	public function getXField()
	{
		return $this->getField('XField');
	}

	/**
	 * @param string $value the field holding the x of each point: a number or a date
	 */
	public function setXField($value)
	{
		$this->setField('XField', $value);
	}

	/**
	 * @return string the field holding the size of each bubble
	 */
	public function getSizeField()
	{
		return $this->getField('SizeField');
	}

	/**
	 * @param string $value the field holding the size of each bubble
	 */
	public function setSizeField($value)
	{
		$this->setField('SizeField', $value);
	}

	/**
	 * @return string the field holding each row's opening price
	 */
	public function getOpenField()
	{
		return $this->getField('OpenField');
	}

	/**
	 * @param string $value the field holding each row's opening price
	 */
	public function setOpenField($value)
	{
		$this->setField('OpenField', $value);
	}

	/**
	 * @return string the field holding each row's highest price
	 */
	public function getHighField()
	{
		return $this->getField('HighField');
	}

	/**
	 * @param string $value the field holding each row's highest price
	 */
	public function setHighField($value)
	{
		$this->setField('HighField', $value);
	}

	/**
	 * @return string the field holding each row's lowest price
	 */
	public function getLowField()
	{
		return $this->getField('LowField');
	}

	/**
	 * @param string $value the field holding each row's lowest price
	 */
	public function setLowField($value)
	{
		$this->setField('LowField', $value);
	}

	/**
	 * @return string the field holding each row's closing price
	 */
	public function getCloseField()
	{
		return $this->getField('CloseField');
	}

	/**
	 * @param string $value the field holding each row's closing price
	 */
	public function setCloseField($value)
	{
		$this->setField('CloseField', $value);
	}

	/**
	 * @return string the field holding the lower whisker of each box
	 */
	public function getMinField()
	{
		return $this->getField('MinField');
	}

	/**
	 * @param string $value the field holding the lower whisker of each box
	 */
	public function setMinField($value)
	{
		$this->setField('MinField', $value);
	}

	/**
	 * @return string the field holding the first quartile of each box
	 */
	public function getQ1Field()
	{
		return $this->getField('Q1Field');
	}

	/**
	 * @param string $value the field holding the first quartile of each box
	 */
	public function setQ1Field($value)
	{
		$this->setField('Q1Field', $value);
	}

	/**
	 * @return string the field holding the median of each box
	 */
	public function getMedianField()
	{
		return $this->getField('MedianField');
	}

	/**
	 * @param string $value the field holding the median of each box
	 */
	public function setMedianField($value)
	{
		$this->setField('MedianField', $value);
	}

	/**
	 * @return string the field holding the third quartile of each box
	 */
	public function getQ3Field()
	{
		return $this->getField('Q3Field');
	}

	/**
	 * @param string $value the field holding the third quartile of each box
	 */
	public function setQ3Field($value)
	{
		$this->setField('Q3Field', $value);
	}

	/**
	 * @return string the field holding the upper whisker of each box
	 */
	public function getMaxField()
	{
		return $this->getField('MaxField');
	}

	/**
	 * @param string $value the field holding the upper whisker of each box
	 */
	public function setMaxField($value)
	{
		$this->setField('MaxField', $value);
	}

	/**
	 * Lists the fields this series reads for a point, in the order php-charts
	 * takes a point's numbers.
	 * @param string $kind the php-charts data kind: 'y', 'xy', 'xyz', 'ohlc' or 'box'
	 * @return list<string> the field names; '' for one that is not set
	 */
	public function getFieldsFor(string $kind): array
	{
		$properties = match ($kind) {
			'xy' => ['XField', 'ValueField'],
			'xyz' => ['XField', 'ValueField', 'SizeField'],
			'ohlc' => ['OpenField', 'HighField', 'LowField', 'CloseField'],
			'box' => ['MinField', 'Q1Field', 'MedianField', 'Q3Field', 'MaxField'],
			default => ['ValueField'],
		};
		return array_map($this->getField(...), $properties);
	}

	/**
	 * @return array<mixed> the values of a series that is not bound
	 */
	public function getValues()
	{
		return $this->_values;
	}

	/**
	 * Sets the values of a series that is not bound to a data source.
	 * @param null|array<mixed>|string $value the values, in the shape the series's type takes; a string is a comma-separated list of one value per category, where an empty item is a gap
	 */
	public function setValues($value)
	{
		$this->_values = is_array($value) ? array_values($value) : array_map(trim(...), $value === '' || $value === null ? [] : explode(',', TPropertyValue::ensureString($value)));
	}

	/**
	 * @return string the {@see TChartType} this series is drawn as, or '' for the chart's
	 */
	public function getSeriesType()
	{
		return $this->_seriesType;
	}

	/**
	 * Draws this series as a type other than the chart's, to combine bars
	 * with lines and so on.
	 * @param null|string $value Line, Area, Bar or Scatter, or '' for the chart's type
	 * @throws TInvalidDataValueException if the value is not a chart type
	 */
	public function setSeriesType($value)
	{
		$this->_seriesType = ($value === '' || $value === null) ? '' : TPropertyValue::ensureEnum($value, TChartType::class);
	}

	/**
	 * @return string the colour, or '' when the palette decides
	 */
	public function getColor()
	{
		return $this->_color;
	}

	/**
	 * @param string $value a colour as php-charts reads one: hexadecimal, rgb(), hsl() or a CSS name; '' for the palette's
	 */
	public function setColor($value)
	{
		$this->_color = TPropertyValue::ensureString($value);
	}

	/**
	 * @return bool whether the series is measured on the secondary value axis. Defaults to false.
	 */
	public function getSecondaryAxis()
	{
		return $this->_secondaryAxis;
	}

	/**
	 * @param bool|string $value whether the series is measured on the secondary value axis
	 */
	public function setSecondaryAxis($value)
	{
		$this->_secondaryAxis = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return null|bool whether the line is smoothed. Defaults to null: the chart's setting.
	 */
	public function getSmooth()
	{
		return $this->_smooth;
	}

	/**
	 * @param null|bool|string $value whether the line is smoothed; '' or null takes the chart's setting
	 */
	public function setSmooth($value)
	{
		$this->_smooth = ($value === null || $value === '') ? null : TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return null|bool whether the line is stepped. Defaults to null: the chart's setting.
	 */
	public function getStep()
	{
		return $this->_step;
	}

	/**
	 * @param null|bool|string $value whether the line is stepped; '' or null takes the chart's setting
	 */
	public function setStep($value)
	{
		$this->_step = ($value === null || $value === '') ? null : TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return null|bool whether points are marked. Defaults to null: the chart's setting.
	 */
	public function getMarkers()
	{
		return $this->_markers;
	}

	/**
	 * @param null|bool|string $value whether points are marked; '' or null takes the chart's setting
	 */
	public function setMarkers($value)
	{
		$this->_markers = ($value === null || $value === '') ? null : TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return null|float the line width. Defaults to null: the chart's setting.
	 */
	public function getLineWidth()
	{
		return $this->_lineWidth;
	}

	/**
	 * @param null|float|string $value the line width, from 0.25 to 20; '' or null takes the chart's setting
	 */
	public function setLineWidth($value)
	{
		$this->_lineWidth = ($value === null || $value === '') ? null : TPropertyValue::ensureFloat($value);
	}

	/**
	 * @return string the dash pattern, or '' for a solid line
	 */
	public function getDash()
	{
		return $this->_dash;
	}

	/**
	 * @param string $value up to eight comma-separated lengths of dashes and gaps, such as "6,3"; '' for a solid line
	 */
	public function setDash($value)
	{
		$this->_dash = TPropertyValue::ensureString($value);
	}
}
