<?php

/**
 * TChartRasterizer class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/prado-charts
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls\Charts;

/**
 * TChartRasterizer class
 *
 * TChartRasterizer defines what draws a {@see TChart} whose <b>OutputFormat</b> is a raster format.
 * Auto leaves the choice to php-charts, which uses the GD extension if the PHP process has it and
 * ImageMagick (the Imagick extension) otherwise. Each other constant's value is the name php-charts
 * gives that rasterizer.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class TChartRasterizer extends \Prado\TEnumerable
{
	public const Auto = 'auto';
	public const Gd = 'gd';
	public const Imagick = 'imagick';
}
