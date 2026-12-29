"""Reproducible offline generator; no runtime Python needed for installation."""
from pathlib import Path
from collections import Counter
import json, random, itertools, math
from PIL import Image, ImageDraw, ImageFont

ROOT=Path(__file__).resolve().parents[1]
BANK=ROOT/'database/seeders/bank_2026'
OUT=BANK/'questions.json'
FIG=BANK/'figural'; FIG.mkdir(exist_ok=True)
rng=random.Random(6742026)
rows=[]
LETTERS='ABCDE'
def add(code,topic,sub,level,body,answer,wrong,explanation,weights=None,image=None):
    opts=[answer,*wrong]
    assert len(opts)==5 and len(set(x.strip().casefold() for x in opts))==5,(body,opts)
    ranking=list(weights or [5,0,0,0,0])
    order=list(range(5));rng.shuffle(order)
    row={'category':code,'topic':topic,'subtopic':sub,'difficulty':level,'body':body,'options':[opts[i] for i in order],'key':LETTERS[order.index(0)],'explanation':explanation}
    if code=='TKP':row['weights']=[ranking[i] for i in order]
    if image:row['image']=image
    rows.append(row)
def parse_text(name,code,sub_as_topic=False):
    topic=''
    for line in (BANK/name).read_text().splitlines():
        if line.startswith('# '):topic=line[2:];continue
        if not line.strip():continue
        level,body,correct,*rest=line.split('|')
        wrong=rest[:4];exp=rest[4]
        add(code,'Verbal' if code=='TIU' else topic,topic if code=='TIU' else '',level,body,correct,wrong,exp)
parse_text('twk.txt','TWK')
# 90 numerik: nine distinct families with ten parameterized, checked variants.
def number(topic,level,body,value,exp,unit='',deltas=None):
    def f(n):return (f'{n:,}'.replace(',','.') if isinstance(n,int) else str(n).replace('.',','))+unit
    if deltas is None:
        d=max(1,round(abs(value)*.08));deltas=[-d,d,-2*d,2*d]
    guesses=[]
    for d in deltas+[1,-1,3,-3,7,-7,11,-11]:
        n=value+d
        if n!=value and n>=0 and n not in guesses:guesses.append(n)
        if len(guesses)==4:break
    assert len(guesses)==4
    add('TIU','Numerik',topic,level,body,f(value),[f(n) for n in guesses],exp)
for i in range(10):
    a=5+i*2;b=12+i;c=3+i%4;d=7+3*i
    v=a*(b-c)+d
    number('Berhitung','mudah',f'Berapa hasil {a} × ({b} − {c}) + {d}?',v,f'Dahulukan operasi dalam kurung: {b} − {c} = {b-c}. Kemudian {a} × {b-c} = {a*(b-c)}; tambah {d} menghasilkan {v}.')
for i in range(10):
    base=200000+40000*i;p=[5,10,15,20,25,30,35,40,45,50][i]
    disc=base*p//100;v=base-disc
    number('Soal cerita','mudah',f'Sebuah perlengkapan kantor berharga Rp{base:,}. Harganya mendapat potongan {p}%. Berapa harga akhirnya dalam rupiah?'.replace(',','.'),v,f'Potongan = {p}% × {base:,} = {disc:,}. Harga akhir = {base:,} − {disc:,} = {v:,} rupiah.'.replace(',','.'),deltas=[-10000,10000,-20000,20000])
for i in range(10):
    a=2+i%3;b=3+i%4;c=4+i%5;k=7+i*2;total=(a+b+c)*k
    v=b*k
    number('Soal cerita','sedang',f'Persediaan alat tulis dibagikan ke unit A, B, dan C dengan rasio {a}:{b}:{c}. Total {total} unit. Berapa unit bagian B?',v,f'Total bagian = {a}+{b}+{c} = {a+b+c}. Satu bagian = {total} ÷ {a+b+c} = {k}; bagian B = {b} × {k} = {v}.',deltas=[-k,k,-2*k,2*k])
