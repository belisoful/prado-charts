<?php

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Raster\RasterJob;
use Belisoful\Charts\Raster\Rasterizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prado\Collections\TList;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Web\UI\WebControls\Charts\TChart;
use Prado\Web\UI\WebControls\Charts\TChartEventParameter;
use Prado\Web\UI\WebControls\Charts\TChartSeries;
use Prado\Web\UI\WebControls\Charts\TChartType;
use Prado\Web\UI\WebControls\TDataBoundControl;
use Prado\Web\UI\WebControls\TLabel;

class TChartTest extends TestCase
{
	use TWebControlRenderTrait;

	/** Text that would do harm anywhere it was written out unescaped. */
	private const HOSTILE = '</text></svg><script>alert(1)</script><img src=x onerror=alert(2)>"\'&';

	private const ROWS = [
		['month' => 'Jan', 'units' => 10, 'returns' => 1],
		['month' => 'Feb', 'units' => 14, 'returns' => 2],
		['month' => 'Mar', 'units' => '9', 'returns' => null],
	];

	private static function series(string $name, array $properties = []): TChartSeries
	{
		$series = new TChartSeries();
		$series->setName($name);
		foreach ($properties as $property => $value) {
			$series->{'set' . $property}($value);
		}
		return $series;
	}

	private static function bound(): TChart
	{
		$chart = new TChart();
		$chart->setID('Sales');
		$chart->setChartType('Bar');
		$chart->setCategoryField('month');
		$chart->addSeries(self::series('Units', ['ValueField' => 'units']));
		$chart->addSeries(self::series('Returns', ['ValueField' => 'returns']));
		$chart->setDataSource(self::ROWS);
		$chart->dataBind();
		return $chart;
	}

	/**
	 * Parses a rendering and fails on anything in it that could run or load.
	 * @param string $html
	 */
	private function assertInert(string $html): DOMDocument
	{
		$document = new DOMDocument();
		$this->assertTrue($document->loadXML('<root>' . $html . '</root>', LIBXML_NONET), 'The rendering is not well formed.');
		foreach ($document->getElementsByTagName('*') as $element) {
			$this->assertNotContains($element->localName, ['script', 'foreignObject', 'iframe', 'object', 'embed', 'a', 'use', 'image', 'animate', 'set'], $element->localName);
			foreach ($element->attributes as $attribute) {
				$this->assertStringStartsNotWith('on', strtolower($attribute->name));
				$this->assertNotContains($attribute->localName, ['href', 'style']);
				if ($attribute->name !== 'src' && $attribute->name !== 'xmlns') {
					$this->assertDoesNotMatchRegularExpression('/(?:javascript|data|https?|file):/i', $attribute->value, $attribute->name);
				}
			}
		}
		return $document;
	}

	public function testIsADataBoundDiv()
	{
		$chart = new TChart();
		$this->assertInstanceOf(TDataBoundControl::class, $chart);
		$this->assertStringStartsWith('<div', $this->render(self::bound()));
	}

	public function testDefaults()
	{
		$chart = new TChart();
		$this->assertSame('Line', $chart->getChartType());
		$this->assertSame(640, $chart->getChartWidth());
		$this->assertSame(400, $chart->getChartHeight());
		$this->assertSame('light', $chart->getTheme());
		$this->assertSame('None', $chart->getStacking());
		$this->assertSame('Bottom', $chart->getLegendPosition());
		$this->assertSame('Svg', $chart->getOutputFormat());
		$this->assertSame('Auto', $chart->getXAxisScale());
		$this->assertSame('Auto', $chart->getYAxisScale());
		$this->assertSame([], $chart->getCategories());
		$this->assertSame([], $chart->getSeries());
		$this->assertSame([], $chart->getWarnings());
		$this->assertNull($chart->getMarkers());
		$this->assertNull($chart->getYAxisMin());
		$this->assertNull($chart->getYAxisMax());
		$this->assertNull($chart->getValueDecimals());
		$this->assertNull($chart->getFontFile());
		$this->assertEquals(new Limits(), $chart->getLimits());
		$this->assertSame('Auto', $chart->getRasterizer());
		$this->assertSame(1, $chart->getImageScale());
		$this->assertSame(90, $chart->getImageQuality());
		$this->assertNull($chart->getCustomRasterizer());
	}

	public static function textProperties(): array
	{
		return array_map(static fn (string $name): array => [$name], ['Title', 'Subtitle', 'Description', 'Palette', 'FontFamily', 'CategoryField', 'SeriesField', 'ValueField', 'XAxisTitle', 'YAxisTitle', 'Y2AxisTitle', 'ValuePrefix', 'ValueSuffix']);
	}

