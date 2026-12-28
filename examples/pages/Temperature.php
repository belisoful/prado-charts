<?php

/**
 * Temperature page class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

use Prado\Web\UI\TPage;

class Temperature extends TPage
{
	public function onLoad($param)
	{
		parent::onLoad($param);
		if (!$this->getIsPostBack()) {
			// Dates may be DateTime objects or ISO 8601 text. Nobody measured from the 6th to the 15th.
			$this->Temperature->DataSource = [
				['measured_at' => new DateTimeImmutable('2026-01-01'), 'celsius' => 4.5, 'indoors' => 19.5],
				['measured_at' => new DateTimeImmutable('2026-01-02'), 'celsius' => 6.1, 'indoors' => 20.0],
				['measured_at' => new DateTimeImmutable('2026-01-03'), 'celsius' => 5.2, 'indoors' => 20.5],
				['measured_at' => new DateTimeImmutable('2026-01-05'), 'celsius' => 2.0, 'indoors' => 19.0],
				['measured_at' => '2026-01-16', 'celsius' => -3.5, 'indoors' => 17.5],
				['measured_at' => '2026-01-17', 'celsius' => -1.0, 'indoors' => 18.0],
				['measured_at' => '2026-01-19', 'celsius' => 3.4, 'indoors' => 19.5],
				['measured_at' => '2026-01-23', 'celsius' => 7.8, 'indoors' => 21.0],
			];
			$this->Temperature->dataBind();
		}
	}
}
