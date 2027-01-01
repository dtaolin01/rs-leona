<?php

namespace App\Http\Controllers\Patient;

use App\Models\Patient;
use App\Http\Controllers\Controller;
use App\Models\FamilyMember;
use Illuminate\Http\Request;

class FamilyController extends Controller
{
    public function index(Request $request)
    {
        return view('patient.family.index', ['members' => $request->user('patient')->familyMembers()->orderBy('full_name')->get()]);
    }

    public function create()
    {
        return view('patient.family.form', ['member' => new FamilyMember]);
    }

    public function store(Request $request)
    {
        $request->user('patient')->familyMembers()->create($this->validated($request));

        return redirect()->route('akun.keluarga.index')->with('success', 'Anggota keluarga ditambahkan.');
    }

    public function edit(Request $request, int $id)
    {
        return view('patient.family.form', ['member' => $request->user('patient')->familyMembers()->findOrFail($id)]);
    }

    public function update(Request $request, int $id)
    {
        $request->user('patient')->familyMembers()->findOrFail($id)->update($this->validated($request, $id));

        return redirect()->route('akun.keluarga.index')->with('success', 'Data anggota keluarga disimpan.');
    }

    public function destroy(Request $request, int $id)
    {
        $member = $request->user('patient')->familyMembers()->findOrFail($id);
        if ($member->reservations()->exists()) {
            return back()->with('error', "{$member->full_name} punya riwayat janji temu, jadi tidak bisa dihapus.");
        }
        $member->delete();

        return redirect()->route('akun.keluarga.index')->with('success', 'Anggota keluarga dihapus.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'nik' => ['required', 'digits:16', "unique:".FamilyMember::class.",nik,{$ignoreId}", 'unique:'.Patient::class.',nik'],
            'relationship' => ['required', 'in:'.implode(',', array_keys(FamilyMember::RELATIONSHIPS))],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', 'in:L,P'],
        ]);
    }
}
