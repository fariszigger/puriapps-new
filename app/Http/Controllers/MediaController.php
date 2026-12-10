<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * Serve protected customer media files.
     *
     * @param string $type
     * @param string $filename
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function serveCustomerMedia($type, $filename)
    {
        $path = "customers/{$type}/{$filename}";

        if (!Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * Serve protected evaluation media files.
     *
     * @param string $type
     * @param string $filename
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function serveEvaluationMedia($type, $filename)
    {
        $cleanFilename = basename($filename);
        $candidates = [
            "evaluations/{$type}/{$cleanFilename}",
            "evaluations/{$type}/{$filename}",
            "evaluations/{$filename}",
            "{$type}/{$cleanFilename}",
            $filename,
        ];

        if ($type === 'collaterals') {
            $colPath = str_starts_with($filename, 'collaterals/') ? $filename : "collaterals/{$filename}";
            array_unshift($candidates, $colPath);
            $cleanCol = "collaterals/{$cleanFilename}";
            array_unshift($candidates, $cleanCol);
        }

        $candidates = array_unique($candidates);

        // 1. Check Storage disk 'local' (storage/app/private)
        foreach ($candidates as $cand) {
            if (Storage::disk('local')->exists($cand)) {
                return Storage::disk('local')->response($cand, null, [
                    'X-Robots-Tag' => 'noindex, nofollow',
                ]);
            }
        }

        // 2. Check legacy storage path (storage/app without private)
        foreach ($candidates as $cand) {
            $legacyPath = storage_path("app/{$cand}");
            if (file_exists($legacyPath) && is_file($legacyPath)) {
                return response()->file($legacyPath, [
                    'X-Robots-Tag' => 'noindex, nofollow',
                ]);
            }
        }

        // 3. Check sibling project folder if exists in local environment
        $siblingDir = 'C:/Users/ADMIN/Desktop/Test Project/project/puriapps-new/storage/app';
        if (is_dir($siblingDir)) {
            foreach ($candidates as $cand) {
                $sibPath1 = "{$siblingDir}/private/{$cand}";
                if (file_exists($sibPath1) && is_file($sibPath1)) {
                    // Auto copy to current storage to heal the missing file
                    try {
                        $targetPath = storage_path("app/private/{$cand}");
                        if (!is_dir(dirname($targetPath))) {
                            mkdir(dirname($targetPath), 0777, true);
                        }
                        copy($sibPath1, $targetPath);
                    } catch (\Throwable $t) {}

                    return response()->file($sibPath1, [
                        'X-Robots-Tag' => 'noindex, nofollow',
                    ]);
                }
                $sibPath2 = "{$siblingDir}/{$cand}";
                if (file_exists($sibPath2) && is_file($sibPath2)) {
                    return response()->file($sibPath2, [
                        'X-Robots-Tag' => 'noindex, nofollow',
                    ]);
                }
            }
        }

        // 4. Check Storage disk 'public'
        foreach ($candidates as $cand) {
            if (Storage::disk('public')->exists($cand)) {
                return Storage::disk('public')->response($cand, null, [
                    'X-Robots-Tag' => 'noindex, nofollow',
                ]);
            }
        }

        \Illuminate\Support\Facades\Log::warning("Media Not Found: evaluations/{$type}/{$filename}");
        abort(404);
    }

    /**
     * Serve protected customer visit media files.
     */
    public function serveCustomerVisitMedia($type, $filename)
    {
        $path = "customer-visits/{$type}/{$filename}";

        if (!Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
