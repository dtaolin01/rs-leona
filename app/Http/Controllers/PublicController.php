<?php

namespace App\Http\Controllers;

use App\Models\AiKnowledgeBase;
use App\Models\Article;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\InsurancePartner;
use App\Models\RoomClass;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\Testimonial;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Halaman informasi yang bisa dibuka tanpa masuk. */
class PublicController extends Controller
{
    public function services()
    {
        return view('public.services', ['groups' => Service::with('specialist')->where('is_active', true)->orderBy('id')->get()->groupBy('category')]);
    }

    public function service(Service $service)
    {
        abort_unless($service->is_active, 404);
        $service->load('specialist');

        return view('public.service', [
            'service' => $service,
            'doctors' => $service->specialist ? $service->specialist->doctors()->active()->with('specialist', 'schedules')->get() : collect(),
        ]);
    }

    public function specialists()
    {
        return view('public.specialists', ['specialists' => Specialist::withCount(['doctors' => fn ($q) => $q->active()])->orderBy('id')->get()]);
    }

    public function specialist(Specialist $specialist)
    {
        return view('public.specialist', [
            'specialist' => $specialist,
            'doctors' => $specialist->doctors()->active()->with('specialist', 'schedules')->get(),
            'services' => $specialist->services()->where('is_active', true)->get(),
        ]);
    }

    /** Pencarian dokter menurut poli, nama, dan tanggal (seperti form di beranda). */
    public function doctors(Request $request)
    {
        $filter = $request->validate([
            'poli' => ['nullable', 'integer'],
            'nama' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $doctors = Doctor::active()->with('specialist', 'schedules', 'leaves')
            ->when($filter['poli'] ?? null, fn ($q, $id) => $q->where('specialist_id', $id))
            ->when($filter['nama'] ?? null, fn ($q, $name) => $q->where('name', 'like', "%{$name}%"))
            ->orderBy('id')->get();

        if ($date = $filter['tanggal'] ?? null) {
            $day = DoctorSchedule::DAYS[Carbon::parse($date)->dayOfWeekIso - 1];
            $doctors = $doctors->filter(fn ($d) => ! $d->isOnLeave($date) && $d->schedules->where('is_active', true)->contains('day', $day));
        }

        return view('public.doctors', ['doctors' => $doctors, 'specialists' => Specialist::orderBy('id')->get(), 'filter' => $filter]);
    }

    /** Tabel jadwal semua dokter, Senin sampai Sabtu (Minggu muncul bila ada yang praktik). */
    public function timetable()
    {
        $specialists = Specialist::with(['doctors' => fn ($q) => $q->active()->orderBy('name'), 'doctors.schedules'])
            ->whereHas('doctors', fn ($q) => $q->active())->orderBy('id')->get();
        $sunday = $specialists->pluck('doctors')->flatten()->pluck('schedules')->flatten()->where('is_active', true)->contains('day', 'minggu');

        return view('public.timetable', ['specialists' => $specialists, 'days' => array_slice(DoctorSchedule::DAYS, 0, $sunday ? 7 : 6)]);
    }

    public function doctor(Doctor $doctor)
    {
        abort_unless($doctor->is_active, 404);
        $doctor->load('specialist', 'schedules', 'leaves');

        return view('public.doctor', [
            'doctor' => $doctor,
            'schedules' => $doctor->schedules->where('is_active', true)->sortBy(fn ($s) => array_search($s->day, DoctorSchedule::DAYS).$s->start_time),
            'leaves' => $doctor->leaves->filter(fn ($l) => $l->end_date->gte(today()))->sortBy('start_date'),
            'testimonials' => $doctor->testimonials()->with('patient')->latest('created_at')->take(6)->get(),
            'rating' => $doctor->testimonials()->avg('rating'),
        ]);
    }

    public function dates(Doctor $doctor, BookingService $booking)
    {
        abort_unless($doctor->is_active, 404);

        return response()->json($booking->dates($doctor->load('schedules', 'leaves')));
    }

    public function slots(Request $request, Doctor $doctor, BookingService $booking)
    {
        abort_unless($doctor->is_active, 404);
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        return response()->json($booking->slots($doctor->load('schedules', 'leaves'), $data['date']));
    }

    public function rooms()
    {
        return view('public.rooms', ['rooms' => RoomClass::orderByDesc('price_per_night')->get()]);
    }

    public function articles(Request $request)
    {
        $category = array_key_exists($request->query('kategori', ''), Article::CATEGORIES) ? $request->query('kategori') : null;

        return view('public.articles', [
            'articles' => Article::published()->when($category, fn ($q) => $q->where('category', $category))->paginate(9)->withQueryString(),
            'category' => $category,
        ]);
    }

    public function article(string $slug)
    {
        return view('public.article', [
            'article' => Article::published()->with('admin')->where('slug', $slug)->firstOrFail(),
            'others' => Article::published()->where('slug', '!=', $slug)->take(3)->get(),
        ]);
    }

    public function testimonials()
    {
        return view('public.testimonials', [
            'testimonials' => Testimonial::with('patient', 'doctor')->latest('created_at')->paginate(9),
            'average' => Testimonial::avg('rating'),
            'total' => Testimonial::count(),
        ]);
    }

    public function testimonial(Testimonial $testimonial)
    {
        return view('public.testimonial', ['testimonial' => $testimonial->load('patient', 'doctor.specialist')]);
    }

    public function contact()
    {
        return view('public.contact', [
            'partners' => InsurancePartner::where('is_active', true)->get(),
            'faqs' => AiKnowledgeBase::where('is_active', true)->orderBy('id')->get(),
        ]);
    }
}
