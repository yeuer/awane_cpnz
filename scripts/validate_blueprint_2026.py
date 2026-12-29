"""Static audit of the default v4 bank and its official topic mapping."""
from collections import Counter
from pathlib import Path
import json
import re
import unicodedata

root = Path(__file__).resolve().parents[1] / 'database/seeders'
quality = json.loads((root/'bank_quality/questions.json').read_text())
new = json.loads((root/'bank_blueprint_2026/replacements.json').read_text())
obsolete = [r for r in quality if (r['category'],r['topic'],r['subtopic']) == ('TIU','Verbal','Analogi')]
assert len(obsolete) == 12
active = [r for r in quality if r not in obsolete] + new
assert len(new)==14
assert Counter(r['key'] for r in new)=={'A':3,'B':3,'C':3,'D':3,'E':2}
for r in new:
    assert (r['category'],r['topic'],r['subtopic'])==('TIU','Verbal','Penalaran induktif')
    assert r['explanation'].startswith('Jawaban: '+r['options'][ord(r['key'])-65]+'.')
    assert len(r['explanation'])>180

# Base stock uses 30 one-line PHP array literals. Reflect the two exclusions in DatabaseSeeder.
base = re.findall(r"^\['(TIU|TWK|TKP)','([^']+)','((?:\\'|[^'])*)',", (root/'sample_questions.php').read_text(),re.M)
assert len(base)==30
removed = {'ARSIP : DOKUMEN = PERPUSTAKAAN : ...','Lawan makna kata “implisit” adalah ...'}
assert sum(b in removed for _,_,b in base)==2
bodies = [r['body'] for r in active] + [b for _,_,b in base if b not in removed]
norm = lambda t: re.sub(r'\W+',' ',unicodedata.normalize('NFKC',t).lower()).strip()
assert len(bodies)==len(set(map(norm,bodies)))==550
assert Counter(r['category'] for r in active)+Counter(cat for cat,_,b in base if b not in removed)=={'TWK':150,'TIU':175,'TKP':225}
valid_tiu={'Verbal':{'Silogisme','Penalaran induktif','Analitis'},'Numerik':{'Berhitung','Deret angka','Perbandingan kuantitatif','Soal cerita'},'Figural':{'Serial','Analogi','Penalaran matriks'}}
for r in active:
    assert len(r['options'])==len({unicodedata.normalize('NFKC',o).casefold().strip() for o in r['options']})==5
    assert r['key'] in 'ABCDE'
    if r['category']=='TIU':
        assert r['subtopic'] in valid_tiu[r['topic']]
assert sum(r['subtopic']=='Penalaran induktif' for r in active)==29
assert Counter(r['subtopic'] for r in active if r['topic']=='Figural')=={'Serial':10,'Analogi':10,'Penalaran matriks':10}
print('PASS 550 unique active stems; TWK 150, TIU 175, TKP 225; 14 obsolete replaced; 29 induction; 10 figural analogies preserved.')
