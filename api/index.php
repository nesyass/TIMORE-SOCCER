<?php

if (($caPem = getenv('DB_SSL_CA_PEM')) && !getenv('MYSQL_ATTR_SSL_CA')) {
    $caPath = '/tmp/mysql-ca.pem';
    if (!is_file($caPath)) {
        file_put_contents($caPath, str_replace('\n', "\n", $caPem));
    }
    putenv('MYSQL_ATTR_SSL_CA='.$caPath);
    $_ENV['MYSQL_ATTR_SSL_CA'] = $caPath;
    $_SERVER['MYSQL_ATTR_SSL_CA'] = $caPath;
}

require __DIR__.'/../public/index.php';
