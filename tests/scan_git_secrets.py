"""S3: inspección del contenido de todos los blobs alcanzables por refs Git, sin imprimir secretos."""
import subprocess,re,json,hashlib
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
def git(*args):return subprocess.check_output(['git',*args],cwd=ROOT)
patterns=[rb'gsk_[A-Za-z0-9]{20,}',rb'AIza[0-9A-Za-z_-]{30,}',rb'ghp_[A-Za-z0-9]{25,}',rb'github_pat_[A-Za-z0-9_]{30,}',rb'-----BEGIN (?:RSA |OPENSSH )?PRIVATE KEY-----']
actual=[]
for line in (ROOT/'.env').read_text(encoding='utf-8-sig').splitlines():
 if '=' in line:
  k,v=line.split('=',1)
  if any(x in k for x in ['KEY','PASSWORD','TOKEN']) and len(v.strip())>=12:actual.append(v.strip().strip('"').encode())
private=ROOT/'.tools/day6/config.json'
if private.exists():actual.extend(v.encode() for k,v in json.loads(private.read_text()).items() if 'password' in k)
objects=git('rev-list','--objects','--all').splitlines();found=[];scanned=0
batch=subprocess.Popen(['git','cat-file','--batch'],cwd=ROOT,stdin=subprocess.PIPE,stdout=subprocess.PIPE)
for row in objects:
 parts=row.split(b' ',1);oid=parts[0].decode();batch.stdin.write(parts[0]+b'\n');batch.stdin.flush()
 header=batch.stdout.readline().split();kind=header[1];size=int(header[2]);blob=batch.stdout.read(size);batch.stdout.read(1)
 if kind!=b'blob':continue
 scanned+=1
 if any(re.search(p,blob) for p in patterns) or any(v in blob for v in actual):found.append({'objeto':oid,'ruta':parts[1].decode(errors='replace') if len(parts)>1 else '', 'motivo':'Posible secreto; valor redactado'})
batch.stdin.close();batch.wait()
working=git('ls-files','--cached','--others','--exclude-standard','-z').split(b'\0');current=0
for entry in working:
 if not entry:continue
 p=ROOT/entry.decode('utf-8')
 if not p.is_file():continue
 blob=p.read_bytes();current+=1
 if any(re.search(pattern,blob) for pattern in patterns) or any(v in blob for v in actual):found.append({'ruta':entry.decode('utf-8'),'motivo':'Posible secreto en árbol actual; valor redactado'})
result={'blobs_revisados':scanned,'archivos_actuales_revisados':current,'hallazgos':found,'alcance':'Todas las referencias locales Git, incluyendo archivos borrados; patrones y valores configurados. No prueba ausencia de secretos desconocidos o en imágenes.'}
out=ROOT/'docs/resultados-dia6';out.mkdir(exist_ok=True);(out/'secretos-historial.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8')
print('S3:',scanned,'blobs; posibles secretos:',len(found));raise SystemExit(1 if found else 0)
