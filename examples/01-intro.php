<?php
final class FileCache
{
    public function __construct(private string $folder)
    {
        is_dir($folder) || mkdir($folder, 0700, true);
    }

    public function remember(string $key, int $seconds, callable $make): mixed
    {
        $file = $this->file($key);
        if (is_file($file)) {
            [$expires, $value] = unserialize(file_get_contents($file), ['allowed_classes' => false]);
            if ($expires > time()) {
                return $value;
            }
        }
        $value = $make();

        // first a temporary file, then rename: nobody will read half of it
        $temp = tempnam($this->folder, 'tmp');
        file_put_contents($temp, serialize([time() + $seconds, $value]));
        rename($temp, $file);

        return $value;
    }

    public function forget(string $key): void
    {
        $file = $this->file($key);
        is_file($file) && unlink($file);
    }

    private function file(string $key): string
    {
        return $this->folder . '/' . hash('sha256', $key) . '.cache';
    }
}

$cache = new FileCache(sys_get_temp_dir() . '/cache');

function popular(): array
{
    echo "   🐢 a heavy query\n";
    usleep(200_000);
    return ['Coffee', 'Tea'];
}

foreach ([1, 2, 3] as $visitor) {
    $start = microtime(true);
    $goods = $cache->remember('popular', 3600, popular(...));
    printf("Visitor %d: %s, %d ms\n", $visitor, implode(', ', $goods), (microtime(true) - $start) * 1000);
}

$cache->forget('popular');
echo "A new order, the cache is cleared\n";
$cache->remember('popular', 3600, popular(...));
