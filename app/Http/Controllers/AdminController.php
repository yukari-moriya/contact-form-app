<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(IndexContactRequest $request): View
    {
        return view('admin.index', [
            'contacts' => Contact::with(['category', 'tags'])
                ->search($request->validated())
                ->latest()
                ->latest('id')
                ->paginate(7),
            'categories' => Category::all(),
            'tags' => Tag::all(),
        ]);
    }

    public function show(Contact $contact): View
    {
        return view('admin.show', [
            'contact' => $contact->load(['category', 'tags']),
        ]);
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()->route('admin.index');
    }
}
