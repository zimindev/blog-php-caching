<?php

$goods = apcu_entry('popular', fn () => popular(), 3600);

apcu_inc('views:15');
apcu_delete('popular');