	#[DataProvider('textProperties')]
	public function testTextPropertiesRoundTrip(string $property)
	{
		$chart = new TChart();
		$this->assertSame('', $chart->{'get' . $property}());
		$chart->{'set' . $property}('some text');
		$this->assertSame('some text', $chart->{'get' . $property}());
	}

	public static function flags(): array
	{
		$flags = [];
		foreach (['Horizontal', 'Smooth', 'Step', 'ShowValues', 'Sparkline', 'Animated', 'Responsive', 'StrictLimits'] as $name) {
			$flags[$name] = [$name, false];
		}
		foreach (['ZeroBaseline', 'ProportionalArea', 'BreakAtGaps', 'MonotoneCurves', 'ExactPercentages', 'GroupSmallSlices', 'DistinctMarkers', 'TranslucentOverlap'] as $name) {
			$flags[$name] = [$name, true];
		}
		return $flags;
	}

	#[DataProvider('flags')]
	public function testBooleanPropertiesRoundTrip(string $property, bool $default)
	{
		$chart = new TChart();
		$this->assertSame($default, $chart->{'get' . $property}());
		$chart->{'set' . $property}($default ? 'false' : 'true');
		$this->assertSame(!$default, $chart->{'get' . $property}());
		$chart->{'set' . $property}($default);
		$this->assertSame($default, $chart->{'get' . $property}());
	}

	public static function enumProperties(): array
	{
		return [
			['ChartType', 'polararea', 'PolarArea'],
			['Stacking', 'percent', 'Percent'],
			['LegendPosition', 'RIGHT', 'Right'],
			['OutputFormat', 'png', 'Png'],
			['XAxisScale', 'time', 'Time'],
			['YAxisScale', 'log', 'Log'],
			['OutputFormat', 'avif', 'Avif'],
			['Rasterizer', 'imagick', 'Imagick'],
			['Rasterizer', 'GD', 'Gd'],
			['Rasterizer', 'auto', 'Auto'],
		];
	}

	#[DataProvider('enumProperties')]
	public function testEnumPropertiesTakeNamesInAnyCaseAndNothingElse(string $property, string $given, string $kept)
	{
		$chart = new TChart();
		$chart->{'set' . $property}($given);
		$this->assertSame($kept, $chart->{'get' . $property}());
		$this->expectException(TInvalidDataValueException::class);
		$chart->{'set' . $property}($given . '"><script>');
	}

	public function testNumericPropertiesAreCoerced()
	{
		$chart = new TChart();
		$chart->setChartWidth('800');
		$chart->setChartHeight('300');
		$chart->setYAxisMin('-5');
		$chart->setYAxisMax('20.5');
		$chart->setValueDecimals('2');
		$chart->setMarkers('true');
		$this->assertSame(800, $chart->getChartWidth());
		$this->assertSame(300, $chart->getChartHeight());
		$this->assertSame(-5.0, $chart->getYAxisMin());
		$this->assertSame(20.5, $chart->getYAxisMax());
		$this->assertSame(2, $chart->getValueDecimals());
		$this->assertTrue($chart->getMarkers());
		$chart->setYAxisMin('');
		$chart->setYAxisMax(null);
		$chart->setValueDecimals('');
		$chart->setMarkers('');
		$this->assertNull($chart->getYAxisMin());
		$this->assertNull($chart->getYAxisMax());
		$this->assertNull($chart->getValueDecimals());
		$this->assertNull($chart->getMarkers());
	}

	public function testCategoriesTakeAnArrayOrACommaList()
	{
		$chart = new TChart();
		$chart->setCategories('Q1, Q2 ,Q3');
		$this->assertSame(['Q1', 'Q2', 'Q3'], $chart->getCategories());
		$chart->setCategories(['a' => 'x', 'b' => 'y']);
		$this->assertSame(['x', 'y'], $chart->getCategories());
		$chart->setCategories('');
		$this->assertSame([], $chart->getCategories());
	}

	public function testParsedSeriesAreCollectedAndOtherChildrenIgnored()
	{
		$chart = new TChart();
		$series = self::series('A');
		$chart->addParsedObject("\n\t");
		$chart->addParsedObject($series);
		$chart->addParsedObject(new TLabel());
		$this->assertSame([$series], $chart->getSeries());
		$this->assertSame(0, $chart->getControls()->getCount());
	}

