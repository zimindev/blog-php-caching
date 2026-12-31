<?php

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
