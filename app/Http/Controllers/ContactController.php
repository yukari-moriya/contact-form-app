<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportContactRequest;
use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('contact.index', [
            'categories' => Category::all(),
            'tags' => Tag::all(),
        ]);
    }

    public function confirm(StoreContactRequest $request): View
    {
        $validated = $request->validated();

        return view('contact.confirm', [
            'validated' => $validated,
            'category' => Category::find($validated['category_id']),
            'tags' => Tag::find($validated['tag_ids'] ?? []),
        ]);
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        Contact::createWithTags(
            $request->safe()->except('tag_ids'),
            $request->validated('tag_ids') ?? []
        );

        return redirect()->route('contact.thanks');
    }

    public function thanks(): View
    {
        return view('contact.thanks');
    }

    public function export(ExportContactRequest $request): StreamedResponse
    {
        return response()->streamDownload(
            function () use ($request) {
                $output = fopen('php://output', 'w');
                Contact::writeCsv($request->validated(), $output);
                fclose($output);
            },
            'contacts_'.now()->format('Ymd_His').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