	public function testBindsOneSeriesPerDeclaredField()
	{
		$chart = self::bound();
		$built = $chart->createChart();
		$this->assertSame(ChartType::Bar, $built->getType());
		$this->assertSame(['Jan', 'Feb', 'Mar'], $built->getCategories());
		$this->assertCount(2, $built->getSeries());
		$this->assertSame('Units', $built->getSeries()[0]->getName());
		$this->assertSame([10.0, 14.0, 9.0], $built->getSeries()[0]->getValues());
		$this->assertSame([1.0, 2.0, null], $built->getSeries()[1]->getValues());
	}

	public function testBindsAnyTraversableAndObjectsWithProperties()
	{
		$rows = new TList(array_map(static fn (array $row): object => (object) $row, self::ROWS));
		$chart = new TChart();
		$chart->setCategoryField('month');
		$chart->addSeries(self::series('Units', ['ValueField' => 'units']));
		$chart->setDataSource($rows);
		$chart->dataBind();
		$this->assertSame([10.0, 14.0, 9.0], $chart->createChart()->getSeries()[0]->getValues());

		$generator = (static fn (): Generator => yield from self::ROWS)();
		$chart->setDataSource($generator);
		$chart->dataBind();
		$this->assertSame(['Jan', 'Feb', 'Mar'], $chart->createChart()->getCategories());
	}

	public function testBindsLongDataBySeriesField()
	{
		$chart = new TChart();
		$chart->setChartType('Bar');
		$chart->setCategoryField('m');
		$chart->setSeriesField('s');
		$chart->setValueField('v');
		$chart->setDataSource([['m' => 'Jan', 's' => 'A', 'v' => 1], ['m' => 'Jan', 's' => 'B', 'v' => 2], ['m' => 'Feb', 's' => 'A', 'v' => 3]]);
		$chart->dataBind();
		$built = $chart->createChart();
		$this->assertSame(['Jan', 'Feb'], $built->getCategories());
		$this->assertSame(['A', 'B'], array_map(static fn ($series) => $series->getName(), $built->getSeries()));
		$this->assertSame([2.0, null], $built->getSeries()[1]->getValues());
	}

	public static function pointShapes(): array
	{
		return [
			'scatter' => ['Scatter', ['XField' => 'a', 'ValueField' => 'b'], 'xy', 2],
			'bubble' => ['Bubble', ['XField' => 'a', 'ValueField' => 'b', 'SizeField' => 'c'], 'xyz', 3],
			'candlestick' => ['Candlestick', ['OpenField' => 'a', 'HighField' => 'd', 'LowField' => 'e', 'CloseField' => 'b'], 'ohlc', 4],
			'ohlc' => ['Ohlc', ['OpenField' => 'a', 'HighField' => 'd', 'LowField' => 'e', 'CloseField' => 'b'], 'ohlc', 4],
			'boxplot' => ['BoxPlot', ['MinField' => 'e', 'Q1Field' => 'a', 'MedianField' => 'b', 'Q3Field' => 'c', 'MaxField' => 'd'], 'box', 5],
			'line with x' => ['Line', ['XField' => 'a', 'ValueField' => 'b'], 'xy', 2],
		];
	}

	#[DataProvider('pointShapes')]
	public function testBindsThePointShapeEachTypeTakes(string $type, array $fields, string $kind, int $arity)
	{
		$rows = [];
		foreach ([1, 2, 3, 4] as $i) {
			// e < a < b < c < d on every row, so each shape's ordering rules hold.
			$rows[] = ['label' => 'r' . $i, 'e' => $i, 'a' => $i + 1, 'b' => $i + 2, 'c' => $i + 3, 'd' => $i + 4];
		}
		$chart = new TChart();
		$chart->setChartType($type);
		$chart->setCategoryField('label');
		$chart->addSeries(self::series('S', $fields));
		$chart->setDataSource($rows);
		$chart->dataBind();
		$built = $chart->createChart();
		$this->assertSame($kind, $built->getSeries()[0]->getKind());
		$this->assertCount(4, $built->getSeries()[0]->getPoints());
		$this->assertCount($arity, $built->getSeries()[0]->getPoints()[0]);
		$this->assertInert($this->render($chart));
	}

