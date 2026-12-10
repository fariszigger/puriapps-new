<?php

namespace App\Http\Controllers;

use App\Models\CollateralV2Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CollateralMediaController extends Controller
{
    /**
     * Serve protected collateral survey media files.
     *
     * @param int $collateralId
     * @param string $filename
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function serve($collateralId, $filename)
    {
        $cleanFilename = basename($filename);
        $candidates = [
            "collaterals/{$collateralId}/{$cleanFilename}",
            "collaterals/{$collateralId}/{$filename}",
            "collaterals/{$cleanFilename}",
            "evaluations/collaterals/{$cleanFilename}",
        ];

        // If thumbnail was requested, also add original image as fallback
        if (str_starts_with($cleanFilename, 'thumb_')) {
            $originalName = substr($cleanFilename, 6);
            $candidates[] = "collaterals/{$collateralId}/{$originalName}";
            $candidates[] = "collaterals/{$originalName}";
            $candidates[] = "evaluations/collaterals/{$originalName}";
        }

        // Also check DB record for exact paths if available
        try {
            $photo = CollateralV2Photo::where('collateral_v2_id', $collateralId)
                ->where(function ($q) use ($cleanFilename) {
                    $q->where('path', 'like', "%{$cleanFilename}")
                      ->orWhere('thumbnail_path', 'like', "%{$cleanFilename}");
                })->first();

            if ($photo) {
                if (str_starts_with($cleanFilename, 'thumb_')) {
                    if ($photo->thumbnail_path) {
                        array_unshift($candidates, $photo->thumbnail_path);
                    }
                    if ($photo->path) {
                        $candidates[] = $photo->path;
                    }
                } else {
                    if ($photo->path) {
                        array_unshift($candidates, $photo->path);
                    }
                    if ($photo->thumbnail_path) {
                        $candidates[] = $photo->thumbnail_path;
                    }
                }
            }
        } catch (\Throwable $e) {
            // ignore DB lookup error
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

        abort(404);
    }
}
