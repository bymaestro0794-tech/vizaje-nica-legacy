<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__);
define('APPPATH', dirname(__DIR__).'/application/');
require APPPATH.'libraries/Chisinau_zones.php';
$zones = new Chisinau_zones();
$points = [
    [47.025,28.838,'Centru'], [46.9775,28.866,'Botanica'],
    [47.045,28.89,'Ciocana'], [47.056,28.863,'Rîșcani'], [47.043,28.791,'Buiucani']
];
foreach ($points as [$lat,$lon,$expected]) {
    $actual = $zones->classify($lat,$lon)['sector'];
    if ($actual !== $expected) throw new Exception("Expected $expected, got ".($actual ?? 'unknown'));
}
$data = json_decode(file_get_contents(APPPATH.'data/chisinau-sectors.geojson'), true);
foreach ($data['features'] as $feature) {
    foreach ($feature['geometry']['coordinates'] as $polygon) {
        foreach ($polygon as $ring) {
            if (count($ring)<4 || $ring[0] !== $ring[count($ring)-1]) throw new Exception('Open ring');
        }
    }
}
[$lon,$lat] = $data['features'][0]['geometry']['coordinates'][0][0][0];
if ($zones->classify($lat,$lon)['sector'] !== null) throw new Exception('Boundary must be reviewed');
if ($zones->classify(46.8,28.1,'Centru')['sector'] !== null) throw new Exception('Outside city');
if ($zones->classify(null,null,'sectorul Botanica')['sector'] !== 'Botanica') throw new Exception('District');
if ($zones->classify(null,null,'str. Dacia')['sector'] !== null) throw new Exception('Ambiguous street');
if ($zones->classify(47,null,'Centru')['sector'] !== null) throw new Exception('Incomplete coordinates');
echo "Sector geometry, boundary, district and unknown cases OK\n";
