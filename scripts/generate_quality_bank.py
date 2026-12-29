"""Build the editorial bank from explicit, individually authored questions.
No runtime Python requirement: JSON and PNGs are bundled."""
from pathlib import Path
from collections import Counter
import json,random,re,unicodedata
from PIL import Image, ImageDraw, ImageFont
ROOT=Path(__file__).resolve().parents[1]
BANK=ROOT/'database/seeders/bank_quality'
FIG=BANK/'figural'; FIG.mkdir(exist_ok=True)
rng=random.Random(895520); rows=[]; LETTERS='ABCDE'
def add(code,topic,sub,level,body,opts,exp,*,weights=None,image=None):
    assert len(opts)==5 and len(set(x.strip().casefold() for x in opts))==5,(body,opts)
    assert level in ('mudah','sedang','sulit')
    order=list(range(5));rng.shuffle(order)
    row={'category':code,'topic':topic,'subtopic':sub,'difficulty':level,'body':body,'options':[opts[i] for i in order],'key':LETTERS[order.index(0)],'explanation':exp}
    if weights is not None:
        row['weights']=[weights[i] for i in order]
        # A contextual rationale is authored for every scenario. Show the precise ranking by letter,
        # rather than assigning the same rationale to unrelated cases.
        rank='\n'.join(f'{LETTERS[order.index(j)]} — {5-j} poin: {opts[j]}' for j in range(5))
        row['explanation']='Pertimbangan situasi:\n'+exp+'\n\nPilihan terbaik: '+opts[0]+'\n\nUrutan penilaian latihan (paling optimal sampai paling tidak optimal):\n'+rank+'\n\nSkor TKP ini adalah model latihan Awane, bukan kunci resmi BKN.'
    if image:row['image']=image
    rows.append(row)
def parse_file(file,code,main=None,extra=None):
    topic='';i=0
    for l in (BANK/file).read_text().splitlines():
        if l.startswith('# '): topic=l[2:];continue
        if not l.strip():continue
        i+=1
        level,body,*rest=l.split('|'); assert len(rest)==6,(file,i,l)
        opts=rest[:5];exp=rest[5]
        if extra and i in extra: exp+='\n\n'+extra[i]
        # Clear key first, then concept or calculation.
        expl='Jawaban: '+opts[0]+'.\n\nPembahasan:\n'+exp
        add(code,main or topic,topic if main else '',level,body,opts,expl)
extra={int(l.split('|',1)[0]):l.split('|',1)[1] for l in (BANK/'twk_pendalaman.txt').read_text().splitlines()}
parse_file('twk.txt','TWK',extra=extra)
parse_file('tiu_numerik.txt','TIU','Numerik')
parse_file('tiu_verbal.txt','TIU','Verbal')
parse_file('tiu_analitis.txt','TIU','Verbal')
fontpath='/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'
font=ImageFont.truetype(fontpath,52)
def draw_fig(cells,num):
    name=f'figural_{num:03}.png'
    w=max(len(row) for row in cells)*190+20;h=len(cells)*106+20
    im=Image.new('RGB',(w,h),'white');d=ImageDraw.Draw(im)
    for y,row in enumerate(cells):
        for x,label in enumerate(row):
            x0=10+x*190;y0=10+y*106
            d.rounded_rectangle((x0,y0,x0+178,y0+94),radius=8,outline='#94a3b8',width=2,fill='#f8fafc')
            f=font
            while d.textlength(label,font=f)>162 and f.size>12:f=ImageFont.truetype(fontpath,f.size-2)
            assert d.textlength(label,font=f)<=162,(name,label)
            d.text((x0+89,y0+47),label,font=f,fill='#0f172a',anchor='mm')
    im.save(FIG/name,optimize=True); return 'figural/'+name
topic='';n=0
for l in (BANK/'figural.txt').read_text().splitlines():
    if l.startswith('# '):topic=l[2:];continue
    level,body,grid,*rest=l.split('|'); assert len(rest)==6
    n+=1;cells=[r.split(';') for r in grid.split('/')]
    body+='\nRepresentasi gambar: '+' / '.join(' · '.join(r) for r in cells)+'.'
    add('TIU','Figural',topic,level,body,rest[:5],'Jawaban: '+rest[0]+'.\n\nPembahasan pola:\n'+rest[5],image=draw_fig(cells,n))
# Retain only one scenario per old scenario family; exclude seven with close
# overlap with the 30 original samples or the replacement material.
old=ROOT/'database/seeders/bank_2026/tkp.txt';idx=0
for l in old.read_text().splitlines():
    if l.startswith('# '):topic=l[2:];continue
    if not l.strip():continue
    level,variants,choices,exp=l.split('|');i=idx;idx+=1
    if i in {0,1,17,24,26,48,49}:continue
    add('TKP',topic,'',level,variants.split('~')[0]+' Apa tindakan Anda yang paling tepat?',choices.split('~'),exp,weights=[5,4,3,2,1])
for l in (BANK/'tkp_baru.txt').read_text().splitlines():
    if l.startswith('# '):topic=l[2:];continue
    scenario,*rest=l.split('|'); assert len(rest)==6,l
    add('TKP',topic,'','sulit' if rng.random()<.35 else 'sedang',scenario+' Apa tindakan Anda yang paling tepat?',rest[:5],rest[5],weights=[5,4,3,2,1])
counts=Counter(r['category'] for r in rows)
assert counts=={'TWK':140,'TIU':165,'TKP':215},counts
assert len(set(r['body'] for r in rows))==520
assert sum(bool(r.get('image')) for r in rows)==30
# Check exact / digit-normalized duplicates. Same standardized question suffix is not enough
# to be a duplicate; content of the complete stem and options is compared.
def norm(s):return re.sub(r'\s+',' ',re.sub(r'\d+(?:[.,]\d+)*','<n>',unicodedata.normalize('NFKC',s).lower())).strip()
groups={}
for r in rows:
    # Deret angka are intentionally evaluated by the distinct underlying rule, not
    # by their shared punctuation; each explicit sequence above has a different rule.
    if r['subtopic']=='Deret angka': continue
    groups.setdefault((r['category'],norm(r['body'])),[]).append(r)
dups=[(k,[r['body'] for r in v]) for k,v in groups.items() if len(v)>1]
assert not dups,dups
# TKP options: no repeated exact set of responses (irrespective of A-E order).
sets=[tuple(sorted(x['options'])) for x in rows if x['category']=='TKP']
assert len(sets)==len(set(sets))
(BANK/'questions.json').write_text(json.dumps(rows,ensure_ascii=False,indent=2)+'\n')
print('Validated',len(rows),counts,'figural',n,'distinct normalized stems and TKP response sets')
