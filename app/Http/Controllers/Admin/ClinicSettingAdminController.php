<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ClinicSettingAdminController extends Controller
{
    public function index()
    {
        $settings = ClinicSetting::all();
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'site_logo_file' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
        ]);

        if ($request->hasFile('site_logo_file')) {
            $file = $request->file('site_logo_file');
            $filename = time() . '_logo.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/settings'), $filename);
            ClinicSetting::setValue('site_logo', 'uploads/settings/' . $filename);
        }

        $inputs = $request->except(['_token', 'site_logo_file']);

        foreach ($inputs as $key => $value) {
            $setting = ClinicSetting::where('key', $key)->first();
            if ($setting) {
                $setting->update(['value' => $value]);
            } else {
                ClinicSetting::create([
                    'key' => $key,
                    'label' => Str::title(str_replace('_', ' ', $key)),
                    'value' => $value,
                    'group' => 'general',
                    'type' => 'text'
                ]);
            }
            Cache::forget('clinic_setting_' . $key);
        }

        return back()->with('success', 'Clinic brand identity, dynamic logo, tagline, and contact settings updated successfully.');
    }
}
