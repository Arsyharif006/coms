<?php

namespace App\Http\Controllers;

use App\Models\Studio;
use App\Models\Seat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeatController extends Controller
{
    public function generate(Request $r, Studio $studio)
    {
        $d = $r->validate(['rows' => 'required|integer|min:1|max:20', 'seats_per_row' => 'required|integer|min:1|max:30']);
        DB::transaction(function () use ($studio, $d) {
            $studio->seats()->delete();
            for ($i = 0; $i < $d['rows']; $i++) {
                $row = chr(65 + $i);
                for ($n = 1; $n <= $d['seats_per_row']; $n++) $studio->seats()->create(['row' => $row, 'seat_number' => $n, 'seat_code' => $row . $n]);
            }
            $studio->update(['capacity' => $d['rows'] * $d['seats_per_row']]);
        });
        return back()->with('success', 'Layout kursi diregenerasi');
    }
    public function toggle(Seat $seat)
    {
        $seat->update(['is_active' => !$seat->is_active]);
        return back();
    }
}
