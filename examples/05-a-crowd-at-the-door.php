<?php

$lock = fopen($file . '.lock', 'c');
flock($lock, LOCK_EX);
// check the cache again: maybe somebody has already counted it
$value = $this->read($file) ?? $this->write($file, $make());
flock($lock, LOCK_UN);
