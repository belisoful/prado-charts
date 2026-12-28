<?php

use PHPUnit\Framework\TestCase;
use Prado\TApplication;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\WebControls\Charts\TChart;
use Prado\Web\UI\WebControls\TPanel;

/**
 * Declares a chart the way a page does, in a template, and draws it.
 */
class TChartTemplateTest extends TestCase
{
	use TWebControlRenderTrait;

	private static ?TApplication $app = null;

	protected function setUp(): void
	{
		$_SERVER['HTTP_HOST'] = 'localhost';
		$_SERVER['SERVER_NAME'] = 'localhost';
		$_SERVER['SERVER_PORT'] = '80';
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_SERVER['REQUEST_URI'] = '/index.php?page=Home';
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['PHP_SELF'] = '/index.php';
		$_SERVER['QUERY_STRING'] = 'page=Home';
		$_SERVER['SCRIPT_FILENAME'] = __FILE__;
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		self::$app ??= new TApplication(__DIR__ . '/../../../app');
	}

	private function instantiate(string $template): TPanel
	{
		$host = new TPanel();
		(new TTemplate($template, __DIR__))->instantiateIn($host);
		return $host;
	}

	private static function chartIn(TPanel $host): ?TChart
	{
		foreach ($host->getControls() as $control) {
			if ($control instanceof TChart) {
				return $control;
			}
		}
		return null;
	}

	public function testSeriesDeclaredInsideTheChartBecomeItsSeries()
	{
		$host = $this->instantiate(<<<'TEMPLATE'
			<com:Prado\Web\UI\WebControls\Charts\TChart ID="Sales" ChartType="Bar" Title="Sales by month" Categories="Jan, Feb, Mar" Animated="true" ZeroBaseline="false">
				<com:Prado\Web\UI\WebControls\Charts\TChartSeries Name="Units" Values="10, 14, 9" />
				<com:Prado\Web\UI\WebControls\Charts\TChartSeries Name="Returns" Values="1, 2, 3" SeriesType="Line" Color="#d55e00" SecondaryAxis="true" />
				<p>Text and markup in the body are not part of the chart.</p>
			</com:Prado\Web\UI\WebControls\Charts\TChart>
			TEMPLATE);
		$chart = self::chartIn($host);
		$this->assertInstanceOf(TChart::class, $chart);
		$this->assertSame('Bar', $chart->getChartType());
		$this->assertTrue($chart->getAnimated());
		$this->assertFalse($chart->getZeroBaseline());
		$this->assertCount(2, $chart->getSeries());
		$this->assertSame('Line', $chart->getSeries()[1]->getSeriesType());
		$this->assertTrue($chart->getSeries()[1]->getSecondaryAxis());

		$html = $this->render($host);
		$this->assertStringContainsString('<svg', $html);
		$this->assertStringContainsString('Sales by month', $html);
		$this->assertStringContainsString('Returns', $html);
		$this->assertStringNotContainsString('not part of the chart', $html);
	}

	public function testChartDeclaredInATemplateBindsToADataSource()
	{
		$host = $this->instantiate(<<<'TEMPLATE'
			<com:Prado\Web\UI\WebControls\Charts\TChart ID="Trend" CategoryField="month">
				<com:Prado\Web\UI\WebControls\Charts\TChartSeries Name="Units" ValueField="units" />
			</com:Prado\Web\UI\WebControls\Charts\TChart>
			TEMPLATE);
		$chart = self::chartIn($host);
		$chart->setDataSource([['month' => 'Jan', 'units' => 3], ['month' => 'Feb', 'units' => 5]]);
		$chart->dataBind();
		$built = $chart->createChart();
		$this->assertSame(['Jan', 'Feb'], $built->getCategories());
		$this->assertSame([3.0, 5.0], $built->getSeries()[0]->getValues());
	}
}
