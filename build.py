#!/usr/bin/env python3
"""Deterministic Joomla installation ZIP from extension sources only."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
from hashlib import sha256,sha384,sha512
import re
import xml.etree.ElementTree as ET
root=Path(__file__).parent
version=ET.parse(root/'extension/justonecx.xml').find('version').text
out=root/f'dist/justonecx-{version}.zip'
out.parent.mkdir(exist_ok=True)
with ZipFile(out,'w',compression=ZIP_DEFLATED,compresslevel=9) as z:
    for f in sorted((root/'extension').rglob('*')):
        if f.is_file():
            info=ZipInfo(f.relative_to(root/'extension').as_posix(),(2026,12,30,0,0,0))
            info.compress_type=ZIP_DEFLATED
            info.external_attr=0o644<<16
            z.writestr(info,f.read_bytes())
bundle=out.read_bytes()
update=root/'update.xml'
s=update.read_text()
for hash_name,digest in [('sha256',sha256(bundle).hexdigest()),('sha384',sha384(bundle).hexdigest()),('sha512',sha512(bundle).hexdigest())]:
    if re.search(fr'<{hash_name}>.*?</{hash_name}>',s):
        s=re.sub(fr'<{hash_name}>.*?</{hash_name}>',f'<{hash_name}>{digest}</{hash_name}>',s)
    else:
        s=s.replace('  <php_minimum>8.3</php_minimum>',f'  <{hash_name}>{digest}</{hash_name}>\n  <php_minimum>8.3</php_minimum>')
update.write_text(s)
(out.parent/'SHA256SUMS').write_text(f'{sha256(bundle).hexdigest()}  {out.name}\n')
print(sha256(bundle).hexdigest(),out)