for i in range(10):
    mean=18+i*3;n=5+i%3;known=[mean-2*(j+1) for j in range(n-2)]+[mean+3];v=n*mean-sum(known)
    number('Berhitung','sedang',f'Rata-rata {n} bilangan adalah {mean}. Sebanyak {n-1} bilangan diketahui: '+', '.join(map(str,known))+'. Berapa bilangan terakhir?',v,f'Jumlah semua bilangan = {n} × {mean} = {n*mean}. Jumlah yang diketahui = {sum(known)}. Bilangan terakhir = {n*mean} − {sum(known)} = {v}.')
for i in range(10):
    w1=2+i%4;h1=3+i%5;r=4+i;w2=5+i%3;h2=2+i%4;k=w1*h1*r;v=w2*h2*r
    number('Soal cerita','sedang',f'{w1} petugas memeriksa {k} berkas dalam {h1} jam. Jika laju setiap petugas tetap sama, berapa berkas diperiksa {w2} petugas dalam {h2} jam?',v,f'Laju per petugas per jam = {k} ÷ ({w1} × {h1}) = {r}. Hasil baru = {w2} × {h2} × {r} = {v} berkas.')
for i in range(10):
    speed=36+i*6;minutes=30+i*10;v=speed*minutes//60
    assert speed*minutes%60==0
    number('Soal cerita','mudah',f'Kendaraan bergerak konstan {speed} km/jam selama {minutes} menit. Berapa kilometer jarak yang ditempuh?',v,f'Waktu = {minutes}/60 jam. Jarak = kecepatan × waktu = {speed} × {minutes}/60 = {v} km.',unit=' km')
for i in range(10):
    t=i%5;start=2+i
    if t==0:seq=[start+3*j for j in range(6)];ex='Selisih antarsuku tetap 3.'
    elif t==1:seq=[start*2**j for j in range(6)];ex='Setiap suku dikali 2.'
    elif t==2:seq=[start+j*(j+1) for j in range(6)];ex='Selisih berturut-turut 2, 4, 6, 8, dan 10.'
    elif t==3:
        seq=[start]
        for j in range(5):seq.append(seq[-1]*(2 if j%2==0 else 1)+(0 if j%2==0 else 5))
        ex='Pola operasi bergantian: dikali 2, lalu ditambah 5.'
    else:seq=[start+j*j for j in range(6)];ex='Selisih berturut-turut 1, 3, 5, 7, dan 9.'
    number('Deret angka','sedang' if t<2 else 'sulit','Tentukan suku berikutnya: '+', '.join(map(str,seq[:5]))+', ...',seq[5],ex+f' Suku berikutnya adalah {seq[5]}.')
for i in range(10):
    x=3+i;y=4+2*i
    if i%3==0:p=x*5;q=p-2
    elif i%3==1:q=y*3;p=q-3
    else:p=x*4;q=p
    exprP=f'{p*2} ÷ 2';exprQ=f'{q+7} − 7'
    a='P > Q' if p>q else 'P < Q' if p<q else 'P = Q'
    opts=['P > Q','P < Q','P = Q','P + Q = 0','P × Q = 0']
    add('TIU','Numerik','Perbandingan kuantitatif','sedang',f'P = {exprP}, Q = {exprQ}. Manakah pernyataan yang benar?',a,[o for o in opts if o!=a],f'P = {p}, Q = {q}. Karena kedua nilai positif dan {a}, pernyataan itu yang benar.')
