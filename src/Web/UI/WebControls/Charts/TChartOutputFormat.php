<?php

/**
 * TChartOutputFormat class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

/**
 * TChartOutputFormat class
 *
 * TChartOutputFormat defines what a {@see TChart} renders: inline SVG, or an image carried in a data URI.
 * Each constant's value is the name php-charts gives the same choice.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartOutputFormat extends \Prado\TEnumerable
{
	public const Svg = 'svg';
	public const Png = 'png';
	public const Jpeg = 'jpeg';
	public const Webp = 'webp';
	public const Gif = 'gif';
	public const Avif = 'avif';
}
