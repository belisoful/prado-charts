<?php

use Belisoful\Charts\ChartType;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\LegendPosition;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Stacking;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prado\Web\UI\WebControls\Charts\TChartLegendPosition;
use Belisoful\Charts\Raster\Rasterizers;
use Prado\Web\UI\WebControls\Charts\TChartOutputFormat;
use Prado\Web\UI\WebControls\Charts\TChartRasterizer;
use Prado\Web\UI\WebControls\Charts\TChartScaleType;
use Prado\Web\UI\WebControls\Charts\TChartStacking;
use Prado\Web\UI\WebControls\Charts\TChartType;

/**
 * The enumerables are the control's side of php-charts's enums. These tests
 * fail when php-charts gains or loses a case and the wrapper has not followed.
 */
class TChartEnumerablesTest extends TestCase
{
	public static function pairs(): array
	{
		return [
			'type' => [TChartType::class, ChartType::class],
			'stacking' => [TChartStacking::class, Stacking::class],
			'legend' => [TChartLegendPosition::class, LegendPosition::class],
			'scale' => [TChartScaleType::class, ScaleType::class],
			'format' => [TChartOutputFormat::class, ImageFormat::class],
		];
	}

	#[DataProvider('pairs')]
	public function testEnumerableMirrorsTheLibraryEnum(string $enumerable, string $enum)
	{
		$constants = (new ReflectionClass($enumerable))->getConstants();
		$values = array_map(static fn (BackedEnum $case): string => $case->value, $enum::cases());
		sort($values);
		$mine = array_values($constants);
		sort($mine);
		$this->assertSame($values, $mine);
		foreach ($constants as $name => $value) {
			$this->assertMatchesRegularExpression('/^[A-Z][A-Za-z0-9]*$/', $name);
			$this->assertSame(strtolower($name), str_replace('-', '', $enum::from($value)->value));
		}
	}

	public function testRasterizerNamesAreTheLibrarysOwn()
	{
		$constants = (new ReflectionClass(TChartRasterizer::class))->getConstants();
		$this->assertSame('auto', $constants['Auto']);
		unset($constants['Auto']);
		Rasterizers::reset();
		$names = array_map(static fn ($rasterizer): string => $rasterizer->name(), Rasterizers::all());
		sort($names);
		$mine = array_values($constants);
		sort($mine);
		$this->assertSame($names, $mine);
		foreach ($constants as $name => $value) {
			$this->assertSame(strtolower($name), $value);
			$this->assertSame($value, Rasterizers::named($value)->name());
		}
	}

	public function testClassMapNamesEveryClassOfTheExtension()
	{
		$root = dirname(__DIR__, 6);
		$map = json_decode(file_get_contents($root . '/config/classMap.json'), true, 4, JSON_THROW_ON_ERROR);
		$files = array_map(static fn (string $file): string => basename($file, '.php'), glob($root . '/src/Web/UI/WebControls/Charts/*.php'));
		sort($files);
		$this->assertSame($files, array_keys($map));
		foreach ($map as $short => $class) {
			$this->assertTrue(class_exists($class), $short);
			$this->assertSame($short, (new ReflectionClass($class))->getShortName());
		}
	}

	public function testEveryMessageKeyUsedInTheSourceIsDefined()
	{
		$root = dirname(__DIR__, 6);
		preg_match_all('/^(\w+)\s*=/m', file_get_contents($root . '/config/errorMessages.txt'), $defined);
		$used = [];
		foreach (glob($root . '/src/Web/UI/WebControls/Charts/*.php') as $file) {
			preg_match_all('/Exception\(\'(chart_\w+)\'/', file_get_contents($file), $m);
			$used = array_merge($used, $m[1]);
		}
		$used = array_values(array_unique($used));
		sort($used);
		$keys = $defined[1];
		sort($keys);
		$this->assertNotSame([], $used);
		$this->assertSame($used, $keys);
	}
}
