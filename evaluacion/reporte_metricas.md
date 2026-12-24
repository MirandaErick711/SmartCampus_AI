Nota: se tom¾ la ejecuci¾n mßs reciente por (caso, metodo). Usa --incluir-repetidos para analizar todas las corridas.

================================================================================
SMARTCAMPUS AI ù M╔TRICAS DE EVALUACIËN DE IA (DATOS SINT╔TICOS)
================================================================================
Dataset:    evaluacion\dataset_prueba.csv (35 casos de referencia)
Resultados: evaluacion\resultados_ia.csv (140 registros tras filtrado)
Aviso: en modalidad 'imagen', la columna 'confianza' incluye el tope max_confianza_imagen = 70.

--------------------------------------------------------------------------------
MODALIDAD: REGLAS
--------------------------------------------------------------------------------
  Casos evaluados (n): 35 | Fallidos: 0
  Tiempo (ms) -> promedio: 0.1 | mÝnimo: 0 | mßximo: 2

  Reporte por CATEGOR═A:
                 precision    recall  f1-score   support

   Equipamiento      1.000     0.800     0.889         5
Infraestructura      0.444     0.800     0.571         5
       Limpieza      1.000     0.400     0.571         5
     Mobiliario      1.000     0.800     0.889         5
      Seguridad      0.750     0.600     0.667         5
      Servicios      0.444     0.800     0.571         5
     TecnologÝa      1.000     0.600     0.750         5

       accuracy                          0.686        35
      macro avg      0.806     0.686     0.701        35
   weighted avg      0.806     0.686     0.701        35

  CategorÝa Macro    -> P=0.806 | R=0.686 | F1=0.701
  CategorÝa Weighted -> P=0.806 | R=0.686 | F1=0.701

  Matriz de confusi¾n (categorÝa - reglas):
                      pred:Equipamiento  pred:Infraestructura  pred:Limpieza  pred:Mobiliario  pred:Seguridad  pred:Servicios  pred:TecnologÝa
real:Equipamiento                     4                     1              0                0               0               0                0
real:Infraestructura                  0                     4              0                0               0               1                0
real:Limpieza                         0                     0              2                0               1               2                0
real:Mobiliario                       0                     1              0                4               0               0                0
real:Seguridad                        0                     2              0                0               3               0                0
real:Servicios                        0                     1              0                0               0               4                0
real:TecnologÝa                       0                     0              0                0               0               2                3

  Matriz de confusi¾n (prioridad - reglas):
              pred:Alta  pred:Baja  pred:CrÝtica  pred:Media
real:Alta             3          6             1           0
real:Baja             0          7             0           2
real:CrÝtica          0          2             5           0
real:Media            0          5             0           4

--------------------------------------------------------------------------------
MODALIDAD: TEXTO
--------------------------------------------------------------------------------
  Casos evaluados (n): 34 | Fallidos: 1
  Tiempo (ms) -> promedio: 3873.4 | mÝnimo: 1247 | mßximo: 6420

  Reporte por CATEGOR═A:
                 precision    recall  f1-score   support

   Equipamiento      1.000     0.600     0.750         5
Infraestructura      0.556     1.000     0.714         5
       Limpieza      1.000     0.500     0.667         4
     Mobiliario      0.833     1.000     0.909         5
      Seguridad      1.000     1.000     1.000         5
      Servicios      0.750     0.600     0.667         5
     TecnologÝa      1.000     1.000     1.000         5

       accuracy                          0.824        34
      macro avg      0.877     0.814     0.815        34
   weighted avg      0.873     0.824     0.820        34

  CategorÝa Macro    -> P=0.877 | R=0.814 | F1=0.815
  CategorÝa Weighted -> P=0.873 | R=0.824 | F1=0.820

  Matriz de confusi¾n (categorÝa - texto):
                      pred:Equipamiento  pred:Infraestructura  pred:Limpieza  pred:Mobiliario  pred:Seguridad  pred:Servicios  pred:TecnologÝa
real:Equipamiento                     3                     1              0                1               0               0                0
real:Infraestructura                  0                     5              0                0               0               0                0
real:Limpieza                         0                     1              2                0               0               1                0
real:Mobiliario                       0                     0              0                5               0               0                0
real:Seguridad                        0                     0              0                0               5               0                0
real:Servicios                        0                     2              0                0               0               3                0
real:TecnologÝa                       0                     0              0                0               0               0                5

  Matriz de confusi¾n (prioridad - texto):
              pred:Alta  pred:Baja  pred:CrÝtica  pred:Media
real:Alta             8          0             2           0
real:Baja             0          8             0           0
real:CrÝtica          0          0             7           0
real:Media            0          3             0           6

