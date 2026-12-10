<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Showtime;
use App\Models\Studio;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Jadwal tayang harian:
 * - 6 judul film per hari, 18 sesi per hari di 4 studio (Regular 5, Regular 5, VIP 4, IMAX 4).
 * - Sesi pertama mulai pukul 12.00, sesi terakhir selesai paling lambat 23.59.59.
 * - Setiap film tayang selama 3 hari berturut-turut (satu blok), lalu berganti di hari ke-4.
 * - Film dengan transaksi terjual dipertahankan dan masuk ke blok 3 hari yang memuat tanggalnya.
 */
class ShowtimeSeeder extends Seeder
{
    /**
     * Kuota sesi harian per tipe studio (total 18 sesi/hari).
     */
    private const DAILY_QUOTA = [
        'Regular' => 5,
        'VIP' => 4,
        'IMAX' => 4,
    ];

    /**
     * Harga tiket per tipe studio.
     */
    private const TICKET_PRICE = [
        'Regular' => 40000,
        'VIP' => 75000,
        'IMAX' => 65000,
    ];

    /**
     * Jumlah penampilan film selama satu blok 3 hari (tayang di 3 studio berbeda).
     */
    private const SESSIONS_PER_FILM = 3;

    /**
     * Jam mulai dan batas akhir sesi harian.
     */
    private const DAY_START = '12:00:00';

    private const DAY_END = '23:59:59';

    /**
     * Menit bersih-bersih studio yang disertakan di akhir setiap sesi.
     */
    private const CLEANING_MINUTES = 10;

    /**
     * Batas total durasi 5 sesi terpanjang dalam satu studio-hari:
     * 719 menit (12.00.00–23.59.59) − 5 × 10 menit bersih-bersih.
     */
    private const MAX_FIVE_FILM_MINUTES = 669;

    public function run(): void
    {
        $movies = Movie::where('status', '!=', 'ended')
            ->orderByDesc('release_date')
            ->orderBy('id')
            ->get()
            ->values();

        if ($movies->isEmpty()) {
            return;
        }

        $studios = Studio::where('status', 'active')->orderBy('id')->get()->values();

        if ($studios->isEmpty()) {
            return;
        }

        $startDate = now()->startOfDay();
        $endDate = Carbon::parse('2027-01-31')->startOfDay();

        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy()->addDays(53);
        }

        $totalDays = (int) $startDate->diffInDays($endDate);
        $totalBlocks = intdiv($totalDays, 3) + 1;

        // Bersihkan semua jadwal yang belum memiliki transaksi, lalu bangun ulang dari nol
        Showtime::whereDoesntHave('details')->delete();

        // Jadwal yang sudah punya transaksi dipertahankan: jadikan interval sibuk per studio
        // dan paksa filmnya masuk blok 3 hari yang memuat tanggal transaksi tersebut.
        /** @var array<int, array<string, array<int, array{0: string, 1: string}>>> $busy */
        $busy = [];
        /** @var array<string, array<int, int>> $soldPerStudio */
        $soldPerStudio = [];
        /** @var array<string, array<int, int>> $soldPerMovie */
        $soldPerMovie = [];
        /** @var array<string, array<int, array<int, true>>> $soldAt */
        $soldAt = [];
        /** @var array<int, array<int, true>> $reservedByBlock */
        $reservedByBlock = [];

        Showtime::whereHas('details')
            ->get(['id', 'movie_id', 'studio_id', 'showtime_date', 'start_time', 'end_time'])
            ->each(function ($s) use (&$busy, &$soldPerStudio, &$soldPerMovie, &$soldAt, &$reservedByBlock, $startDate, $endDate, $totalBlocks) {
                $date = Carbon::parse($s->showtime_date)->toDateString();

                if ($date < $startDate->toDateString() || $date > $endDate->toDateString()) {
                    return;
                }

                $busy[$s->studio_id][$date][] = [substr($s->start_time, 0, 8), substr($s->end_time, 0, 8)];
                $soldPerStudio[$date][$s->studio_id] = ($soldPerStudio[$date][$s->studio_id] ?? 0) + 1;
                $soldPerMovie[$date][$s->movie_id] = ($soldPerMovie[$date][$s->movie_id] ?? 0) + 1;
                $soldAt[$date][$s->studio_id][$s->movie_id] = true;

                $blockIndex = intdiv((int) $startDate->diffInDays(Carbon::parse($date)), 3);

                if ($blockIndex >= 0 && $blockIndex < $totalBlocks) {
                    $reservedByBlock[$blockIndex][$s->movie_id] = true;
                }
            });

