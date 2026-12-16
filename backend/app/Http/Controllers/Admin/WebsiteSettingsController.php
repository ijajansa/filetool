<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWebsiteSettings;
use App\Services\AccessAdministration;
use App\Services\SystemControls;
use App\Services\WebsiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class WebsiteSettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.website.index', [
            'website' => WebsiteSettings::current(),
            'platform' => SystemControls::current(),
        ]);
    }

    public function update(UpdateWebsiteSettings $request): RedirectResponse
    {
        $changes = Arr::only($request->validated(), array_keys(config('website.defaults')));
        foreach (['show_search', 'show_featured', 'show_categories', 'privacy_published', 'terms_published'] as $flag) {
            $changes[$flag] = $request->boolean($flag);
        }
        foreach (['header_links', 'footer_links'] as $links) {
            if (isset($changes[$links])) {
                $changes[$links] = array_values(array_filter($changes[$links], fn (array $link): bool => filled($link['url'] ?? null)));
            }
        }
        if (isset($changes['social_links'])) {
            $changes['social_links'] = array_filter($changes['social_links'], filled(...));
        }

        $disk = Storage::disk('local');
        $uploaded = [];
        try {
            foreach (['logo', 'favicon'] as $type) {
                if ($file = $request->file($type.'_upload')) {
                    $extension = array_search($file->getMimeType(), WebsiteSettings::ASSET_TYPES, true);
                    abort_if($extension === false, 422, 'The branding image format is invalid.');
                    $filename = Str::uuid().'.'.$extension;
                    abort_if($disk->putFileAs(WebsiteSettings::ASSET_DIRECTORY, $file, $filename) === false, 503, 'The branding image could not be stored.');
                    $uploaded[] = $filename;
                    $changes[$type] = $filename;
                } elseif ($request->boolean('reset_'.$type)) {
                    $changes[$type] = null;
                }
            }

            $previous = DB::transaction(function () use ($request, $changes): array {
                $settings = DB::table('website_settings')->where('id', 1)->lockForUpdate();
                $current = WebsiteSettings::fromDatabase($settings->value('content'));
                $settings->update([
                    'content' => json_encode(array_replace($current, $changes), JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
                AccessAdministration::audit($request, 'website.settings_updated', 'website');

                return $current;
            });
        } catch (Throwable $error) {
            foreach ($uploaded as $filename) {
                $disk->delete(WebsiteSettings::ASSET_DIRECTORY.'/'.$filename);
            }
            throw $error;
        }
        foreach (['logo', 'favicon'] as $type) {
            if ($previous[$type] !== null && array_key_exists($type, $changes) && $changes[$type] !== $previous[$type]) {
                $disk->delete(WebsiteSettings::ASSET_DIRECTORY.'/'.$previous[$type]);
            }
        }

        return back()->with('success', 'Website settings saved.');
    }
}
