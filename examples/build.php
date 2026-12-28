<?php

/**
 * Runs the pages in `examples/pages`, writes the charts they draw into
 * `docs/examples` and writes the parts of the README that show them.
 *
 *     php examples/build.php            draw the pictures and write the README
 *     php examples/build.php --check    change nothing; fail if anything is out of date
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Examples.php';

\Prado\Exceptions\TException::addMessageFile(__DIR__ . '/../config/errorMessages.txt');

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);
$stale = [];
$put = static function (string $path, string $contents) use ($root, $check, &$stale): void {
	$file = $root . '/' . $path;
	if (is_file($file) && file_get_contents($file) === $contents) {
		return;
	}
	$stale[] = $path;
	if (!$check) {
		if (!is_dir(dirname($file))) {
			mkdir(dirname($file), 0o755, true);
		}
		file_put_contents($file, $contents);
	}
};

foreach (Examples::names() as $name) {
	$put(Examples::IMAGES . '/' . $name . '.svg', Examples::svg($name));
}
$put('README.md', Examples::readme((string) file_get_contents($root . '/README.md')));

if ($check && $stale !== []) {
	fwrite(STDERR, "Out of date (run php examples/build.php):\n  " . implode("\n  ", $stale) . "\n");
	exit(1);
}
echo $check ? "Everything is up to date.\n" : count($stale) . " file(s) written.\n";