	public function testMomentsBindToATimeAxis()
	{
		$rows = [];
		foreach (['2026-01-01', '2026-02-01', '2026-03-01'] as $i => $day) {
			$rows[] = ['when' => new DateTimeImmutable($day . ' 12:00:00', new DateTimeZone('America/Denver')), 'v' => $i + 1];
		}
		$chart = new TChart();
		$chart->addSeries(self::series('S', ['XField' => 'when', 'ValueField' => 'v']));
		$chart->setDataSource($rows);
		$chart->dataBind();
		$points = $chart->createChart()->getSeries()[0]->getPoints();
		$this->assertSame((float) $rows[0]['when']->getTimestamp(), $points[0][0]);
		$this->assertSame((float) $rows[2]['when']->getTimestamp(), $points[2][0]);
	}

	public function testNoObjectFromTheDataSourceReachesViewState()
	{
		$stringable = new class () implements Stringable {
			public function __toString(): string
			{
				return '7';
			}
		};
		$chart = new TChart();
		$chart->setCategoryField('c');
		$chart->addSeries(self::series('S', ['ValueField' => 'v']));
		$chart->setDataSource([
			['c' => new DateTimeImmutable('2026-01-01T00:00:00Z'), 'v' => $stringable],
			['c' => new ArrayObject([1]), 'v' => new stdClass()],
			['c' => true, 'v' => [1, 2]],
			['c' => 1.5, 'v' => fopen('php://memory', 'r')],
		]);
		$chart->dataBind();
		$this->assertSame(['2026-01-01T00:00:00+00:00', null, 1, 1.5], $chart->getViewState('Categories'));
		$this->assertSame([['7', null, null, null]], $chart->getViewState('BoundData'));
		$state = [$chart->getViewState('Categories'), $chart->getViewState('BoundData')];
		array_walk_recursive($state, function ($value) {
			$this->assertTrue($value === null || is_scalar($value));
		});
	}

	public function testBoundDataIsDrawnAgainWithoutBindingAgain()
	{
		$chart = self::bound();
		$first = $this->render($chart);
		$chart->setDataSource(null);
		$this->assertSame($first, $this->render($chart));
	}

	public function testRowsOverTheLimitAreRefusedWhileBinding()
	{
		$chart = new TChart();
		$chart->setLimits((new Limits())->with(maxPointsPerSeries: 5));
		$chart->addSeries(self::series('S', ['ValueField' => 'v']));
		$chart->setDataSource((static function (): Generator {
			for ($i = 0; ; $i++) {
				yield ['v' => $i];
			}
		})());
		try {
			$chart->dataBind();
			$this->fail('An endless data source was read to the end.');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('chart_data_limit', $e->getErrorCode());
		}
	}

	public function testStrictLimitsAndLimitsSetInCode()
	{
		$chart = new TChart();
		$chart->setStrictLimits(true);
		$this->assertEquals(Limits::strict(), $chart->getLimits());
		$mine = (new Limits())->with(maxSeries: 2);
		$chart->setLimits($mine);
		$this->assertSame($mine, $chart->getLimits());
		$chart->setLimits(null);
		$this->assertEquals(Limits::strict(), $chart->getLimits());

		$chart->setChartWidth(4000);
		$chart->setCategories('a,b');
		$chart->addSeries(self::series('S', ['Values' => '1,2']));
		try {
			$this->render($chart);
			$this->fail('A chart wider than the strict limits was drawn.');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('chart_invalid', $e->getErrorCode());
		}
	}

	public function testUnboundChartDrawsInlineValues()
	{
		$chart = new TChart();
		$chart->setChartType('Pie');
		$chart->setCategories('Red, Green, Blue');
		$chart->addSeries(self::series('Share', ['Values' => '50, 30, 20']));
		$built = $chart->createChart();
		$this->assertSame([50.0, 30.0, 20.0], $built->getSeries()[0]->getValues());
		$html = $this->render($chart);
		$this->assertStringContainsString('Green', $html);
		$this->assertInert($html);
	}

	public function testSeriesOptionsReachTheChart()
	{
		$chart = new TChart();
		$chart->setChartType('Bar');
		$chart->setCategories('a,b,c');
		$chart->addSeries(self::series('Bars', ['Values' => '1,2,3']));
		$chart->addSeries(self::series('Trend', ['Values' => '2,,4', 'SeriesType' => 'line', 'Color' => 'rgb(213, 94, 0)', 'SecondaryAxis' => true, 'Smooth' => true, 'Markers' => false, 'LineWidth' => 3, 'Dash' => '6, 3']));
		$series = $chart->createChart()->getSeries()[1];
		$this->assertSame(ChartType::Line, $series->getType());
		$this->assertSame('#d55e00', (string) $series->getColor());
		$this->assertTrue($series->getSecondaryAxis());
		$this->assertTrue($series->getSmooth());
		$this->assertFalse($series->getMarkers());
		$this->assertSame(3.0, $series->getLineWidth());
		$this->assertSame([6.0, 3.0], $series->getDash());
		$this->assertSame([2.0, null, 4.0], $series->getValues());
		$this->assertNull($chart->createChart()->getSeries()[0]->getType());
	}

