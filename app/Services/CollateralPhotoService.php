<?php

namespace App\Services;

use App\Models\CollateralV2;
use App\Models\CollateralV2Photo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CollateralPhotoService
{
    /**
     * Store an uploaded photo and optional thumbnail on the private 'local' disk.
     */
    public function storePhoto(CollateralV2 $collateral, UploadedFile $file, string $kind = 'property', ?string $clientUuid = null, int $sortOrder = 0): CollateralV2Photo
    {
        if ($clientUuid) {
            $existing = CollateralV2Photo::where('client_uuid', $clientUuid)->first();
            if ($existing) {
                return $existing;
            }
        }

        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = (string) Str::uuid() . '.' . $extension;
        $thumbFilename = 'thumb_' . $filename;

        $dir = "collaterals/{$collateral->id}";
        $path = $file->storeAs($dir, $filename, 'local');

        $thumbnailPath = "{$dir}/{$thumbFilename}";
        try {
            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->copy($path, $thumbnailPath);
            } else {
                $thumbnailPath = $path;
            }
        } catch (\Throwable $e) {
            $thumbnailPath = $path;
        }

        return $collateral->photos()->create([
            'client_uuid' => $clientUuid ?: (string) Str::uuid(),
            'kind' => $kind,
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'sort_order' => $sortOrder,
        ]);
    }

    /**
     * Delete photo record and files from disk.
     */
    public function deletePhoto(CollateralV2Photo $photo): bool
    {
        if ($photo->path && Storage::disk('local')->exists($photo->path)) {
            Storage::disk('local')->delete($photo->path);
        }

        if ($photo->thumbnail_path && Storage::disk('local')->exists($photo->thumbnail_path)) {
            Storage::disk('local')->delete($photo->thumbnail_path);
        }

        return $photo->delete();
    }
}
