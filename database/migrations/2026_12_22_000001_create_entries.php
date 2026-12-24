<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $t) {
            $t->id();
            $t->string('topic');
            $t->string('slug')->unique();
            foreach (['id', 'en'] as $lang) {
                $t->string('title_'.$lang)->nullable();
                $t->longText('body_'.$lang)->nullable();
            }
            $t->string('cover')->default('7');
            $t->string('journal')->nullable();
            $t->string('link', 1000)->nullable();
            $t->boolean('sample')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });
        $samples = json_decode(file_get_contents(database_path('seeders/articles.json')), true);
        foreach ($samples as $i => [$a,$b,$c,$d]) {
            DB::table('entries')->insert(['title_id' => $a, 'title_en' => $b, 'body_id' => $c, 'body_en' => $d,
                'topic' => ['game', 'tech', 'music'][$i], 'cover' => 7 + $i, 'slug' => Str::slug($a), 'sample' => true,
                'created_at' => now(), 'updated_at' => now(), 'published_at' => now()->subDays($i)]);
        }
        foreach ([
            'home' => ['Halo, saya', 'Hi, I’m', 'Saya dosen pemasaran yang menulis tentang teknologi, budaya pop, dan cara kita mengambil keputusan.', 'I teach marketing and write about technology, pop culture, and how we make decisions.'],
            'about' => ['Tentang saya', 'About me', 'Saya Ridho Achmad, dosen pemasaran. Di sini saya menulis tentang pilihan kita sehari-hari, dari game yang kita tunggu sampai musik yang kita dengar.', 'I’m Ridho Achmad, a marketing lecturer. I write about everyday choices, from the games we look forward to to the music we listen to.'],
            'now' => ['Kini', 'Now', 'Yang sedang saya pikirkan', 'On my mind'],
            'research' => ['Riset dan publikasi', 'Research and publications', 'Saya tertarik pada cara teknologi dan budaya populer memengaruhi pilihan konsumen.', 'I’m interested in how technology and popular culture shape consumer choices.'],
        ] as $slug => [$a,$b,$c,$d]) {
            DB::table('entries')->insert(['topic' => 'page', 'slug' => $slug, 'title_id' => $a, 'title_en' => $b, 'body_id' => $c, 'body_en' => $d, 'created_at' => now(), 'updated_at' => now(), 'published_at' => now()]);
        }
        DB::table('entries')->insert(['slug' => 'selera', 'topic' => 'notes', 'title_id' => 'Soal selera', 'title_en' => 'A matter of taste', 'body_id' => 'Kalau sebuah lagu selalu muncul di daftar rekomendasi, kapan kita mulai menganggapnya sebagai selera sendiri?', 'body_en' => 'When a song keeps appearing in our recommendations, when do we start calling it our own taste?', 'sample' => true, 'created_at' => now(), 'updated_at' => now(), 'published_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};
