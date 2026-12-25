#!/usr/bin/env python3
"""
Genera los 4 gráficos de evaluación experimental de IA para SmartCampus AI
a partir de evaluacion/dataset_prueba.csv y evaluacion/resultados_ia.csv.

Reglas de filtrado (idénticas a evaluacion/calcular_metricas.py):
- Solo registros con origen = 'evaluacion'.
- Se toma la ejecución más reciente (mayor id) por (caso, metodo).
- Para el cálculo de métricas se filtran únicamente ejecuciones exitosas (exitosa == 1).

Salida (300 DPI, estilo formal APA 7, fondo blanco):
- evaluacion/graficos/01_comparacion_metricas.png
- evaluacion/graficos/02_matrices_confusion_categoria.png
- evaluacion/graficos/03_matrices_confusion_prioridad.png
- evaluacion/graficos/04_f1_vs_latencia.png
"""

from __future__ import annotations

from pathlib import Path

import matplotlib.pyplot as plt
import matplotlib.patches as mpatches
import numpy as np
import pandas as pd
import seaborn as sns
from sklearn.metrics import (
    accuracy_score,
    confusion_matrix,
    f1_score,
    precision_score,
    recall_score,
)

# ---------------------------------------------------------------------------
# Configuración global (estilo formal, sobrio, apto para impresión / APA 7)
# ---------------------------------------------------------------------------
ROOT = Path(__file__).resolve().parent.parent
DATASET_PATH = ROOT / "evaluacion" / "dataset_prueba.csv"
RESULTADOS_PATH = ROOT / "evaluacion" / "resultados_ia.csv"
OUT_DIR = ROOT / "evaluacion" / "graficos"

FUENTE_TEXTO = (
    "Fuente: Elaboración propia a partir de 35 casos sintéticos "
    "(evaluacion/dataset_prueba.csv)."
)

MODALIDAD_MAP = {
    "reglas": "reglas",
    "gemini_texto": "texto",
    "gemini_imagen": "imagen",
    "gemini_multimodal": "multimodal",
}
ORDEN_MODALIDADES = ["reglas", "texto", "imagen", "multimodal"]
ETIQUETA_MODALIDAD = {
    "reglas": "Reglas",
    "texto": "Texto (Gemini)",
    "imagen": "Imagen (Gemini)",
    "multimodal": "Multimodal (Gemini)",
}
ORDEN_PRIORIDAD = ["Crítica", "Alta", "Media", "Baja"]

# Paleta sobria, distinguible tanto en color como en escala de grises
COLORES_MODALIDAD = {
    "reglas": "#8C96A0",      # gris pizarra neutro (línea base)
    "texto": "#1F4E79",       # azul marino académico
    "imagen": "#4E8A8B",      # verde azulado sobrio
    "multimodal": "#7F3F4F",  # borgoña apagado
}
HATCHES_MODALIDAD = {
    "reglas": "",
    "texto": "",
    "imagen": "",
    "multimodal": "",
}


def configurar_estilo() -> None:
    plt.rcParams.update(
        {
            "figure.facecolor": "white",
            "axes.facecolor": "white",
            "savefig.facecolor": "white",
            "font.family": "serif",
            "font.serif": ["Times New Roman", "DejaVu Serif", "Liberation Serif"],
            "axes.edgecolor": "#333333",
            "axes.linewidth": 0.8,
            "axes.labelcolor": "#111111",
            "xtick.color": "#222222",
            "ytick.color": "#222222",
            "text.color": "#111111",
            "grid.color": "#CCCCCC",
            "grid.linestyle": "--",
            "grid.linewidth": 0.6,
            "legend.frameon": True,
            "legend.facecolor": "white",
            "legend.edgecolor": "#CCCCCC",
        }
    )


def normalizar_exitosa(series: pd.Series) -> pd.Series:
    return series.astype(str).str.strip().str.lower().isin(["1", "true", "si", "sí", "yes"])


