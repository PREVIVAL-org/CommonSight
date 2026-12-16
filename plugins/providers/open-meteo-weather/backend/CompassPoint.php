<?php

declare(strict_types=1);

namespace CommonSight\Plugin\OpenMeteoWeather;

/**
 * Wind direction in degrees as one of the 8 German compass points (Q-WE-06): each covers 45° centred on its direction,
 * a value on a boundary belongs to the next point clockwise; outside 0-360° there is none.
 */
final class CompassPoint
{
    private const POINTS = ['N', 'NO', 'O', 'SO', 'S', 'SW', 'W', 'NW'];

    public static function of(float $degrees): ?string
    {
        if ($degrees < 0.0 || $degrees > 360.0) {
            return null;
        }

        return self::POINTS[(int) floor($degrees / 45.0 + 0.5) % 8];
    }
}
