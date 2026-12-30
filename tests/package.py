from pathlib import Path
from zipfile import ZipFile
from hashlib import sha256,sha384,sha512
import xml.etree.ElementTree as ET
import subprocess
root=Path(__file__).resolve().parents[1]
version=ET.parse(root/'extension/justonecx.xml').find('version').text
zip_path=root/f'dist/justonecx-{version}.zip'
before=zip_path.read_bytes()
subprocess.run(['python3',str(root/'build.py')],check=True)
assert zip_path.read_bytes()==before
with ZipFile(zip_path) as z:
    assert z.testzip() is None
    names=set(z.namelist())
    assert names=={f.relative_to(root/'extension').as_posix() for f in (root/'extension').rglob('*') if f.is_file()}
    assert all(not n.startswith(('/', '..')) for n in names)
    manifest=ET.fromstring(z.read('justonecx.xml'))
    assert manifest.attrib=={'type':'plugin','group':'system','method':'upgrade'}
    assert manifest.find('version').text==version
    assert manifest.find('creationDate').text=='2026-12-30'
    assert 'PLG_SYSTEM_JUSTONECX="System - JustOneCX"' in z.read('language/en-GB/plg_system_justonecx.sys.ini').decode()
    assert 'PLG_SYSTEM_JUSTONECX="System - JustOneCX"' in z.read('language/en-GB/plg_system_justonecx.ini').decode()
    assert manifest.find('license').text=='GNU General Public License version 2 or later'
    assert manifest.find('updateservers/server').text=='https://raw.githubusercontent.com/hasan-py/justonecx-joomla/main/update.xml'
    assert z.read('LICENSE')==(root/'LICENSE').read_bytes()
    assert all('GPL-2.0-or-later' in z.read(n).decode() for n in names if n.endswith(('.js','.php','.css')))
    assert 'sk_' not in z.read('media/js/adapter.js').decode()
update=ET.parse(root/'update.xml').find('update')
assert update.find('element').text=='justonecx'
assert update.find('folder').text=='system'
assert update.find('client').text=='site'
assert update.find('downloads/downloadurl').text.endswith(f'/v{version}/justonecx-{version}.zip')
assert update.find('name').text=='System - JustOneCX'
for name,h in [('sha256',sha256),('sha384',sha384),('sha512',sha512)]:
    assert update.find(name).text==h(before).hexdigest()
print('Deterministic package content, manifest, GPL notice and all update checksums passed')
