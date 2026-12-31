# PHP Cache: Files, APCu and Redis 🧊

![PHP Cache: Files, APCu and Redis](cover.png)

> Write a simple PHP cache class, choose between files, APCu and Redis, set lifetimes, clear in time and avoid a cache stampede.

📖 Read on the blog: [blog.zimin.dev/php-cache-file-apcu-redis-examples](https://blog.zimin.dev/php-cache-file-apcu-redis-examples/)

▶️ Live demo: [zimindev.github.io/blog-php-caching](https://zimindev.github.io/blog-php-caching/)

Hi, friends! If a page makes five heavy queries and the data changes once an hour, there is no need to make them for every visitor. In the demo there is a cache in forty lines that can really be used on a small site.

```php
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
```

## Where to store

- **Files**: they work everywhere, survive a restart. Enough for a small site.
- **APCu**: the memory of the server, the quickest. But it is separate on each server and disappears after a restart.
- **Redis** or **Memcached**: a separate program, common for several servers. Counters, queues and locks too.

## APCu

```php
$goods = apcu_entry('popular', fn () => popular(), 3600);

apcu_inc('views:15');
apcu_delete('popular');
```

`apcu_entry` does everything our `remember` does. In the terminal APCu is off by default: `apc.enable_cli=1`.

## Redis

```php
$redis = new Redis();
$redis->connect('127.0.0.1');

$json = $redis->get('popular');
if ($json === false) {
    $json = json_encode(popular());
    $redis->setex('popular', 3600, $json);
}
$goods = json_decode($json, true);

$redis->incr('views:15');
$redis->expire('login:203.0.113.7', 60);
```

## What to put into the key

Everything that changes the result: the language, the city, the page, the role. If the key is just `cart`, all visitors will see one cart. And add a version: `menu:v2`. If the structure of the data changes, increase the number, and the old entries will not break the code.

## When to clear

```php
function saveProduct(array $product, FileCache $cache): void
{
    // … UPDATE
    $cache->forget("product:{$product['id']}");
    $cache->forget('popular');
}
```

If it is hard to list all the keys, set a short lifetime. Even a minute saves a site during an advertisement: a thousand visitors, and one query.

## A crowd at the door

The entry has expired, and a hundred visitors started the same heavy query at once. Let one count and the others wait for it:

```php
$lock = fopen($file . '.lock', 'c');
flock($lock, LOCK_EX);
// check the cache again: maybe somebody has already counted it
$value = $this->read($file) ?? $this->write($file, $make());
flock($lock, LOCK_UN);
```

Another trick is to add a random addition to the lifetime: `3600 + random_int(0, 300)`. Then all the entries will not expire in the same second.

## A whole page

```php
$file = "$folder/" . hash('sha256', $_SERVER['REQUEST_URI']) . '.html';
if (is_file($file) && filemtime($file) > time() - 300) {
    readfile($file);
    exit;
}
ob_start();
// … the page is built here
file_put_contents($file, ob_get_contents(), LOCK_EX);
ob_end_flush();
```

Only for guests: a page with a name or a cart must not be stored like this. Also limit which addresses are cached: with `?a=1`, `?a=2`, … someone can fill your disk.

## Let the browser do it

```php
header('Cache-Control: public, max-age=300');
```

The quickest request is the one that did not reach the server.

## Do not begin with a cache

First find what is slow. Often one index in the database gives more than any cache and never shows old data.

Read more: [APCu in the PHP manual](https://www.php.net/manual/en/book.apcu.php).

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs real PHP in the browser with [php-wasm](https://github.com/seanmorris/php-wasm). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-apcu.php](examples/02-apcu.php)
- [03-redis.php](examples/03-redis.php)
- [04-when-to-clear.php](examples/04-when-to-clear.php)
- [05-a-crowd-at-the-door.php](examples/05-a-crowd-at-the-door.php)
- [06-a-whole-page.php](examples/06-a-whole-page.php)
- [07-let-the-browser-do-it.php](examples/07-let-the-browser-do-it.php)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
