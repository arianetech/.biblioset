<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.journaux', [
            'journaux' => Journal::with('user')
                ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', '%'.$request->input('action').'%'))
                ->latest()
                ->paginate(30)
                ->withQueryString(),
        ]);
    }
}
