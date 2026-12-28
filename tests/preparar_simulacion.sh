#!/bin/sh
# Crea (o recrea) la copia guzz_bd_sim desde guzz_bd y le aplica las migraciones.
# Uso:  sh tests/preparar_simulacion.sh [usuario] [clave]
# Luego: php tests/simular_flujos.php guzz_bd_sim
U=${1:-root}; P=${2:-}
A="-u$U ${P:+-p$P}"
cd "$(dirname "$0")/.." || exit 1
mysql $A -e "DROP DATABASE IF EXISTS guzz_bd_sim; CREATE DATABASE guzz_bd_sim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || exit 1
mysqldump $A --routines guzz_bd | mysql $A guzz_bd_sim || exit 1
mysql $A --default-character-set=utf8mb4 guzz_bd_sim < bd/migraciones/2026-11-30_EJECUTAR_TODAS.sql || exit 1
mysql $A --default-character-set=utf8mb4 guzz_bd_sim < bd/migraciones/2026-12-07_observaciones_cobros_clientes.sql || exit 1
mysql $A --default-character-set=utf8mb4 guzz_bd_sim < bd/migraciones/2026-12-28_origen_dinero_comision.sql || exit 1
echo "Copia guzz_bd_sim lista."
