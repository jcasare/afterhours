<?php

namespace App\Domains\Campus\Http\Controllers;

use App\Domains\Campus\Http\Resources\CampusResource;
use App\Domains\Campus\Models\Campus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampusController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CampusResource::collection(Campus::query()->active()->orderBy('name')->get());
    }
}
