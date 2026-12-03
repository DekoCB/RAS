"""Genera public/css/tema-oscuro.css a partir de los estilos propios del sistema.

Recorre public/css/*.css y los bloques <style> de las vistas, y para cada regla que
pinte fondos claros, textos oscuros o bordes claros emite una regla equivalente bajo
html[data-bs-theme="dark"]. Los degradados de marca (colores intensos) no se tocan.

Uso: python -I scripts/generar_tema_oscuro.py
"""
import colorsys
import pathlib
import re

RAIZ = pathlib.Path(__file__).resolve().parent.parent
SALIDA = RAIZ / 'public/css/tema-oscuro.css'
PREFIJO = 'html[data-bs-theme="dark"] '
EXCLUIR = ('sitio', 'sitio-v2', 'auth', 'tema-oscuro')

NOMBRES = {'white': (255, 255, 255, 1), 'black': (0, 0, 0, 1), 'transparent': (0, 0, 0, 0)}
HEX = re.compile(r'#([0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})\b')
RGB = re.compile(r'rgba?\(\s*([\d.]+)[ ,]+([\d.]+)[ ,]+([\d.]+)(?:\s*[,/]\s*([\d.]+%?))?\s*\)')
COLOR = re.compile(r'#[0-9a-fA-F]{3,8}\b|rgba?\([^)]*\)|\b(?:white|black|transparent)\b')


def a_rgba(txt):
    txt = txt.strip()
    low = txt.lower()
    if low in NOMBRES:
        return NOMBRES[low]
    m = HEX.fullmatch(txt)
    if m:
        h = m.group(1)
        if len(h) in (3, 4):
            h = ''.join(c * 2 for c in h)
        r, g, b = int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16)
        a = int(h[6:8], 16) / 255 if len(h) == 8 else 1
        return r, g, b, a
    m = RGB.fullmatch(txt)
    if m:
        a = m.group(4)
        a = 1 if a is None else (float(a[:-1]) / 100 if a.endswith('%') else float(a))
        return float(m.group(1)), float(m.group(2)), float(m.group(3)), a
    return None


def luminosidad(rgba):
    r, g, b, _ = rgba
    return 0.2126 * (r / 255) + 0.7152 * (g / 255) + 0.0722 * (b / 255)


def saturacion(rgba):
    r, g, b, _ = rgba
    return colorsys.rgb_to_hsv(r / 255, g / 255, b / 255)[1]


def fondo_oscuro(l):
    if l > 0.97:
        return '#171d33'
    if l > 0.92:
        return '#1b2240'
    return '#222a4b'


def mapear_fondo(rgba):
    """Solo fondos claros y poco saturados; los colores intensos son de marca."""
    if rgba[3] < 0.5:
        return None
    l = luminosidad(rgba)
    if l > 0.82 and saturacion(rgba) < 0.35:
        return fondo_oscuro(l)
    if l > 0.82:  # pasteles (azul claro, verde claro...): se oscurecen conservando el tono
        r, g, b, _ = rgba
        h, s, _v = colorsys.rgb_to_hsv(r / 255, g / 255, b / 255)
        rr, gg, bb = colorsys.hsv_to_rgb(h, min(0.55, s + 0.1), 0.28)
        return '#%02x%02x%02x' % (int(rr * 255), int(gg * 255), int(bb * 255))
    return None


def mapear_texto(rgba):
    if rgba[3] < 0.5:
        return None
    l = luminosidad(rgba)
    if l < 0.22 and saturacion(rgba) < 0.6:
        return '#e6e9f5'
    if l < 0.5 and saturacion(rgba) < 0.35:
        return '#a9b2d3'
    if l < 0.42:  # azules/verdes/rojos oscuros usados como texto
        r, g, b, _ = rgba
        h, s, _v = colorsys.rgb_to_hsv(r / 255, g / 255, b / 255)
        rr, gg, bb = colorsys.hsv_to_rgb(h, min(s, 0.55), 0.92)
        return '#%02x%02x%02x' % (int(rr * 255), int(gg * 255), int(bb * 255))
    return None


def mapear_borde(rgba):
    if rgba[3] < 0.3:
        return None
    if luminosidad(rgba) > 0.7:
        return 'rgba(255,255,255,.14)'
    return None


