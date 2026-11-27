<?php

namespace App\Http\Controllers;

use App\Models\EnvVariable;
use App\Services\GoogleDriveService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DriveConnectionController extends Controller
{
    public function index(): View
    {
        return view('settings.drive', ['folderId' => $this->folderId(), 'checks' => null]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'folder_id' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,255}\z/', 'not_in:root'],
        ], [
            'folder_id.regex' => 'Enter the folder ID from its Google Drive link.',
            'folder_id.not_in' => 'Enter the ID of the Ahrefs folder.',
        ]);

        EnvVariable::upsert([[
            'key' => 'GOOGLE_DRIVE_FOLDER_ID',
            'value' => $validated['folder_id'],
            'type' => 'google_api',
            'note' => 'Root Google Drive folder ID to scan for files',
            'is_required' => true,
        ]], ['key'], ['value']);

        return redirect()->route('settings.drive.index')->with('drive_saved', true);
    }

    public function test(GoogleDriveService $drive): View
    {
        $folderId = $this->folderId();
        $credentialsPath = (string) EnvVariable::getValue('GOOGLE_SERVICE_ACCOUNT_JSON', config('services.google_drive.credentials_path'));

        return view('settings.drive', [
            'folderId' => $folderId,
            'checks' => $drive->testConnection($folderId, trim($credentialsPath)),
        ]);
    }

    private function folderId(): string
    {
        return trim((string) EnvVariable::getValue('GOOGLE_DRIVE_FOLDER_ID', config('services.google_drive.folder_id')));
    }
}
