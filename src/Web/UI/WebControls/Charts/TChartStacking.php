<?php

/**
 * TChartStacking class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

/**
 * TChartStacking class
 *
 * TChartStacking defines how the bar and area series of a {@see TChart} share a category.
 * Each constant's value is the name php-charts gives the same choice.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartStacking extends \Prado\TEnumerable
{
	public const None = 'none';
	public const Stacked = 'stacked';
	public const Percent = 'percent';
}
