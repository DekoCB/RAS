import pathlib, re, importlib.util
spec = importlib.util.spec_from_file_location('t', 'storage/tildes.py')
src = pathlib.Path('storage/tildes.py').read_text(encoding='utf-8').split("total = 0")[0]
ns = {}
exec(src, ns)
arreglar = ns['arreglar']
pat = re.compile(r"(with\(\s*'(?:status|error|warning|success)'\s*,\s*)'([^']*)'")
tot = 0
for f in list(pathlib.Path('app').rglob('*.php')):
    s = f.read_text(encoding='utf-8')
    def r(m):
        global tot
        n = arreglar(m.group(2))
        if n != m.group(2): tot += 1
        return m.group(1) + "'" + n + "'"
    t = pat.sub(r, s)
    if t != s:
        f.write_text(t, encoding='utf-8', newline='')
print(tot, 'mensajes')
