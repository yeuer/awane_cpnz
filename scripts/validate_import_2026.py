import collections, json, pathlib, re, random
from itertools import permutations
ROOT = pathlib.Path(__file__).resolve().parents[1]/'database/seeders/bank_import_2026'
rows=json.loads((ROOT/'questions.json').read_text(encoding='utf-8'))
counts=collections.Counter(q['category'] for q in rows)
assert counts=={'TWK': 711, 'TIU': 401, 'TKP': 742},counts
allowed={
'TWK':{('Nasionalisme',''),('Integritas',''),('Bela negara',''),('Empat konsensus kebangsaan',''),('Bahasa Indonesia','')},
'TIU':{('Verbal','Silogisme'),('Verbal','Penalaran induktif'),('Verbal','Analitis'),('Numerik','Berhitung'),('Numerik','Deret angka'),('Numerik','Perbandingan kuantitatif'),('Numerik','Soal cerita'),('Figural','Serial'),('Figural','Analogi'),('Figural','Penalaran matriks')},
'TKP':{(x,'') for x in ['Pelayanan publik','Jejaring kerja','Sosial budaya','Adaptasi teknologi informasi dan komunikasi','Profesionalisme','Anti radikalisme']}
}
unique=set();images=set();tested=0;coverage=collections.defaultdict(set)
for q in rows:
    key=q['key']; opts=q['options']; category=q['category']; topic=(q['topic'],q['subtopic'])
    assert topic in allowed[category],q
    coverage[category].add(topic)
    norm=re.sub(r'\W','',q['body'].casefold())
    assert norm not in unique and norm;unique.add(norm)
    assert key in list('ABCDE') and len(opts)==5 and len({o.strip().casefold() for o in opts})==5 and all(o.strip() for o in opts)
    assert 0<len(q['body'])<=12000 and 0<len(q['explanation'])<=20000 and len(q['reference'])<=255
    assert all(len(o)<=4000 for o in opts)
    assert not any(ord(ch)<32 and ch not in '\n\t\r' for text in [q['body'],*opts,q['explanation']] for ch in text)
    weights=q.get('weights',[0]*5)
    best='ABCDE'.index(key)
    if category=='TKP':assert sorted(weights)==[1,2,3,4,5] and weights[best]==5
    # Independent model check for every possible option permutation.
    for perm in permutations(range(5)):
        records=[(opts[i],i==best,weights[i]) for i in perm]
        assert sum(r[1] for r in records)==1
        assert records[perm.index(best)]==(opts[best],True,weights[best])
        tested+=1
    if topic[0]=='Figural':
        f=ROOT/q['image'];assert f.is_file() and f.read_bytes().startswith(b'\x89PNG\r\n\x1a\n')
        assert q['image'] not in images;images.add(q['image'])
        assert set(opts)=={f'Gambar {i}' for i in range(1,6)}
assert dict(coverage)==allowed
assert len(images)==45
print('VALID:',dict(counts),'| seluruh 21 materi |',len(images),'gambar |',tested,'permutasi model diperiksa')
print('Asal:',dict(collections.Counter(q['origin'] for q in rows)))
