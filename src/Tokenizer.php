<?php
/**
 * Esta clase convierte un string de consulta personalizada en un conjunto de tokens, 
 * que luego el parser puede entender y procesar.
 */
class Tokenizer {
    public static function tokenize($input) {
        $i = 0;
        $len = mb_strlen($input);
        $tokens = [];

        while ($i < $len) {
            $ch = mb_substr($input, $i, 1);
            if (preg_match('/\s/u', $ch)) { $i++; continue; }

            if ($ch === '(') { $tokens[] = ['type'=>'LPAREN','text'=>'(']; $i++; continue; }
            if ($ch === ')') { $tokens[] = ['type'=>'RPAREN','text'=>')']; $i++; continue; }

            if (preg_match('/[A-Za-z_]/u', $ch)) {
                $start = $i;
                while ($i < $len && preg_match('/[A-Za-z0-9_.]/u', mb_substr($input, $i, 1))) { $i++; }
                $word = mb_substr($input, $start, $i - $start);

                $j = $i;
                while ($j < $len && preg_match('/\s/u', mb_substr($input, $j, 1))) $j++;
                if ($j < $len && mb_substr($input, $j, 1) === '(') {
                    $j++; $depth = 1; $argStart = $j;
                    while ($j < $len && $depth > 0) {
                        $c = mb_substr($input, $j, 1);
                        if ($c === '(') $depth++;
                        if ($c === ')') $depth--;
                        $j++;
                    }
                    if ($depth !== 0) {
                        $tokens[] = ['type'=>'WORD','text'=>$word];
                        continue;
                    }
                    $arg = mb_substr($input, $argStart, $j - $argStart - 1);
                    $tokens[] = ['type'=>'FUNC','name'=>strtoupper($word),'arg'=>$arg];
                    $i = $j;
                    continue;
                }

                $up = strtoupper($word);
                if (in_array($up, ['AND','OR','NOT'])) {
                    $tokens[] = ['type'=>$up,'text'=>$up];
                } else {
                    $tokens[] = ['type'=>'WORD','text'=>$word];
                }
                continue;
            }

            $start = $i;
            while ($i < $len && !preg_match('/\s|\(|\)/u', mb_substr($input, $i, 1))) { $i++; }
            $tok = mb_substr($input, $start, $i - $start);
            $tokens[] = ['type'=>'WORD','text'=>$tok];
        }
        return $tokens;
    }

    public static function insertImplicitOr($tokens) {
        $out = [];
        $n = count($tokens);
        for ($i=0;$i<$n;$i++) {
            $tok = $tokens[$i];
            $out[] = $tok;
            if ($i === $n-1) break;
            $curr_is_term = in_array($tok['type'], ['WORD','FUNC','RPAREN']);
            $next = $tokens[$i+1];
            $next_is_term = in_array($next['type'], ['WORD','FUNC','LPAREN','NOT']);
            if ($curr_is_term && $next_is_term) {
                $out[] = ['type'=>'OR','text'=>'OR'];
            }
        }
        return $out;
    }
}
