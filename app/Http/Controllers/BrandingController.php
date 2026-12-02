<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\LoginBranding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Eigen inlogscherm: logo en foto uploaden (Huisstijl), en ze tonen (openbaar, het inlogscherm heeft ze nodig). */
class BrandingController extends Controller
{
    public function show(string $kind): Response
    {
        $path = Setting::get(LoginBranding::FILES[$kind] ?? abort(404));
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'public, max-age=604800', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.branding', 'write'), 403);
        $key = LoginBranding::FILES[$kind] ?? abort(404);
        $file = $request->validate(['file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.(str_contains($kind, 'logo') ? 2048 : 8192)]],
            ['file.mimes' => __('Choose a png, jpg or webp file.'), 'file.max' => str_contains($kind, 'logo') ? __('The logo may be at most 2 MB.') : __('The photo may be at most 8 MB.')])['file'];
        $old = Setting::get($key);
        $path = $file->storeAs('branding/'.tenant('id'), $kind.'-'.Str::random(8).'.'.strtolower($file->extension()), 'local');
        Setting::put($key, $path);
        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }

        return back();
    }

    public function destroy(Request $request, string $kind): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.branding', 'write'), 403);
        $key = LoginBranding::FILES[$kind] ?? abort(404);
        if ($old = Setting::get($key)) {
            Storage::disk('local')->delete($old);
        }
        Setting::put($key, null);

        return back();
    }
}
