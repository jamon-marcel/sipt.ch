<?php

use App\Models\Mailinglist;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterMailinglistsTableAddSource extends Migration
{
    /**
     * Run the migrations.
     *
     * Lists with a source are not subscribed to: their recipients are synced
     * from the active students or tutors whenever a mailing is sent.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mailinglists', function (Blueprint $table) {
            $table->string('source')->nullable()->after('footer_text');
        });

        Mailinglist::create([
            'short_description' => 'Studierende',
            'description' => 'Alle aktiven Studierenden',
            'order' => 10,
            'public' => 0,
            'footer_text' => 'Sie erhalten diese E-Mail, weil Sie am SIPT studieren.',
            'source' => Mailinglist::SOURCE_STUDENTS,
        ]);

        Mailinglist::create([
            'short_description' => 'Dozierende',
            'description' => 'Alle aktiven Dozierenden',
            'order' => 11,
            'public' => 0,
            'footer_text' => 'Sie erhalten diese E-Mail, weil Sie am SIPT unterrichten.',
            'source' => Mailinglist::SOURCE_TUTORS,
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * The lists are kept (queued mailings and their history point to them),
     * only the source column is removed.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mailinglists', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
}
