<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class YotaIdGenerator
{
    public function next(): string
    {
        $seq = DB::table('yota_id_sequences')->insertGetId([
            'created_at' => now(),
        ]);

        return sprintf('YT-%06d', $seq);
    }
}
