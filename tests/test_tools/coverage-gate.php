<?php

/**
 * Fails the build when line coverage falls below a floor.
 *
 *     php tests/test_tools/coverage-gate.php build/logs/clover.xml [floor-percent]
 *
 * Reads the totals PHPUnit writes into a Clover report. The floor is a little
 * under what the suite measures, so a change that adds untested code fails
 * here and a difference between coverage drivers does not.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/belisoful/prado-charts/blob/main/LICENSE
 */
$file = $argv[1] ?? '';
$floor = (float) ($argv[2] ?? 97.5);
if (!is_file($file)) {
	fwrite(STDERR, "No coverage report at '$file'.\n");
	exit(2);
}
$report = simplexml_load_string((string) file_get_contents($file), SimpleXMLElement::class, LIBXML_NONET);
$metrics = $report === false ? null : ($report->project->metrics ?? null);
$statements = (int) ($metrics['statements'] ?? 0);
if ($statements === 0) {
	fwrite(STDERR, "The coverage report holds no statements.\n");
	exit(2);
}
$covered = (int) $metrics['coveredstatements'];
$percent = 100 * $covered / $statements;
printf("Line coverage: %.2f%% (%d of %d); the floor is %.2f%%.\n", $percent, $covered, $statements, $floor);
foreach ($report->xpath('//file') ?: [] as $source) {
	$missed = [];
	foreach ($source->line as $line) {
		if ((string) $line['type'] === 'stmt' && (int) $line['count'] === 0) {
			$missed[] = (int) $line['num'];
		}
	}
	if ($missed !== []) {
		printf("  %s: %s\n", (string) $source['name'], implode(', ', $missed));
	}
}
exit($percent + 1e-9 >= $floor ? 0 : 1);
