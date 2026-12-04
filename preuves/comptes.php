<?php
// Comptes jetables du test local ; aucun mot de passe n'est affiché ni versionné.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (['user'=>'USER','admin'=>'ADMIN'] as $name=>$roleName) {
    $user=App\Models\User::create(['name'=>'Démonstration '.$roleName,'email'=>$name.'@example.test','password'=>getenv('CAPTURE_PASSWORD')]);
    $role=App\Models\Role::firstOrCreate(['name'=>$roleName]);
    $user->roles()->attach($role);
    App\Models\Client::create(['user_id'=>$user->id,'first_name'=>'Démonstration','last_name'=>$roleName,'email'=>$name.'@example.test']);
}
