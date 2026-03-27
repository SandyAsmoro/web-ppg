<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Di sini kita memilih data apa saja yang ingin ditampilkan di respon API
        // Perhatikan bahwa kita tidak memasukkan 'password' di sini demi keamanan
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'scope_bidang' => $this->scope_bidang,
            'pjp_level' => $this->pjp_level,

            // Kita juga bisa memuat relasi jika relasinya dipanggil (with/load)
            'location' => $this->whenLoaded('location', function() {
                return [
                    'id' => $this->location->id,
                    'name' => $this->location->name,
                    'village' => $this->location->village,
                ];
            }),
            'roles' => $this->whenLoaded('roles', function() {
                return $this->roles->pluck('name');
            }),
        ];
    }
}