word=[
 ('Sebuah bak berisi 48 liter, kemudian 3/8 isinya dipakai. Berapa liter tersisa?',30,'Volume terpakai = 3/8 × 48 = 18. Sisa = 48 − 18 = 30 liter.'),
 ('Harga beli sebuah barang Rp120.000. Jika dijual dengan laba 25% dari harga beli, berapa harga jual dalam rupiah?',150000,'Laba = 25% × 120.000 = 30.000. Harga jual = 150.000 rupiah.'),
 ('Sebuah kegiatan membutuhkan 7 kotak, masing-masing berisi 24 paket. Jika 16 paket rusak, berapa paket layak?',152,'Total 7 × 24 = 168; kurangi 16 menjadi 152.'),
 ('Dua pompa mengisi tangki masing-masing 12 dan 18 liter per menit. Berapa liter terisi bersama-sama selama 8 menit?',240,'Laju gabungan 12 + 18 = 30 L/menit; 30 × 8 = 240 L.'),
 ('Seorang pegawai menyisihkan 20% dari pendapatan Rp4.500.000. Berapa rupiah yang tidak disisihkan?',3600000,'Tabungan 900.000; sisa pendapatan = 4.500.000 − 900.000 = 3.600.000.'),
 ('Kapasitas rak adalah 96 buku. Sudah terisi 5/8 kapasitasnya. Berapa buku lagi dapat ditambahkan?',36,'Terisi 96 × 5/8 = 60. Sisa kapasitas 96 − 60 = 36.'),
 ('Nilai tiga tes adalah 72, 84 dan 90. Berapa nilai tes keempat agar rata-ratanya 82?',82,'Total target 4 × 82 = 328. Total tiga tes 246; nilai keempat 82.'),
 ('Sebuah persegi panjang memiliki panjang 18 m dan lebar 12 m. Berapa meter kelilingnya?',60,'Keliling = 2 × (18 + 12) = 60 meter.'),
 ('Ada 120 peserta. Sebanyak 40% memilih lokakarya A dan sisanya B. Berapa peserta memilih B?',72,'A = 0,4 × 120 = 48. B = 120 − 48 = 72.'),
 ('Sebuah perjalanan dibagi dua segmen: 54 km dalam 1 jam dan 36 km dalam 30 menit. Berapa kecepatan rata-rata seluruh perjalanan dalam km/jam?',60,'Total jarak 90 km; waktu 1,5 jam. Kecepatan rata-rata = 90 ÷ 1,5 = 60 km/jam.')
]
for body,v,exp in word:number('Soal cerita','sedang',body,v,exp)
# 30 curated verbal plus 15 analytical ordering questions.
parse_text('tiu_verbal.txt','TIU')
contexts=[
 ('urutan presentasi',['Rani','Bima','Citra','Dedi','Eka']),('urutan pemeriksaan berkas',['Arsip A','Arsip B','Arsip C','Arsip D','Arsip E']),
 ('jadwal kunjungan',['Gudang','Kantor','Loket','Aula','Laboratorium']),('urutan pengiriman',['Paket P','Paket Q','Paket R','Paket S','Paket T']),
 ('jadwal pelatihan',['Dasar','Data','Layanan','Evaluasi','Praktik']),('urutan pekerjaan',['Survei','Analisis','Rencana','Uji','Laporan']),
 ('urutan wawancara',['Nisa','Fajar','Ayu','Riko','Vina']),('jadwal mobil layanan',['Pagi A','Pagi B','Siang A','Siang B','Sore']),
 ('urutan pemeriksaan',['Formulir','Identitas','Lampiran','Validasi','Registrasi']),('urutan pemaparan',['Unit A','Unit B','Unit C','Unit D','Unit E']),
 ('urutan kegiatan',['Pembukaan','Materi','Simulasi','Tinjauan','Penutupan']),('urutan pengantaran',['Desa K','Desa L','Desa M','Desa N','Desa O']),
 ('urutan inspeksi',['Ruang Satu','Ruang Dua','Ruang Tiga','Ruang Empat','Ruang Lima']),('urutan pelaporan',['Tim X','Tim Y','Tim Z','Tim W','Tim V']),
 ('urutan rapat',['Keuangan','Operasional','Umum','Teknologi','SDM'])
]
for i,(context,names) in enumerate(contexts):
    # Establish several independent constraints; choose a single feasible sequence from 5 options.
    a,b,c,d,e=rng.sample(names,5)
    perms=list(itertools.permutations(names))
    valid=[x for x in perms if x.index(a)<x.index(b) and x.index(c)==x.index(d)+1 and x.index(e)>x.index(b) and x[0]!=d]
    invalid=[x for x in perms if x not in valid]
    best=rng.choice(valid);bad=rng.sample(invalid,4)
    body=f'Lima tahap {context} harus disusun. {a} sebelum {b}; {c} tepat setelah {d}; {e} setelah {b}; {d} bukan yang pertama. Urutan mana memenuhi semua syarat?'
    fmt=lambda x:' → '.join(x)
    add('TIU','Verbal','Analitis','sulit',body,fmt(best),[fmt(x) for x in bad],f'Urutan {fmt(best)} memenuhi semuanya: {a} mendahului {b}, {d} langsung diikuti {c}, {e} berada setelah {b}, dan {d} tidak pertama. Pilihan lain melanggar minimal satu syarat.')
