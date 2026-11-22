<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Social\Enums\FeedTab;
use App\Domains\Social\Http\Resources\PostResource;
use App\Domains\Social\Queries\FeedQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class FeedController extends Controller
{
    public function __invoke(Request $request, FeedQuery $feed): AnonymousResourceCollection
    {
        $validated = $request->validate(['tab' => ['nullable', Rule::enum(FeedTab::class)]]);
        $tab = FeedTab::tryFrom($validated['tab'] ?? '') ?? FeedTab::ForYou;

        return PostResource::collection($feed->for($request->user(), $tab)->cursorPaginate(20));
    }
}