def cargar_datos() -> tuple[pd.DataFrame, dict[str, dict]]:
    df_ref = pd.read_csv(DATASET_PATH, dtype=str).fillna("")
    df_res = pd.read_csv(RESULTADOS_PATH)

    if "origen" in df_res.columns:
        df_res = df_res[df_res["origen"].astype(str).str.strip() == "evaluacion"].copy()

    df_ref["caso"] = df_ref["caso"].astype(str).str.strip()
    df_res["caso"] = df_res["caso"].astype(str).str.strip()
    df_res["metodo"] = df_res["metodo"].astype(str).str.strip()
    df_res["modalidad"] = df_res["metodo"].map(lambda m: MODALIDAD_MAP.get(m, m))
    df_res["exitosa_bool"] = normalizar_exitosa(df_res["exitosa"])
    df_res["tiempo_ms"] = pd.to_numeric(df_res["tiempo_ms"], errors="coerce")

    if "id" in df_res.columns:
        df_res = df_res.sort_values("id")
    df_res = df_res.drop_duplicates(subset=["caso", "metodo"], keep="last")

    datos_mod: dict[str, dict] = {}
    for mod in ORDEN_MODALIDADES:
        sub_all = df_res[df_res["modalidad"] == mod].copy()
        fallidos = int((~sub_all["exitosa_bool"]).sum())
        sub_ok = sub_all[sub_all["exitosa_bool"]].copy()
        merged = pd.merge(sub_ok, df_ref, on="caso", how="inner")

        yc_t = merged["categoria_real"].astype(str).str.strip()
        yc_p = merged["categoria"].fillna("").astype(str).str.strip()
        yp_t = merged["prioridad_real"].astype(str).str.strip()
        yp_p = merged["prioridad"].fillna("").astype(str).str.strip()
        tiempos = merged["tiempo_ms"].dropna()

        datos_mod[mod] = {
            "n": len(merged),
            "fallidos": fallidos,
            "merged": merged,
            "yc_t": yc_t,
            "yc_p": yc_p,
            "yp_t": yp_t,
            "yp_p": yp_p,
            "cat_acc": accuracy_score(yc_t, yc_p),
            "cat_p_macro": precision_score(yc_t, yc_p, average="macro", zero_division=0),
            "cat_r_macro": recall_score(yc_t, yc_p, average="macro", zero_division=0),
            "cat_f1_macro": f1_score(yc_t, yc_p, average="macro", zero_division=0),
            "cat_f1_weighted": f1_score(yc_t, yc_p, average="weighted", zero_division=0),
            "pri_acc": accuracy_score(yp_t, yp_p),
            "pri_p_macro": precision_score(yp_t, yp_p, average="macro", zero_division=0),
            "pri_r_macro": recall_score(yp_t, yp_p, average="macro", zero_division=0),
            "pri_f1_macro": f1_score(yp_t, yp_p, average="macro", zero_division=0),
            "pri_f1_weighted": f1_score(yp_t, yp_p, average="weighted", zero_division=0),
            "ms_prom": float(tiempos.mean()) if not tiempos.empty else 0.0,
            "ms_min": int(tiempos.min()) if not tiempos.empty else 0,
            "ms_max": int(tiempos.max()) if not tiempos.empty else 0,
        }

    return df_ref, datos_mod


