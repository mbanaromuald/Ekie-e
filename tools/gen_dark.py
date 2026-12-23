"""Usage : python3 tools/gen_dark.py public/assets/css/app.css public/assets/css/admin.css > partie 2 de dark.css
Génère dark.css : réécrit chaque couleur claire des feuilles existantes vers son équivalent sombre,
sous html[data-theme=dark]. Relancer après toute modification de app.css / admin.css."""
import re, sys
SURF='#131D2F'
BG = {  # fonds / bordures clairs -> sombres
 '#fff':SURF,'#ffffff':SURF,'white':SURF,
 '#f4f7fb':'#18233A','#f7f9fc':'#18233A','#f7faff':'#18233A','#eef3fb':'#18233A','#eef6ff':'#18233A','#f2f5fa':'#0E1626','#fafcff':'#18233A',
 '#e8f0fc':'#1A2D4D','#d8e5fa':'#1E3558','#cfe0fa':'#1E3558','#c9d9f3':'#24406A','#bfd9fa':'#24406A','#bfd2f1':'#24406A','#e8edf5':'#26344D',
 '#fff6f0':'#2B1E15','#fff2ea':'#2B1E15','#fff9f5':'#2B1E15','#fff0e8':'#2B1E15','#ffe6d8':'#3A2617','#ffd4bc':'#4A2E1A','#fff5e6':'#2B2215','#fff9ef':'#2B2215','#fff7e0':'#2B2512','#fff4e0':'#2B2512',
 '#e3f5ec':'#13291F','#e3f5ee':'#13291F','#f3faf7':'#13291F','#cdebdf':'#1E4434',
 '#fdecea':'#2D1816','#fce9e7':'#2D1816','#fdf1f0':'#2D1816','#f4cfcb':'#4A2522',
 '#f1ebff':'#241B3D',
 '#e3e8f0':'#26344D','#d5dae2':'#2C3B55','#cbd3df':'#33425D','#c7d2e6':'#33425D','#d5dbe5':'#33425D',
}
FG = {  # textes foncés -> clairs
 '#0a1a33':'#E6ECF5','#111':'#E6ECF5','#000':'#E6ECF5','#23375a':'#C9D6EA','#5b6678':'#9AA8BD','#5b6b85':'#9AA8BD','#7a8699':'#8E9BB0',
 '#082f6b':'#BFD2F1','#0b6b4d':'#6FD3A8','#5b34b8':'#B9A2F5','#b4480a':'#FFA06B','#8a5a00':'#F2C46B','#0b54ba':'#7FB2F5',
}
COLOR_PROPS=('color','fill')
BG_PROPS=('background','background-color','background-image','border','border-color','border-top','border-bottom','border-left','border-right','border-bottom-color','outline','stroke','box-shadow')
HEX=re.compile(r'#[0-9a-fA-F]{3,6}\b|\bwhite\b')
RGBA_W=re.compile(r'rgba\(\s*255\s*,\s*255\s*,\s*255\s*,\s*([\d.]+)\s*\)')

def remap(prop, val):
    p=prop.strip().lower()
    if p in COLOR_PROPS: table=FG
    elif p in BG_PROPS or p.startswith('background') or p.startswith('border'): table=BG
    else: return None
    if p=='box-shadow':  # seulement les anneaux blancs (séparateurs)
        nv=re.sub(r'#fff\b', SURF, val, flags=re.I)
        return nv if nv!=val else None
    nv=HEX.sub(lambda m: table.get(m.group(0).lower(), m.group(0)), val)
    if table is FG:  # textes bleu foncé / bleu de la charte : éclaircis pour rester lisibles sur fond sombre
        nv=nv.replace('var(--blue-d)','#BFD2F1').replace('var(--blue)','#7FB2F5')
    if table is BG and p!='border' and not p.startswith('border'):
        nv=RGBA_W.sub(lambda m: f'rgba(19,29,47,{m.group(1)})', nv)
    return nv if nv!=val else None

# :where() = priorité nulle : chaque règle sombre garde exactement la priorité de sa règle claire d'origine
PFX=':where(html[data-theme=dark])'
def prefix(sel):
    out=[]
    for part in sel.split(','):
        s=part.strip()
        if not s or s.startswith(':root') or s.startswith('@'): continue
        if s.startswith('html[data-theme=dark]'): pass  # déjà propre au mode sombre
        elif s.startswith('html'): s=':where(html[data-theme=dark]'+s[4:].split(' ',1)[0]+')'+(' '+s[4:].split(' ',1)[1] if ' ' in s[4:] else '')
        elif s.startswith('[dir=rtl]'): s=':where(html[data-theme=dark][dir=rtl])'+s[9:]
        else: s=PFX+' '+s
        out.append(s)
    return ','.join(out)

def walk(css):
    out=[]; i=0; n=len(css)
    while i<n:
        j=css.find('{',i)
        if j<0: break
        head=css[i:j].strip()
        # bloc imbriqué (@media / @supports)
        if head.startswith('@media') or head.startswith('@supports'):
            depth=1;k=j+1
            while depth and k<n:
                if css[k]=='{':depth+=1
                elif css[k]=='}':depth-=1
                k+=1
            inner=walk(css[j+1:k-1])
            if inner: out.append(head+'{'+inner+'}')
            i=k; continue
        if head.startswith('@'):  # keyframes, font-face : ignorés
            depth=1;k=j+1
            while depth and k<n:
                if css[k]=='{':depth+=1
                elif css[k]=='}':depth-=1
                k+=1
            i=k; continue
        k=css.find('}',j); body=css[j+1:k]; i=k+1
        head=re.sub(r'/\*.*?\*/','',head,flags=re.S).strip()
        decls=[]
        for d in re.sub(r'/\*.*?\*/','',body,flags=re.S).split(';'):
            if ':' not in d: continue
            prop,val=d.split(':',1)
            if prop.strip().startswith('--'): continue
            nv=remap(prop,val)
            if nv: decls.append(prop.strip()+':'+nv.strip())
        if decls:
            sel=prefix(head)
            if sel: out.append(sel+'{'+';'.join(decls)+'}')
    return '\n'.join(out)

res=[]
for f in sys.argv[1:]:
    res.append(f'/* depuis {f.split("/")[-1]} */\n'+walk(open(f,encoding='utf-8').read()))
print('\n'.join(res))
