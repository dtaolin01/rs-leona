<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Doctor;
use App\Models\InsurancePartner;
use App\Models\RoomClass;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\Testimonial;

class HomeController extends Controller
{
    public function __invoke()
    {
        return view('public.home', [
            'specialists' => Specialist::orderBy('id')->get(),
            'services' => Service::with('specialist')->where('is_active', true)->where('category', 'poliklinik')->orderBy('id')->take(12)->get(),
            'facilities' => Service::where('is_active', true)->where('category', 'penunjang')->orderBy('id')->get(),
            'packages' => Service::where('is_active', true)->where('category', 'mcu')->orderBy('price')->get(),
            'doctors' => Doctor::active()->with('specialist', 'schedules')->orderBy('id')->get(),
            'rooms' => RoomClass::orderByDesc('price_per_night')->get(),
            'partners' => InsurancePartner::where('is_active', true)->get(),
            'testimonials' => Testimonial::with('patient', 'doctor')->where('rating', '>=', 4)->latest('created_at')->take(3)->get(),
            'articles' => Article::published()->take(3)->get(),
        ]);
    }
}
