<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;
use App\Models\Position;
use App\Models\Studio;
use App\Models\Movie;
use App\Models\Employee;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $deps = ['Ticketing' => 'Penjualan tiket', 'Operational' => 'Operasional harian', 'Cleaning' => 'Kebersihan', 'Technical' => 'Teknis & maintenance', 'Supervision' => 'Pengawasan', 'Administration' => 'Administrasi'];
        foreach ($deps as $n => $d) Department::firstOrCreate(['name' => $n], ['description' => $d]);
        $poss = [['Ticket Cashier', 'Ticketing'], ['Cinema Attendant', 'Operational'], ['Cleaning Staff', 'Cleaning'], ['Maintenance Technician', 'Technical'], ['Supervisor', 'Supervision'], ['Admin Staff', 'Administration']];
        foreach ($poss as $p) {
            $dep = Department::where('name', $p[1])->first();
            Position::firstOrCreate(['name' => $p[0]], ['department_id' => $dep?->id]);
        }
        $studios = [['Studio 1', 'Regular', 96], ['Studio 2', 'Regular', 96], ['Studio 3 VIP', 'VIP', 48], ['Studio 4 IMAX', 'IMAX', 120]];
        foreach ($studios as $s) {
            $st = Studio::firstOrCreate(['name' => $s[0]], ['studio_type' => $s[1], 'capacity' => $s[2], 'status' => 'active']);
            if ($st->seats()->count() == 0) {
                $rows = $s[2] == 48 ? 6 : 8;
                $per = $s[2] / $rows;
                for ($i = 0; $i < $rows; $i++) {
                    $r = chr(65 + $i);
                    for ($n = 1; $n <= $per; $n++) $st->seats()->create(['row' => $r, 'seat_number' => $n, 'seat_code' => $r . $n]);
                }
            }
        }
        $movies = [
            ['300', 'Action, Adventure, War', '117', '18+', 'Zack Snyder', 'now_showing', '2006-12-09', 'Raja Leonidas memimpin 300 prajurit Sparta menghadapi pasukan besar Kekaisaran Persia dalam Pertempuran Thermopylae.'],
            ['Dune: Part Two', 'Sci-Fi', '166', '13+', 'Denis Villeneuve', 'now_showing', '2025-03-01', 'Paul Atreides bersatu dengan bangsa Fremen untuk membalas kehancuran keluarganya di Arrakis.'],
            ['Fast & Furious 11', 'Action', '145', '13+', 'Justin Lin', 'now_showing', '2025-04-18', 'Dom Toretto dan keluarganya menghadapi misi terakhir berkecepatan tinggi lintas benua.'],
            ['Avatar: Fire and Ash', 'Sci-Fi, Adventure', '192', '13+', 'James Cameron', 'now_showing', '2025-12-19', 'Jake Sully dan Neytiri menjelajahi wilayah vulkanik Pandora dan bertemu suku Na\'vi baru yang penuh misteri.'],
            ['Mission: Impossible - The Final Reckoning', 'Action, Thriller', '163', '13+', 'Christopher McQuarrie', 'now_showing', '2025-05-23', 'Ethan Hunt menjalankan misi paling berbahaya demi menghentikan kecerdasan buatan yang mengancam dunia.'],
            ['Superman', 'Action, Sci-Fi', '138', '13+', 'James Gunn', 'now_showing', '2025-07-11', 'Clark Kent berusaha menyeimbangkan jati dirinya sebagai putra Krypton dan reporter di Metropolis.'],
            ['The Fantastic Four: First Steps', 'Action, Sci-Fi', '130', '13+', 'Matt Shakman', 'now_showing', '2025-07-25', 'Keluarga pertama pahlawan super menghadapi ancaman kosmik Galactus dengan kekuatan luar biasa.'],
            ['Zootopia 2', 'Animation, Family', '108', 'SU', 'Jared Bush', 'now_showing', '2025-11-26', 'Judy Hopps dan Nick Wilde kembali bekerja sama memecahkan kasus misterius di sudut baru kota Zootopia.'],
            ['Avengers: Doomsday', 'Action, Sci-Fi', '155', '13+', 'Anthony & Joe Russo', 'now_showing', '2026-05-01', 'Pertarungan epik melawan Doctor Doom yang memaksa seluruh pahlawan semesta bersatu.'],
            ['The Mandalorian and Grogu', 'Sci-Fi, Adventure', '128', '13+', 'Jon Favreau', 'now_showing', '2026-05-22', 'Petualangan Din Djarin dan Grogu di galaksi jauh menghadapi sisa-sisa kekuatan Kekaisaran.'],
            ['Toy Story 5', 'Animation, Family', '105', 'SU', 'Andrew Stanton', 'now_showing', '2026-06-19', 'Woody, Buzz, dan teman-teman mainan menghadapi tantangan baru di era gadget modern.'],
            ['Supergirl: Woman of Tomorrow', 'Action, Adventure', '132', '13+', 'Craig Gillespie', 'now_showing', '2026-06-26', 'Kara Zor-El memulai perjalanan melintasi galaksi dalam misi keadilan yang penuh ujian.'],
            ['Spider-Man: Brand New Day', 'Action, Adventure', '142', '13+', 'Destin Daniel Cretton', 'now_showing', '2026-07-31', 'Peter Parker memulai babak baru hidupnya sebagai pelindung kota New York yang anonim.'],
            ['Inside Out 3', 'Animation', '102', 'SU', 'Pete Docter', 'coming_soon', '2026-12-18', 'Emosi-emosi di kepala Riley kembali menghadapi fase kehidupan baru yang penuh warna.'],
            ['The Conjuring 4', 'Horror', '120', '16+', 'James Wan', 'coming_soon', '2026-12-20', 'Ed dan Lorraine Warren menangani kasus supranatural paling kelam dalam sejarah mereka.'],
            ['The Odyssey', 'Drama, Adventure', '165', '13+', 'Christopher Nolan', 'coming_soon', '2026-12-22', 'Kisah epik perjalanan pulang Odysseus melintasi lautan penuh rintangan setelah Perang Troya.'],
            ['Shrek 5', 'Animation, Comedy', '100', 'SU', 'Walt Dohrn', 'coming_soon', '2026-12-25', 'Shrek, Donkey, dan Fiona kembali dalam petualangan kocak terbaru di Kerajaan Far Far Away.'],
            ['Dune: Messiah', 'Sci-Fi, Drama', '160', '13+', 'Denis Villeneuve', 'coming_soon', '2026-12-30', 'Kelanjutan kisah Kaisar Paul Atreides menghadapi intrik politik dan ramalan masa depan semesta.'],
        ];
        foreach ($movies as $m) {
            Movie::firstOrCreate(
                ['title' => $m[0]],
                [
                    'genre' => $m[1],
                    'duration' => $m[2],
                    'age_rating' => $m[3],
                    'director' => $m[4],
                    'status' => $m[5],
                    'release_date' => $m[6],
                    'synopsis' => $m[7],
                ]
            );
        }
        $ij = 1;
        foreach ([['Budi Santoso', 'Ticketing', 'Ticket Cashier'], ['Siti Aminah', 'Operational', 'Cinema Attendant'], ['Agus Wijaya', 'Technical', 'Maintenance Technician']] as $e) {
            $dep = Department::where('name', $e[1])->first();
            $pos = Position::where('name', $e[2])->first();
            Employee::firstOrCreate(['full_name' => $e[0]], ['employee_id_code' => 'EMP-' . str_pad($ij++, 3, '0', STR_PAD_LEFT), 'department_id' => $dep?->id, 'position_id' => $pos?->id, 'contact_number' => '0812xxxxxxx', 'join_date' => now(), 'employment_status' => 'active']);
        }
    }
}
