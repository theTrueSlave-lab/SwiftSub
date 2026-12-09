<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * public/ is the web root, so every .php file in it is remotely executable.
 * An ad-hoc maintenance script (public/cleanup-small-social.php) once shipped
 * there with a hard-coded key and could delete catalogue rows over HTTP.
 * Only the front controller may live there.
 */
class PublicDirectoryHygieneTest extends TestCase
{
    public function test_public_directory_contains_no_php_scripts_other_than_the_front_controller(): void
    {
        $phpFiles = collect(File::allFiles(public_path()))
            ->filter(fn (\SplFileInfo $file): bool => strtolower($file->getExtension()) === 'php')
            ->map(fn (\SplFileInfo $file): string => str_replace('\\', '/', $file->getRelativePathname()))
            ->sort()
            ->values()
            ->all();

        $this->assertSame(
            ['index.php'],
            $phpFiles,
            'Unexpected PHP script(s) in public/: '.implode(', ', $phpFiles),
        );
    }
}
