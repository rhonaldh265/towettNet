<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
require_once dirname(__DIR__).'/vendor/autoload.php';
function db(): MongoDB\Database {
 static $d=null; if($d instanceof MongoDB\Database) return $d;
 $uri=envv('MONGODB_URI'); if(!$uri) throw new RuntimeException('MONGODB_URI is not configured.');
 $client=new MongoDB\Client($uri,['serverSelectionTimeoutMS'=>8000]);
 $d=$client->selectDatabase(envv('MONGODB_DATABASE','test_db')); return $d;
}