	public function testChartPropertiesReachTheChart()
	{
		$chart = self::bound();
		$chart->setChartWidth(800);
		$chart->setChartHeight(300);
		$chart->setTitle('T');
		$chart->setSubtitle('S');
		$chart->setDescription('D');
		$chart->setTheme('dark');
		$chart->setPalette('rgb(0, 114, 178), #e69f00');
		$chart->setFontFamily('Inter, Arial, sans-serif');
		$chart->setStacking('Stacked');
		$chart->setLegendPosition('Top');
		$chart->setHorizontal(true);
		$chart->setShowValues(true);
		$chart->setResponsive(true);
		$chart->setAnimated(true);
		$chart->setXAxisTitle('X');
		$chart->setYAxisTitle('Y');
		$chart->setY2AxisTitle('Y2');
		$chart->setYAxisScale('Linear');
		$chart->setYAxisMin(0);
		$chart->setYAxisMax(50);
		$chart->setValueDecimals(1);
		$chart->setValuePrefix('$');
		$chart->setValueSuffix(' k');
		$chart->setZeroBaseline(false);
		$chart->setGroupSmallSlices(false);
		$spec = $chart->createChart()->toArray();
		$this->assertSame(800, $spec['width']);
		$this->assertSame(300, $spec['height']);
		$this->assertSame('T', $spec['title']);
		$this->assertSame('S', $spec['subtitle']);
		$this->assertSame('D', $spec['description']);
		$this->assertSame('dark', $spec['theme']);
		$this->assertSame(['#0072b2', '#e69f00'], $spec['palette']);
		$this->assertSame('Inter, Arial, sans-serif', $spec['fontFamily']);
		$this->assertSame('stacked', $spec['options']['stacking']);
		$this->assertSame('top', $spec['legend']);
		$this->assertTrue($spec['options']['horizontal']);
		$this->assertTrue($spec['options']['showValues']);
		$this->assertTrue($spec['options']['responsive']);
		$this->assertSame('X', $spec['xAxis']['title']);
		$this->assertSame('Y', $spec['yAxis']['title']);
		$this->assertSame('Y2', $spec['y2Axis']['title']);
		$this->assertSame('linear', $spec['yAxis']['scale']);
		$this->assertSame(0.0, (float) $spec['yAxis']['min']);
		$this->assertSame(50.0, (float) $spec['yAxis']['max']);
		$this->assertSame(1, $spec['yAxis']['format']['decimals']);
		$this->assertSame('$', $spec['yAxis']['format']['prefix']);
		$this->assertSame(' k', $spec['yAxis']['format']['suffix']);
		$this->assertFalse($spec['accuracy']['zeroBaseline']);
		$this->assertFalse($spec['accuracy']['groupSmallSlices']);
		$this->assertSame(['duration' => 700, 'stagger' => 40], $spec['animation']);
		$this->assertInert($this->render($chart));
	}

	public function testNamedPaletteAndSparkline()
	{
		$chart = self::bound();
		$chart->setPalette(' tableau ');
		$chart->setSparkline(true);
		$built = $chart->createChart();
		$this->assertSame('#4e79a7', (string) $built->getTheme()->palette->color(0));
		$this->assertTrue($built->getSparkline());
	}

	public static function types(): array
	{
		$types = [];
		foreach ((new ReflectionClass(TChartType::class))->getConstants() as $name => $value) {
			$types[$name] = [$name];
		}
		return $types;
	}

