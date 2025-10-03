<?php
class Utils {
    public static function isValidIdentifier($s) {
        return preg_match('/^[A-Za-z0-9_]+$/', $s);
    }

    public static function quoteField($table, $column) {
        return "`" . $table . "`.`" . $column . "`";
    }

    public static function escapeRegexMySQL($s) {
        $specials = ['\\', '.', '+', '*', '?', '[', ']', '(', ')', '{', '}', '^', '$', '|'];
        $escaped = str_replace($specials, array_map(fn($c) => '\\'.$c, $specials), $s);
        return str_replace(' ', '\\s*', $escaped);
    }
}
