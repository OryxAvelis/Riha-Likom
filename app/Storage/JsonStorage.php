<?php
declare(strict_types=1);

final class JsonStorage
{
    private const FILES = [
        'products.json',
        'categories.json',
        'brands.json',
        'coupons.json',
        'orders.json',
        'inventory-movements.json',
        'settings.json',
    ];

    public function __construct(
        private readonly string $dataDirectory,
        private readonly string $lockDirectory
    ) {
    }

    public function read(string $name, mixed $fallback = []): mixed
    {
        $path = $this->path($name);
        if (!is_file($path)) {
            return $fallback;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Unable to read data file: {$name}");
        }

        try {
            return json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("Invalid JSON in data file: {$name}", 0, $exception);
        }
    }

    public function write(string $name, mixed $value): void
    {
        $this->writeMany([$name => $value]);
    }

    public function writeMany(array $values): void
    {
        $staged = [];
        $originals = [];
        $replaced = [];

        try {
            foreach ($values as $name => $value) {
                $path = $this->path((string) $name);
                $originals[$path] = is_file($path) ? file_get_contents($path) : null;
                if ($originals[$path] === false) {
                    throw new RuntimeException("Unable to read existing data file: {$name}");
                }

                $encoded = json_encode(
                    $value,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ) . PHP_EOL;
                $temporaryPath = tempnam(dirname($path), '.json-');
                if ($temporaryPath === false) {
                    throw new RuntimeException("Unable to stage data file: {$name}");
                }
                if (file_put_contents($temporaryPath, $encoded, LOCK_EX) === false) {
                    throw new RuntimeException("Unable to write staged data file: {$name}");
                }
                $staged[$path] = $temporaryPath;
            }

            foreach ($staged as $path => $temporaryPath) {
                if (!rename($temporaryPath, $path)) {
                    throw new RuntimeException('Unable to replace a JSON data file.');
                }
                $replaced[] = $path;
            }
        } catch (Throwable $exception) {
            foreach ($replaced as $path) {
                $original = $originals[$path] ?? null;
                if ($original === null) {
                    @unlink($path);
                    continue;
                }
                $restorePath = tempnam(dirname($path), '.restore-');
                if ($restorePath !== false) {
                    file_put_contents($restorePath, $original, LOCK_EX);
                    rename($restorePath, $path);
                }
            }
            throw $exception;
        } finally {
            foreach ($staged as $temporaryPath) {
                if (is_file($temporaryPath)) {
                    unlink($temporaryPath);
                }
            }
        }
    }

    public function withLock(callable $callback): mixed
    {
        if (!is_dir($this->lockDirectory) && !mkdir($this->lockDirectory, 0750, true) && !is_dir($this->lockDirectory)) {
            throw new RuntimeException('Unable to create the storage directory.');
        }

        $handle = fopen($this->lockDirectory . DIRECTORY_SEPARATOR . '.json-store.lock', 'c');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the data lock.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the data store.');
            }
            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function path(string $name): string
    {
        if (!in_array($name, self::FILES, true)) {
            throw new InvalidArgumentException('Unknown JSON data file.');
        }

        return $this->dataDirectory . DIRECTORY_SEPARATOR . $name;
    }
}
