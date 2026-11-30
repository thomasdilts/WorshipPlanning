<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Messages already sent by an automatic message are found from its delivery record: same service and
     * template, created while that delivery was being sent.
     */
    public function up(): void
    {
        Schema::table('event_messages', function (Blueprint $table) {
            $table->boolean('sent_automatically')->default(false)->after('created_by_user_id');
        });

        $deliveries = DB::table('automatic_message_deliveries')
            ->join('automatic_messages', 'automatic_messages.id', '=', 'automatic_message_deliveries.automatic_message_id')
            ->whereNotNull('automatic_messages.message_template_id')
            ->get([
                'automatic_message_deliveries.event_id',
                'automatic_message_deliveries.created_at',
                'automatic_message_deliveries.updated_at',
                'automatic_messages.message_template_id',
            ]);

        foreach ($deliveries as $delivery) {
            $from = CarbonImmutable::parse($delivery->created_at)->subMinute();
            $to = CarbonImmutable::parse($delivery->updated_at ?? $delivery->created_at)->addMinute();

            DB::table('event_messages')
                ->where('event_id', $delivery->event_id)
                ->where('message_template_id', $delivery->message_template_id)
                ->whereBetween('created_at', [$from, $to])
                ->update(['sent_automatically' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('event_messages', function (Blueprint $table) {
            $table->dropColumn('sent_automatically');
        });
    }
};