# 30 figural questions. PNG displays stimulus, options are represented with unambiguous symbols.
fontpath='/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'
font=ImageFont.truetype(fontpath,50);small=ImageFont.truetype(fontpath,18)
arrows='↑→↓←';shapes='●■▲◆';fills=[('○','●'),('□','■'),('△','▲'),('◇','◆')]
def draw_fig(kind,cells):
    name=f'{kind.lower()}_{len(list(FIG.glob("*.png"))) + 1:03}.png'
    # Deterministic filenames set from counter in caller instead of filesystem state.
    name=f'figural_{sum(1 for r in rows if r.get("image"))+1:03}.png'
    w=max(len(row) for row in cells)*170+20;h=len(cells)*98+20
    im=Image.new('RGB',(w,h),'white');dr=ImageDraw.Draw(im)
    for y,row in enumerate(cells):
        for x,label in enumerate(row):
            x0=10+x*170;y0=10+y*98
            dr.rounded_rectangle((x0,y0,x0+158,y0+86),radius=7,outline='#94a3b8',width=2,fill='#f8fafc')
            f=font
            while dr.textlength(label,font=f)>140 and f.size>14:f=ImageFont.truetype(fontpath,f.size-2)
            dr.text((x0+79,y0+43),label,font=f,fill='#0f172a',anchor='mm')
    im.save(FIG/name,optimize=True)
    return 'figural/'+name
for i in range(10):
    if i<5:
        start=i%4;step=1 if i%2==0 and i!=4 else -1
        seq=[arrows[(start+step*j)%4] for j in range(5)]
        body=f'Perhatikan arah panah dalam deret pada gambar. Pilih simbol lanjutan pola rotasi.'
        # body must be distinct for seeding; include stimulus in question as text accessible.
        body+=' Deret: '+', '.join(seq[:4])+', ...'
        best=seq[4];opts=[x for x in arrows if x!=best]+['↗'];exp=f'Arah panah berputar 90° '+('searah' if step==1 else 'berlawanan arah')+' jarum jam pada setiap langkah. Simbol berikutnya '+best+'.'
    else:
        shape=shapes[(i-5)%4];start=3 if i==9 else 1+(i%2);seq=[' '.join([shape]*(start+j)) for j in range(5)]
        body='Perhatikan serial jumlah bentuk pada gambar. Deret: '+' / '.join(seq[:4])+' / ...'
        best=seq[4];opts=[' '.join([shape]*k) for k in [start,start+1,start+2,start+3]];exp=f'Setiap langkah bertambah satu bentuk. Setelah {start+3} buah, jawabannya {start+4} buah.'
    img=draw_fig('serial',[seq[:4]+['?']]);add('TIU','Figural','Serial','sedang',body,best,opts,exp,image=img)
