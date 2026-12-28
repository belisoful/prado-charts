<?php

/**
 * TChartType class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

/**
 * TChartType class
 *
 * TChartType defines the kinds of chart {@see TChart} draws.
 * Each constant's value is the name php-charts gives the same choice.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartType extends \Prado\TEnumerable
{
	public const Line = 'line';
	public const Area = 'area';
	public const Bar = 'bar';
	public const Scatter = 'scatter';
	public const Bubble = 'bubble';
	public const Pie = 'pie';
	public const Donut = 'donut';
	public const Radar = 'radar';
	public const PolarArea = 'polar-area';
	public const Candlestick = 'candlestick';
	public const Ohlc = 'ohlc';
	public const BoxPlot = 'boxplot';
	public const Histogram = 'histogram';
	public const Waterfall = 'waterfall';
	public const Heatmap = 'heatmap';
	public const Gauge = 'gauge';
	public const Funnel = 'funnel';
	public const Treemap = 'treemap';
}
