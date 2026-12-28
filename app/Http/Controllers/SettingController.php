<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = $this->getOrNewSetting();
        $pageTitle = 'Site Settings';
        return view('admin.settings.edit', compact('settings', 'pageTitle'));
    }

    private function getOrNewSetting(): Setting
    {
        $existing = Setting::latest()->first();
        if ($existing) {
            return $existing;
        }

        $setting = new Setting();
        $setting->name = '';
        $setting->logo = 'default.png';
        $setting->address = '';
        $setting->contact = '';
        $setting->email = '';
        $setting->mail_driver = 'smtp';
        $setting->mail_host = '';
        $setting->mail_port = 587;
        $setting->mail_username = '';
        $setting->mail_password = '';
        $setting->mail_encryption = 'tls';
        $setting->mail_from_address = '';
        $setting->mail_from_name = '';

        return $setting;
    }

    public function basicUpdate(Request $request)
    {
        $request->validate([
            'name'                   => 'required|string|max:255',
            'email'                  => 'required|email|max:255',
            'contact'                => 'required|string|max:100',
            'address'                => 'required|string|max:500',
            'logo'                   => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:5120',
            'login_background_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'login_panel_image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $content = $this->getOrNewSetting();
        $uploadDir = public_path('uploads/settings');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo_' . Str::uuid() . '.' . $file->extension();
            $file->move($uploadDir, $filename);

            if (!empty($content->logo)) {
                File::delete($uploadDir . '/' . basename($content->logo));
            }
            $content->logo = $filename;
        }

        foreach (['login_background_image', 'login_panel_image'] as $imageField) {
            if (!$request->hasFile($imageField)) {
                continue;
            }

            $file = $request->file($imageField);
            $filename = $imageField . '_' . Str::uuid() . '.' . $file->extension();
            $file->move($uploadDir, $filename);

            if (!empty($content->{$imageField})) {
                File::delete($uploadDir . '/' . basename($content->{$imageField}));
            }

            $content->{$imageField} = $filename;
        }

        $content->name    = $request->name;
        $content->address = $request->address;
        $content->contact = $request->contact;
        $content->email   = $request->email;
        $content->save();

        return redirect()->route('admin.settings.edit', ['tab' => 'basic'])
            ->with('success', 'Basic settings updated successfully.');
    }

    public function emailUpdate(Request $request)
    {
        $request->validate([
            'mail_mailer'       => 'required|in:smtp,sendmail',
            'mail_host'         => 'required|string|max:255',
            'mail_port'         => 'required|integer|min:1|max:65535',
            'mail_username'     => 'required|string|max:255',
            'mail_password'     => 'required|string|max:255',
            'mail_from_address' => 'required|email|max:255',
            'mail_from_name'    => 'required|string|max:255',
            'mail_encryption'   => 'required|in:tls,ssl',
        ]);

        $content = $this->getOrNewSetting();
        $content->mail_driver       = $request->mail_mailer;
        $content->mail_host         = $request->mail_host;
        $content->mail_port         = $request->mail_port;
        $content->mail_username     = $request->mail_username;
        $content->mail_password     = $request->mail_password;
        $content->mail_encryption   = $request->mail_encryption;
        $content->mail_from_address = $request->mail_from_address;
        $content->mail_from_name    = $request->mail_from_name;
        $content->save();

        setEnv('MAIL_MAILER', $request->mail_mailer);
        setEnv('MAIL_HOST', $request->mail_host);
        setEnv('MAIL_PORT', $request->mail_port);
        setEnv('MAIL_USERNAME', $request->mail_username);
        setEnv('MAIL_PASSWORD', $request->mail_password);
        setEnv('MAIL_ENCRYPTION', $request->mail_encryption);
        setEnv('MAIL_FROM_ADDRESS', $request->mail_from_address);
        setEnv('MAIL_FROM_NAME', $request->mail_from_name);

        Artisan::call('config:clear');
        Artisan::call('cache:clear');

        return redirect()->route('admin.settings.edit', ['tab' => 'email'])
            ->with('success', 'Email settings updated successfully.');
    }

    public function passwordUpdate(Request $request)
    {
        $request->validate([
            'current_password'      => 'required',
            'new_password'          => ['required', 'string', 'min:6', 'regex:/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).*$/'],
            'password_confirmation' => 'required|same:new_password',
        ], [
            'new_password.min'   => 'Password must be at least 6 characters.',
            'new_password.regex' => 'Password must include an uppercase letter, a number, and a special character.',
        ]);

        $user = User::find(auth()->id());

        if (!$user) {
            return redirect()->route('admin.settings.edit', ['tab' => 'password'])
                ->with('error', 'No user found.');
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->route('admin.settings.edit', ['tab' => 'password'])
                ->with('error', 'Current password does not match.');
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return redirect()->route('admin.settings.edit', ['tab' => 'password'])
            ->with('success', 'Password updated successfully.');
    }
}
