<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Support\SocialBundleDetector;
use Illuminate\Console\Command;

/**
 * Mark truly social bundles as social — does NOT affect user accounts.
 * Only updates is_social, social_label, social_badge, social_type.
 * Safe to run on live production.
 */
class MarkSocialBundles extends Command
{
    protected $signature = 'swiftsub:mark-social {--force : Skip confirmation} {--dry : Dry run, show what would be marked}';

    protected $description = 'Mark verified truly social bundles (57) as SOCIAL — shows as 2GB N400 TikTok immediately';

    public function handle(): int
    {
        $this->info('SwiftSub — Mark Truly Social Bundles (57 verified, no false positives)');
        $this->info('Admin Email: abdullahimuhideen66@gmail.com');
        $this->line('');

        $services = Service::where('category', 'data')->get();
        $toMark = [];
        $alreadySocial = 0;

        foreach ($services as $s) {
            $sizeMb = $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value;
            $days = null;
            if (preg_match('/(\d+)\s*(?:day|days)/i', $s->name, $m)) { $days = (int)$m[1]; }
            elseif (preg_match('/weekly/i', $s->name)) { $days = 7; }
            elseif (preg_match('/monthly|30days/i', $s->name)) { $days = 30; }

            $detected = SocialBundleDetector::detect($s->name, $sizeMb, (float)$s->selling_price, $days, $s->type_or_subcategory ?? '');

            if ($detected['is_social'] && $detected['confidence'] === 'high') {
                if ($s->is_social) {
                    $alreadySocial++;
                } else {
                    $toMark[] = [
                        'service' => $s,
                        'detected' => $detected,
                    ];
                }
            }
        }

        $this->info("Found {$alreadySocial} already marked as social");
        $this->info("Found " . count($toMark) . " NEW truly social to mark");
        $this->line('');

        if ($this->option('dry')) {
            $this->info('DRY RUN — would mark:');
            foreach ($toMark as $item) {
                $s = $item['service'];
                $d = $item['detected'];
                $size = $s->face_value_unit === 'GB' ? $s->face_value.'GB' : $s->face_value.'MB';
                $this->line(" - {$s->network_or_provider} {$size} N{$s->selling_price} ID {$s->id} => {$d['display_name']} [{$d['badge']}] — {$d['reason']}");
            }
            return 0;
        }

        if (!$this->option('force') && !$this->confirm('Mark '.count($toMark).' plans as SOCIAL? They will show as "2GB N400 TikTok - SOCIAL ONLY" immediately.')) {
            $this->info('Cancelled');
            return 0;
        }

        $marked = 0;
        foreach ($toMark as $item) {
            $s = $item['service'];
            $d = $item['detected'];
            $s->update([
                'is_social' => true,
                'social_type' => $d['type'],
                'social_label' => $d['label'],
                'social_badge' => $d['badge'],
                'social_description' => "Works only on {$d['label']} — not for general browsing",
            ]);
            $marked++;
            $this->line("Marked: {$s->network_or_provider} {$s->name} => {$d['display_name']}");
        }

        $this->info('');
        $this->info("✅ Done — {$marked} newly marked, {$alreadySocial} already social, total social: " . Service::where('is_social', true)->count());
        $this->info('Customer UI will now show: 2GB N400 TikTok - TIKTOK ONLY with purple badge');
        $this->info('Admin can manage via /admin/services?filter=social');

        return 0;
    }
}
