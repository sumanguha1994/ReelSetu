<?php

namespace Tests\Unit;

use Tests\TestCase;

class LocaleParityTest extends TestCase
{
    public function test_all_locales_have_the_same_dashboard_keys(): void
    {
        $locales = ['en', 'bn', 'hi', 'hinglish', 'benglish'];
        $sets = [];

        foreach ($locales as $locale) {
            $path = base_path("lang/{$locale}/dashboard.php");
            $this->assertFileExists($path);
            $arr = require $path;
            $this->assertIsArray($arr, "Locale {$locale} must return an array");
            $keys = array_keys($arr);
            sort($keys);
            $sets[$locale] = $keys;
        }

        $base = $sets['en'];
        foreach ($locales as $locale) {
            $this->assertSame(
                $base,
                $sets[$locale],
                "Locale '{$locale}' keys differ from 'en'. Missing: " .
                    implode(', ', array_diff($base, $sets[$locale])) .
                    ' | Extra: ' . implode(', ', array_diff($sets[$locale], $base))
            );
        }
    }
}
