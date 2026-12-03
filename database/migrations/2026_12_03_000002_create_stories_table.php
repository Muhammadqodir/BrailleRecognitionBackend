<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| "Stories and updates" on the home page, managed in the dashboard (Stories).
| title holds one string per site language (config('site.locales')); English
| is required and stands in for any language left empty. image is a path on
| this site (/storage/stories/... for uploads) or a full URL; with no image the
| card shows `source` on the brand gradient instead.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('url', 1024)->nullable();
            $table->string('image', 1024)->nullable();
            $table->string('source', 80)->nullable();
            $table->date('published_on')->index();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // The four stories the home page showed before they moved here.
        $titles = array (
          1 => 
          array (
            'en' => 'We are in the final of the President Tech Awards',
            'es' => 'Somos finalistas de los President Tech Awards',
            'fr' => 'Nous sommes finalistes des President Tech Awards',
            'pt' => 'Estamos na final do President Tech Awards',
            'de' => 'Wir sind im Finale der President Tech Awards',
            'it' => 'Siamo in finale ai President Tech Awards',
            'pl' => 'Jesteśmy w finale President Tech Awards',
            'ru' => 'Мы в финале President Tech Awards',
          ),
          2 => 
          array (
            'en' => 'We won a grant from Yandex for 6 million tenge',
            'es' => 'Ganamos una subvención de Yandex de 6 millones de tenges',
            'fr' => 'Nous avons obtenu une subvention de Yandex de 6 millions de tenges',
            'pt' => 'Ganhamos uma bolsa da Yandex de 6 milhões de tenges',
            'de' => 'Wir haben ein Yandex-Stipendium über 6 Millionen Tenge gewonnen',
            'it' => 'Abbiamo vinto un contributo Yandex di 6 milioni di tenge',
            'pl' => 'Zdobyliśmy grant Yandex na 6 milionów tenge',
            'ru' => 'Мы выиграли грант Яндекса на 6 миллионов тенге',
          ),
          3 => 
          array (
            'en' => 'mGovAward finalists determined',
            'es' => 'Anunciados los finalistas de mGovAward',
            'fr' => 'Les finalistes du mGovAward sont connus',
            'pt' => 'Definidos os finalistas do mGovAward',
            'de' => 'Finalisten des mGovAward stehen fest',
            'it' => 'Annunciati i finalisti del mGovAward',
            'pl' => 'Znamy finalistów mGovAward',
            'ru' => 'Определены финалисты mGovAward',
          ),
          4 => 
          array (
            'en' => 'We are in the final of HSE Fest 2021',
            'es' => 'Somos finalistas de HSE Fest 2021',
            'fr' => 'Nous sommes en finale du HSE Fest 2021',
            'pt' => 'Estamos na final do HSE Fest 2021',
            'de' => 'Wir sind im Finale des HSE Fest 2021',
            'it' => 'Siamo in finale all’HSE Fest 2021',
            'pl' => 'Jesteśmy w finale HSE Fest 2021',
            'ru' => 'Мы в финале HSE Fest 2021',
          ),
        );
        $rows = [
            [1, '2024-10-04', 'https://awards.gov.uz/news/22/show', null, 'President Tech Awards'],
            [2, '2023-02-03', 'https://astanahub.com/ru/article/astana-hub-battle-bitva-tekhnologicheskikh-startapov-vpervye-sostoialas-v-almaty', '/landing/stories/astana-hub.jpg', 'Astana Hub'],
            [3, '2022-05-20', 'https://alfocus.uz/post/nash-proekt-braille-recognition-byl-vybran-v-final-prestizhnoy-premii-mgovawards', '/landing/stories/mgovaward.jpg', 'mGovAward'],
            [4, '2021-03-10', 'https://fest.hse.ru/top50', '/landing/stories/hse-fest.jpg', 'HSE Fest'],
        ];
        $now = now();
        foreach ($rows as [$i, $date, $url, $image, $source]) {
            DB::table('stories')->insert([
                'title' => json_encode($titles[$i], JSON_UNESCAPED_UNICODE),
                'url' => $url,
                'image' => $image,
                'source' => $source,
                'published_on' => $date,
                'is_published' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
