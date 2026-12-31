<?php

$file = "$folder/" . hash('sha256', $_SERVER['REQUEST_URI']) . '.html';
if (is_file($file) && filemtime($file) > time() - 300) {
    readfile($file);
    exit;
}
ob_start();
// … the page is built here
file_put_contents($file, ob_get_contents(), LOCK_EX);
ob_end_flush();
