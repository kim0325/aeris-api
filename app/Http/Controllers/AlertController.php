<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $limit = (int) $request->query('limit', 10);

        $alertas = DB::table('alertas')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => [
                'data' => $alertas
            ]
        ]);
    }

    public function resolve($id)
    {
        DB::table('alertas')->where('id', $id)->update([
            'resuelta'   => true,
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'resolved', 'id' => $id]);
    }
}