<?php

/**
 * Load page class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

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