def grafico_01_comparacion_metricas(datos_mod: dict[str, dict]) -> Path:
    metricas_labels = ["Accuracy", "Precision\nMacro", "Recall\nMacro", "F1\nMacro"]
    cat_keys = ["cat_acc", "cat_p_macro", "cat_r_macro", "cat_f1_macro"]
    pri_keys = ["pri_acc", "pri_p_macro", "pri_r_macro", "pri_f1_macro"]

    fig, axes = plt.subplots(1, 2, figsize=(12.6, 5.4), sharey=True)
    x = np.arange(len(metricas_labels))
    bar_w = 0.19
    offsets = np.array([-1.5, -0.5, 0.5, 1.5]) * bar_w

    paneles = [
        (axes[0], "Clasificación de Categoría (7 clases)", cat_keys),
        (axes[1], "Clasificación de Prioridad (4 niveles)", pri_keys),
    ]

    for ax, titulo, keys in paneles:
        ax.set_axisbelow(True)
        ax.yaxis.grid(True, alpha=0.55)
        for i, mod in enumerate(ORDEN_MODALIDADES):
            vals = [datos_mod[mod][k] for k in keys]
            bars = ax.bar(
                x + offsets[i],
                vals,
                width=bar_w,
                color=COLORES_MODALIDAD[mod],
                edgecolor="#222222",
                linewidth=0.5,
                label=f"{ETIQUETA_MODALIDAD[mod]} (n={datos_mod[mod]['n']})",
            )
            for bar, v in zip(bars, vals):
                ax.text(
                    bar.get_x() + bar.get_width() / 2,
                    v + 0.014,
                    f"{v:.3f}",
                    ha="center",
                    va="bottom",
                    fontsize=6.9,
                    rotation=90,
                    color="#111111",
                )

        ax.set_title(titulo, fontsize=11.5, fontweight="bold", pad=12)
        ax.set_xticks(x)
        ax.set_xticklabels(metricas_labels, fontsize=9.5)
        ax.set_ylim(0, 1.09)
        ax.set_yticks(np.linspace(0, 1.0, 6))
        ax.spines["top"].set_visible(False)
        ax.spines["right"].set_visible(False)
        ax.tick_params(axis="y", labelsize=9)

    axes[0].set_ylabel("Valor de la métrica (0 – 1)", fontsize=10, labelpad=8)

    handles, labels = axes[0].get_legend_handles_labels()
    fig.legend(
        handles,
        labels,
        loc="upper center",
        bbox_to_anchor=(0.5, 0.90),
        ncol=4,
        fontsize=9,
        handlelength=1.4,
        columnspacing=1.6,
    )

    fig.suptitle(
        "Comparación de métricas de clasificación por modalidad",
        fontsize=13,
        fontweight="bold",
        y=0.975,
    )
    fig.text(
        0.5,
        0.012,
        FUENTE_TEXTO
        + " Solo ejecuciones exitosas más recientes por (caso, método).",
        ha="center",
        fontsize=8.3,
        style="italic",
        color="#444444",
    )

    fig.subplots_adjust(left=0.065, right=0.985, top=0.77, bottom=0.145, wspace=0.08)
    out = OUT_DIR / "01_comparacion_metricas.png"
    fig.savefig(out, dpi=300, bbox_inches="tight", pad_inches=0.18)
    plt.close(fig)
    return out


