<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class WellKnownController extends Controller
{
    public function assetlinks()
    {
        $path = public_path('.well-known/assetlinks.json');
        if (!File::exists($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/json',
        ]);
    }


    public function apple_app_site_association()
    {
        $path = public_path('.well-known/apple-app-site-association.json');
        if (!File::exists($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/json',
        ]);
    }
}
