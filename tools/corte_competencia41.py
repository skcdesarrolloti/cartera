"""Genera un corte mensual validado antes de publicarlo con Financiera.

python tools/corte_competencia41.py AAAA-MM-DD archivo.csv
CSV UTF-8, separado por punto y coma. Usar códigos estables, precio COP
sin separadores de miles y área decimal en m². Dejar vacíos los desconocidos.
Se admiten columnas opcionales adicionales de EXTRAS. Coordenadas solo del anuncio.
Homologar barrios, tipos y nombres antes de importar. Incluir solo fuentes
públicas o autorizadas de Cartagena. Revisar cobertura y extremos antes del commit.
"""
import argparse
import csv
import json
import math
from datetime import date
from pathlib import Path
from urllib.parse import urlsplit

ROOT = Path(__file__).resolve().parents[1]
FIRMS = ['Asesorar','Grupo Arenas','Inmobiliaria Cartagena Ltda.','Segrera Mutis','Vélez Palomino','Araújo & Segovia','B&G Inmobiliarios','Saher','Brisas del Mar','Ortega Ortega y Asociados','Habitar Caribe','Inmobiliaria Viviendas','Cartagena Inmuebles SAS','Bustamante','OG Realty Partners','Díaz Castro']
HEADER = 'firma;operacion;codigo;barrio;tipo;url;precio;area'.split(';')


EXTRAS = 'hab bath park level floor lot year admin lat lng state use furnished basis'.split()


def attributes(fields):
    result = {}
    for key, raw in fields.items():
        if not raw:
            continue
        if key in ('state', 'use', 'furnished', 'basis'):
            result[key] = raw
        elif key in ('lat', 'lng'):
            result[key] = float(raw.replace(',', '.'))
        else:
            result[key] = positive(raw)
    if 'lat' in result or 'lng' in result:
        if not (10 < result.get('lat', 0) < 10.9 and -75.9 < result.get('lng', 0) < -75):
            raise ValueError('Verifique ambas coordenadas en Cartagena')
    return result


def positive(raw):
    if not raw:
        return None
    value = float(raw.replace(',', '.'))
    if not math.isfinite(value) or value <= 0:
        raise ValueError('Precio o área inválidos')
    return value


def import_cut(day, source):
    folder = ROOT / 'app/Data/competencia'
    stamp = day.isoformat()
    if day > date.today() or list(folder.glob(stamp[:7] + '-*.json')):
        raise ValueError('Fecha futura o mes ya registrado')
    rows = []
    seen = set()
    with source.open(encoding='utf-8-sig', newline='') as stream:
        reader = csv.reader(stream, delimiter=';')
        header = next(reader, [])
        extra = header[len(HEADER):]
        if header[:len(HEADER)] != HEADER or len(set(extra)) != len(extra) or set(extra) - set(EXTRAS):
            raise ValueError(';'.join(HEADER))
        for num, fields in enumerate(reader, 2):
            name, op, code, zone, kind, url, price, area = map(str.strip, fields[:len(HEADER)])
            if len(fields) != len(header):
                raise ValueError(f'Columnas incompletas en fila {num}')
            meta = attributes(dict(zip(extra, map(str.strip, fields[len(HEADER):]))))
            key = (FIRMS.index(name), op, code.lower())
            link = urlsplit(url)
            if (key in seen or not code or op not in ('Arriendo', 'Venta')
                    or not kind or not link.hostname or link.scheme != 'https'):
                raise ValueError(f'Fila duplicada o inválida {num}')
            seen.add(key)
            rows.append([key[0], op, code, zone or 'Sin Precisar', kind, url,
                         positive(price), positive(area)] + ([meta] if meta else []))
    if not rows:
        raise ValueError('Corte vacío')
    with (folder / (stamp + '.json')).open('x', encoding='utf8', newline='\n') as out:
        out.write('[\n' + ',\n'.join(json.dumps(r, ensure_ascii=False)
                                    for r in sorted(rows)) + '\n]\n')
    print(len(rows), 'referencias en', len({r[0] for r in rows}), 'firmas')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('fecha', type=date.fromisoformat)
    parser.add_argument('csv', type=Path)
    args = parser.parse_args()
    import_cut(args.fecha, args.csv)