	#[DataProvider('types')]
	public function testEveryChartTypeDrawsFromBoundRowsAndStaysInert(string $type)
	{
		$rows = [];
		foreach ([1, 2, 3, 4, 5] as $i) {
			$rows[] = ['label' => self::HOSTILE . $i, 'e' => $i, 'a' => $i + 1, 'b' => $i + 2, 'c' => $i + 3, 'd' => $i + 4];
		}
		$chart = new TChart();
		$chart->setID('C');
		$chart->setChartType($type);
		$chart->setTitle(self::HOSTILE);
		$chart->setSubtitle(self::HOSTILE);
		$chart->setDescription(self::HOSTILE);
		$chart->setXAxisTitle(self::HOSTILE);
		$chart->setYAxisTitle(self::HOSTILE);
		$chart->setValuePrefix('<b>');
		$chart->setCategoryField('label');
		$chart->addSeries(self::series(self::HOSTILE, ['XField' => 'a', 'ValueField' => 'b', 'SizeField' => 'c', 'OpenField' => 'a', 'HighField' => 'd', 'LowField' => 'e', 'CloseField' => 'b', 'MinField' => 'e', 'Q1Field' => 'a', 'MedianField' => 'b', 'Q3Field' => 'c', 'MaxField' => 'd']));
		if (in_array($type, ['Scatter', 'Bubble', 'Candlestick', 'Ohlc', 'BoxPlot'], true) === false) {
			// A plain value series reads ValueField alone; drop the x field so it stays one.
			$chart->getSeries()[0]->setXField('');
		}
		$chart->setDataSource($rows);
		$chart->dataBind();
		$html = $this->render($chart);
		$document = $this->assertInert($html);
		$this->assertSame(1, $document->getElementsByTagName('svg')->length);
		$this->assertStringNotContainsString('<script', $html);
		$this->assertStringNotContainsString('<img', $html);
	}

	public function testRasterOutputIsAnImageInADataUri()
	{
		if (!extension_loaded('gd')) {
			$this->markTestSkipped('ext-gd is not loaded.');
		}
		$chart = self::bound();
		$chart->setOutputFormat('Png');
		$chart->setTitle('Sales');
		$chart->setDescription('Units & "returns" by month');
		$html = $this->render($chart);
		$document = $this->assertInert($html);
		$image = $document->getElementsByTagName('img')->item(0);
		$this->assertNotNull($image);
		$this->assertStringStartsWith('data:image/png;base64,', $image->getAttribute('src'));
		$this->assertSame("\x89PNG", substr(base64_decode(substr($image->getAttribute('src'), 22), true), 0, 4));
		$this->assertSame('Units & "returns" by month', $image->getAttribute('alt'));
		$this->assertSame('640', $image->getAttribute('width'));
		$this->assertSame('400', $image->getAttribute('height'));
		$this->assertSame(0, $document->getElementsByTagName('svg')->length);

		$chart->setDescription('');
		$this->assertStringContainsString('alt="Sales"', $this->render($chart));
	}

	/**
	 * @return Rasterizer a rasterizer that keeps the job it was given and returns the smallest PNG there is
	 */
	private static function recordingRasterizer(): Rasterizer
	{
		return new class () implements Rasterizer {
			public ?RasterJob $job = null;

			public function name(): string
			{
				return 'recording';
			}

			public function isAvailable(): bool
			{
				return true;
			}

			public function supports(ImageFormat $format): bool
			{
				return $format === ImageFormat::Png;
			}

			public function rasterize(RasterJob $job): string
			{
				$this->job = $job;
				return "\x89PNG\r\n\x1A\n\0\0\0\rIHDR\0\0\0\1\0\0\0\1\x08\x06\0\0\0\x1F\x15\xC4\x89\0\0\0\rIDATx\x9Cc\xF8\xFF\xFF?\0\x05\xFE\x02\xFE\xA75\x81\x84\0\0\0\0IEND\xAEB`\x82";
			}
		};
	}

	public function testImageScaleAndQualityAreCoercedAndBounded()
	{
		$chart = new TChart();
		$chart->setImageScale('2');
		$chart->setImageQuality('60');
		$this->assertSame(2, $chart->getImageScale());
		$this->assertSame(60, $chart->getImageQuality());
		foreach ([['ImageScale', 0], ['ImageScale', 5], ['ImageScale', '-1'], ['ImageQuality', 0], ['ImageQuality', '101']] as [$property, $value]) {
			try {
				$chart->{'set' . $property}($value);
				$this->fail("{$property} took {$value}");
			} catch (TInvalidDataValueException $e) {
				$this->assertSame('chart_invalid', $e->getErrorCode());
			}
		}
		$this->assertSame(2, $chart->getImageScale());
		$this->assertSame(60, $chart->getImageQuality());
	}