        // Susun lineup 6 film per blok 3 hari (18 blok = 54 hari, sampai 31 Januari 2027)
        $moviesById = $movies->keyBy('id');
        /** @var array<int, int> $reservedAnywhere film terjual => indeks blok tujuan */
        $reservedAnywhere = [];

        foreach ($reservedByBlock as $blockIndex => $ids) {
            foreach (array_keys($ids) as $movieId) {
                $reservedAnywhere[$movieId] = $blockIndex;
            }
        }

        /** @var array<int, true> $usedIds */
        $usedIds = [];
        /** @var array<int, array<int, Movie>> $blockLineups */
        $blockLineups = [];

        for ($block = 0; $block < $totalBlocks; $block++) {
            $blockStart = $startDate->copy()->addDays($block * 3);
            $lineup = [];

            // Film dengan transaksi terjual di blok ini wajib tayang di blok ini
            foreach (array_keys($reservedByBlock[$block] ?? []) as $movieId) {
                $movie = $moviesById->get($movieId);

                if ($movie && ! isset($usedIds[$movieId])) {
                    $lineup[] = $movie;
                }
            }

            // Isi slot kosong dari pool: rilis sudah tiba (atau tidak punya tanggal rilis)
            foreach ($movies as $movie) {
                if (count($lineup) >= 6) {
                    break;
                }

                if ($this->isUnavailable($movie, $usedIds, $reservedAnywhere, $block, $lineup)) {
                    continue;
                }

                if ($movie->release_date && $movie->release_date->gt($blockStart)) {
                    continue;
                }

                $lineup[] = $movie;
            }

            // Fallback: kalau kandidat terbatas, abaikan batas tanggal rilis agar judul tetap 6
            if (count($lineup) < 6) {
                foreach ($movies as $movie) {
                    if (count($lineup) >= 6) {
                        break;
                    }

                    if ($this->isUnavailable($movie, $usedIds, $reservedAnywhere, $block, $lineup)) {
                        continue;
                    }

                    $lineup[] = $movie;
                }
            }

            if (count($lineup) < 6) {
                break;
            }

            // Tukar film terpanjang dengan film termurah yang belum terpakai agar muat jendela 12.00–23.59
            while (! $this->fitsDailyWindow($lineup)) {
                $swapIndex = null;

                foreach ($lineup as $index => $movie) {
                    if (isset($reservedByBlock[$block][$movie->id])) {
                        continue;
                    }

                    if ($swapIndex === null || (int) $movie->duration > (int) $lineup[$swapIndex]->duration) {
                        $swapIndex = $index;
                    }
                }

                if ($swapIndex === null) {
                    break;
                }

                $longestDuration = (int) $lineup[$swapIndex]->duration;
                $replacement = null;

                foreach ($movies as $movie) {
                    if ($this->isUnavailable($movie, $usedIds, $reservedAnywhere, $block, $lineup)) {
                        continue;
                    }

                    if ($movie->release_date && $movie->release_date->gt($blockStart)) {
                        continue;
                    }

                    if ((int) $movie->duration >= $longestDuration) {
                        continue;
                    }

                    if ($replacement === null || (int) $movie->duration < (int) $replacement->duration) {
                        $replacement = $movie;
                    }
                }

                if ($replacement === null) {
                    break;
                }

                $lineup[$swapIndex] = $replacement;
            }

            foreach ($lineup as $movie) {
                $usedIds[$movie->id] = true;
            }

            $blockLineups[$block] = $lineup;
        }

