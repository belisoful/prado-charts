<?php

/**
 * Prices page class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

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
