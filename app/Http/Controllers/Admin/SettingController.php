<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HospitalSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['labels' => HospitalSetting::LABELS]);
    }

    public function update(Request $request)
    {
        $rules = array_fill_keys(array_keys(HospitalSetting::LABELS), ['required', 'string', 'max:500']);
        $rules['maps_query'] = ['nullable', 'string', 'max:255'];
        $rules['email'] = ['required', 'email', 'max:150'];
        $rules['hero_photo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        $data = $request->validate($rules, [], array_map('strtolower', HospitalSetting::LABELS) + ['hero_photo' => 'foto gedung']);
        unset($data['hero_photo']);
        if ($file = $request->file('hero_photo')) {
            $name = Str::uuid().'.'.$file->extension();
            $file->move(public_path('uploads'), $name);
            $data['hero_photo'] = "uploads/{$name}";
        } elseif ($request->boolean('remove_photo')) {
            $data['hero_photo'] = '';
        }

        foreach ($data as $key => $value) {
            $setting = HospitalSetting::firstOrNew(['key' => $key]);
            $setting->value = $value;
            if ($setting->isDirty('value') || ! $setting->exists) {
                $setting->save();
                ActivityLog::record('update', $setting, HospitalSetting::LABELS[$key] ?? 'Foto gedung');
            }
        }

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