        // Bangun sesi per hari: penempatan film per studio secara greedy dari pukul 12.00
        $now = now();
        $rows = [];
        $shortfall = 0;

        for ($day = 0; $day <= $totalDays; $day++) {
            $date = $startDate->copy()->addDays($day)->toDateString();
            $lineup = $blockLineups[intdiv($day, 3)] ?? null;

            if (! $lineup) {
                continue;
            }

            // Ruang kosong (gap) per studio hari itu, diurutkan dari studio paling ketat
            $gaps = [];
            $freeMinutes = [];

            foreach ($studios as $studio) {
                $gaps[$studio->id] = $this->freeGaps($date, $busy[$studio->id][$date] ?? []);
                $free = 0;

                foreach ($gaps[$studio->id] as [$from, $to]) {
                    $free += (int) $from->diffInMinutes($to);
                }

                $freeMinutes[$studio->id] = $free;
            }

            $order = $studios->all();
            usort($order, function (Studio $a, Studio $b) use ($freeMinutes) {
                return [$freeMinutes[$a->id], $a->id] <=> [$freeMinutes[$b->id], $b->id];
            });

            // Slot baru per studio = kuota harian − sesi terjual hari itu
            $slots = [];

            foreach ($studios as $studio) {
                $quota = self::DAILY_QUOTA[$studio->studio_type] ?? 0;
                $slots[$studio->id] = max(0, $quota - ($soldPerStudio[$date][$studio->id] ?? 0));
            }

            // Sisa penampilan yang dibutuhkan per film (target 3, sudah termasuk yang terjual)
            $needed = [];

            foreach ($lineup as $movie) {
                $needed[$movie->id] = max(0, self::SESSIONS_PER_FILM - ($soldPerMovie[$date][$movie->id] ?? 0));
            }

            /** @var array<int, array<int, true>> $assignedAt */
            $assignedAt = [];

            foreach ($order as $studio) {
                while ($slots[$studio->id] > 0) {
                    $placed = false;

                    // Tiga tahap kandidat: (1) belum tayang di studio ini, (2) boleh tayang dua kali,
                    // (3) apa pun — agar kuota sesi harian tetap terisi penuh.
                    $passes = [
                        array_filter($lineup, fn (Movie $m) => ! isset($assignedAt[$studio->id][$m->id]) && ! isset($soldAt[$date][$studio->id][$m->id])),
                        array_filter($lineup, fn (Movie $m) => ! isset($soldAt[$date][$studio->id][$m->id])),
                        $lineup,
                    ];

                    foreach ($passes as $candidates) {
                        $candidates = array_values($candidates);
                        usort($candidates, fn (Movie $a, Movie $b) => ($needed[$b->id] <=> $needed[$a->id]) ?: ((int) $b->duration <=> (int) $a->duration));

                        foreach ($candidates as $movie) {
                            $slot = $this->takeEarliestSlot($gaps[$studio->id], (int) $movie->duration);

                            if ($slot === null) {
                                continue;
                            }

                            [$start, $end] = $slot;
                            $assignedAt[$studio->id][$movie->id] = true;
                            $needed[$movie->id] = max(0, $needed[$movie->id] - 1);
                            $slots[$studio->id]--;
                            $rows[] = [
                                'movie_id' => $movie->id,
                                'studio_id' => $studio->id,
                                'showtime_date' => $date,
                                'start_time' => $start->format('H:i:s'),
                                'end_time' => $end->format('H:i:s'),
                                'ticket_price' => self::TICKET_PRICE[$studio->studio_type] ?? 40000,
                                'status' => 'scheduled',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                            $placed = true;
                            break;
                        }

                        if ($placed) {
                            break;
                        }
                    }

                    if (! $placed) {
                        $shortfall++;
                        break;
                    }
                }
            }
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            Showtime::insert($chunk);
        }

        if ($shortfall > 0 && isset($this->command)) {
            $this->command->warn("ShowtimeSeeder: {$shortfall} sesi tidak dapat dijadwalkan (jam tidak muat di studio).");
        }

        Movie::syncStatusesFromShowtimes();
    }

