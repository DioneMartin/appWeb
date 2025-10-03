<?php
/** Clase que automatiza todo el flujo de un motor de búsqueda en una BD.
 * Interpreta un "lenguaje de consulta" personalizado y lo convierte en sentencias SQL.
 */
require_once __DIR__.'/Database.php';
require_once __DIR__.'/Utils.php';
require_once __DIR__.'/Tokenizer.php';
require_once __DIR__.'/Parser.php';
require_once __DIR__.'/SqlBuilder.php';

class QueryEngine {
    private $config;

    public function __construct($config) {
        $this->config = $config;
    }

    public function run($rawQuery) {
        $raw = trim(str_replace(["\r", "\n"], '', $rawQuery));

        if ($raw === '') {
            throw new Exception('Escribe una consulta.');
        }

        $fields_list = null;
        $table = 'products';
        if (preg_match('/CAMPOS\s*\(([^)]+)\)\s*$/i', $raw, $m)) {
            $inside = trim($m[1]);
            $raw = preg_replace('/CAMPOS\s*\(([^)]+)\)\s*$/i', '', $raw);
            $raw = trim($raw);

            $parts = array_map('trim', explode(',', $inside));
            $tables = [];
            $fields_list = [];
            foreach ($parts as $p) {
                if (strpos($p, '.') === false) throw new Exception('Formato table.column requerido');
                list($t,$c) = array_map('trim', explode('.', $p, 2));
                if (!Utils::isValidIdentifier($t) || !Utils::isValidIdentifier($c)) throw new Exception('Identificador inválido: '.$p);
                $tables[] = $t;
                $fields_list[] = [$t,$c];
            }
            if (count(array_unique($tables)) !== 1) throw new Exception('Todos los campos deben pertenecer a la misma tabla');
            $table = $tables[0];
        }

        if (!$fields_list) {
            $fields_list = [
                ['products','product_name'],
                ['products','quantity_per_unit'],
                ['products','category']
            ];
        }

        $fields_quoted = array_map(fn($fp) => Utils::quoteField(...$fp), $fields_list);

        $tokens = Tokenizer::tokenize($raw);
        $tokens = Tokenizer::insertImplicitOr($tokens);

        $parser = new Parser($tokens);
        $ast = $parser->parse();

        $params = [];
        $sql_where = SqlBuilder::astToSql($ast, $fields_quoted, $params)['sql'];

        $sql = "SELECT * FROM `" . $table . "` WHERE " . $sql_where . " LIMIT 200";
        $debug_sql = ['sql' => $sql, 'params' => $params];

        $pdo = Database::connect($this->config);
        $stmt = $pdo->prepare($sql);
        foreach ($params as $idx => $val) {
            $stmt->bindValue($idx + 1, $val, PDO::PARAM_STR);
        }
        $stmt->execute();
        $results = $stmt->fetchAll();

        return [
            'results' => $results,
            'debug_sql' => $debug_sql
        ];
    }
}
