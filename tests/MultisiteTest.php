<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use CloakWP\Eloquent\Core\Laravel;

const DB_USER = 'unused';
const DB_PASSWORD = 'unused';
const DB_NAME = 'unused';
const DB_HOST = 'localhost';

$wpdb = (object) ['prefix' => 'wp_'];
foreach (['wp_', 'wp_2_', 'wp_'] as $prefix) {
  $wpdb->prefix = $prefix;
  $capsule = Laravel::connect(['log' => false]);
  $connection = $capsule->getConnection();
  if ($connection->getTablePrefix() !== $prefix
      || !str_contains($connection->table('posts')->toSql(), $prefix . 'posts')
      || Laravel::connect(['log' => false])->getConnection() !== $connection) {
    throw new RuntimeException("The active connection should use $prefix.");
  }
}
echo "Site switching and connection reuse passed.\n";