--------------------------------------------------------------------------------
MODALIDAD: IMAGEN
--------------------------------------------------------------------------------
  Casos evaluados (n): 28 | Fallidos: 7
  Tiempo (ms) -> promedio: 4507.4 | mÝnimo: 2705 | mßximo: 7457
  Confianza (tope 70 aplicado) -> promedio: 70.0 | mßx: 70

  Reporte por CATEGOR═A:
                 precision    recall  f1-score   support

   Equipamiento      1.000     1.000     1.000         5
Infraestructura      0.667     1.000     0.800         4
       Limpieza      1.000     0.800     0.889         5
     Mobiliario      1.000     1.000     1.000         5
      Seguridad      1.000     1.000     1.000         1
      Servicios      0.667     0.500     0.571         4
     TecnologÝa      1.000     1.000     1.000         4

       accuracy                          0.893        28
      macro avg      0.905     0.900     0.894        28
   weighted avg      0.905     0.893     0.890        28

  CategorÝa Macro    -> P=0.905 | R=0.900 | F1=0.894
  CategorÝa Weighted -> P=0.905 | R=0.893 | F1=0.890

  Matriz de confusi¾n (categorÝa - imagen):
                      pred:Equipamiento  pred:Infraestructura  pred:Limpieza  pred:Mobiliario  pred:Seguridad  pred:Servicios  pred:TecnologÝa
real:Equipamiento                     5                     0              0                0               0               0                0
real:Infraestructura                  0                     4              0                0               0               0                0
real:Limpieza                         0                     0              4                0               0               1                0
real:Mobiliario                       0                     0              0                5               0               0                0
real:Seguridad                        0                     0              0                0               1               0                0
real:Servicios                        0                     2              0                0               0               2                0
real:TecnologÝa                       0                     0              0                0               0               0                4

  Matriz de confusi¾n (prioridad - imagen):
              pred:Alta  pred:Baja  pred:CrÝtica  pred:Media
real:Alta             1          1             1           4
real:Baja             0          2             0           6
real:CrÝtica          1          0             5           0
real:Media            1          1             1           4

--------------------------------------------------------------------------------
MODALIDAD: MULTIMODAL
--------------------------------------------------------------------------------
  Casos evaluados (n): 32 | Fallidos: 3
  Tiempo (ms) -> promedio: 5797.4 | mÝnimo: 3122 | mßximo: 14744

  Reporte por CATEGOR═A:
                 precision    recall  f1-score   support

   Equipamiento      0.833     1.000     0.909         5
Infraestructura      0.667     1.000     0.800         4
       Limpieza      1.000     0.500     0.667         4
     Mobiliario      1.000     1.000     1.000         5
      Seguridad      1.000     1.000     1.000         5
      Servicios      0.750     0.600     0.667         5
     TecnologÝa      1.000     1.000     1.000         4

       accuracy                          0.875        32
      macro avg      0.893     0.871     0.863        32
   weighted avg      0.893     0.875     0.867        32

  CategorÝa Macro    -> P=0.893 | R=0.871 | F1=0.863
  CategorÝa Weighted -> P=0.893 | R=0.875 | F1=0.867

  Matriz de confusi¾n (categorÝa - multimodal):
                      pred:Equipamiento  pred:Infraestructura  pred:Limpieza  pred:Mobiliario  pred:Seguridad  pred:Servicios  pred:TecnologÝa
real:Equipamiento                     5                     0              0                0               0               0                0
real:Infraestructura                  0                     4              0                0               0               0                0
real:Limpieza                         1                     0              2                0               0               1                0
real:Mobiliario                       0                     0              0                5               0               0                0
real:Seguridad                        0                     0              0                0               5               0                0
real:Servicios                        0                     2              0                0               0               3                0
real:TecnologÝa                       0                     0              0                0               0               0                4

  Matriz de confusi¾n (prioridad - multimodal):
              pred:Alta  pred:Baja  pred:CrÝtica  pred:Media
real:Alta             7          0             2           0
real:Baja             0          8             0           0
real:CrÝtica          0          0             6           0
real:Media            1          4             0           4

================================================================================
COMPARACIËN DIRECTA ENTRE MODALIDADES
================================================================================
 modalidad  n  fallidos  cat_acc  cat_p_macro  cat_r_macro  cat_f1_macro  cat_f1_weighted  pri_acc  pri_f1_macro  pri_f1_weighted  ms_prom  ms_min  ms_max
    reglas 35         0    0.686        0.806        0.686         0.701            0.701    0.543         0.562            0.547      0.1       0       2
     texto 34         1    0.824        0.877        0.814         0.815            0.820    0.853         0.851            0.851   3873.4    1247    6420
    imagen 28         7    0.893        0.905        0.900         0.894            0.890    0.429         0.421            0.405   4507.4    2705    7457
multimodal 32         3    0.875        0.893        0.871         0.863            0.867    0.781         0.774            0.765   5797.4    3122   14744

Nota: resultados basados en casos sintÚticos (tipo_dato = sintetico); no generalizar a producci¾n.
