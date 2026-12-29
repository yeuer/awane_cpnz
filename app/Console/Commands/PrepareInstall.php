<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Encryption\Encrypter;
use Dotenv\Dotenv;
class PrepareInstall extends Command {
    protected $signature='cpnz:prepare-install';
    protected $description='Validasi database dan APP_KEY tanpa mereset data';
    public function handle(): int {
        if(config('database.default')!=='mysql'||config('database.connections.mysql.database')!=='awane_cpnz'){
            $this->error('Installer hanya boleh menuju koneksi mysql dan database awane_cpnz. Periksa .env.');return self::FAILURE;
        }
        try{DB::connection()->getPdo();$db=DB::selectOne('SELECT DATABASE() AS db')->db;if($db!=='awane_cpnz')throw new \RuntimeException('wrong db');}
        catch(\Throwable $e){$this->error('Koneksi database gagal atau nama database salah. Pastikan MySQL berjalan, database awane_cpnz tersedia dan DB_HOST/PORT/USERNAME/PASSWORD benar.');return self::FAILURE;}
        $this->info('Koneksi database awane_cpnz berhasil.');
        $envPath=base_path('.env');if(!is_file($envPath)){$this->error('.env tidak ditemukan.');return self::FAILURE;}
        try{$values=Dotenv::parse(file_get_contents($envPath));}catch(\Throwable $e){$this->error('Format .env tidak valid.');return self::FAILURE;}
        $fileKey=$values['APP_KEY']??'';$runtimeKey=config('app.key');
        if(trim($fileKey)!==''||!empty($runtimeKey)){
            try{$key=$runtimeKey?:$fileKey;$raw=str_starts_with($key,'base64:')?base64_decode(substr($key,7),true):$key;if($raw===false||!Encrypter::supported($raw,config('app.cipher')))throw new \RuntimeException();}
            catch(\Throwable){$this->error('APP_KEY sudah terisi namun tidak valid. Tidak diubah. Pulihkan key yang benar.');return self::FAILURE;}
            $this->info('APP_KEY sudah tersedia; tidak diubah.');return self::SUCCESS;
        }
        if(!array_key_exists('APP_KEY',$values))file_put_contents($envPath,PHP_EOL.'APP_KEY='.PHP_EOL,FILE_APPEND|LOCK_EX);
        // Preserve existing key of an installed DB even if .env was lost.
        if(\Illuminate\Support\Facades\Schema::hasTable('users')&&DB::table('users')->exists()){$this->error('Database sudah berisi pengguna tetapi APP_KEY kosong. Pulihkan .env lama sebelum melanjutkan.');return self::FAILURE;}
        return $this->call('key:generate',['--force'=>true]);
    }
}
