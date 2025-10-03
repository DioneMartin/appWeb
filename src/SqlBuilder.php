<?php
/** Esta clase es la que se encarga de convertir el AST (árbol de sintaxis abstracta) generado 
 * por el parser en una cláusula SQL WHERE lista para ejecutarse con parámetros preparados.
 * */
class SqlBuilder {
    public static function astToSql($node, $fields, &$params) {
        if (!$node) return ['sql' => '1', 'params' => []];

        switch ($node['type']) {
            case 'WORD':
            case 'PHRASE':
            case 'PATRON':
                $term = strtolower(trim($node['value']));
                $p = "%$term%";
                $pieces = [];
                //Convierte a minúsculas el valor de cada columna, para que la comparación 
                // con LIKE no sea sensible a mayúsculas/minúsculas.
                foreach ($fields as $f) {
                    $pieces[] = "LOWER($f) LIKE ?";
                    $params[] = $p;
                }
                return ['sql' => '(' . implode(' OR ', $pieces) . ')'];

            case 'NOT':
                $child = self::astToSql($node['child'], $fields, $params);
                return ['sql' => '(NOT ' . $child['sql'] . ')'];

            case 'AND':
            case 'OR':
                $left = self::astToSql($node['left'], $fields, $params);
                $right = self::astToSql($node['right'], $fields, $params);
                return ['sql' => '(' . $left['sql'] . ' ' . $node['type'] . ' ' . $right['sql'] . ')'];

            default:
                throw new Exception('Nodo AST desconocido: ' . $node['type']);
        }
    }
}
