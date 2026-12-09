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
            ['Project Hail Mary', 'Sci-Fi, Adventure', '140', '13+', 'Phil Lord & Christopher Miller', 'now_showing', '2026-03-20', 'Seorang astronot terbangun sendirian di pesawat luar angkasa dengan misi menyelamatkan Bumi dari kepunahan.'],
            ['The Super Mario Galaxy Movie', 'Animation, Adventure', '100', 'SU', 'Aaron Horvath', 'now_showing', '2026-04-03', 'Mario dan Luigi berpetualang melintasi galaksi penuh rintangan untuk menghentikan rencana baru Bowser.'],
            ['Mortal Kombat II', 'Action, Fantasy', '115', '18+', 'Simon McQuoid', 'now_showing', '2026-05-08', 'Para petarung Earthrealm kembali bertarung dalam turnamen mematikan melawan kekuatan Outworld.'],
            ['Michael', 'Drama, Music', '145', '13+', 'Antoine Fuqua', 'now_showing', '2026-04-24', 'Kisah perjalanan hidup dan karier legendaris Michael Jackson dari panggung kecil hingga ikon musik dunia.'],
            ['Minions 3', 'Animation, Comedy', '95', 'SU', 'Pierre Coffin', 'now_showing', '2026-07-01', 'Para Minion kembali dalam kekacauan kocak terbaru saat mencoba membantu misi rahasia Gru.'],
            ['Moana', 'Adventure, Family', '112', 'SU', 'Thomas Kail', 'now_showing', '2026-07-10', 'Moana berlayar melintasi lautan luas untuk menyatukan kembali suku-suku Polinesia.'],
            ['The Devil Wears Prada 2', 'Comedy, Drama', '115', '13+', 'David Frankel', 'now_showing', '2026-05-01', 'Miranda Priestly menghadapi perubahan besar dunia majalah mode modern bersama mantan asistennya.'],
            ['Masters of the Universe', 'Action, Fantasy', '125', '13+', 'Travis Knight', 'now_showing', '2026-06-05', 'Pangeran Adam kembali ke Eternia untuk membangkitkan kekuatan pedang legendaris sebagai He-Man.'],
            ['28 Years Later: The Bone Temple', 'Horror, Thriller', '115', '18+', 'Nia DaCosta', 'now_showing', '2026-01-16', 'Penyintas wabah rage virus menghadapi ancaman sekte misterius di reruntuhan Inggris.'],
            ['Siksa Kubur', 'Horror, Drama', '117', '18+', 'Joko Anwar', 'now_showing', '2026-02-14', 'Seorang wanita yang tidak percaya agama bertekad membuktikan kebenaran siksa kubur dengan masuk ke liang lahat.'],
            ['Agak Laen', 'Comedy, Horror', '119', '13+', 'Muhadkly Acho', 'now_showing', '2026-03-01', 'Empat sekawan penjaga rumah hantu pasar malam panik ketika wahana mereka mendadak menelan korban jiwa.'],
            ['Jumbo', 'Animation, Family', '102', 'SU', 'Ryan Adriandhy', 'now_showing', '2026-03-31', 'Don berusaha membuktikan diri melalui pertunjukan buku dongeng peninggalan orang tuanya bersama sahabat barunya.'],
            ['Pabrik Gula', 'Horror, Thriller', '132', '18+', 'Awi Suryadi', 'now_showing', '2026-04-10', 'Para buruh musiman di pabrik gula tua diteror makhluk penghuni kerajaan demit setelah melanggar aturan jam malam.'],
            ['Komang', 'Drama, Romance', '107', '13+', 'Naya Anindita', 'now_showing', '2026-04-18', 'Kisah cinta tulus antara Ode dan Ade yang harus melewati berbagai ujian perbedaan serta jarak.'],
            ['Qodrat 2', 'Horror, Action', '115', '16+', 'Charles Gozali', 'now_showing', '2026-05-15', 'Ustaz Qodrat melanjutkan perjalanan mencari istrinya di tengah teror iblis yang mengincar pabrik tua.'],
            ['Pengepungan di Bukit Duri', 'Action, Thriller', '118', '18+', 'Joko Anwar', 'now_showing', '2026-06-12', 'Seorang guru pengganti terjebak di sekolah penuh kekerasan saat kerusuhan besar pecah di kota.'],
            ['Sore: Istri dari Masa Depan', 'Drama, Romance', '119', '13+', 'Yandy Laurens', 'now_showing', '2026-07-17', 'Seorang wanita dari masa depan datang untuk mengubah kebiasaan hidup pria yang dicintainya sebelum terlambat.'],
            ['1 Kakak 7 Ponakan', 'Drama, Family', '131', '13+', 'Yandy Laurens', 'now_showing', '2026-08-07', 'Moko harus mengorbankan mimpinya sebagai arsitek demi merawat tujuh keponakannya setelah kakaknya tiada.'],
            ['Perayaan Mati Rasa', 'Drama', '125', '13+', 'Umay Shahab', 'now_showing', '2026-08-21', 'Ian berjuang mengejar mimpi bermusik di tengah tekanan keluarga hingga sebuah tragedi mengubah hidupnya.'],
            ['3726 MDPL', 'Adventure, Drama, Romance', '94', '13+', 'Fajar Bustomi', 'now_showing', '2026-12-03', 'Di jalur pendakian Gunung Rinjani setinggi 3.726 mdpl, Rangga akhirnya mengungkapkan perasaannya kepada Andini yang masih bimbang oleh kenangan masa lalu.'],
            ['You Can See Everything', 'Drama, Mystery', '114', '13+', 'TMDB Feature', 'now_showing', '2026-10-16', 'Sebuah kisah misteri emosional tentang rahasia yang terungkap di balik penglihatan yang tak biasa.'],
            ['Ghost Soldier', 'Action, Thriller', '118', '16+', 'TMDB Feature', 'now_showing', '2026-11-04', 'Mantan prajurit elit kembali ke medan operasi rahasia untuk membongkar pengkhianatan di dalam satuannya.'],
            ['Wildwood', 'Animation, Adventure, Fantasy', '108', 'SU', 'Travis Knight', 'now_showing', '2026-10-22', 'Prue McKeel memasuki hutan terlarang penuh sihir di pinggiran Portland demi menyelamatkan adiknya yang diculik kawanan gagak.'],
            ['The Cat in the Hat', 'Animation, Comedy, Family', '96', 'SU', 'Alessandro Carloni', 'now_showing', '2026-10-31', 'Kucing bertopi ikonik kembali membawa kekacauan penuh imajinasi bagi dua bersaudara di hari hujan.'],
            ['I Play Rocky', 'Drama, Sport', '126', '13+', 'Peter Farrelly', 'now_showing', '2026-11-06', 'Kisah nyata perjuangan aktor muda yang bertekad membintangi naskah film tinju tulisannya sendiri.'],
            ['Between 2 Families', 'Drama, Comedy', '110', '13+', 'TMDB Feature', 'now_showing', '2026-12-03', 'Dua keluarga dengan latar belakang berbeda harus tinggal bersama dan menghadapi konflik lucu penuh kehangatan.'],
            ['The Hunger Games: Sunrise on the Reaping', 'Action, Adventure, Sci-Fi', '142', '13+', 'Francis Lawrence', 'now_showing', '2026-11-18', 'Kisah Haymitch Abernathy muda saat terpilih mengikuti Hunger Games ke-50 yang penuh intrik mematikan.'],
            ['Street Fighter', 'Action, Adventure', '115', '13+', 'Kitao Sakurai', 'now_showing', '2026-10-13', 'Para petarung terbaik dunia berkumpul dalam turnamen bela diri paling berbahaya untuk menghentikan Shadaloo.'],
            ['Resident Evil', 'Horror, Action, Sci-Fi', '112', '18+', 'Zach Cregger', 'now_showing', '2026-09-16', 'Wabah biologis mematikan kembali mengancam kota yang terisolasi dengan teror mutasi mengerikan.'],
            ['Violent Night 2', 'Action, Comedy, Thriller', '114', '18+', 'Tommy Wirkola', 'now_showing', '2026-12-02', 'Santa Claus kembali beraksi melawan sindikat bersenjata demi menyelamatkan malam Natal sebuah keluarga.'],
            ['The Man with the Bag', 'Action, Comedy', '108', '13+', 'Adam Shankman', 'now_showing', '2026-12-02', 'Ketika tas ajaib Santa dicuri, ia merekrut mantan pencuri ulung untuk misi penyelamatan penuh aksi.'],
            ['Whalefall', 'Thriller, Drama', '105', '13+', 'Brian Duffield', 'now_showing', '2026-10-14', 'Seorang penyelam harus bertahan hidup setelah tertelan paus sperma di kedalaman laut yang gelap.'],
            ['Heart of the Beast', 'Action, Adventure, Thriller', '116', '13+', 'David Ayer', 'now_showing', '2026-09-23', 'Mantan tentara dan anjing pelacaknya berjuang bertahan hidup di belantara Alaska setelah pesawat jatuh.'],
            ['Hexed', 'Animation, Adventure, Family', '98', 'SU', 'Josie Trinidad', 'now_showing', '2026-11-25', 'Remaja canggung dan ibunya menemukan kekuatan sihir tersembunyi yang membawa mereka ke dunia magis.'],
            ['Obsession', 'Horror, Thriller', '102', '18+', 'Curry Barker', 'now_showing', '2026-05-13', 'Harapan seorang pria untuk mendapatkan cinta berujung teror obsesi supranatural yang mengancam nyawanya.'],
            ['Focker In-Law', 'Comedy', '106', '13+', 'John Hamburg', 'now_showing', '2026-11-21', 'Pertemuan keluarga Focker kembali memicu kekacauan kocak menjelang pernikahan generasi berikutnya.'],
            ['Way of the Warrior Kid', 'Drama, Family', '109', 'SU', 'McG', 'now_showing', '2026-11-24', 'Seorang anak pemalu belajar keberanian dan disiplin hidup dari pamannya selama musim panas.'],
            ['Other Mommy', 'Horror', '104', '18+', 'Rob Savage', 'now_showing', '2026-10-07', 'Keluarga muda diteror entitas misterius yang meniru sosok ibu di rumah baru mereka.'],
            ['The Gallerist', 'Comedy, Thriller', '112', '16+', 'Cathy Yan', 'now_showing', '2026-12-04', 'Kurator seni nekat menjual karya kontroversial di Art Basel Miami yang memicu rangkaian insiden tak terduga.'],
            ['Ebenezer', 'Drama, Fantasy', '118', '13+', 'Ti West', 'now_showing', '2026-11-11', 'Adaptasi kelam kisah klasik Natal tentang seorang pria kikir yang dihantui masa lalu dan masa depannya.'],
            ['In a Holidaze', 'Comedy, Romance', '103', '13+', 'TMDB Feature', 'now_showing', '2026-12-02', 'Mae terjebak dalam pengulangan waktu liburan Natal hingga ia berani mengejar cinta sejatinya.'],
            ['Guarding Stars', 'Action, Comedy', '110', '13+', 'TMDB Feature', 'now_showing', '2026-11-18', 'Pengawal profesional ditugaskan melindungi bintang pop terkenal di tengah ancaman sabotase tur dunia.'],
            ['Hope', 'Drama, Sci-Fi, Thriller', '134', '16+', 'Na Hong-jin', 'now_showing', '2026-07-15', 'Warga kota pelabuhan terpencil harus bersatu menghadapi penemuan misterius di luar batas kota.'],
            ['Steps', 'Animation, Comedy, Family', '96', 'SU', 'Alyce Tzue', 'now_showing', '2026-11-20', 'Dua saudari tiri Cinderella yang tak terduga memulai petualangan kocak mengubah takdir mereka sendiri.'],
            ['Ramayana: Rise of a Legend', 'Action, Adventure, Fantasy', '155', '13+', 'Nitesh Tiwari', 'now_showing', '2026-11-05', 'Kisah epik perjalanan Rama menghadapi ujian kehormatan, kesetiaan, dan pertempuran melawan kekuatan gelap.'],
            ['Inside Out 3', 'Animation', '102', 'SU', 'Pete Docter', 'coming_soon', '2026-12-18', 'Emosi-emosi di kepala Riley kembali menghadapi fase kehidupan baru yang penuh warna.'],
            ['The Conjuring 4', 'Horror', '120', '16+', 'James Wan', 'coming_soon', '2026-12-20', 'Ed dan Lorraine Warren menangani kasus supranatural paling kelam dalam sejarah mereka.'],
            ['The Odyssey', 'Drama, Adventure', '165', '13+', 'Christopher Nolan', 'coming_soon', '2026-12-22', 'Kisah epik perjalanan pulang Odysseus melintasi lautan penuh rintangan setelah Perang Troya.'],
            ['Shrek 5', 'Animation, Comedy', '100', 'SU', 'Walt Dohrn', 'coming_soon', '2026-12-25', 'Shrek, Donkey, dan Fiona kembali dalam petualangan kocak terbaru di Kerajaan Far Far Away.'],
            ['Dune: Messiah', 'Sci-Fi, Drama', '160', '13+', 'Denis Villeneuve', 'coming_soon', '2026-12-30', 'Kelanjutan kisah Kaisar Paul Atreides menghadapi intrik politik dan ramalan masa depan semesta.'],
            ['Godzilla Minus Zero', 'Action, Sci-Fi, Thriller', '128', '13+', 'Takashi Yamazaki', 'coming_soon', '2027-01-15', 'Ancaman monster raksasa kembali bangkit dan memaksa umat manusia menghadapi kehancuran baru.'],
            ['Clayface', 'Horror, Thriller, Sci-Fi', '114', '16+', 'James Watkins', 'coming_soon', '2027-01-22', 'Seorang aktor yang putus asa mengalami transformasi mengerikan setelah menggunakan formula eksperimental.'],
            ['Fjord', 'Drama', '115', '13+', 'Cristian Mungiu', 'coming_soon', '2027-01-28', 'Drama keluarga lintas budaya di pesisir Norwegia yang menguji batas kepercayaan dan kasih sayang.'],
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
