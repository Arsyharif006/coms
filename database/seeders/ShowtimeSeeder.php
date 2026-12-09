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
        $allMovies = Movie::where('status', '!=', 'ended')->orderBy('id')->get()->values();
        if ($allMovies->isEmpty()) {
            return;
        }

        $studios = Studio::where('status', 'active')->orderBy('id')->get()->values();
        if ($studios->isEmpty()) {
            return;
        }

        $startDate = now()->startOfDay();
        $endDate = Carbon::parse('2027-01-30')->startOfDay();
        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy()->addDays(52);
        }

        // Bersihkan jadwal yang belum memiliki transaksi agar rotasi 3 hari tetap rapi
        Showtime::whereDate('showtime_date', '>=', $startDate->toDateString())
            ->whereDate('showtime_date', '<=', $endDate->toDateString())
            ->whereDoesntHave('details')
            ->delete();

        // Ambil jadwal eksisting (yang sudah punya transaksi) untuk mencegah bentrok & deteksi film blok 0
        $existingByStudioDate = [];
        $preBookedBlock0Ids = [];
        Showtime::whereDate('showtime_date', '>=', $startDate->toDateString())
            ->whereDate('showtime_date', '<=', $endDate->toDateString())
            ->get(['movie_id', 'studio_id', 'showtime_date', 'start_time', 'end_time'])
            ->each(function ($s) use (&$existingByStudioDate, &$preBookedBlock0Ids, $startDate) {
                $d = Carbon::parse($s->showtime_date)->toDateString();
                $existingByStudioDate[$s->studio_id][$d][] = [
                    substr($s->start_time, 0, 8),
                    substr($s->end_time, 0, 8),
                ];
                if (Carbon::parse($d)->diffInDays($startDate) < 3) {
                    $preBookedBlock0Ids[] = $s->movie_id;
                }
            });

        $preBookedBlock0Ids = array_values(array_unique($preBookedBlock0Ids));
        // Urutkan agar film yang sudah punya transaksi di blok 0 (termasuk 3726 MDPL) masuk blok 0 dan tidak terulang
        $priorityMovies = $allMovies->whereIn('id', $preBookedBlock0Ids)->values();
        $m3726 = $allMovies->firstWhere('title', '3726 MDPL');
        if ($m3726 && !$priorityMovies->contains('id', $m3726->id)) {
            $priorityMovies->push($m3726);
        }
        $remainingMovies = $allMovies->whereNotIn('id', $priorityMovies->pluck('id'))->values();
        $movies = $priorityMovies->concat($remainingMovies)->values();

        $totalMovies = $movies->count();
        $totalDays = (int) $startDate->diffInDays($endDate);
        $nowTs = now();
        $rowsToInsert = [];

        // Giliran jam tayang per hari (pagi/siang, sore, malam)
        $turnWindows = [
            ['10:15', '10:45', '11:15', '11:45'],
            ['14:00', '14:30', '15:15', '15:45'],
            ['18:30', '19:00', '19:45', '20:15'],
        ];

        // Siapkan lineup unik per blok 3 hari (setiap film hanya tayang 1 blok = 3 hari, tidak diulang)
        $totalBlocks = intdiv($totalDays, 3) + 1;
        $blockLineups = [];
        $cursorMovieIdx = 0;
        for ($b = 0; $b < $totalBlocks; $b++) {
            $count = ($b % 3 === 0) ? 4 : 3; // 3-4 film per hari dalam blok 3 hari
            $lineup = [];
            for ($i = 0; $i < $count; $i++) {
                if ($cursorMovieIdx >= $totalMovies) {
                    break;
                }
                $lineup[] = $movies[$cursorMovieIdx++];
            }
            $blockLineups[$b] = $lineup;
        }

        for ($day = 0; $day <= $totalDays; $day++) {
            $date = $startDate->copy()->addDays($day)->toDateString();
            $blockIdx = intdiv($day, 3); // Ganti lineup film setiap 3 hari!
            $dailyMovies = $blockLineups[$blockIdx] ?? [];

            foreach ($dailyMovies as $mIdx => $movie) {
                // 1 film bisa tayang di 1 atau 2 studio (campuran Regular / VIP / IMAX)
                $studioCountForMovie = ($studios->count() >= 2 && (($mIdx + $day) % 2 === 0)) ? 2 : 1;
                $assignedStudios = [];
                for ($s = 0; $s < $studioCountForMovie; $s++) {
                    $st = $studios[($mIdx + $blockIdx + $s * 2) % $studios->count()];
                    $assignedStudios[$st->id] = $st;
                }

                // 1 film tayang 1-3x sehari pada giliran jam yang tidak bentrok
                $showsPerDay = (($mIdx + $day) % 3) + 1; // 1, 2, atau 3x

                foreach (array_values($assignedStudios) as $stOrder => $studio) {
                    $price = match ($studio->studio_type) {
                        'VIP' => 75000,
                        'IMAX' => 65000,
                        default => 40000,
                    };

                    for ($turn = 0; $turn < $showsPerDay; $turn++) {
                        $turnIdx = ($turn + $stOrder) % count($turnWindows);
                        $candidates = $turnWindows[$turnIdx];
                        $baseTime = $candidates[($mIdx + $day + $stOrder) % count($candidates)];

                        $start = Carbon::parse("{$date} {$baseTime}");

                        // Cari jam bebas di studio ini (geser +30 menit jika bentrok, maksimal jam 21:30)
                        for ($attempt = 0; $attempt < 8; $attempt++) {
                            if ($start->format('H:i') > '21:30') {
                                break;
                            }
                            $end = $start->copy()->addMinutes((int) $movie->duration + 25);
                            $startStr = $start->format('H:i:s');
                            $endStr = $end->format('H:i:s');

                            $conflict = false;
                            foreach ($existingByStudioDate[$studio->id][$date] ?? [] as [$exStart, $exEnd]) {
                                if ($startStr < $exEnd && $endStr > $exStart) {
                                    $conflict = true;
                                    break;
                                }
                            }

                            if (!$conflict) {
                                $existingByStudioDate[$studio->id][$date][] = [$startStr, $endStr];
                                $rowsToInsert[] = [
                                    'movie_id' => $movie->id,
                                    'studio_id' => $studio->id,
                                    'showtime_date' => $date,
                                    'start_time' => $startStr,
                                    'end_time' => $endStr,
                                    'ticket_price' => $price,
                                    'status' => 'scheduled',
                                    'created_at' => $nowTs,
                                    'updated_at' => $nowTs,
                                ];
                                break;
                            }

                            $start->addMinutes(30);
                        }
                    }
                }
            }
        }

        foreach (array_chunk($rowsToInsert, 100) as $chunk) {
            Showtime::insert($chunk);
        }

        Movie::syncStatusesFromShowtimes();
    }
}
