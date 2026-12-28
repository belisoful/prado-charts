<?php

/**
 * TChartLegendPosition class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

/**
 * TChartLegendPosition class
 *
 * TChartLegendPosition defines where the legend of a {@see TChart} is drawn, or that it is not.
 * Each constant's value is the name php-charts gives the same choice.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartLegendPosition extends \Prado\TEnumerable
{
	public const Top = 'top';
	public const Bottom = 'bottom';
	public const Left = 'left';
	public const Right = 'right';
	public const None = 'none';
}
