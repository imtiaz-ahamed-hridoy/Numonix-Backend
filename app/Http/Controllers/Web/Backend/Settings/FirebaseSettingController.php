<?php

namespace App\Http\Controllers\Web\Backend\Settings;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;

class FirebaseSettingController extends Controller
{
    public function index()
    {
        return view('backend.layouts.settings.firebase_settings');
    }

    public function update(Request $request)
    {
        $request->validate([
            'firebase_credentials' => 'required|file|mimetypes:application/json,text/plain|max:2048',
        ], [
            'firebase_credentials.required' => 'Please upload a JSON file.',
            'firebase_credentials.mimetypes' => 'The file must be a JSON file.',
        ]);

        $file = $request->file('firebase_credentials');
        // Save to storage/app directly
        $file->storeAs('', 'firebase-credentials.json');

        // Update .env with the absolute path to the uploaded credentials
        $this->setEnv('FIREBASE_CREDENTIALS', storage_path('app/firebase-credentials.json'));

        return back()->with('t-success', 'Firebase credentials updated successfully. Push notifications are now fully configured!');
    }

    private function setEnv($key, $value)
    {
        $path = base_path('.env');
        if (file_exists($path)) {
            $content = file_get_contents($path);
            
            // Format the value safely (quotes if it has spaces)
            if (strpos($value, ' ') !== false && strpos($value, '"') === false) {
                $value = '"' . $value . '"';
            }

            if (strpos($content, $key . '=') !== false) {
                // Replace existing key
                $content = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $content);
            } else {
                // Append key
                $content .= "\n{$key}={$value}\n";
            }
            file_put_contents($path, $content);
        }
    }
}
