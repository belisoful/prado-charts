<?php

/**
 * Sales page class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

use Prado\Web\UI\TPage;

class Sales extends TPage
{
	public function onLoad($param)
	{
		parent::onLoad($param);
		if (!$this->getIsPostBack()) {
			// What SalesRecord::finder()->findAll() or a TDbDataReader would give.
			$this->Sales->DataSource = [
				['month' => 'Jan', 'units' => 120, 'returns' => 8],
				['month' => 'Feb', 'units' => 150, 'returns' => 11],
				['month' => 'Mar', 'units' => 90, 'returns' => 14],
				['month' => 'Apr', 'units' => 220, 'returns' => 9],
			];
			$this->Sales->dataBind();
		}
	}
}
