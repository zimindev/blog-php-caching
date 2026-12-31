<?php

function saveProduct(array $product, FileCache $cache): void
{
    // … UPDATE
    $cache->forget("product:{$product['id']}");
    $cache->forget('popular');
}
