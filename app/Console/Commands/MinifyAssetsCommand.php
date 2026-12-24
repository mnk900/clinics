<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class MinifyAssetsCommand extends Command
{
    protected $signature = 'maxcare:minify-assets';

    protected $description = 'Minify MAXCARE public CSS and JavaScript assets into .min.css / .min.js files for faster Core Web Vitals.';

    public function handle(): int
    {
        $targets = [
            ['src' => public_path('css/maxcare-design-system.css'), 'dest' => public_path('css/maxcare-design-system.min.css'), 'type' => 'css'],
            ['src' => public_path('js/maxcare-webmcp.js'), 'dest' => public_path('js/maxcare-webmcp.min.js'), 'type' => 'js'],
            ['src' => public_path('js/maxcare-analytics.js'), 'dest' => public_path('js/maxcare-analytics.min.js'), 'type' => 'js'],
        ];

        foreach ($targets as $item) {
            if (! is_file($item['src'])) {
                continue;
            }
            $raw = (string) file_get_contents($item['src']);
            $minified = $item['type'] === 'css' ? $this->minifyCss($raw) : $this->minifyJs($raw);
            file_put_contents($item['dest'], $minified);
            $savedPct = strlen($raw) > 0 ? round((1 - (strlen($minified) / strlen($raw))) * 100, 1) : 0;
            $this->info(basename($item['dest']) . ': ' . strlen($raw) . 'B -> ' . strlen($minified) . "B ({$savedPct}% smaller)");
        }

        return self::SUCCESS;
    }

    private function minifyCss(string $css): string
    {
        $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css) ?? $css;
        $css = preg_replace('/\s+/', ' ', $css) ?? $css;
        $css = preg_replace('/\s*([:;{}!,>+~])\s*/', '$1', $css) ?? $css;
        $css = str_replace(';}', '}', $css);

        return trim($css);
    }

    private function minifyJs(string $js): string
    {
        // Strip block comments and full-line comments safely while preserving URLs & regex literals
        $js = preg_replace('/\/\*[\s\S]*?\*\//', '', $js) ?? $js;
        $lines = preg_split('/\r\n|\r|\n/', $js) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '//')) {
                continue;
            }
            $out[] = $trimmed;
        }

        return implode("\n", $out) . "\n";
    }
}
