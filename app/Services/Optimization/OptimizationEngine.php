<?php

namespace App\Services\Optimization;

use App\Services\Optimization\Drivers\InterventionDriver;

class OptimizationEngine
{
    protected $driver;

    public function __construct()
    {
        // For now, we hardcode the driver. In future we can inject via container.
        $this->driver = new InterventionDriver();
    }

    public function driver(): OptimizationDriverInterface
    {
        return $this->driver;
    }

    public function optimize(string $sourcePath, string $outputPath, array $settings): array
    {
        return $this->driver->optimize($sourcePath, $outputPath, $settings);
    }

    public function capabilities(): array
    {
        return $this->driver->capabilities();
    }
}
