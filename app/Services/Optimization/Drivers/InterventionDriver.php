<?php

namespace App\Services\Optimization\Drivers;

use App\Services\Optimization\OptimizationDriverInterface;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;

class InterventionDriver implements OptimizationDriverInterface
{
    protected $manager;

    public function __construct()
    {
        // Auto-detect driver
        if (extension_loaded('imagick')) {
            $this->manager = new ImageManager(new ImagickDriver());
        } else {
            $this->manager = new ImageManager(new GdDriver());
        }
    }

    public function capabilities(): array
    {
        return [
            'drivers' => [
                'gd' => extension_loaded('gd'),
                'imagick' => extension_loaded('imagick'),
            ],
            'formats' => [
                'jpeg' => true,
                'png' => true,
                'webp' => function_exists('imagewebp') || (extension_loaded('imagick') && count(\Imagick::queryFormats('WEBP')) > 0),
                'avif' => function_exists('imageavif') || (extension_loaded('imagick') && count(\Imagick::queryFormats('AVIF')) > 0),
                'gif' => true,
            ]
        ];
    }

    public function canHandle(string $mimeType): bool
    {
        return in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif']);
    }

    public function optimize(string $sourcePath, string $outputPath, array $settings): array
    {
        $image = $this->manager->read($sourcePath);

        // 1. Resize
        $width = $settings['width'] ?? null;
        $height = $settings['height'] ?? null;
        $mode = $settings['resize_mode'] ?? 'keep'; // keep, fit, crop

        if (($width || $height) && $mode !== 'keep') {
            if ($mode === 'fit') {
                $image->scaleDown(width: $width, height: $height);
            } elseif ($mode === 'crop') {
                 $image->cover(width: $width ?? $image->width(), height: $height ?? $image->height());
            } else {
                 $image->resize(width: $width, height: $height);
            }
        }

        // 2. Format & Quality
        $format = $settings['format'] ?? 'original';
        if ($format === 'original' || empty($format)) {
             $format = pathinfo($sourcePath, PATHINFO_EXTENSION);
        }
        $format = strtolower($format);
        if ($format === 'jpg') $format = 'jpeg';

        $quality = (int) ($settings['quality'] ?? 80);

        $encoded = null;

        // Map common extensions to Intervention encoder methods
        switch ($format) {
            case 'jpeg':
                $encoded = $image->toJpeg($quality);
                break;
            case 'png':
                $encoded = $image->toPng();
                break;
            case 'webp':
                $encoded = $image->toWebp($quality);
                break;
            case 'avif':
                $encoded = $image->toAvif($quality);
                break;
            case 'gif':
                $encoded = $image->toGif();
                break;
            default:
                // Fallback to jpeg if unknown
                $encoded = $image->toJpeg($quality);
        }

        $encoded->save($outputPath);

        // Return stats
        clearstatcache(true, $outputPath);

        return [
            'output_path' => $outputPath,
            'output_size' => filesize($outputPath),
            'width' => $image->width(),
            'height' => $image->height(),
            'mime' => mime_content_type($outputPath),
        ];
    }
}
