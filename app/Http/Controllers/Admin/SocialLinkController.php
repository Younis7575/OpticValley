<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SocialLink;
use App\Support\Media;
use Illuminate\Http\Request;

class SocialLinkController extends Controller
{
    public function index()
    {
        return view('admin.social-links.index', ['links' => SocialLink::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.social-links.form', ['link' => new SocialLink(['is_active' => true, 'sort_order' => SocialLink::max('sort_order') + 1])]);
    }

    public function store(Request $request)
    {
        $l = SocialLink::create($this->validated($request));
        ActivityLog::record('social.create', $l, "Added social link {$l->name}");

        return redirect()->route('admin.settings.edit', 'seo')->with('success', 'Social link added.');
    }

    public function edit(SocialLink $socialLink)
    {
        return view('admin.social-links.form', ['link' => $socialLink]);
    }

    public function update(Request $request, SocialLink $socialLink)
    {
        $socialLink->update($this->validated($request, $socialLink));
        ActivityLog::record('social.update', $socialLink, "Updated social link {$socialLink->name}");

        return redirect()->route('admin.settings.edit', 'seo')->with('success', 'Social link saved.');
    }

    public function destroy(SocialLink $socialLink)
    {
        Media::delete($socialLink->logo);
        ActivityLog::record('social.delete', $socialLink, "Deleted social link {$socialLink->name}");
        $socialLink->delete();

        return back()->with('success', 'Social link deleted.');
    }

    private function validated(Request $request, ?SocialLink $link = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'url' => 'required|url|max:255',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:1024',
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('logo')) {
            Media::delete($link?->logo);
            $data['logo'] = Media::store($request->file('logo'), 'social');
        } elseif ($request->boolean('remove_logo')) {
            Media::delete($link?->logo);
            $data['logo'] = null;
        } else {
            unset($data['logo']);
        }

        return $data;
    }
}
