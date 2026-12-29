<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Hash,DB};
use Laravel\Socialite\Facades\Socialite;
use App\Services\Activity;
class AuthController {
    public function loginForm(){return view('auth.login',['google'=>$this->googleReady()]);}
    public function registerForm(){return view('auth.register');}
    private function googleReady(): bool {return (bool)(config('services.google.client_id')&&config('services.google.client_secret')&&config('services.google.redirect'));}
    public function login(Request $r){
        $d=$r->validate(['email'=>'required|email','password'=>'required|string|max:72']);$d['email']=strtolower(trim($d['email']));
        if(!Auth::attempt($d+['active'=>true],$r->boolean('remember')))return back()->withErrors(['email'=>'Email atau password tidak sesuai, atau akun tidak aktif.'])->onlyInput('email');
        $r->session()->regenerate();$this->seen();return redirect()->intended(route('dashboard'));
    }
    public function register(Request $r){
        $r->merge(['email'=>strtolower(trim((string)$r->input('email')))]);
        $d=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:8|max:72|confirmed']);
        $u=User::create($d);Auth::login($u);$r->session()->regenerate();$this->seen();Activity::log('Registrasi peserta');return redirect()->route('dashboard');
    }
    public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('login');}
    private function seen(){auth()->user()->forceFill(['last_seen_at'=>now()])->save();}
    public function google(){abort_unless($this->googleReady(),404);return Socialite::driver('google')->redirect();}
    public function googleCallback(Request $r){
        abort_unless($this->googleReady(),404);
        try{$g=Socialite::driver('google')->user();}catch(\Throwable $e){return redirect()->route('login')->withErrors(['email'=>'Login Google tidak berhasil. Coba lagi.']);}
        $email=strtolower((string)$g->getEmail());$id=(string)$g->getId();
        if(!$id||!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($g->user['email_verified']??$g->user['verified_email']??false,[true,'true',1],true))return redirect()->route('login')->withErrors(['email'=>'Email Google belum terverifikasi.']);
        $u=User::where('google_id',$id)->first();
        if(!$u){
            // Never automatically link a Google identity to an existing password account.
            if(User::where('email',$email)->exists())return redirect()->route('login')->withErrors(['email'=>'Email sudah terdaftar. Masuk menggunakan password.']);
            try{$u=User::create(['name'=>mb_substr($g->getName()?:$email,0,120),'email'=>$email,'google_id'=>$id]);}catch(\Illuminate\Database\QueryException $e){return redirect()->route('login')->withErrors(['email'=>'Akun belum dapat dibuat.']);}
        }
        if(!$u->active||$u->role==='admin')return redirect()->route('login')->withErrors(['email'=>'Akun ini tidak dapat masuk melalui Google.']);
        Auth::login($u);$r->session()->regenerate();$this->seen();return redirect()->route('dashboard');
    }
    public function profile(){return view('profile');}
    public function updateProfile(Request $r){
        $d=$r->validate(['name'=>'required|string|max:120','current_password'=>'nullable|string|max:72','password'=>'nullable|string|min:8|max:72|confirmed']);
        $u=$r->user();$u->name=$d['name'];
        if(!empty($d['password'])){if(!$u->password||!Hash::check($d['current_password']??'',$u->password))return back()->withErrors(['current_password'=>'Password saat ini tidak sesuai.']);$u->password=$d['password'];}
        $u->save();return back()->with('status','Profil diperbarui.');
    }
}
