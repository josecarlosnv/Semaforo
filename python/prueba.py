import pandas as pd

# Cargar el archivo CSV
df = pd.read_csv('rarchivo.csv')

# Eliminar filas que estén completamente vacías
df_clean = df.dropna(how='all')

# Guardar el archivo limpio
df_clean.to_csv('ruta/del/archivo_limpio.csv', index=False)
