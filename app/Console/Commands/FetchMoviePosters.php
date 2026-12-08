<?php

namespace App\Console\Commands;

use App\Models\Movie;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FetchMoviePosters extends Command
{
    protected $signature = 'movies:fetch-posters {--force : Overwrite existing poster values}';
    protected $description = 'Fetch movie poster URLs from TMDB API and save them to the movies table';

    private const TMDB_API_KEY = '8b6e9b0f80c1340d69cab7c761dadf27';
    private const TMDB_BASE_URL = 'https://api.themoviedb.org/3';
    private const TMDB_POSTER_BASE = 'https://image.tmdb.org/t/p/w500';

    public function handle(): int
    {
        $movies = Movie::all();
        if ($movies->isEmpty()) {
            $this->info('No movies found in database.');
            return self::SUCCESS;
        }

        // Pre-fetch popular/now_playing as fallback pool
        $fallbackPool = [];
        try {
            $np = Http::timeout(10)->get(self::TMDB_BASE_URL . '/movie/now_playing', [
                'api_key' => self::TMDB_API_KEY,
            ]);
            if ($np->ok()) {
                $fallbackPool = collect($np->json('results', []))
                    ->filter(fn ($r) => !empty($r['poster_path']))
                    ->values()
                    ->all();
            }
        } catch (\Throwable $e) {
            $this->warn('Could not pre-fetch now_playing fallback: ' . $e->getMessage());
        }

        $updated = 0;
        $fallbackIdx = 0;

        foreach ($movies as $movie) {
            if (!$this->option('force') && !empty($movie->poster)) {
                $this->line("Skipping [{$movie->title}] (already has poster).");
                continue;
            }

            $posterPath = $this->searchPosterPath($movie->title);

            if (!$posterPath && str_contains($movie->title, ':')) {
                $shortTitle = trim(explode(':', $movie->title)[0]);
                $posterPath = $this->searchPosterPath($shortTitle);
            }

            if (!$posterPath && preg_match('/^([A-Za-z\s]+)/', $movie->title, $m)) {
                $words = array_slice(explode(' ', trim($m[1])), 0, 2);
                if (count($words) > 0) {
                    $posterPath = $this->searchPosterPath(implode(' ', $words));
                }
            }

            if (!$posterPath && count($fallbackPool) > 0) {
                $posterPath = $fallbackPool[$fallbackIdx % count($fallbackPool)]['poster_path'] ?? null;
                $fallbackIdx++;
            }

            if ($posterPath) {
                $url = self::TMDB_POSTER_BASE . $posterPath;
                $movie->update(['poster' => $url]);
                $updated++;
                $this->info("Updated [{$movie->title}] -> {$url}");
            } else {
                $this->warn("No poster found for [{$movie->title}].");
            }
        }

        $this->info("Done! Updated {$updated} movie(s).");
        return self::SUCCESS;
    }

    private function searchPosterPath(string $query): ?string
    {
        $clean = trim(preg_replace('/\s*\([^)]*\)\s*/', ' ', $query));
        if ($clean === '') {
            return null;
        }

        try {
            $res = Http::timeout(10)->get(self::TMDB_BASE_URL . '/search/movie', [
                'api_key' => self::TMDB_API_KEY,
                'query' => $clean,
            ]);

            if ($res->ok()) {
                $results = $res->json('results', []);
                foreach ($results as $item) {
                    if (!empty($item['poster_path'])) {
                        return $item['poster_path'];
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore transient error and allow fallback
        }

        return null;
    }
}
