<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../examples/Examples.php';

/**
 * The README shows the pages in examples/pages beside the charts they draw.
 * These tests hold the three together: every page runs, and what is committed
 * is what the pages draw today.
 */
class ExamplesTest extends TestCase
{
	public static function names(): array
	{
		return array_combine(Examples::names(), array_map(fn (string $name) => [$name], Examples::names()));
	}

	#[DataProvider('names')]
	public function testAPageDrawsWhatIsCommitted(string $name)
	{
		$svg = Examples::svg($name);
		$document = new DOMDocument();
		$this->assertTrue($document->loadXML($svg, LIBXML_NONET));
		$this->assertSame('svg', $document->documentElement->localName);
		$this->assertSame(0, $document->getElementsByTagName('script')->length);
		$path = dirname(__DIR__, 2) . '/' . Examples::IMAGES . '/' . $name . '.svg';
		$this->assertFileExists($path, 'Run php examples/build.php.');
		$this->assertSame(file_get_contents($path), $svg, "{$name}.svg is out of date. Run php examples/build.php.");
		$source = Examples::source($name);
		$this->assertStringContainsString('<com:TChart ', $source['template'], 'the page uses the short class name');
		if ($source['code'] !== null) {
			$this->assertStringContainsString("class {$name} extends TPage", $source['code']);
			$this->assertStringNotContainsString('@license', $source['code']);
		}
	}

	public function testEveryPageAndPictureIsShown()
	{
		$root = dirname(__DIR__, 2);
		$pages = array_map(fn (string $file) => basename($file, '.page'), glob($root . '/examples/pages/*.page'));
		sort($pages);
		$names = Examples::names();
		$this->assertSame(count($names), count(array_unique($names)));
		sort($names);
		$this->assertSame($pages, $names, 'every page in examples/pages is in a part of the README');
		$pictures = array_map(fn (string $file) => basename($file, '.svg'), glob($root . '/' . Examples::IMAGES . '/*.svg'));
		sort($pictures);
		$this->assertSame($names, $pictures, 'docs/examples holds the pictures of the pages and no others');
		foreach (glob($root . '/examples/pages/*.php') as $class) {
			$this->assertContains(basename($class, '.php'), $names, 'every class has a page');
		}
		$this->assertNotSame(Examples::svg('Shifts'), Examples::svg('ShiftsUncorrected'));
	}

	public function testTheReadmeIsWrittenFromThePages()
	{
		$readme = file_get_contents(dirname(__DIR__, 2) . '/README.md');
		$this->assertSame($readme, Examples::readme($readme), 'README.md is out of date. Run php examples/build.php.');
		foreach (array_keys(Examples::REGIONS) as $region) {
			$this->assertStringContainsString("<!-- examples:{$region} -->", $readme);
			$this->assertStringContainsString(Examples::region($region), $readme);
		}
		preg_match_all('~\]\((docs/[^)]+)\)~', $readme, $matches);
		$this->assertCount(count(Examples::names()), array_unique($matches[1]));
		foreach ($matches[1] as $path) {
			$this->assertFileExists(dirname(__DIR__, 2) . '/' . $path);
		}
		preg_match_all('~^#{1,6} (.+)$~m', (string) preg_replace('~```.*?```~s', '', $readme), $headings);
		$this->assertSame(count($headings[1]), count(array_unique($headings[1])), 'no two headings share an anchor');
	}
}