    /**
     * Apakah film tidak boleh dipakai pada blok tertentu (sudah dipakai atau
     * sudah dijanjikan ke blok lain karena memiliki transaksi terjual).
     *
     * @param  array<int, true>  $usedIds
     * @param  array<int, int>  $reservedAnywhere
     * @param  array<int, Movie>  $lineup
     */
    private function isUnavailable(Movie $movie, array $usedIds, array $reservedAnywhere, int $block, array $lineup): bool
    {
        if (isset($usedIds[$movie->id])) {
            return true;
        }

        if (isset($reservedAnywhere[$movie->id]) && $reservedAnywhere[$movie->id] !== $block) {
            return true;
        }

        foreach ($lineup as $member) {
            if ($member->id === $movie->id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apakah 6 film muat tayang seharian: 5 sesi terpanjang (studio Regular)
     * dan 4 sesi terpanjang (VIP/IMAX) harus muat dalam jendela 12.00–23.59.59.
     *
     * @param  array<int, Movie>  $lineup
     */
    private function fitsDailyWindow(array $lineup): bool
    {
        $durations = array_map(fn (Movie $movie): int => (int) $movie->duration, $lineup);
        rsort($durations);

        return array_sum(array_slice($durations, 0, 5)) <= self::MAX_FIVE_FILM_MINUTES;
    }

    /**
     * Ruang kosong per studio pada satu tanggal dalam jendela 12.00.00–23.59.59.
     *
     * @param  array<int, array{0: string, 1: string}>  $busyIntervals
     * @return array<int, array{0: Carbon, 1: Carbon}>
     */
    private function freeGaps(string $date, array $busyIntervals): array
    {
        $windowStart = Carbon::parse($date.' '.self::DAY_START);
        $windowEnd = Carbon::parse($date.' '.self::DAY_END);

        $intervals = [];

        foreach ($busyIntervals as [$start, $end]) {
            $from = Carbon::parse($date.' '.$start);
            $to = Carbon::parse($date.' '.$end);

            if ($from->lt($windowStart)) {
                $from = $windowStart->copy();
            }

            if ($to->gt($windowEnd)) {
                $to = $windowEnd->copy();
            }

            if ($to->gt($from)) {
                $intervals[] = [$from, $to];
            }
        }

        usort($intervals, fn (array $a, array $b) => $a[0]->compareTo($b[0]));

        $gaps = [];
        $cursor = $windowStart->copy();

        foreach ($intervals as [$from, $to]) {
            if ($from->gt($cursor)) {
                $gaps[] = [$cursor->copy(), $from->copy()];
            }

            if ($to->gt($cursor)) {
                $cursor = $to->copy();
            }
        }

        if ($cursor->lt($windowEnd)) {
            $gaps[] = [$cursor->copy(), $windowEnd->copy()];
        }

        return $gaps;
    }

    /**
     * Ambil slot paling awal yang muat untuk satu film (durasi + bersih-bersih),
     * lalu perkecil gap tersebut. Mengembalikan [mulai, selesai] atau null.
     *
     * @param  array<int, array{0: Carbon, 1: Carbon}>  $gaps
     * @return array{0: Carbon, 1: Carbon}|null
     */
    private function takeEarliestSlot(array &$gaps, int $duration): ?array
    {
        $minutes = $duration + self::CLEANING_MINUTES;

        foreach ($gaps as $index => [$from, $to]) {
            $start = $from->copy();
            $end = $start->copy()->addMinutes($minutes);

            if ($end->gt($to)) {
                continue;
            }

            if ($end->equalTo($to)) {
                unset($gaps[$index]);
            } else {
                $gaps[$index] = [$end, $to];
            }

            return [$start, $end];
        }

        return null;
    }
}
