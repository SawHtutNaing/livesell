<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;


class DatabaseController extends Controller
{
    public function download()
    {
        $fileName = 'db-backup-' . time() . '.sql';
        $directory = storage_path('app/temp');

        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true, true);
        }

        $path = $directory . '/' . $fileName;

        $db = config('database.connections.mysql');
        $command = sprintf(
            'mysqldump --user=%s --password=%s --host=%s %s > %s',
            $db['username'],
            $db['password'],
            $db['host'],
            $db['database'],
            $path
        );

        exec($command, $output, $return_var);

        if ($return_var !== 0) {
            // Log the error or handle it in a better way
            \Log::error("Database backup failed. Output: " . implode("\n", $output));
            abort(500, 'Database backup failed. Please check the logs for more details.');
        }

        return Response::download($path)->deleteFileAfterSend(true);
    }

    public function resetData()
    {
        // For security, ensure this is only accessible to authorized users
        // and ideally not in production environments.
        Artisan::call('migrate:fresh', [
            '--seed' => true,
            '--force' => true // Required to run in production, but be extremely careful!
        ]);

        return redirect()->route('dashboard')->with('status', 'Database has been reset and reseeded!');
    }
}