	public function testACustomRasterizerDrawsTheImageAndIsNeverInViewState()
	{
		$chart = self::bound();
		$rasterizer = self::recordingRasterizer();
		$chart->setOutputFormat('Png');
		$chart->setImageScale(3);
		$chart->setImageQuality(55);
		$chart->setRasterizer('Imagick');
		$chart->setCustomRasterizer($rasterizer);
		$this->assertSame($rasterizer, $chart->getCustomRasterizer());
		$this->assertNull($chart->getViewState('CustomRasterizer'));
		$this->assertSame('Imagick', $chart->getViewState('Rasterizer'));
		$html = $this->render($chart);
		$image = $this->assertInert($html)->getElementsByTagName('img')->item(0);
		$this->assertStringStartsWith('data:image/png;base64,iVBOR', $image->getAttribute('src'));
		// The image has three times the pixels and is still laid out at the chart's size.
		$this->assertSame('640', $image->getAttribute('width'));
		$this->assertSame([640, 400, 3, 55, ImageFormat::Png], [$rasterizer->job->width, $rasterizer->job->height, $rasterizer->job->scale, $rasterizer->job->quality, $rasterizer->job->format]);
		// It cannot write JPEG, and says so the PRADO way.
		$chart->setOutputFormat('Jpeg');
		try {
			$this->render($chart);
			$this->fail('A format the rasterizer cannot write was drawn.');
		} catch (TConfigurationException $e) {
			$this->assertSame('chart_render_failed', $e->getErrorCode());
		}
		$chart->setCustomRasterizer(null);
		$this->assertNull($chart->getCustomRasterizer());
	}

	public static function namedRasterizers(): array
	{
		return [['Gd', 'gd'], ['Imagick', 'imagick']];
	}

	#[DataProvider('namedRasterizers')]
	public function testTheRasterizerPropertyNamesTheExtensionThatDraws(string $name, string $extension)
	{
		$chart = self::bound();
		$chart->setOutputFormat('Png');
		$chart->setRasterizer($name);
		if (extension_loaded($extension)) {
			try {
				$this->assertStringContainsString('src="data:image/png;base64,iVBOR', $this->render($chart));
			} catch (TConfigurationException $e) {
				// ImageMagick on a machine with no font at all cannot draw text, and says so.
				$this->assertSame('imagick', $extension);
				$this->assertSame('chart_render_failed', $e->getErrorCode());
			}
			return;
		}
		try {
			$this->render($chart);
			$this->fail('An extension that is not loaded drew a chart.');
		} catch (TConfigurationException $e) {
			$this->assertSame('chart_render_failed', $e->getErrorCode());
		}
	}

	public static function forgedRasterState(): array
	{
		return [
			'rasterizer names a class' => ['Rasterizer', 'CommandRasterizer'],
			'rasterizer names a constant' => ['Rasterizer', 'PHP_BINARY'],
			'rasterizer is not text' => ['Rasterizer', ['Gd']],
			'scale is not a number' => ['ImageScale', 'huge'],
			'scale is out of range' => ['ImageScale', 400],
			'quality is not a number' => ['ImageQuality', []],
		];
	}

	#[DataProvider('forgedRasterState')]
	public function testForgedRasterStateIsRefused(string $key, mixed $value)
	{
		$chart = self::bound();
		$chart->setOutputFormat('Png');
		$chart->setCustomRasterizer($key === 'Rasterizer' ? null : self::recordingRasterizer());
		$chart->setViewState($key, $value);
		try {
			$this->render($chart);
			$this->fail('Forged state was drawn.');
		} catch (TInvalidDataValueException $e) {
			$this->assertContains($e->getErrorCode(), ['chart_state_invalid', 'chart_invalid']);
		}
	}

	public function testFontFileIsNeverInViewStateAndABadOneIsRefused()
	{
		if (!extension_loaded('gd')) {
			$this->markTestSkipped('ext-gd is not loaded.');
		}
		$chart = self::bound();
		$chart->setOutputFormat('Png');
		$chart->setFontFile('/etc/passwd');
		$this->assertSame('/etc/passwd', $chart->getFontFile());
		$this->assertNull($chart->getViewState('FontFile'));
		try {
			$this->render($chart);
			$this->fail('A file that is not a font was accepted.');
		} catch (TInvalidDataValueException|TConfigurationException $e) {
			$this->assertStringNotContainsString('/etc/passwd', $e->getMessage());
		}
	}

	public function testChartCreatedEventCanChangeTheChartBeforeItIsDrawn()
	{
		$chart = self::bound();
		$seen = [];
		$chart->attachEventHandler('OnChartCreated', function ($sender, $param) use (&$seen, $chart) {
			$this->assertSame($chart, $sender);
			$this->assertInstanceOf(TChartEventParameter::class, $param);
			$this->assertInstanceOf(Chart::class, $param->getChart());
			$param->getChart()->setTitle('From the handler')->addAnnotation(Annotation::line('y', 12.0, 'Target'));
			$seen[] = $param->getChart();
		});
		$html = $this->render($chart);
		$this->assertCount(1, $seen);
		$this->assertStringContainsString('From the handler', $html);
		$this->assertStringContainsString('Target', $html);
	}

