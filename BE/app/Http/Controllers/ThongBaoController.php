<?php

namespace App\Http\Controllers;

use App\Models\ThongBao;

class ThongBaoController extends Controller
{
    public function index()
    {
        return response()->json(['status' => 1, 'chua_doc' => ThongBao::where('nguoi_dung_id', auth()->id())->whereNull('thoi_diem_doc')->count(), 'data' => ThongBao::where('nguoi_dung_id', auth()->id())->latest()->paginate(30)]);
    }

    public function daDoc($id)
    {
        $n = ThongBao::where('nguoi_dung_id', auth()->id())->findOrFail($id);
        $n->update(['thoi_diem_doc' => now()]);

        return response()->json(['status' => 1]);
    }

    public function docTatCa()
    {
        ThongBao::where('nguoi_dung_id', auth()->id())->whereNull('thoi_diem_doc')->update(['thoi_diem_doc' => now()]);

        return response()->json(['status' => 1]);
    }
}
