<?php

/**
 * Regions page class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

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
