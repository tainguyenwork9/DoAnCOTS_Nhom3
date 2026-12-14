<?php

use App\Models\DonDatXe;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('nguoi-dung.{id}', fn ($user, $id) => (int) $user->id === (int) $id || $user->vaiTro?->ten === 'admin');
Broadcast::channel('don-dat-xe.{id}.tin-nhan', function ($user, $id) {
    $d = DonDatXe::with('xe')->find($id);

    return $d && ((int) $d->nguoi_thue_id === (int) $user->id || (int) $d->xe?->chu_xe_id === (int) $user->id || $user->vaiTro?->ten === 'admin');
});
Broadcast::channel('dieu-phoi', fn ($user) => $user->vaiTro?->ten === 'admin');
