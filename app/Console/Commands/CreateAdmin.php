<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
class CreateAdmin extends Command {
    protected $signature='cpnz:admin {--if-missing : Lewati jika admin aktif sudah ada}';
    protected $description='Buat admin Awane dengan kata sandi interaktif';
    public function handle(): int {
        if($this->option('if-missing')&&User::where('role','admin')->where('active',true)->exists()){$this->info('Admin sudah tersedia.');return self::SUCCESS;}
        $name=$this->ask('Nama admin','Administrator');$email=strtolower(trim((string)$this->ask('Email admin')));$password=$this->secret('Password admin (min. 12 karakter)');
        $v=Validator::make(compact('name','email','password'),['name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|max:72']);
        if($v->fails()){$this->error($v->errors()->first());return self::FAILURE;}
        if($password!==$this->secret('Konfirmasi password admin')){$this->error('Konfirmasi password berbeda.');return self::FAILURE;}
        $u=new User(compact('name','email','password'));$u->role='admin';$u->active=true;$u->save();$this->info('Admin berhasil dibuat.');return self::SUCCESS;
    }
}
