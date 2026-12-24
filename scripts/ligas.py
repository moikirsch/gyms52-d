# -*- coding: utf-8 -*-
"""Corrige en data/base.csv las ligas de redes rotas o genéricas (facebook.com/profile.php sin id,
instagram.com/whatsapp, facebook.com/wix...).

- Si TotalPass, Fitpass, OSM o una hoja de Claude trae la liga completa, la repone.
- Si no, la vacía y la anota en data/limpiar.csv para que publicar.py --actualizar también la borre en WordPress.
- Las de Google que perdieron su id vuelven a la cola de detalles.py, que trae la liga completa.
Antes aplica data/correcciones.csv (place_id, nombre, campo, valor), las correcciones hechas a mano. En "campo" va una
columna de la base, "ocultar" (a borrador en WordPress) o "cerrar" (a borrador y no vuelve a entrar a la base).
No necesita secretos y se puede correr las veces que sea: si no hay nada que corregir, no cambia nada.
"""
import glob
import json
import os

import pandas as pd

from comun import liga_red

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
RUTA_LIMPIAR = os.path.join(RAIZ, "data", "limpiar.csv")
REDES = ("facebook", "instagram", "tiktok")


def ligas_de_fuentes():
    """{(clave, red): liga} con las ligas válidas que traen las fuentes. La clave es un place_id, fuente_id u osm_id."""
    mapa = {}

    def agrega(clave, *urls):
        for red in REDES:
            for u in urls:
                liga = liga_red(red, u)
                if clave and liga:
                    mapa[(clave, red)] = liga

    for ruta in sorted(glob.glob(os.path.join(RAIZ, "data", "osm", "*.jsonl"))):
        for linea in open(ruta, encoding="utf-8"):
            o = json.loads(linea)
            t = o.get("tags") or {}
            agrega("osm:" + str(o.get("osm_id", "")), *(t.get(c, "") for c in ("website", "contact:website", "contact:facebook", "contact:instagram")))
    for ruta in sorted(glob.glob(os.path.join(RAIZ, "data", "fuentes", "*.jsonl"))):
        for linea in open(ruta, encoding="utf-8"):
            o = json.loads(linea)
            agrega(f"{o.get('fuente')}:{o.get('id_fuente')}", o.get("sitio_web") or "")
    for ruta in sorted(glob.glob(os.path.join(RAIZ, "data", "claude", "*.csv"))):
        for r in pd.read_csv(ruta, dtype=str).fillna("").to_dict("records"):
            agrega(r.get("place_id", ""), r.get("facebook", ""), r.get("instagram", ""), r.get("tiktok", ""))
    return mapa


def agregar_filas(archivo, filas):
    """Agrega al CSV las filas que no estén ya con el mismo wp_id y motivo."""
    ruta = os.path.join(RAIZ, "data", archivo)
    previas = pd.read_csv(ruta, dtype=str).fillna("")
    ya = set(zip(previas.wp_id, previas.motivo))
    nuevas = [f for f in filas if (f["wp_id"], f["motivo"]) not in ya]
    if nuevas:
        pd.concat([previas, pd.DataFrame(nuevas)]).to_csv(ruta, index=False)
    return len(nuevas)


def aplicar_correcciones(base):
    """Aplica data/correcciones.csv sobre la base. Devuelve cuántos campos cambió."""
    ruta = os.path.join(RAIZ, "data", "correcciones.csv")
    if not os.path.exists(ruta):
        return 0
    idx = {p: i for i, p in enumerate(base.place_id)}
    cambios, ocultar, cerrar = 0, [], []
    for c in pd.read_csv(ruta, dtype=str).fillna("").itertuples():
        i = idx.get(c.place_id)
        if i is None:
            continue
        if c.campo in ("ocultar", "cerrar"):
            fila = {"wp_id": base.at[i, "wp_id"], "nombre": base.at[i, "nombre"], "place_id": c.place_id, "motivo": c.valor, "retirado_el": ""}
            ocultar.append(fila)
            if c.campo == "cerrar":
                cerrar.append(fila)
        elif base.at[i, c.campo] != c.valor:
            base.at[i, c.campo] = c.valor
            base.at[i, "pendiente_sync"] = "1"
            cambios += 1
    n = agregar_filas("retirar.csv", ocultar)
    agregar_filas("cerrados.csv", cerrar)
    print(f"Correcciones: {cambios} campos, {n} fichas por ocultar")
    return cambios


def main():
    ruta = os.path.join(RAIZ, "data", "base.csv")
    base = pd.read_csv(ruta, dtype=str).fillna("")
    if aplicar_correcciones(base):
        base.to_csv(ruta, index=False)
    malas = [(i, red, v) for red in REDES for i, v in base[red].items() if v and liga_red(red, v) != v]
    if not malas:
        print("Ligas: nada que corregir")
        return
    fuentes = ligas_de_fuentes()
    repuestas, vaciadas, a_google = 0, [], 0
    for i, red, antes in malas:
        r = base.loc[i]
        claves = [r.place_id, "osm:" + r.osm_id] + r.fuente_ids.split("|")
        nueva = liga_red(red, antes) or next((fuentes[(c, red)] for c in claves if (c, red) in fuentes), "")
        base.at[i, red] = nueva
        base.at[i, "pendiente_sync"] = "1"
        if nueva:
            repuestas += 1
            continue
        if r.wp_id:
            vaciadas.append({"wp_id": r.wp_id, "nombre": r.nombre, "campo": red, "antes": antes, "limpiado_el": ""})
        if red == "facebook" and "profile.php" in antes and not r.sitio_web and r.place_id.startswith("ChIJ"):
            base.at[i, "detalles_el"] = ""
            a_google += 1
    base.to_csv(ruta, index=False)
    if vaciadas:
        previas = pd.read_csv(RUTA_LIMPIAR, dtype=str).fillna("") if os.path.exists(RUTA_LIMPIAR) else pd.DataFrame()
        pd.concat([previas, pd.DataFrame(vaciadas)]).to_csv(RUTA_LIMPIAR, index=False)
    print(f"Ligas: {len(malas)} malas, {repuestas} repuestas, {len(malas) - repuestas} vaciadas, {a_google} regresan a la cola de Google")


if __name__ == "__main__":
    main()
