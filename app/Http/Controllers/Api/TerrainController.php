<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EnregistrerTerrainRequest;
use App\Http\Resources\TerrainResource;
use App\Models\Terrain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TerrainController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $terrains = Terrain::query()
            ->with('user:id,name')
            ->orderByDesc('id')
            ->paginate(10);

        return TerrainResource::collection($terrains);
    }

    public function show(Terrain $terrain): TerrainResource
    {
        return new TerrainResource(
            $terrain->load('user:id,name')
        );
    }

    public function store(
        EnregistrerTerrainRequest $request
    ): JsonResponse {
        $data = $request->safe()->except('image');
        $data['user_id'] = $request->user()->id;

        $path = $request->file('image')?->store('terrains', 'public');

        try {
            $terrain = Terrain::create([
                ...$data,
                'image_path' => $path,
            ]);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return (new TerrainResource(
            $terrain->load('user:id,name')
        ))->response()->setStatusCode(201);
    }

    public function update(
        EnregistrerTerrainRequest $request,
        Terrain $terrain
    ): TerrainResource {
        $data = $request->safe()->except('image');
        $oldPath = $terrain->image_path;
        $newPath = $request->file('image')?->store('terrains', 'public');

        try {
            $terrain->update([
                ...$data,
                ...($newPath ? ['image_path' => $newPath] : []),
            ]);
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return new TerrainResource(
            $terrain->load('user:id,name')
        );
    }

    public function destroy(Terrain $terrain): Response
    {
        Gate::authorize('delete', $terrain);

        $path = $terrain->image_path;

        $terrain->delete();

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return response()->noContent();
    }
}