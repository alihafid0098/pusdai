<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Article;
use App\Models\Gallery;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'totalAgenda' => Agenda::count(),
            'totalKajian' => Agenda::rutin()->count(),
            'totalKegiatan' => Agenda::kegiatan()->count(),
            'totalBerita' => Article::count(),
            'totalGaleri' => Gallery::count(),
            'totalPengumuman' => Announcement::count(),
            'agendaTerbaru' => Agenda::latest('updated_at')->take(6)->get(),
        ]);
    }
}
