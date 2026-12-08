<?php

namespace App\Http\Requests\Api;

use App\Models\Terrain;
use Illuminate\Foundation\Http\FormRequest;

class EnregistrerTerrainRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $terrain = $this->route('terrain');

        return $terrain instanceof Terrain
            ? $user->can('update', $terrain)
            : $user->can('create', Terrain::class);
    }

    public function rules(): array
    {
        $presence = $this->isMethod('patch')
            ? ['sometimes', 'required']
            : ['required'];

        return [
            'nom' => [...$presence, 'string', 'max:40'],
            'adresse' => [...$presence, 'string', 'max:60'],
            'type' => [...$presence, 'in:Interieur,Exterieur'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }
}