<?php
// One-time cleanup: delete Data <500MB and all social
// Access via browser: https://swiftsubvtu.com.ng/cleanup-small-social.php?key=swiftsub2024
// Or via terminal: php cleanup-small-social.php

$key = $_GET['key'] ?? $argv[1] ?? '';
if ($key !== 'swiftsub2024' && php_sapi_name() !== 'cli') {
    die('Add ?key=swiftsub2024 to URL');
}

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;
use App\Support\SocialBundleDetector;

echo "Scanning Data plans...\n";

$smallQuery = Service::where('category','data')->where(function($q){
    $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
      ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
});
$smallCount = $smallQuery->count();

$socialCount = Service::where('category','data')->where('is_social', true)->count();

$autoIds = [];
Service::where('category','data')->where('is_social', false)->chunk(200, function($chunk) use (&$autoIds){
    foreach($chunk as $s){
        $sizeMb = $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value;
        $days = null;
        if (preg_match('/(\d+)\s*(?:day|days)/i', $s->name, $m)) $days = (int)$m[1];
        $det = SocialBundleDetector::detect($s->name, $sizeMb, (float)$s->selling_price, $days, $s->type_or_subcategory ?? '');
        if ($det['is_social']) $autoIds[] = $s->id;
    }
});

echo "Found: Small <500MB = $smallCount, Flagged social = $socialCount, Auto-detected social = ".count($autoIds)."\n";

if (isset($_GET['delete']) || in_array('--force', $argv)) {
    $d1 = Service::where('category','data')->where(function($q){
        $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
          ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
    })->delete();
    $d2 = Service::where('category','data')->where('is_social', true)->delete();
    $d3 = 0;
    if (!empty($autoIds)) $d3 = Service::whereIn('id', $autoIds)->delete();
    echo "DELETED: $d1 small + $d2 flagged social + $d3 auto social = ".($d1+$d2+$d3)." total\n";
    echo "Done. DELETE this file now for security: public/cleanup-small-social.php\n";
} else {
    echo "Dry-run only. Add ?key=swiftsub2024&delete=1 to URL or --force in CLI to actually delete.\n";
    echo "Example: https://swiftsubvtu.com.ng/cleanup-small-social.php?key=swiftsub2024&delete=1\n";
}
