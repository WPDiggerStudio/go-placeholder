<?php

namespace App\Services\Optimization;

interface OptimizationDriverInterface
{
    public function optimize(string $sourcePath, string $outputPath, array $settings): array;
    public function canHandle(string $mimeType): bool;
    public function capabilities(): array;
}