def reemplazar_colores(valor, mapa):
    cambio = [False]

    def f(m):
        rgba = a_rgba(m.group(0))
        if rgba:
            nuevo = mapa(rgba)
            if nuevo:
                cambio[0] = True
                return nuevo
        return m.group(0)

    return COLOR.sub(f, valor), cambio[0]


def declaraciones(bloque):
    out = []
    for d in re.split(r';(?![^()]*\))', bloque):
        if ':' not in d:
            continue
        prop, val = d.split(':', 1)
        out.append((prop.strip().lower(), val.strip()))
    return out


TEXTO_VAR = re.compile(r'(ink|text|muted|heading|title|fg|slate|gray|grey|dark)', re.I)
FONDO_VAR = re.compile(r'(bg|surface|card|soft|paper|panel|white|light|cream)', re.I)
BORDE_VAR = re.compile(r'(line|border|divider|hairline)', re.I)


def convertir_var(prop, v):
    """Variables de color con nombre de texto/fondo/borde: se invierten; las de marca no."""
    rgba = a_rgba(v)
    if not rgba:
        return None
    if BORDE_VAR.search(prop):
        return mapear_borde(rgba)
    if TEXTO_VAR.search(prop):
        return mapear_texto(rgba)
    if FONDO_VAR.search(prop):
        return mapear_fondo(rgba)
    return None


VARS = {}
VAR_USO = re.compile(r'var\(\s*--([\w-]+)\s*(?:,[^)]*)?\)')


def recolectar_vars(css):
    for nombre, valor in re.findall(r'--([\w-]+)\s*:\s*([^;}{]+)', css):
        valor = valor.strip()
        if a_rgba(valor) and nombre not in VARS:
            VARS[nombre] = valor


def resolver_vars(v):
    return VAR_USO.sub(lambda m: VARS.get(m.group(1), m.group(0)), v)


def convertir_decls(decls):
    res = []
    for prop, val in decls:
        v = val.replace('!important', '').strip()
        if not prop.startswith('--'):
            v = resolver_vars(v)
        if prop.startswith('--'):
            nuevo = convertir_var(prop, v)
            if nuevo:
                res.append((prop, nuevo))
            continue
        if 'var(' in v:
            continue
        if prop in ('background', 'background-color'):
            if 'gradient' in v:
                colores = COLOR.findall(v)
                rgbas = [a_rgba(c) for c in colores]
                if rgbas and all(r and (r[3] < 0.5 or luminosidad(r) > 0.82 and saturacion(r) < 0.35) for r in rgbas) and 'url(' not in v:
                    res.append(('background', 'linear-gradient(135deg, #1b2240, #171d33)'))
                continue
            if 'url(' in v:
                continue
            nuevo, cambio = reemplazar_colores(v, mapear_fondo)
            if cambio:
                res.append((prop if prop == 'background-color' else 'background', nuevo))
        elif prop == 'color':
            nuevo, cambio = reemplazar_colores(v, mapear_texto)
            if cambio:
                res.append((prop, nuevo))
        elif prop.startswith('border') or prop == 'outline-color' or prop == 'outline':
            nuevo, cambio = reemplazar_colores(v, mapear_borde)
            if cambio:
                res.append((prop, nuevo))
        elif prop in ('fill', 'stroke'):
            nuevo, cambio = reemplazar_colores(v, mapear_texto)
            if cambio:
                res.append((prop, nuevo))
    return res


def quitar_comentarios(css):
    css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    return re.sub(r'@(?:import|charset)\s+(?:url\([^)]*\)|"[^"]*"|\'[^\']*\')[^;]*;', '', css)


def bloques(css, i=0):
    """Divide en (cabecera, cuerpo) al nivel actual, respetando llaves anidadas."""
    res = []
    n = len(css)
    while i < n:
        j = css.find('{', i)
        if j == -1:
            break
        cab = css[i:j].strip()
        prof, k = 1, j + 1
        while k < n and prof:
            if css[k] == '{':
                prof += 1
            elif css[k] == '}':
                prof -= 1
            k += 1
        res.append((cab, css[j + 1:k - 1]))
        i = k
    return res


def seleccion_segura(sel):
    sel = sel.strip()
    if not sel or '@' in sel or 'var(' in sel:
        return None
    if sel == ':root':
        return PREFIJO.strip()
    if re.match(r'^(html|:root|\*)\b', sel) and not sel.startswith('html '):
        return None
    if sel.startswith('html ') or sel.startswith('body'):
        pass
    return PREFIJO + re.sub(r'^body\b', 'body', sel)


