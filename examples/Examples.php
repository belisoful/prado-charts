<?php

/**
 * Examples class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

use Prado\IO\TTextWriter;
use Prado\Prado;
use Prado\TApplication;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\WebControls\Charts\TChart;

/**
 * Examples class
 *
 * The examples the README shows. Each is a page in `examples/pages`: a `.page`
 * template and, when the page has code, the class of the same name. This class
 * runs each page the way PRADO does (the template is parsed by PRADO, with the
 * short class names of `config/classMap.json`, into an instance of the page's
 * class, and the page is loaded) and writes the chart it draws into
 * `docs/examples`. It also writes the parts of the README that show the pages
 * beside their pictures, so the two cannot drift apart. `examples/build.php`
 * runs it, and the test suite checks that what is committed is what it would
 * write.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Examples
{
	/** Where the pictures go, from the root of the repository. */
	public const string IMAGES = 'docs/examples';

	/** The parts of the README that are written from the examples: for each, its pages with a heading and a few words. */
	public const array REGIONS = [
		'binding' => [
			'Sales' => ['One series for each field', 'Each `TChartSeries` names the field it reads from a row; `CategoryField` names the field that labels the rows. These are "wide" rows.'],
			'Regions' => ['One series for every name found', 'With "long" rows, one for each measurement, declare no series: name the fields on the chart and it makes a series for every name it finds in `SeriesField`.'],
			'Temperature' => ['Points placed by date', 'Add `XField` and a line is placed by its x value. On a time axis the days nobody measured show as distance, not as two points side by side.'],
			'Prices' => ['A field for each part of a point', 'A series reads as many fields as its chart type takes.'],
		],
		'inline' => [
			'Budget' => ['Values written in the template', 'No data source at all: the categories and the values are attributes.'],
			'Margin' => ['A series of another type, on a second axis', 'A series can be drawn as a line, area, bar or points of its own, in its own colour, against the second value axis.'],
		],
		'event' => [
			'Load' => ['The chart behind the control', '`OnChartCreated` is raised with the `Belisoful\Charts\Chart` just before it is drawn. Annotations, axis formats, colour ramps, a palette object: anything php-charts offers is available there.'],
		],
		'accuracy' => [
			'Shifts' => ['Corrections are on unless turned off', 'Both charts ask for an axis from 95 to 105. The first measures its bars from zero all the same, because bars that do not start at zero exaggerate every difference; the second sets `ZeroBaseline="false"`.'],
		],
	];

	/** The pages drawn beside another page, to show the same chart with a setting changed. */
	public const array COMPANIONS = ['Shifts' => 'ShiftsUncorrected'];

	/** @var null|TApplication the application the pages run in */
	private static ?TApplication $application = null;

	/**
	 * @return list<string> the name of every page, in the order the README shows them
	 */
	public static function names(): array
	{
		$names = [];
		foreach (self::REGIONS as $pages) {
			foreach (array_keys($pages) as $name) {
				$names[] = $name;
				if (isset(self::COMPANIONS[$name])) {
					$names[] = self::COMPANIONS[$name];
				}
			}
		}
		return $names;
	}

	/**
	 * Runs a page and returns what its chart writes.
	 * @param string $name the name of a page
	 * @return array{html: string, warnings: list<string>} the markup of the chart, and what the chart left out or overrode
	 */
	public static function run(string $name): array
	{
		self::boot();
		$directory = __DIR__ . '/pages';
		$class = TPage::class;
		if (is_file("{$directory}/{$name}.php")) {
			require_once "{$directory}/{$name}.php";
			$class = $name;
		}
		$page = new $class();
		(new TTemplate((string) file_get_contents("{$directory}/{$name}.page"), $directory))->instantiateIn($page);
		$page->onLoad(null);
		foreach ($page->getControls() as $control) {
			if ($control instanceof TChart) {
				$text = new TTextWriter();
				$control->render(new THtmlWriter($text));
				return ['html' => $text->flush(), 'warnings' => $control->getWarnings()];
			}
		}
		throw new LogicException("examples/pages/{$name}.page has no chart.");
	}

	/**
	 * @param string $name the name of a page
	 * @return string the SVG its chart draws, as a stand-alone document
	 */
	public static function svg(string $name): string
	{
		if (preg_match('~<svg\b.*</svg>~s', self::run($name)['html'], $match) !== 1) {
			throw new LogicException("examples/pages/{$name}.page does not draw an SVG.");
		}
		return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n" . $match[0];
	}

	/**
	 * @param string $name the name of a page
	 * @return array{template: string, code: null|string} its template, and the code of its class without the file's header
	 */
	public static function source(string $name): array
	{
		$directory = __DIR__ . '/pages';
		$code = null;
		if (is_file("{$directory}/{$name}.php")) {
			$code = rtrim((string) preg_replace('~^<\?php\n\n/\*\*.*?\*/\n\n~s', '', (string) file_get_contents("{$directory}/{$name}.php")));
		}
		return ['template' => rtrim((string) file_get_contents("{$directory}/{$name}.page")), 'code' => $code];
	}

	/**
	 * @param string $region the name of a part of the README
	 * @return string the Markdown of that part
	 */
	public static function region(string $region): string
	{
		$out = '';
		$images = self::IMAGES;
		foreach (self::REGIONS[$region] as $name => [$title, $description]) {
			$source = self::source($name);
			$out .= "### {$title}\n\n{$description}\n\n```html\n{$source['template']}\n```\n\n";
			if ($source['code'] !== null) {
				$out .= "```php\n{$source['code']}\n```\n\n";
			}
			if (isset(self::COMPANIONS[$name])) {
				$other = self::COMPANIONS[$name];
				$out .= "```html\n" . self::source($other)['template'] . "\n```\n\n"
					. "| The first | The second |\n| --- | --- |\n| ![{$title}]({$images}/{$name}.svg) | ![The same chart with the setting changed]({$images}/{$other}.svg) |\n\n";
			} else {
				$out .= "![{$title}]({$images}/{$name}.svg)\n\n";
			}
		}
		return rtrim($out) . "\n";
	}

	/**
	 * Writes every part of a README that is made from the examples.
	 * @param string $readme the README, with `<!-- examples:NAME -->` and `<!-- /examples:NAME -->` around each part
	 * @return string the README with those parts written afresh
	 */
	public static function readme(string $readme): string
	{
		return (string) preg_replace_callback(
			'~(<!-- examples:([a-z]+) -->\n).*?(<!-- /examples:\2 -->)~s',
			static fn (array $match): string => $match[1] . "\n" . self::region($match[2]) . "\n" . $match[3],
			$readme,
		);
	}

	/**
	 * Starts a PRADO application for the pages to run in, once, and gives it
	 * the extension's short class names as Composer's installer would.
	 */
	private static function boot(): void
	{
		if (self::$application !== null) {
			return;
		}
		$_SERVER += [
			'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'SERVER_PORT' => '80', 'REQUEST_METHOD' => 'GET',
			'REQUEST_URI' => '/index.php', 'SCRIPT_NAME' => '/index.php', 'PHP_SELF' => '/index.php', 'QUERY_STRING' => '',
			'SCRIPT_FILENAME' => __FILE__, 'REMOTE_ADDR' => '127.0.0.1',
		];
		self::$application = Prado::getApplication() ?? new TApplication(__DIR__ . '/app');
		Prado::registerClassMap(json_decode((string) file_get_contents(dirname(__DIR__) . '/config/classMap.json'), true, 4, JSON_THROW_ON_ERROR));
	}
}
