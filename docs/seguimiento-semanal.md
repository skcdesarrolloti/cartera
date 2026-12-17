# Seguimiento semanal de asesores

Esquema de instalación para las revisiones por semana. Cada edición añade una versión. Ejecutar una sola vez antes del despliegue en una base nueva.

```sql
CREATE TABLE IF NOT EXISTS finanzas_asesor_semanal (
    area_id INT NOT NULL,
    inicio DATE NOT NULL,
    asesor INT NOT NULL,
    etapa VARCHAR(12) NOT NULL,
    version INT NOT NULL,
    causa VARCHAR(250) NOT NULL,
    accion TEXT NOT NULL,
    responsable VARCHAR(100) NOT NULL,
    plazo DATE NOT NULL,
    estado VARCHAR(24) NOT NULL,
    evidencia TEXT NOT NULL,
    actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (area_id,inicio,asesor,etapa,version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```
