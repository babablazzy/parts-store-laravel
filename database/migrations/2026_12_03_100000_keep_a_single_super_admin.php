<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The store now has one administrator. Former staff roles (product,
     * inventory and support managers) become ordinary customer accounts;
     * if several Super Admins exist, only the earliest keeps the role.
     */
    public function up(): void
    {
        DB::table('users')->whereNotNull('role')->where('role', '!=', 'super_admin')->update(['role' => null]);

        $keep = DB::table('users')->where('role', 'super_admin')->orderBy('id')->value('id');

        if ($keep !== null) {
            DB::table('users')->where('role', 'super_admin')->where('id', '!=', $keep)->update(['role' => null]);
        }
    }

    /**
     * Former roles cannot be restored; nothing to undo.
     */
    public function down(): void {}
};