def procesar(css, salida, medios=''):
    for cab, cuerpo in bloques(quitar_comentarios(css)):
        if cab.startswith('@media') or cab.startswith('@supports'):
            interno = []
            procesar(cuerpo, interno)
            if interno:
                salida.append(cab + ' {\n' + '\n'.join('  ' + l for l in interno) + '\n}')
            continue
        if cab.startswith('@'):
            continue
        decls = convertir_decls(declaraciones(cuerpo))
        if not decls:
            continue
        sels = [seleccion_segura(s) for s in re.split(r',(?![^()]*\))', cab)]
        sels = [s for s in sels if s]
        if not sels:
            continue
        salida.append(',\n'.join(sels) + ' {' + ' '.join(f'{p}: {v} !important;' for p, v in decls) + '}')


def fuentes():
    for f in sorted((RAIZ / 'public/css').glob('*.css')):
        if f.stem in EXCLUIR or f.stem.startswith('sitio'):
            continue
        yield 'css', f, f.read_text(encoding='utf-8', errors='ignore')
    for f in sorted((RAIZ / 'resources/views').rglob('*.blade.php')):
        if 'sitio' in f.parts or f.name == 'portada.blade.php':
            continue
        yield 'blade', f, f.read_text(encoding='utf-8', errors='ignore')


def estilos_en_linea(txt, salida, vistos):
    """style="background:#f7f8fc" -> regla por atributo, para que el modo oscuro tambien los cubra."""
    for m in re.finditer(r'style="([^"]*)"', txt):
        attr = m.group(1)
        if '{{' in attr or '{!!' in attr or '@' in attr:
            continue
        for d in attr.split(';'):
            d = d.strip()
            if ':' not in d:
                continue
            prop, val = [x.strip() for x in d.split(':', 1)]
            prop = prop.lower()
            if prop in ('background', 'background-color'):
                if 'gradient' in val or 'url(' in val:
                    continue
                nuevo, cambio = reemplazar_colores(resolver_vars(val), mapear_fondo)
                clave = 'background'
            elif prop == 'color':
                nuevo, cambio = reemplazar_colores(resolver_vars(val), mapear_texto)
                clave = 'color'
            elif prop.startswith('border'):
                nuevo, cambio = reemplazar_colores(resolver_vars(val), mapear_borde)
                clave = prop
            else:
                continue
            if cambio and d not in vistos:
                vistos.add(d)
                salida.append('%s[style*="%s"] {%s: %s !important;}' % (PREFIJO, d.replace('"', "'"), clave, nuevo))


def main():
    for _tipo, _f, txt in fuentes():
        if _tipo == 'css':
            recolectar_vars(quitar_comentarios(txt))
        else:
            for m in re.finditer(r'<style[^>]*>(.*?)</style>', txt, flags=re.S):
                recolectar_vars(quitar_comentarios(m.group(1)))
    salida = []
    vistos = set()
    for _tipo, _f, txt in fuentes():
        if _tipo == 'blade':
            estilos_en_linea(txt, salida, vistos)
    for f in sorted((RAIZ / 'public/css').glob('*.css')):
        if f.stem in EXCLUIR or f.stem.startswith('sitio'):
            continue
        procesar(f.read_text(encoding='utf-8', errors='ignore'), salida)
    vistas = RAIZ / 'resources/views'
    for f in sorted(vistas.rglob('*.blade.php')):
        if 'sitio' in f.parts or f.name == 'portada.blade.php':
            continue
        txt = f.read_text(encoding='utf-8', errors='ignore')
        for m in re.finditer(r'<style[^>]*>(.*?)</style>', txt, flags=re.S):
            css = re.sub(r'\{\{.*?\}\}|\{!!.*?!!\}|@[a-z]+\([^)]*\)', 'x', m.group(1))
            procesar(css, salida)
    cabecera = (
        '/* Generado por scripts/generar_tema_oscuro.py a partir de los estilos del sistema. No editar a mano:\n'
        '   los ajustes manuales van en tema-oscuro-base.css */\n'
    )
    SALIDA.write_text(cabecera + '\n'.join(salida) + '\n', encoding='utf-8', newline='')
    print(len(salida), 'reglas;', SALIDA.stat().st_size // 1024, 'KB')


if __name__ == '__main__':
    main()
