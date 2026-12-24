<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/portfolio.json'), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($data): void {
            // Only replace the untouched demo installed by the initial migration.
            if (DB::table('site_settings')->exists() || DB::table('users')->exists()
                || Entry::count() !== 8 || Entry::where('sample', true)->count() !== 4
                || Entry::whereColumn('updated_at', '!=', 'created_at')->exists()) {
                $this->command?->warn('Existing site detected. Portfolio import skipped.');

                return;
            }

            Entry::where('sample', true)->update(['published_at' => null]);
            foreach ($data['entries'] as $entry) {
                Entry::updateOrCreate(['slug' => $entry['slug']], $entry + ['published_at' => now()]);
            }
            $ids = Entry::where('topic', 'research')->pluck('id', 'slug');
            $data['settings']['portfolio']['selected'] = array_map(
                fn (string $slug): int => $ids[$slug],
                $data['settings']['portfolio']['selected']
            );
            foreach ($data['settings'] as $area => $settings) {
                DB::table('site_settings')->insert([
                    'area' => $area,
                    'payload' => json_encode($settings, JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }
        });
    }
}
