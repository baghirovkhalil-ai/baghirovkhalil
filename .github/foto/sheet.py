import io,os,urllib.request
from PIL import Image,ImageDraw
UA={'User-Agent':'baghirovkhalil-site-image-fetch/1.0 (+https://baghirovkhalil.com)'}
flat=open('.github/foto/ids.txt').read().split(); R={}
for i in flat:
    try:
        u=f'https://images.pexels.com/photos/{i}/pexels-photo-{i}.jpeg?auto=compress&cs=tinysrgb&w=640'
        R[i]=Image.open(io.BytesIO(urllib.request.urlopen(urllib.request.Request(u,headers=UA),timeout=40).read())).convert('RGB')
    except Exception as e: print('XETA',i,e)
W,H=300,215; os.makedirs('.github/foto/out',exist_ok=True); ok=[i for i in flat if i in R]
for p in range(0,len(ok),36):
    part=ok[p:p+36]; s=Image.new('RGB',(6*(W+6),6*(H+20)),'white'); d=ImageDraw.Draw(s)
    for k,i in enumerate(part):
        im=R[i].copy(); im.thumbnail((W,H)); x,y=(k%6)*(W+6),(k//6)*(H+20); s.paste(im,(x,y)); d.text((x,y+H+3),i,fill='black')
    s.save(f'.github/foto/out/s{p//36}.jpg',quality=80)
print(len(ok),'/',len(flat))
