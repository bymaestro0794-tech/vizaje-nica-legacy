<?php
defined('BASEPATH') or exit;

class Chisinau_zones
{
    private $features;
    public $version;

    public function __construct()
    {
        $data = json_decode(file_get_contents(APPPATH.'data/chisinau-sectors.geojson'), true, 512, JSON_THROW_ON_ERROR);
        $this->features = $data['features'];
        $this->version = $data['version'];
    }

    // Return -1 outside, 0 within 30 metres of an edge, 1 inside.
    private function ringPosition($point, $ring)
    {
        [$x, $y] = $point;
        $scale = cos(deg2rad($y));
        $inside = false;
        for ($i = 1; $i < count($ring); $i++) {
            [$ax, $ay] = $ring[$i-1];
            [$bx, $by] = $ring[$i];
            $dx = ($bx-$ax)*$scale;
            $dy = $by-$ay;
            $px = ($x-$ax)*$scale;
            $py = $y-$ay;
            $t = $dx*$dx+$dy*$dy > 0 ? max(0, min(1, ($px*$dx+$py*$dy)/($dx*$dx+$dy*$dy))) : 0;
            if (hypot($px-$t*$dx, $py-$t*$dy)*111320 <= 30) return 0;
            if (($ay > $y) !== ($by > $y) && $x < ($bx-$ax)*($y-$ay)/($by-$ay)+$ax) $inside = !$inside;
        }
        return $inside ? 1 : -1;
    }

    public function classify($latitude, $longitude, $district = '')
    {
        $unknown = ['sector'=>null, 'source'=>'unknown', 'version'=>$this->version];
        if ($latitude !== null || $longitude !== null) {
            if (!is_numeric($latitude) || !is_numeric($longitude) || abs($latitude)>90 || abs($longitude)>180) return $unknown;
            $matches = [];
            foreach ($this->features as $feature) {
                $geometry = $feature['geometry'];
                $polygons = $geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'];
                foreach ($polygons as $polygon) {
                    $outer = $this->ringPosition([(float)$longitude,(float)$latitude], $polygon[0]);
                    if ($outer === 0) return $unknown;
                    if ($outer !== 1) continue;
                    $inHole = false;
                    foreach (array_slice($polygon, 1) as $hole) {
                        $position = $this->ringPosition([(float)$longitude,(float)$latitude], $hole);
                        if ($position === 0) return $unknown;
                        if ($position === 1) $inHole = true;
                    }
                    if (!$inHole) $matches[$feature['properties']['sector']] = true;
                }
            }
            if (count($matches) === 1) return ['sector'=>key($matches), 'source'=>'geometry', 'version'=>$this->version];
            return $unknown;
        }
        $sector = self::explicitSector($district);
        if ($sector !== null) return ['sector'=>$sector, 'source'=>'district', 'version'=>$this->version];
        return $unknown;
    }

    public static function explicitSector($value)
    {
        $aliases = [
            'Centru'=>['centru','центр','чентру'],
            'Botanica'=>['botanica','ботаника'],
            'Ciocana'=>['ciocana','чеканы','чекана'],
            'Rîșcani'=>['rîșcani','riscani','risсani','рышкань','рыжкановка'],
            'Buiucani'=>['buiucani','буюканы','буюкани']
        ];
        $value = mb_strtolower(trim((string)$value), 'UTF-8');
        $value = preg_replace('/^(?:sector(?:ul)?|sect\\.?|сектор|район)\\s*:?\\s*/u', '', $value);
        foreach ($aliases as $sector=>$names) if (in_array($value, $names, true)) return $sector;
        return null;
    }
}
