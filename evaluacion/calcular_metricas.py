#!/usr/bin/env python3
"""
Calcula métricas reproducibles de clasificación de incidencias para SmartCampus AI
cruzando evaluacion/dataset_prueba.csv con el CSV exportado desde ia_interacciones.

Uso:
    python evaluacion/calcular_metricas.py
    python evaluacion/calcular_metricas.py --dataset evaluacion/dataset_prueba.csv --resultados evaluacion/resultados_ia.csv
    python evaluacion/calcular_metricas.py --incluir-repetidos
"""

from __future__ import annotations

import argparse
import sys
from pathlib import Path

try:
    import pandas as pd
    from sklearn.metrics import (
        accuracy_score,
        classification_report,
        confusion_matrix,
        f1_score,
        precision_score,
        recall_score,
    )
except ImportError as exc:
    print(
        "Faltan dependencias de Python. Instala con:\n"
        "  pip install pandas scikit-learn\n"
        f"Detalle: {exc}",
        file=sys.stderr,
    )
    sys.exit(1)

MODALIDAD_LABEL = {
    "reglas": "reglas",
    "gemini_texto": "texto",
    "gemini_imagen": "imagen",
    "gemini_multimodal": "multimodal",
}
ORDEN_MODALIDADES = ["reglas", "texto", "imagen", "multimodal"]


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Calcula métricas de evaluación de IA para SmartCampus AI."
    )
    parser.add_argument(
        "--dataset",
        default="evaluacion/dataset_prueba.csv",
        help="Ruta al CSV de ground truth (por defecto: evaluacion/dataset_prueba.csv)",
    )
    parser.add_argument(
        "--resultados",
        default="evaluacion/resultados_ia.csv",
        help="Ruta al CSV exportado desde ia_interacciones (por defecto: evaluacion/resultados_ia.csv)",
    )
    parser.add_argument(
        "--incluir-repetidos",
        action="store_true",
        help="Evaluar todas las ejecuciones en lugar de tomar solo la más reciente por (caso, metodo).",
    )
    return parser.parse_args()


def normalizar_exitosa(series: pd.Series) -> pd.Series:
    return series.astype(str).str.strip().str.lower().isin(["1", "true", "si", "sí", "yes"])


def imprimir_matriz_confusion(y_true: pd.Series, y_pred: pd.Series, titulo: str) -> None:
    etiquetas = sorted(set(y_true.astype(str)).union(set(y_pred.astype(str))))
    matriz = confusion_matrix(y_true, y_pred, labels=etiquetas)
    df_cm = pd.DataFrame(
        matriz,
        index=[f"real:{e}" for e in etiquetas],
        columns=[f"pred:{e}" for e in etiquetas],
    )
    print(f"\n  Matriz de confusión ({titulo}):")
    print(df_cm.to_string(col_space=8))