for i in range(10):
    if i<4:
        a=arrows[i];b=arrows[(i+1)%4];c=arrows[(i+2)%4];best=arrows[(i+3)%4]
        opts=[x for x in arrows if x!=best]+['↙'];exp='Hubungan pertama adalah rotasi 90° searah jarum jam. Terapkan rotasi yang sama pada gambar ketiga: '+best+'.'
    elif i<8:
        a,b=fills[i-4];c,best=fills[(i-4+1)%4];opts=[c,a,b]+[fills[(i-4+2)%4][1]];exp='Bentuk tetap sama, tetapi semula garis kosong menjadi bentuk terisi. Hasilnya '+best+'.'
    else:
        first=shapes[i%4];second=shapes[(i+1)%4];a=first;b=first+' '+first;c=second;best=second+' '+second;opts=[second,second+' '+second+' '+second,first+' '+second,first+' '+first];exp='Transformasi menggandakan jumlah bentuk tanpa mengubah jenisnya. Maka jawabannya dua bentuk '+second+'.'
    body=f'Tentukan pasangan analogi gambar: {a} menjadi {b}; {c} menjadi ...'
    img=draw_fig('analogi',[[a,b],[c,'?']]);add('TIU','Figural','Analogi','sedang',body,best,opts,exp,image=img)
for i in range(10):
    if i<5:
        first=i%4;step=1 if i%2==0 and i!=4 else -1
        cell=[[arrows[(first+step*(r+c))%4] for c in range(3)] for r in range(3)]
        best=cell[2][2];opts=[x for x in arrows if x!=best]+['↖'];exp='Arah panah berubah 90° pada setiap perpindahan ke kanan atau ke bawah dengan arah yang sama. Sel yang hilang berisi '+best+'.'
    else:
        a,b,c=[shapes[(i+j)%4] for j in range(3)]
        cell=[[a,b,c],[b,c,a],[c,a,b]]
        if i%2==0 or i==9:cell=[list(reversed(x)) for x in cell]
        best=cell[2][2];opts=[x for x in shapes if x!=best]+['○'];exp='Setiap baris dan kolom memuat tiga bentuk berbeda yang sama, melalui pergeseran urutan. Bentuk yang belum ada pada baris dan kolom terakhir ialah '+best+'.'
    cell[2][2]='?';body='Lengkapi matriks 3 × 3 pada gambar dengan pola konsisten antarbaris dan antarkolom. Matriks: '+' / '.join(' '.join(r) for r in cell)
    img=draw_fig('matriks',cell);add('TIU','Figural','Penalaran matriks','sulit',body,best,opts,exp,image=img)
# TKP: 72 authored scenario families; three contextual variants per family, last family uses two.
topic='';patterns=[]
for line in (BANK/'tkp.txt').read_text().splitlines():
    if line.startswith('# '):topic=line[2:];continue
    if not line.strip():continue
    level,variants,answers,exp=line.split('|')
    patterns.append((topic,level,variants.split('~'),answers.split('~'),exp))
for i,(topic,level,variants,answers,exp) in enumerate(patterns):
    for situation in variants[:2 if i==len(patterns)-1 else 3]:
        body=situation+' Apa tindakan Anda yang paling tepat?'
        detailed=exp+' Pertimbangan bobot: '+'; '.join(f'{5-j} poin: {a}' for j,a in enumerate(answers))+'.'
        add('TKP',topic,'',level,body,answers[0],answers[1:],detailed,weights=[5,4,3,2,1])
counts=Counter(r['category'] for r in rows)
assert counts=={'TWK':140,'TIU':165,'TKP':215},counts
assert len(set(r['body'] for r in rows))==len(rows),[(b,n) for b,n in Counter(r['body'] for r in rows).items() if n>1]
assert sum(bool(r.get('image')) for r in rows)==30
OUT.write_text(json.dumps(rows,ensure_ascii=False,indent=2)+'\n')
print('Generated',len(rows),counts,'with',sum(bool(r.get('image')) for r in rows),'figural images.')
