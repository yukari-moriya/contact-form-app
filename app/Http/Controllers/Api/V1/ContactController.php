<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ContactController extends Controller
{
    public function index(IndexContactRequest $request): AnonymousResourceCollection
    {
        return ContactResource::collection(
            Contact::with(['category', 'tags'])
                ->search($request->validated())
                ->latest()
                ->latest('id')
                ->paginate($request->validated('per_page'))
                ->withQueryString()
        );
    }

    public function show(Contact $contact): ContactResource
    {
        return new ContactResource($contact->load(['category', 'tags']));
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        $contact = Contact::createWithTags(
            $request->safe()->except('tag_ids'),
            $request->validated('tag_ids') ?? []
        );

        return (new ContactResource($contact->load(['category', 'tags'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateContactRequest $request, Contact $contact): ContactResource
    {
        $contact->updateWithTags(
            $request->safe()->except('tag_ids'),
            $request->validated('tag_ids') ?? []
        );

        return new ContactResource($contact->load(['category', 'tags']));
    }

    public function destroy(Contact $contact): Response
    {
        $contact->delete();

        return response()->noContent();
    }
}