def main() -> int:
    args = parse_args()
    dataset_path = Path(args.dataset)
    resultados_path = Path(args.resultados)

    if not dataset_path.is_file():
        print(f"ERROR: No existe el dataset: {dataset_path}", file=sys.stderr)
        return 1
    if not resultados_path.is_file():
        print(
            f"ERROR: No existe el archivo de resultados: {resultados_path}\n"
            "Primero ejecuta: php artisan smartcampus:exportar-eval",
            file=sys.stderr,
        )
        return 1

    df_ref = pd.read_csv(dataset_path, dtype=str).fillna("")
    df_res = pd.read_csv(resultados_path)

    for col in ("caso", "categoria_real", "prioridad_real"):
        if col not in df_ref.columns:
            print(f"ERROR: Falta la columna '{col}' en {dataset_path}", file=sys.stderr)
            return 1

    for col in ("caso", "metodo", "categoria", "prioridad", "tiempo_ms", "exitosa"):
        if col not in df_res.columns:
            print(f"ERROR: Falta la columna '{col}' en {resultados_path}", file=sys.stderr)
            return 1

    if "origen" in df_res.columns:
        df_res = df_res[df_res["origen"].astype(str).str.strip() == "evaluacion"].copy()

    if df_res.empty:
        print("No hay registros con origen = 'evaluacion' para analizar.")
        return 0

    df_res["caso"] = df_res["caso"].astype(str).str.strip()
    df_ref["caso"] = df_ref["caso"].astype(str).str.strip()
    df_res["metodo"] = df_res["metodo"].astype(str).str.strip()
    df_res["modalidad"] = df_res["metodo"].map(lambda m: MODALIDAD_LABEL.get(m, m))
    df_res["exitosa_bool"] = normalizar_exitosa(df_res["exitosa"])
    df_res["tiempo_ms"] = pd.to_numeric(df_res["tiempo_ms"], errors="coerce")

    if not args.incluir_repetidos:
        if "id" in df_res.columns:
            df_res = df_res.sort_values("id")
        df_res = df_res.drop_duplicates(subset=["caso", "metodo"], keep="last")
        print(
            "Nota: se tomó la ejecución más reciente por (caso, metodo). "
            "Usa --incluir-repetidos para analizar todas las corridas.\n"
        )

    resumen_comparativo = []
    modalidades_presentes = [
        m for m in ORDEN_MODALIDADES if m in set(df_res["modalidad"])
    ] + sorted(set(df_res["modalidad"]) - set(ORDEN_MODALIDADES))

    print("=" * 80)
    print("SMARTCAMPUS AI — MÉTRICAS DE EVALUACIÓN DE IA (DATOS SINTÉTICOS)")
    print("=" * 80)
    print(f"Dataset:    {dataset_path} ({len(df_ref)} casos de referencia)")
    print(f"Resultados: {resultados_path} ({len(df_res)} registros tras filtrado)")
    print("Aviso: en modalidad 'imagen', la columna 'confianza' incluye el tope max_confianza_imagen = 70.")

    for modalidad in modalidades_presentes:
        sub_all = df_res[df_res["modalidad"] == modalidad].copy()
        fallidos = int((~sub_all["exitosa_bool"]).sum())
        sub_ok = sub_all[sub_all["exitosa_bool"]].copy()

        print("\n" + "-" * 80)
        print(f"MODALIDAD: {modalidad.upper()}")
        print("-" * 80)

        if sub_ok.empty:
            print(f"  Evaluados exitosos (n): 0 | Fallidos: {fallidos}")
            continue

        merged = pd.merge(sub_ok, df_ref, on="caso", how="inner")
        sin_match = len(sub_ok) - len(merged)
        if sin_match > 0:
            print(f"  Aviso: {sin_match} registro(s) exitoso(s) no coincidieron con '{dataset_path}'.")

        if merged.empty:
            print(f"  Evaluados exitosos cruzados (n): 0 | Fallidos: {fallidos}")
            continue

        y_cat_true = merged["categoria_real"].astype(str).str.strip()
        y_cat_pred = merged["categoria"].fillna("").astype(str).str.strip()
        y_pri_true = merged["prioridad_real"].astype(str).str.strip()
        y_pri_pred = merged["prioridad"].fillna("").astype(str).str.strip()

        tiempos = merged["tiempo_ms"].dropna()
        t_prom = float(tiempos.mean()) if not tiempos.empty else 0.0
        t_min = float(tiempos.min()) if not tiempos.empty else 0.0
        t_max = float(tiempos.max()) if not tiempos.empty else 0.0

        n = len(merged)
        cat_acc = accuracy_score(y_cat_true, y_cat_pred)
        cat_p_macro = precision_score(y_cat_true, y_cat_pred, average="macro", zero_division=0)
        cat_r_macro = recall_score(y_cat_true, y_cat_pred, average="macro", zero_division=0)
        cat_f1_macro = f1_score(y_cat_true, y_cat_pred, average="macro", zero_division=0)
        cat_p_w = precision_score(y_cat_true, y_cat_pred, average="weighted", zero_division=0)
        cat_r_w = recall_score(y_cat_true, y_cat_pred, average="weighted", zero_division=0)
        cat_f1_w = f1_score(y_cat_true, y_cat_pred, average="weighted", zero_division=0)

        pri_acc = accuracy_score(y_pri_true, y_pri_pred)
        pri_f1_macro = f1_score(y_pri_true, y_pri_pred, average="macro", zero_division=0)
        pri_f1_w = f1_score(y_pri_true, y_pri_pred, average="weighted", zero_division=0)

        print(f"  Casos evaluados (n): {n} | Fallidos: {fallidos}")
        print(f"  Tiempo (ms) -> promedio: {t_prom:.1f} | mínimo: {t_min:.0f} | máximo: {t_max:.0f}")

        if modalidad == "imagen" and "confianza" in merged.columns:
            conf = pd.to_numeric(merged["confianza"], errors="coerce").dropna()
            if not conf.empty:
                print(
                    f"  Confianza (tope 70 aplicado) -> promedio: {conf.mean():.1f} | máx: {conf.max():.0f}"
                )

        print("\n  Reporte por CATEGORÍA:")
        print(
            classification_report(
                y_cat_true,
                y_cat_pred,
                digits=3,
                zero_division=0,
            )
        )
        print(
            f"  Categoría Macro    -> P={cat_p_macro:.3f} | R={cat_r_macro:.3f} | F1={cat_f1_macro:.3f}\n"
            f"  Categoría Weighted -> P={cat_p_w:.3f} | R={cat_r_w:.3f} | F1={cat_f1_w:.3f}"
        )

        imprimir_matriz_confusion(y_cat_true, y_cat_pred, f"categoría - {modalidad}")
        imprimir_matriz_confusion(y_pri_true, y_pri_pred, f"prioridad - {modalidad}")

        resumen_comparativo.append(
            {
                "modalidad": modalidad,
                "n": n,
                "fallidos": fallidos,
                "cat_acc": round(cat_acc, 3),
                "cat_p_macro": round(cat_p_macro, 3),
                "cat_r_macro": round(cat_r_macro, 3),
                "cat_f1_macro": round(cat_f1_macro, 3),
                "cat_f1_weighted": round(cat_f1_w, 3),
                "pri_acc": round(pri_acc, 3),
                "pri_f1_macro": round(pri_f1_macro, 3),
                "pri_f1_weighted": round(pri_f1_w, 3),
                "ms_prom": round(t_prom, 1),
                "ms_min": int(t_min),
                "ms_max": int(t_max),
            }
        )

    print("\n" + "=" * 80)
    print("COMPARACIÓN DIRECTA ENTRE MODALIDADES")
    print("=" * 80)
    if resumen_comparativo:
        df_comp = pd.DataFrame(resumen_comparativo)
        print(df_comp.to_string(index=False))
    else:
        print("No hubo suficientes casos exitosos cruzados para construir la tabla comparativa.")

    print("\nNota: resultados basados en casos sintéticos (tipo_dato = sintetico); no generalizar a producción.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
