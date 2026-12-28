<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Web\UI\WebControls\Charts\TChartSeries;

class TChartSeriesTest extends TestCase
{
	public function testDefaults()
	{
		$series = new TChartSeries();
		$this->assertSame('', $series->getName());
		$this->assertSame('', $series->getValueField());
		$this->assertSame([], $series->getValues());
		$this->assertSame('', $series->getSeriesType());
		$this->assertSame('', $series->getColor());
		$this->assertFalse($series->getSecondaryAxis());
		$this->assertNull($series->getSmooth());
		$this->assertNull($series->getStep());
		$this->assertNull($series->getMarkers());
		$this->assertNull($series->getLineWidth());
		$this->assertSame('', $series->getDash());
	}

	public static function fields(): array
	{
		return array_map(static fn (string $name): array => [$name], ['XField', 'ValueField', 'SizeField', 'OpenField', 'HighField', 'LowField', 'CloseField', 'MinField', 'Q1Field', 'MedianField', 'Q3Field', 'MaxField']);
	}

	#[DataProvider('fields')]
	public function testFieldPropertiesRoundTrip(string $property)
	{
		$series = new TChartSeries();
		$series->{'set' . $property}('column_' . $property);
		$this->assertSame('column_' . $property, $series->{'get' . $property}());
		$this->assertSame('column_' . $property, $series->getField($property));
		$series->setField($property, '');
		$this->assertSame('', $series->{'get' . $property}());
	}

	public function testUnknownFieldPropertyIsRefused()
	{
		$series = new TChartSeries();
		$this->expectException(TInvalidDataValueException::class);
		$series->setField('PasswordField', 'x');
	}

	public function testFieldsForEachKindAreInPointOrder()
	{
		$series = new TChartSeries();
		foreach (self::fields() as [$property]) {
			$series->setField($property, strtolower(substr($property, 0, -5)));
		}
		$this->assertSame(['value'], $series->getFieldsFor('y'));
		$this->assertSame(['x', 'value'], $series->getFieldsFor('xy'));
		$this->assertSame(['x', 'value', 'size'], $series->getFieldsFor('xyz'));
		$this->assertSame(['open', 'high', 'low', 'close'], $series->getFieldsFor('ohlc'));
		$this->assertSame(['min', 'q1', 'median', 'q3', 'max'], $series->getFieldsFor('box'));
		$this->assertSame(['value'], $series->getFieldsFor('anything else'));
	}

	public function testValuesTakeAnArrayOrACommaList()
	{
		$series = new TChartSeries();
		$series->setValues([3 => 1, 7 => 2.5]);
		$this->assertSame([1, 2.5], $series->getValues());
		$series->setValues('1, 2,, 4');
		$this->assertSame(['1', '2', '', '4'], $series->getValues());
		$series->setValues('');
		$this->assertSame([], $series->getValues());
	}

	public function testSeriesTypeIsACaseInsensitiveChartTypeName()
	{
		$series = new TChartSeries();
		$series->setSeriesType('line');
		$this->assertSame('Line', $series->getSeriesType());
		$series->setSeriesType('');
		$this->assertSame('', $series->getSeriesType());
		$this->expectException(TInvalidDataValueException::class);
		$series->setSeriesType('Line"><script>');
	}

	public function testOptionsRoundTrip()
	{
		$series = new TChartSeries();
		$series->setName('Units');
		$series->setColor('#0072b2');
		$series->setSecondaryAxis('true');
		$series->setSmooth('true');
		$series->setStep('false');
		$series->setMarkers(true);
		$series->setLineWidth('2.5');
		$series->setDash('4, 2');
		$this->assertSame('Units', $series->getName());
		$this->assertSame('#0072b2', $series->getColor());
		$this->assertTrue($series->getSecondaryAxis());
		$this->assertTrue($series->getSmooth());
		$this->assertFalse($series->getStep());
		$this->assertTrue($series->getMarkers());
		$this->assertSame(2.5, $series->getLineWidth());
		$this->assertSame('4, 2', $series->getDash());
		$series->setSmooth('');
		$series->setLineWidth('');
		$this->assertNull($series->getSmooth());
		$this->assertNull($series->getLineWidth());
	}
}
