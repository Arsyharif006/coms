<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Showtime;
use App\Models\Studio;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShowtimeSeeder extends Seeder
{
    public function run(): void
    {
        $movies = Movie::where('status', 'now_showing')->orderBy('id')->get();
        if ($movies->isEmpty()) {
            return;
        }

        $studios = Studio::where('status', 'active')->orderBy('id')->get();
        if ($studios->isEmpty()) {
            return;
        }

        $regularStudios = $studios->where('studio_type', 'Regular')->values();
        $premiumStudios = $studios->where('studio_type', '!=', 'Regular')->values();

        // Pilih sebagian film secara acak untuk berkesempatan tayang di VIP / IMAX
        $vipMovieIds = $movies->random(max(1, (int) ceil($movies->count() * 0.55)))->pluck('id')->all();
        $imaxMovieIds = $movies->random(max(1, (int) ceil($movies->count() * 0.5)))->pluck('id')->all();

        foreach (range(0, 7) as $day) {
            $date = now()->addDays($day)->toDateString();

            // 1. Studio Regular: SELALU ada jadwal setiap hari
            foreach ($regularStudios as $studioIdx => $st) {
                $cursor = Carbon::parse($date . ' 10:15')->addMinutes($studioIdx * 20);

                for ($slot = 0; $slot < 4; $slot++) {
                    if ($cursor->format('H:i') > '21:30') {
                        break;
                    }

                    $movieIndex = ($day * 2 + $studioIdx * 4 + $slot) % $movies->count();
                    $m = $movies[$movieIndex];
                    $cursor = $this->createSlotIfFree($m, $st, $date, $cursor, 40000);
                }
            }

            // 2. Studio VIP & IMAX: Random (sebagian hari/slot ada jadwal, sebagian kosong)
            foreach ($premiumStudios as $st) {
                // ~70% hari punya jadwal di studio VIP/IMAX ini, sisanya libur/kosong
                if (random_int(1, 100) > 70) {
                    continue;
                }

                $eligibleIds = $st->studio_type === 'VIP' ? $vipMovieIds : $imaxMovieIds;
                $pool = $movies->whereIn('id', $eligibleIds)->values();
                if ($pool->isEmpty()) {
                    $pool = $movies;
                }

                $price = $st->studio_type === 'VIP' ? 75000 : ($st->studio_type === 'IMAX' ? 65000 : 50000);
                $cursor = Carbon::parse($date . ' ' . collect(['11:00', '12:30', '13:30'])->random());
                $maxSlots = random_int(1, 3);

                for ($slot = 0; $slot < $maxSlots; $slot++) {
                    if ($cursor->format('H:i') > '21:30') {
                        break;
                    }

                    $m = $pool->random();
                    $cursor = $this->createSlotIfFree($m, $st, $date, $cursor, $price);
                }
            }
        }
    }

    private function createSlotIfFree(Movie $m, Studio $st, string $date, Carbon $cursor, int $price): Carbon
    {
        $start = $cursor->copy();
        $end = $start->copy()->addMinutes((int) $m->duration + 25);

        $exists = Showtime::where('studio_id', $st->id)
            ->whereDate('showtime_date', $date)
            ->where('start_time', '<', $end->format('H:i:s'))
            ->where('end_time', '>', $start->format('H:i:s'))
            ->exists();

        if (!$exists) {
            Showtime::create([
                'movie_id' => $m->id,
                'studio_id' => $st->id,
                'showtime_date' => $date,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
                'ticket_price' => $price,
                'status' => 'scheduled',
            ]);
        }

        $nextMinutes = (int) ceil(($end->hour * 60 + $end->minute) / 15) * 15;
        return Carbon::parse($date)->startOfDay()->addMinutes($nextMinutes);
    }
}
