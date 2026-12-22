import io,os,json,urllib.request
from PIL import Image,ImageOps
UA={'User-Agent':'baghirovkhalil-site-image-fetch/1.0 (+https://baghirovkhalil.com)'}
P=json.load(open('.github/foto/pick.json')); os.makedirs('.github/foto/out',exist_ok=True)
for f in os.listdir('.github/foto/out'): os.remove('.github/foto/out/'+f)
for n,(i,cy) in P.items():
    u=f'https://images.pexels.com/photos/{i}/pexels-photo-{i}.jpeg?auto=compress&cs=tinysrgb&w=1600'
    im=Image.open(io.BytesIO(urllib.request.urlopen(urllib.request.Request(u,headers=UA),timeout=60).read())).convert('RGB')
    ImageOps.fit(im,(1058,638),Image.LANCZOS,centering=(.5,cy)).save(f'.github/foto/out/{n}.webp','WEBP',quality=80,method=6); print(n,im.size)