def grafico_02_matrices_confusion_categoria(
    df_ref: pd.DataFrame, datos_mod: dict[str, dict]
) -> Path:
    categorias = sorted(df_ref["categoria_real"].astype(str).str.strip().unique())
    etiquetas_cortas = [
        c.replace("Infraestructura", "Infraestr.").replace("Equipamiento", "Equipam.")
        for c in categorias
    ]

    fig, axes = plt.subplots(2, 2, figsize=(12.4, 10.6))
    incisos = ["(a)", "(b)", "(c)", "(d)"]

    vmax_global = max(
        int(confusion_matrix(datos_mod[m]["yc_t"], datos_mod[m]["yc_p"], labels=categorias).max())
        for m in ORDEN_MODALIDADES
    )

    for ax, mod, inc in zip(axes.flat, ORDEN_MODALIDADES, incisos):
        d = datos_mod[mod]
        cm = confusion_matrix(d["yc_t"], d["yc_p"], labels=categorias)
        aciertos = int(np.trace(cm))
        n = d["n"]
        pct = 100.0 * aciertos / n if n > 0 else 0.0

        sns.heatmap(
            cm,
            ax=ax,
            annot=True,
            fmt="d",
            cmap="Blues",
            vmin=0,
            vmax=vmax_global,
            cbar=False,
            linewidths=0.6,
            linecolor="#DCDCDC",
            xticklabels=etiquetas_cortas,
            yticklabels=etiquetas_cortas,
            annot_kws={"size": 9.5, "weight": "normal"},
        )
        # Resaltar borde sutil de la diagonal principal
        for k in range(len(categorias)):
            ax.add_patch(
                mpatches.Rectangle(
                    (k, k),
                    1,
                    1,
                    fill=False,
                    edgecolor="#1F4E79",
                    linewidth=1.2,
                )
            )

        ax.set_title(
            f"{inc} {ETIQUETA_MODALIDAD[mod]}  |  Aciertos: {aciertos}/{n} ({pct:.1f}%)",
            fontsize=10.8,
            fontweight="bold",
            pad=10,
        )
        ax.set_xlabel("Predicción", fontsize=9.5, labelpad=6)
        ax.set_ylabel("Real", fontsize=9.5, labelpad=6)
        ax.tick_params(axis="x", rotation=30, labelsize=8.5)
        ax.tick_params(axis="y", rotation=0, labelsize=8.5)

    # Barra de color común a la derecha
    cbar_ax = fig.add_axes([0.925, 0.22, 0.016, 0.56])
    norm = plt.Normalize(vmin=0, vmax=vmax_global)
    sm = plt.cm.ScalarMappable(cmap="Blues", norm=norm)
    sm.set_array([])
    cbar = fig.colorbar(sm, cax=cbar_ax)
    cbar.set_label("Cantidad de casos", fontsize=9.5, labelpad=8)
    cbar.set_ticks(range(0, vmax_global + 1))
    cbar.ax.tick_params(labelsize=8.5)

    fig.suptitle(
        "Matrices de confusión por categoría según modalidad de clasificación",
        fontsize=13,
        fontweight="bold",
        y=0.975,
    )
    fig.text(
        0.47,
        0.012,
        FUENTE_TEXTO
        + " Los recuadros azules destacan la diagonal principal (aciertos).",
        ha="center",
        fontsize=8.5,
        style="italic",
        color="#444444",
    )

    fig.subplots_adjust(left=0.095, right=0.90, top=0.915, bottom=0.095, wspace=0.28, hspace=0.36)
    out = OUT_DIR / "02_matrices_confusion_categoria.png"
    fig.savefig(out, dpi=300, bbox_inches="tight", pad_inches=0.18)
    plt.close(fig)
    return out


def grafico_03_matrices_confusion_prioridad(datos_mod: dict[str, dict]) -> Path:
    fig, axes = plt.subplots(2, 2, figsize=(10.4, 8.8))
    incisos = ["(a)", "(b)", "(c)", "(d)"]

    vmax_global = max(
        int(confusion_matrix(datos_mod[m]["yp_t"], datos_mod[m]["yp_p"], labels=ORDEN_PRIORIDAD).max())
        for m in ORDEN_MODALIDADES
    )

    for ax, mod, inc in zip(axes.flat, ORDEN_MODALIDADES, incisos):
        d = datos_mod[mod]
        cm = confusion_matrix(d["yp_t"], d["yp_p"], labels=ORDEN_PRIORIDAD)
        aciertos = int(np.trace(cm))
        n = d["n"]
        pct = 100.0 * aciertos / n if n > 0 else 0.0

        sns.heatmap(
            cm,
            ax=ax,
            annot=True,
            fmt="d",
            cmap="Blues",
            vmin=0,
            vmax=vmax_global,
            cbar=False,
            linewidths=0.7,
            linecolor="#DCDCDC",
            xticklabels=ORDEN_PRIORIDAD,
            yticklabels=ORDEN_PRIORIDAD,
            annot_kws={"size": 11, "weight": "normal"},
        )
        for k in range(len(ORDEN_PRIORIDAD)):
            ax.add_patch(
                mpatches.Rectangle(
                    (k, k),
                    1,
                    1,
                    fill=False,
                    edgecolor="#1F4E79",
                    linewidth=1.3,
                )
            )

        ax.set_title(
            f"{inc} {ETIQUETA_MODALIDAD[mod]}  |  Aciertos: {aciertos}/{n} ({pct:.1f}%)",
            fontsize=10.8,
            fontweight="bold",
            pad=10,
        )
        ax.set_xlabel("Predicción", fontsize=9.8, labelpad=6)
        ax.set_ylabel("Real", fontsize=9.8, labelpad=6)
        ax.tick_params(axis="x", rotation=0, labelsize=9.2)
        ax.tick_params(axis="y", rotation=0, labelsize=9.2)

    cbar_ax = fig.add_axes([0.92, 0.22, 0.018, 0.56])
    norm = plt.Normalize(vmin=0, vmax=vmax_global)
    sm = plt.cm.ScalarMappable(cmap="Blues", norm=norm)
    sm.set_array([])
    cbar = fig.colorbar(sm, cax=cbar_ax)
    cbar.set_label("Cantidad de casos", fontsize=9.5, labelpad=8)
    cbar.set_ticks(range(0, vmax_global + 1))
    cbar.ax.tick_params(labelsize=8.5)

    fig.suptitle(
        "Matrices de confusión por prioridad según modalidad de clasificación",
        fontsize=13,
        fontweight="bold",
        y=0.975,
    )
    fig.text(
        0.47,
        0.012,
        FUENTE_TEXTO
        + " Orden lógico de severidad: Crítica, Alta, Media y Baja.",
        ha="center",
        fontsize=8.5,
        style="italic",
        color="#444444",
    )

    fig.subplots_adjust(left=0.09, right=0.895, top=0.905, bottom=0.095, wspace=0.25, hspace=0.33)
    out = OUT_DIR / "03_matrices_confusion_prioridad.png"
    fig.savefig(out, dpi=300, bbox_inches="tight", pad_inches=0.18)
    plt.close(fig)
    return out


