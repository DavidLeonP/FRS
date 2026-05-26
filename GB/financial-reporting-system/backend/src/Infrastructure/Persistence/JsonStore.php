<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

final class JsonStore
{
    private $storagePath;

    public function __construct(string $storagePath)
    {
        $this->storagePath = $storagePath;
    }

    /**
     * @param array<int|string, mixed> $default
     * @return array<int|string, mixed>
     */
    public function read(string $relativePath, array $default = []): array
    {
        $path = $this->resolvePath($relativePath);

        if (!is_file($path)) {
            return $default;
        }

        $contents = file_get_contents($path);
        $decoded = json_decode($contents ?: '[]', true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * @param array<int|string, mixed> $data
     */
    public function write(string $relativePath, array $data): void
    {
        $path = $this->resolvePath($relativePath);
        $directory = dirname($path);

        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents(
            $path,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    private function resolvePath(string $relativePath): string
    {
        return rtrim($this->storagePath, '/') . '/' . ltrim($relativePath, '/');
    }
}
