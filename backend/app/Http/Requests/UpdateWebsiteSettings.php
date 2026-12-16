<?php

namespace App\Http\Requests;

use App\Services\CatalogSeo;
use App\Services\WebsiteSettings;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWebsiteSettings extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('Super Admin');
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:'.CatalogSeo::DESCRIPTION_LIMIT],
            'language' => ['required', 'string', 'max:35', 'regex:/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/D'],
            'home_title' => ['required', 'string', 'max:'.CatalogSeo::TITLE_LIMIT],
            'home_heading' => ['required', 'string', 'max:100'],
            'home_accent' => ['nullable', 'string', 'max:60'],
            'home_intro' => ['required', 'string', 'max:420'],
            'show_search' => ['required', 'boolean'],
            'show_featured' => ['required', 'boolean'],
            'show_categories' => ['required', 'boolean'],
            'footer_text' => ['nullable', 'string', 'max:160'],
            'contact_intro' => ['required', 'string', 'max:320'],
            'contact_email' => ['nullable', 'email:rfc', 'max:254'],
            'contact_phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9][0-9 ().-]{2,39}$/D'],
            'contact_address' => ['nullable', 'string', 'max:250'],
            'logo_upload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1536', 'dimensions:max_width=1200,max_height=1200', 'prohibits:reset_logo'],
            'favicon_upload' => ['nullable', 'image', 'mimes:png', 'max:256', 'dimensions:min_width=16,min_height=16,max_width=512,max_height=512,ratio=1', 'prohibits:reset_favicon'],
            'reset_logo' => ['sometimes', 'boolean'],
            'reset_favicon' => ['sometimes', 'boolean'],
            'social_links' => ['sometimes', 'array:'.implode(',', array_keys(config('website.social_networks')))],
        ];
        foreach (['privacy', 'terms'] as $page) {
            $rules[$page.'_title'] = ['required', 'string', 'max:72'];
            $rules[$page.'_description'] = ['required', 'string', 'max:'.CatalogSeo::DESCRIPTION_LIMIT];
            $rules[$page.'_body'] = ['required', 'string', 'max:25000'];
            $rules[$page.'_published'] = ['required', 'boolean'];
        }
        foreach (['header', 'footer'] as $location) {
            $links = $location.'_links';
            $rules[$links] = ['sometimes', 'array', 'list', 'max:6'];
            $rules[$links.'.*'] = ['array:label,url'];
            $rules[$links.'.*.label'] = ['nullable', 'required_with:'.$links.'.*.url', 'string', 'max:35'];
            $rules[$links.'.*.url'] = [
                'bail', 'nullable', 'required_with:'.$links.'.*.label', 'string', 'max:500',
                function (string $attribute, string $url, Closure $fail): void {
                    if (! WebsiteSettings::validLink($url)) {
                        $fail('Enter a site path beginning with / or an HTTPS URL.');
                    }
                },
            ];
        }
        foreach (array_keys(config('website.social_networks')) as $network) {
            $rules['social_links.'.$network] = [
                'bail', 'nullable', 'string', 'max:500',
                function (string $attribute, string $url, Closure $fail): void {
                    if (! WebsiteSettings::validLink($url, allowRelative: false)) {
                        $fail('Enter an HTTPS profile URL.');
                    }
                },
            ];
        }

        return $rules;
    }
}
