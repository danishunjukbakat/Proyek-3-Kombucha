<?php

$files = glob(__DIR__ . '/inventori/*.php') ?: [];
sort($files);

foreach ($files as $file) {
    require $file;
}
