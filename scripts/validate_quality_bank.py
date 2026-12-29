"""Check explicit arithmetic answers against independently evaluated expressions.
This isn't an expert review of TWK/TKP: it verifies arithmetic, graph assets and consistency."""
from pathlib import Path
from fractions import Fraction as F
from math import factorial,lcm,gcd
from statistics import mean,median,mode
from collections import Counter
import json,re,itertools,unicodedata
from PIL import Image
ROOT=Path(__file__).resolve().parents[1]
BANK=ROOT/'database/seeders/bank_quality'
rows=json.loads((BANK/'questions.json').read_text())
nums=[r for r in rows if r['topic']=='Numerik']
key=lambda r:r['options'][ord(r['key'])-65]
# 60 ordered numerical keys, recalculated independently from the fixed authored problems.
expected=[
 F(3,4)+F(5,6)-F(1,3),F(24,10)*F(35,100),(-8)**2-3**3+2*(-5),12+5-7,
 (F(27,3)+5)/2,8*(15-8),12*180//36,347%9,2**5*4**3//8**2,
 1/(F(1,4)-F(1,6)),F(7,20)*100,abs(3-11)+abs(-4),10+15,
 max(i for i in range(-100,100) if 4*i-7<18),F(3*20,5)+20,
 6**2,next(i for i in range(14,30) if all(i%j for j in range(2,i))),
 18+29,14-3,factorial(6),3//3,30-2,37+15,5**2,70-5**2,
 250000*F(120,100)*F(80,100),300-300*F(12,100)/2,2500+750+1200,
 1/(F(1,6)+F(1,12)),1/(F(1,8)+F(2,8)+F(2,8)),240/(F(120,60)+F(120,40)),
 11*60+20-(8*60+35)-25,F(6*250000,100000),800//40*(600//40),60*40*50*F(3,4)/1000,
 F(18*14,2),1500//2,F(20*80+30*70,50),median([4,12,8,5,10,7,9]),
 mode([3,5,5,8,9,9,9,11])-median([3,5,5,8,9,9,9,11]),4*((84+6)//5)-6,
 next(x for x in range(1,100) if 3*x+6==2*(x+6)),(600000-60000)//4+60000,
 1200000*F(65,100)+150000,1050//(600//8),(2*30+3*10)//5,
 F(180000-153000,180000)*100,200-(120+90-40),F(3+2,10),F(2,4),
 4*3*2,len([p for p in itertools.permutations('ABCD') if abs(p.index('A')-p.index('B'))==1]),
 (31000-3*5000)//2,240-240*F(5,100)*F(3,4),
 180-(180*F(2,3)-15+9),F(350,20)+3,(240-120)//2,1100,
 5000000*F(6,100)*F(8,12),450*(1-F(2,5))*(1-F(1,3))
]
assert len(expected)==60
def parse_numeric(s,i):
    if i==58:return int(s.replace('.','')) # 11.00, explicit clock answer
    s=s.removeprefix('Rp').replace('−','-')
    v=re.match(r'^-?[\d.,]+(?:/[\d]+)?',s)
    assert v,s
    v=v.group(0).replace('.','').replace(',','.')
    return F(v)
for i,x in enumerate(expected,1):
    assert parse_numeric(key(nums[i-1]),i)==x,(i,key(nums[i-1]),x)
    # No other option is numerically equivalent to the keyed option.
    assert sum(parse_numeric(o,i)==x for o in nums[i-1]['options'])==1,(i,nums[i-1]['options'])
assert lcm(6,8,10)==120 and (9*60+lcm(6,8,10))//60==11
assert gcd(36,60)==12 and lcm(36,60)==180
comparisons=[(12**2,18*8),(F(25,100)*80,F(40,100)*60),((-2)**2,(-2)**3),
 (F(5,8),F(2,3)),(sum(range(1,11)),sum(range(2,11,2))),(2*60+15,8100//60),
 (F(1,3),F(1,2)),(mean([7,13]),median([5,10,20])),(7**2,(14//2)**2),(3**2+4**2,(3+4)**2)]
for r,(a,b) in zip(nums[60:],comparisons):
    ans='P '+('>' if a>b else '<' if a<b else '=')+' Q'
    assert key(r)==ans,(r['body'],key(r),ans)
assert len(nums)==70
# Selected formal logic cases are enumerated against their conditions.
assert [x for x in itertools.permutations('ABC') if x[0]!='A' and x.index('B')<x.index('C') and x[2]!='C']==[('B','C','A')]
assert [x for x in itertools.permutations('MBHK') if x.index('M')<x.index('H') and x[-1]=='B' and x.index('K')==x.index('M')+1]==[('M','K','H','B')]
assert [x for x in itertools.permutations('PQRST') if x[2]=='P' and x[3]=='Q' and x[4]=='R' and x.index('S')>x.index('T')]==[('T','S','P','Q','R')]
assert [x for x in 'ABC' if sum([x=='B',x!='C',x=='A',x=='C'])==1]==['C']
assert [(a,b,c) for a,b,c in itertools.product([False,True],repeat=3) if a==b and b==(not c) and c==(not a) and sum([a,b,c])==1]==[(False,False,True)]
# Figures must be readable PNGs bundled with their prompts.
figs=[r for r in rows if r.get('image')]
assert len(figs)==30
for r in figs:
    with Image.open(BANK/r['image']) as im:
        assert im.format=='PNG' and im.width>150 and im.height>100
        im.verify()
assert Counter(r['category'] for r in rows)=={'TWK':140,'TIU':165,'TKP':215}
for r in rows:
    assert len(r['options'])==5 and len(set(r['options']))==5 and key(r)
    assert len(r['explanation'])>=60
    if r['category']=='TKP':
        assert sorted(r['weights'])==[1,2,3,4,5] and r['weights'][ord(r['key'])-65]==5
print('PASS: 70 arithmetic/comparison keys checked, selected logic constraints enumerated, 30 PNGs and 520 records verified.')
