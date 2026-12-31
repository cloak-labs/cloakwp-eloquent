<?php
namespace CloakWP\Eloquent\Core;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use Illuminate\Container\Container;

class Laravel
{

  protected static $_capsule;

  private static ?array $connectionConfig = null;

  public static function connect($options = [])
  {

    $defaults = [
      'global' => true,

      'config' => [
        'database' => [
          'user' => \DB_USER,
          'password' => \DB_PASSWORD,
          'name' => \DB_NAME,
          'host' => \DB_HOST,
          'port' => '3306'
        ],

        'prefix' => $GLOBALS['wpdb']->prefix ?? 'wp_'
      ],

      'events' => false,

      'log' => true
    ];

    $options = array_replace_recursive($defaults, $options);

    if (self::$_capsule !== null && self::$connectionConfig === $options['config']) {
      return self::$_capsule;
    }

    if (self::$_capsule !== null) {
      // Rebuild the default connection so new queries use the active site prefix.
      if (self::getConnection()->transactionLevel() > 0) {
        throw new \LogicException('Finish the active transaction before switching WordPress sites.');
      }
      self::$_capsule->getDatabaseManager()->purge();
    }

    self::$_capsule ??= new Capsule;

    self::$_capsule->addConnection([
      'driver' => 'mysql',
      'host' => $options['config']['database']['host'],
      'database' => $options['config']['database']['name'],
      'username' => $options['config']['database']['user'],
      'password' => $options['config']['database']['password'],
      'port' => $options['config']['database']['port'],
      'charset' => 'utf8',
      'collation' => 'utf8_unicode_ci',
      'prefix' => $options['config']['prefix']
    ]);

    self::$connectionConfig = $options['config'];
    self::$_capsule->bootEloquent();

    if ($options['events']) {
      self::$_capsule->setEventDispatcher(new Dispatcher(new Container));
    }
    if ($options['global']) {
      self::$_capsule->setAsGlobal();
    }
    if ($options['log']) {
      self::$_capsule->getConnection()->enableQueryLog();
    }

    return self::$_capsule;
  }

  public static function getConnection()
  {
    return self::$_capsule->getConnection();
  }

  public static function queryLog()
  {
    return self::getConnection()->getQueryLog();
  }
}
