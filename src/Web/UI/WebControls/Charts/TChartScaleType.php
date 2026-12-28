<?php

/**
 * TChartScaleType class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

/**
 * TChartScaleType class
 *
 * TChartScaleType defines how an axis of a {@see TChart} maps values to positions.
 * Each constant's value is the name php-charts gives the same choice.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartScaleType extends \Prado\TEnumerable
{
	public const Auto = 'auto';
	public const Linear = 'linear';
	public const Log = 'log';
	public const Time = 'time';
}