	public function testWarningsOfTheLastRenderingAreKept()
	{
		$chart = new TChart();
		$chart->setYAxisScale('Log');
		$chart->setCategories('a,b,c');
		$chart->addSeries(self::series('S', ['Values' => '10,0,1000']));
		$this->render($chart);
		$this->assertNotSame([], $chart->getWarnings());
		foreach ($chart->getWarnings() as $warning) {
			$this->assertIsString($warning);
		}
	}

	public static function badCharts(): array
	{
		return [
			'theme' => [['Theme' => 'neon"><script>']],
			'palette' => [['Palette' => 'url(javascript:alert(1))']],
			'font' => [['FontFamily' => 'x; } * { background: url(//evil)']],
			'width' => [['ChartWidth' => 1000000]],
			'height' => [['ChartHeight' => -4]],
			'decimals' => [['ValueDecimals' => 99]],
			'range' => [['YAxisMin' => 10, 'YAxisMax' => 1]],
			'prefix' => [['ValuePrefix' => str_repeat('x', 500)]],
		];
	}

	#[DataProvider('badCharts')]
	public function testWhatTheLibraryRefusesComesBackAsAPradoException(array $properties)
	{
		$chart = self::bound();
		foreach ($properties as $property => $value) {
			$chart->{'set' . $property}($value);
		}
		try {
			$this->render($chart);
			$this->fail('The chart was drawn.');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('chart_invalid', $e->getErrorCode());
			$this->assertStringNotContainsString('script', $e->getMessage());
			$this->assertStringNotContainsString('evil', $e->getMessage());
		}
	}

	public function testBadSeriesDataComesBackAsAPradoException()
	{
		$chart = new TChart();
		$chart->addSeries(self::series('S', ['Values' => ['1', 'DROP TABLE users', '3']]));
		try {
			$chart->createChart();
			$this->fail('Text was taken for a number.');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('chart_invalid', $e->getErrorCode());
			$this->assertStringNotContainsString('DROP', $e->getMessage());
		}
	}

	public static function forgedState(): array
	{
		return [
			'type names another constant' => ['ChartType', 'class'],
			'type reaches for another class' => ['ChartType', 'Line::X'],
			'type is not text' => ['ChartType', ['Line']],
			'stacking' => ['Stacking', 'PHP_VERSION'],
			'legend' => ['LegendPosition', ''],
			'scale' => ['YAxisScale', "Log\n"],
			'format' => ['OutputFormat', '../../etc/passwd'],
			'title is not text' => ['Title', ['<script>']],
			'width is not a number' => ['ChartWidth', 'wide'],
			'decimals is not a number' => ['ValueDecimals', '2; DROP'],
			'markers is not a boolean' => ['Markers', []],
			'categories is not a list' => ['Categories', 'a,b'],
			'bound data is not a list' => ['BoundData', [0 => 'units']],
		];
	}

	/**
	 * View state is signed by PRADO, so none of this should ever arrive. If a
	 * page turns that protection off, forged state must still end in a PRADO
	 * exception and not in a constant lookup, a type error or a drawing.
	 */
	#[DataProvider('forgedState')]
	public function testForgedViewStateIsRefused(string $key, mixed $value)
	{
		$chart = self::bound();
		$chart->setViewState($key, $value);
		try {
			$this->render($chart);
			$this->fail('Forged state was drawn.');
		} catch (TInvalidDataValueException $e) {
			$this->assertContains($e->getErrorCode(), ['chart_state_invalid', 'chart_invalid']);
		}
	}

	public function testIdentifiersInTheSvgComeFromTheClientId()
	{
		$a = self::bound();
		$b = self::bound();
		$b->setID('Other');
		$a->setTitle('T');
		$b->setTitle('T');
		$this->assertStringContainsString('id="cSales-title"', $this->render($a));
		$this->assertStringContainsString('id="cOther-title"', $this->render($b));

		$long = self::bound();
		$long->setID(str_repeat('LongIdentifier', 10));
		$long->setTitle('T');
		$this->assertSame(1, preg_match('/aria-labelledby="(c[A-Za-z0-9_-]{1,39})-title"/', $this->render($long)));

		$none = new TChart();
		$none->setCategories('a');
		$none->addSeries(self::series('S', ['Values' => '1']));
		$this->assertInert($this->render($none));
	}
}
