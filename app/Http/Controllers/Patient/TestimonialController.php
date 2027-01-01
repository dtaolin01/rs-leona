<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    public function index(Request $request)
    {
        return view('patient.testimonials.index', [
            'testimonials' => $request->user('patient')->testimonials()->with('doctor')->latest('created_at')->get(),
        ]);
    }

    public function create()
    {
        return $this->form(new Testimonial);
    }

    public function store(Request $request)
    {
        $request->user('patient')->testimonials()->create($this->validated($request));

        return redirect()->route('akun.testimoni.index')->with('success', 'Testimoni ditayangkan. Terima kasih sudah berbagi.');
    }

    public function edit(Request $request, int $id)
    {
        return $this->form($request->user('patient')->testimonials()->findOrFail($id));
    }

    public function update(Request $request, int $id)
    {
        $request->user('patient')->testimonials()->findOrFail($id)->update($this->validated($request));

        return redirect()->route('akun.testimoni.index')->with('success', 'Testimoni diperbarui.');
    }

    public function destroy(Request $request, int $id)
    {
        $request->user('patient')->testimonials()->findOrFail($id)->delete();

        return redirect()->route('akun.testimoni.index')->with('success', 'Testimoni dihapus.');
    }

    private function form(Testimonial $testimonial)
    {
        return view('patient.testimonials.form', ['testimonial' => $testimonial, 'doctors' => Doctor::active()->orderBy('name')->get()]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'doctor_id' => ['nullable', 'exists:'.Doctor::class.',id'],
            'content' => ['required', 'string', 'min:10', 'max:1000'],
        ]);
    }
}