def grafico_04_f1_vs_latencia(datos_mod: dict[str, dict]) -> Path:
    fig, ax = plt.subplots(figsize=(10.8, 5.8))
    ax.set_axisbelow(True)
    ax.grid(True, alpha=0.5)

    color_cat = "#1F4E79"   # azul marino sólido
    color_pri = "#8C3B4A"   # borgoña sobrio

    # Desplazamientos cuidadosos para evitar solapamiento de etiquetas
    offsets_cat = {
        "reglas": (140, 0.008),
        "texto": (0, -0.042),
        "imagen": (0, 0.034),
        "multimodal": (0, 0.034),
    }
    ha_cat = {
        "reglas": "left",
        "texto": "center",
        "imagen": "center",
        "multimodal": "center",
    }
    offsets_pri = {
        "reglas": (140, -0.020),
        "texto": (0, 0.036),
        "imagen": (0, -0.048),
        "multimodal": (0, -0.048),
    }
    ha_pri = {
        "reglas": "left",
        "texto": "center",
        "imagen": "center",
        "multimodal": "center",
    }

    for i, mod in enumerate(ORDEN_MODALIDADES):
        d = datos_mod[mod]
        x = d["ms_prom"]
        yc = d["cat_f1_macro"]
        yp = d["pri_f1_macro"]

        # Línea vertical conectora que evidencia la brecha Categoría vs. Prioridad
        ax.plot(
            [x, x],
            [min(yc, yp), max(yc, yp)],
            color="#999999",
            linestyle=":",
            linewidth=1.4,
            zorder=2,
        )

        ax.scatter(
            x,
            yc,
            s=115,
            color=color_cat,
            marker="o",
            edgecolor="white",
            linewidth=1.0,
            zorder=4,
            label="F1-Macro Categoría" if i == 0 else None,
        )
        ax.scatter(
            x,
            yp,
            s=110,
            color=color_pri,
            marker="s",
            edgecolor="white",
            linewidth=1.0,
            zorder=4,
            label="F1-Macro Prioridad" if i == 0 else None,
        )

        dx, dy = offsets_cat[mod]
        ax.text(
            x + dx,
            yc + dy,
            f"{yc:.3f}",
            fontsize=8.6,
            fontweight="bold",
            color=color_cat,
            ha=ha_cat[mod],
            va="center",
        )
        dxp, dyp = offsets_pri[mod]
        ax.text(
            x + dxp,
            yp + dyp,
            f"{yp:.3f}",
            fontsize=8.6,
            fontweight="bold",
            color=color_pri,
            ha=ha_pri[mod],
            va="center",
        )

    # Anotaciones de nombre de modalidad y latencia sobre el eje inferior
    etiqueta_corta = {
        "reglas": "Reglas",
        "texto": "Texto\n(Gemini)",
        "imagen": "Imagen\n(Gemini)",
        "multimodal": "Multimodal\n(Gemini)",
    }
    x_label_shift = {
        "reglas": 90,
        "texto": -140,
        "imagen": 140,
        "multimodal": 0,
    }
    for mod in ORDEN_MODALIDADES:
        d = datos_mod[mod]
        x = d["ms_prom"]
        ms_txt = f"{x:.1f} ms" if x < 10 else f"{x:.0f} ms"
        etiqueta = f"{etiqueta_corta[mod]}\n{ms_txt} · n={d['n']}"
        y_box = 0.246
        ha = "left" if mod == "reglas" else "center"
        ax.text(
            x + x_label_shift[mod],
            y_box,
            etiqueta,
            fontsize=7.3,
            ha=ha,
            va="bottom",
            color="#333333",
            bbox=dict(boxstyle="round,pad=0.22", fc="#F7F7F7", ec="#CCCCCC", lw=0.6),
        )

    # Anotación discreta de la caída en prioridad para solo imagen
    img_x = datos_mod["imagen"]["ms_prom"]
    img_mid = (datos_mod["imagen"]["cat_f1_macro"] + datos_mod["imagen"]["pri_f1_macro"]) / 2
    brecha = datos_mod["imagen"]["cat_f1_macro"] - datos_mod["imagen"]["pri_f1_macro"]
    ax.annotate(
        f"Δ = −{brecha:.3f}\n(sin contexto textual)",
        xy=(img_x, img_mid),
        xytext=(img_x - 1250, 0.56),
        fontsize=8.0,
        color="#444444",
        ha="center",
        va="center",
        bbox=dict(boxstyle="round,pad=0.25", fc="white", ec="#BBBBBB", lw=0.6),
        arrowprops=dict(arrowstyle="->", color="#777777", lw=0.9),
    )

    # Nota de línea base instantánea
    ax.axvline(datos_mod["reglas"]["ms_prom"], color="#8C96A0", linestyle="--", linewidth=0.9, alpha=0.6)

    ax.set_xlim(-350, 6650)
    ax.set_ylim(0.23, 1.00)
    ax.set_xlabel("Tiempo promedio de respuesta (ms)", fontsize=10.2, labelpad=8)
    ax.set_ylabel("Puntuación F1-Macro (0 – 1)", fontsize=10.2, labelpad=8)
    ax.set_title(
        "Compromiso entre latencia promedio y desempeño semántico (F1-Macro)",
        fontsize=12.5,
        fontweight="bold",
        pad=14,
    )
    ax.spines["top"].set_visible(False)
    ax.spines["right"].set_visible(False)
    ax.legend(loc="upper left", bbox_to_anchor=(0.13, 0.97), fontsize=9.2)
    ax.tick_params(labelsize=9.2)

    fig.text(
        0.5,
        0.015,
        FUENTE_TEXTO
        + " Líneas punteadas verticales conectan Categoría y Prioridad de cada modalidad.",
        ha="center",
        fontsize=8.3,
        style="italic",
        color="#444444",
    )

    fig.subplots_adjust(left=0.085, right=0.975, top=0.90, bottom=0.14)
    out = OUT_DIR / "04_f1_vs_latencia.png"
    fig.savefig(out, dpi=300, bbox_inches="tight", pad_inches=0.18)
    plt.close(fig)
    return out


def main() -> int:
    configurar_estilo()
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    df_ref, datos_mod = cargar_datos()

    rutas = [
        grafico_01_comparacion_metricas(datos_mod),
        grafico_02_matrices_confusion_categoria(df_ref, datos_mod),
        grafico_03_matrices_confusion_prioridad(datos_mod),
        grafico_04_f1_vs_latencia(datos_mod),
    ]

    print("Gráficos generados (300 DPI):")
    for r in rutas:
        print(f"  - {r.relative_to(ROOT)} ({r.stat().st_size:,} bytes)")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
