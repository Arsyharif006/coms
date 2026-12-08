<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Role; use App\Models\Permission; use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder {
    public function run(): void {
        $perms = [
            ['movies.view','movies'],['movies.create','movies'],['movies.edit','movies'],['movies.delete','movies'],
            ['tickets.sell','ticketing'],['tickets.view','ticketing'],
            ['assets.view','asset'],['assets.manage','asset'],
            ['inventory.view','inventory'],['inventory.manage','inventory'],
            ['maintenance.view','maintenance'],['maintenance.manage','maintenance'],['maintenance.execute','maintenance'],
            ['employees.view','employee'],['employees.manage','employee'],
            ['reports.view','reports'],
        ];
        foreach($perms as $p) Permission::firstOrCreate(['name'=>$p[0]],['group'=>$p[1]]);

        $admin = Role::firstOrCreate(['name'=>'admin'],['display_name'=>'Administrator']);
        $admin->permissions()->sync(Permission::all()->pluck('id'));

        $ticketing = Role::firstOrCreate(['name'=>'ticketing_staff'],['display_name'=>'Ticketing Staff']);
        $ticketing->permissions()->sync(Permission::whereIn('name',['movies.view','tickets.sell','tickets.view'])->pluck('id'));

        $supervisor = Role::firstOrCreate(['name'=>'supervisor'],['display_name'=>'Supervisor']);
        $supervisor->permissions()->sync(Permission::whereIn('name',['tickets.view','reports.view','assets.view','maintenance.view'])->pluck('id'));

        $maint = Role::firstOrCreate(['name'=>'maintenance_staff'],['display_name'=>'Maintenance Staff']);
        $maint->permissions()->sync(Permission::whereIn('name',['maintenance.view','maintenance.execute'])->pluck('id'));

        // Users
        $u1 = User::firstOrCreate(['email'=>'admin@cinema.local'],['name'=>'System Admin','password'=>Hash::make('password'),'is_active'=>true]);
        $u1->roles()->sync([$admin->id]);
        $u2 = User::firstOrCreate(['email'=>'ticketing@cinema.local'],['name'=>'Ticketing Staff','password'=>Hash::make('password'),'is_active'=>true]);
        $u2->roles()->sync([$ticketing->id]);

        // Akun demo untuk setiap role
        $u3 = User::firstOrCreate(['email'=>'supervisor@cinema.local'],['name'=>'Shift Supervisor','password'=>Hash::make('password'),'is_active'=>true]);
        $u3->roles()->sync([$supervisor->id]);
        $u4 = User::firstOrCreate(['email'=>'maintenance@cinema.local'],['name'=>'Maintenance Staff','password'=>Hash::make('password'),'is_active'=>true]);
        $u4->roles()->sync([$maint->id]);
        $inventory = Role::firstOrCreate(['name'=>'inventory_staff'],['display_name'=>'Inventory Staff']);
        $inventory->permissions()->sync(Permission::whereIn('name',['inventory.view','inventory.manage'])->pluck('id'));
        $u5 = User::firstOrCreate(['email'=>'inventory@cinema.local'],['name'=>'Inventory Staff','password'=>Hash::make('password'),'is_active'=>true]);
        $u5->roles()->sync([$inventory->id]);
    }
}