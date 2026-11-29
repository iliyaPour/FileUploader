<?php

namespace App\Http\Controllers;

use App\Models\SharedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FileController extends Controller
{
    public function upload(Request $request) {

        $user = $request->user();

        if ($user->is_admin) {
            $request->validate([
                'file' => 'required|file',
                'expires_in' => 'nullable|integer|min:1',
            ]);
        }else {
            $request->validate([
                'file' => 'required|file|max:512000',
                'expires_in' => 'required|integer|min:1|max:1440',
            ]);
        }

        $request->validate([
            'file' => 'required|file|max:51200', // Max file size: 10MB
            'expires_in' => 'required|integer|min:1',
            'download_limit' => 'nullable|integer|min:1',
        ]);

        $uploadedFile = $request->file('file');
        $fileSize = $uploadedFile->getSize();

        if (! $user->is_admin) {
            $maxQuotaBytes = 500 * 1024 * 1024;

            $currentUsedBytes = $user->files()
            ->where(function ($query){
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->sum('file_size');

        if (($currentUsedBytes + $fileSize) > $maxQuotaBytes) {
            $remainingMb = round(max(0, $maxQuotaBytes - $currentUsedBytes) / (1024 * 1024 ), 2);
            return response()->json([
                'message' => "Storage quota exceeded. You only have {$remainingMb} MB remaining out of 500 MB.",
            ], 422);
        }
        }

        $uuid = (string) Str::uuid();
        $filePath = $uploadedFile->store('uploads', 'local');
        
        $expiresAt = $request->filled('expires_in')
            ? now()->addMinutes((int) $request->expires_in)
            : null;


        $sharedFile = SharedFile::create([
            'uuid' => $uuid,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'file_path' => $filePath,
            'file_size' => $uploadedFile->getSize(),
            'mime_type' => $uploadedFile->getMimeType(),
            'expires_at' => $expiresAt,
            'download_limit' => $request->download_limit,
        ]);

        return response()->json([
            'message' => 'File uploaded successfully',
            'file' => [
                'uuid' => $sharedFile->uuid,
                'original_name' => $sharedFile->original_name,
                'file_size' => $sharedFile->file_size,
                'share_url' => url('/f/{$sharedFile->uuid}'),
                'expires_at' => $sharedFile->expires_at?->toIso8601String(),
            ],
        ], 201);
    }
}
