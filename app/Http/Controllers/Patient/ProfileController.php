<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('patient.profile', ['patient' => $request->user('patient')]);
    }

    public function update(Request $request)
    {
        $patient = $request->user('patient');
        $request->merge(['phone' => Patient::normalizePhone($request->input('phone'))]);
        $patient->update($request->validate(AuthController::rules($patient->id)));

        return back()->with('success', 'Data diri disimpan.');
    }

    public function notifications(Request $request)
    {
        return view('patient.notifications', ['notifications' => $request->user('patient')->notifications()->latest('id')->paginate(15)]);
    }
}
