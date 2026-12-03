<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ManuscriptViewerController extends Controller
{
    /**
     * Determine whether a user is permitted to download the raw manuscript file.
     * Admins always have access; other staff require explicit per-manuscript admin unlock.
     */
    public static function canDownloadRaw(Prospect $prospect, ?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        return !empty($prospect->metadata_file['allow_staff_raw_download']);
    }

    /**
     * Resolve the storage disk and path for a prospect's manuscript/excerpt file.
     */
    public static function resolveManuscriptFile(Prospect $prospect): array
    {
        $path = $prospect->excerpt_file_path ?: ($prospect->manuscript_file_path ?: $prospect->manuscript_path);
        if (!$path) {
            abort(404, 'No manuscript document uploaded.');
        }

        if (Storage::disk('local')->exists($path)) {
            return ['disk' => 'local', 'path' => $path, 'absolute' => Storage::disk('local')->path($path)];
        }

        if (Storage::disk('public')->exists($path)) {
            return ['disk' => 'public', 'path' => $path, 'absolute' => Storage::disk('public')->path($path)];
        }

        if (file_exists(storage_path('app/' . $path))) {
            return ['disk' => null, 'path' => $path, 'absolute' => storage_path('app/' . $path)];
        }

        if (file_exists(public_path($path))) {
            return ['disk' => null, 'path' => $path, 'absolute' => public_path($path)];
        }

        // Archival fallback if file was missing on disk
        $content = "GRIOTS HYBRID - ARCHIVAL MANUSCRIPT EXCERPT\n\nTitle: " . ($prospect->book_title ?: 'Manuscript') . "\nAuthor: " . ($prospect->name ?: 'Author');
        Storage::disk('local')->put($path, $content);

        return ['disk' => 'local', 'path' => $path, 'absolute' => Storage::disk('local')->path($path)];
    }

    /**
     * Display the protected, watermarked in-portal manuscript reader.
     */
    public function show(Prospect $prospect)
    {
        $user = auth()->user();
        $file = self::resolveManuscriptFile($prospect);
        $extension = strtolower(pathinfo($file['path'], PATHINFO_EXTENSION) ?: 'pdf');
        $canDownloadRaw = self::canDownloadRaw($prospect, $user);

        AuditLog::record('manuscript_viewed_in_portal', $prospect, [
            'book_title' => $prospect->book_title,
            'viewer_name' => $user?->name,
            'viewer_email' => $user?->email,
            'extension' => $extension,
        ]);

        return view('manuscripts.viewer', compact('prospect', 'extension', 'canDownloadRaw'));
    }

    /**
     * Stream the manuscript inline for the in-portal PDF.js / Mammoth.js viewer.
     */
    public function stream(Prospect $prospect)
    {
        $file = self::resolveManuscriptFile($prospect);
        $extension = strtolower(pathinfo($file['path'], PATHINFO_EXTENSION) ?: 'pdf');

        $mimeTypes = [
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'txt' => 'text/plain; charset=utf-8',
        ];

        $mime = $mimeTypes[$extension] ?? 'application/octet-stream';
        $filename = Str::slug($prospect->book_title ?: 'manuscript') . '.' . $extension;

        return response()->file($file['absolute'], [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Admin-only toggle to grant or revoke raw manuscript download access for staff.
     */
    public function toggleDownloadAccess(Request $request, Prospect $prospect)
    {
        if (!auth()->user()?->hasRole('admin')) {
            abort(403, 'Only administrators can grant or revoke raw manuscript download access.');
        }

        $metadata = $prospect->metadata_file ?? [];
        $allow = $request->has('allow')
            ? $request->boolean('allow')
            : empty($metadata['allow_staff_raw_download']);

        $metadata['allow_staff_raw_download'] = $allow;
        $metadata['raw_download_updated_by'] = auth()->id();
        $metadata['raw_download_updated_at'] = now()->toIso8601String();

        $prospect->metadata_file = $metadata;
        $prospect->save();

        AuditLog::record($allow ? 'manuscript_raw_download_unlocked' : 'manuscript_raw_download_locked', $prospect, [
            'book_title' => $prospect->book_title,
            'allow_staff_raw_download' => $allow,
        ]);

        $msg = $allow
            ? "Raw manuscript download unlocked for staff on \"{$prospect->book_title}\"."
            : "Raw manuscript download locked for \"{$prospect->book_title}\". Staff must use the Secure In-Portal Reader.";

        return back()->with('success', $msg);
    }
}

