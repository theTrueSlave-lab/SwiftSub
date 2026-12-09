<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Support\SocialBundleDetector;
use Illuminate\Console\Command;

class CleanupSmallAndSocial extends Command
{
    protected $signature = 'services:cleanup-small-social {--dry-run : Show what would be deleted without deleting} {--force : Actually delete}';
    protected $description = 'Remove all Data plans <500MB and all social plans (manual + auto-detected) from user & admin';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        $smallQuery = Service::where('category','data')->where(function($q){
            $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
              ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
        });

        $socialQuery = Service::where('category','data')->where('is_social', true);

        $smallCount = $smallQuery->count();
        $socialCount = $socialQuery->count();

        // Auto-detected social not yet flagged
        $autoSocialIds = [];
        Service::where('category','data')->where('is_social', false)->chunk(200, function($chunk) use (&$autoSocialIds){
            foreach($chunk as $s){
                $sizeMb = $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value;
                $days = null;
                if (preg_match('/(\d+)\s*(?:day|days)/i', $s->name, $m)) $days = (int)$m[1];
                $det = SocialBundleDetector::detect($s->name, $sizeMb, (float)$s->selling_price, $days, $s->type_or_subcategory ?? '');
                if ($det['is_social']) $autoSocialIds[] = $s->id;
            }
        });

        $this->info("Found:");
        $this->line(" - Small <500MB: {$smallCount}");
        $this->line(" - Flagged social (is_social=1): {$socialCount}");
        $this->line(" - Auto-detected social (not flagged yet): ".count($autoSocialIds));

        if ($dryRun) {
            $this->info("Dry-run: nothing deleted. Run with --force to delete.");
            return 0;
        }

        if (!$force) {
            $this->warn("Add --force to actually delete, or --dry-run to preview.");
            return 0;
        }

        $deletedSmall = Service::where('category','data')->where(function($q){
            $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
              ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
        })->delete();

        $deletedSocial = Service::where('category','data')->where('is_social', true)->delete();

        $deletedAuto = 0;
        if (!empty($autoSocialIds)) {
            $deletedAuto = Service::whereIn('id', $autoSocialIds)->delete();
        }

        $this->info("Deleted: {$deletedSmall} small + {$deletedSocial} flagged social + {$deletedAuto} auto-detected social = ".($deletedSmall+$deletedSocial+$deletedAuto)." total");
        return 0;
    }
}
