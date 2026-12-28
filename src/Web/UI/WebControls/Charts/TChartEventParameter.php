<?php

/**
 * TChartEventParameter class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

use Belisoful\Charts\Chart;

/**
 * TChartEventParameter class
 *
 * TChartEventParameter carries the chart of a {@see TChart}'s
 * {@see TChart::onChartCreated OnChartCreated} event: the php-charts
 * {@see Chart} the control has built from its properties and its data, before
 * it is drawn. A handler may change anything about it.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartEventParameter extends \Prado\TEventParameter
{
	/**
	 * @param Chart $_chart the chart about to be drawn
	 */
	public function __construct(private Chart $_chart)
	{
		parent::__construct();
	}

	/**
	 * @return Chart the chart about to be drawn
	 */
	public function getChart(): Chart
	{
		return $this->_chart;
	}
}
